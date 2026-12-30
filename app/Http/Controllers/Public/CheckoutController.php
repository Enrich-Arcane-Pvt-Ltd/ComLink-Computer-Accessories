<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingFee;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    /**
     * Render the Checkout page with pre-filled profile data if available.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $address = null;

        if ($user) {
            $address = $user->addresses()->where('is_default', true)->first()
                ?? $user->addresses()->first();
        }

        $fullName = '';
        if ($user) {
            $fullName = trim(($user->first_name ?? '').' '.($user->last_name ?? ''));
            if (empty($fullName)) {
                $fullName = $user->name ?? '';
            }
        }

        $prefillData = [
            'name' => $fullName,
            'email' => $user?->email ?? '',
            'phone' => $user?->phone ?? $address?->phone ?? '',
            'secondary_phone' => $user?->secondary_phone ?? $address?->secondary_phone ?? '',
            'address_line_1' => $address?->address_line_1 ?? '',
            'address_line_2' => $address?->address_line_2 ?? '',
            'city' => $address?->city ?? '',
            'state' => $address?->state ?? '',
            'postal_code' => $address?->postal_code ?? '',
            'country' => $address?->country ?? 'Sri Lanka',
        ];

        $settings = SystemSetting::first();
        $cityFees = ShippingFee::where('is_active', true)
            ->get()
            ->mapWithKeys(fn (ShippingFee $sf) => [
                strtolower(trim($sf->city)) => $sf->is_free ? 0.0 : max(0.0, (float) $sf->fee),
            ])
            ->all();

        return Inertia::render('Checkout/Index', [
            'prefill' => $prefillData,
            'stripeKey' => config('services.stripe.key'),
            'shippingConfig' => [
                'mode' => $settings?->shipping_fee_mode ?? 'free',
                'fixedFee' => max(0.0, (float) ($settings?->shipping_fixed_fee ?? 0)),
                'cityFees' => $cityFees,
                'codMaxOrderAmount' => max(0.0, (float) ($settings?->cod_max_order_amount ?? 0)),
                'codFee' => max(0.0, (float) ($settings?->cod_fee ?? 0)),
            ],
        ]);
    }

    /**
     * Create a Stripe PaymentIntent for the total order amount.
     */
    public function createPaymentIntent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'email' => ['nullable', 'email'],
            'name' => ['nullable', 'string'],
        ]);

        $amountInLkr = (float) $validated['amount'];
        // Smallest currency unit for LKR is cents (1 LKR = 100 cents)
        $amountInCents = (int) round($amountInLkr * 100);

        $secretKey = (string) (config('services.stripe.secret') ?? '');
        if (empty($secretKey)) {
            Log::error('Stripe secret key is missing in config/services.php or .env');

            return response()->json([
                'error' => 'Payment processor configuration error: STRIPE_SECRET is missing or not set in .env.',
            ], 500);
        }

        try {
            $response = Http::withoutVerifying()
                ->withBasicAuth($secretKey, '')
                ->asForm()
                ->post('https://api.stripe.com/v1/payment_intents', [
                    'amount' => $amountInCents,
                    'currency' => 'lkr',
                    'payment_method_types' => ['card'],
                    'receipt_email' => $validated['email'] ?? null,
                    'description' => 'ComLink Store Order payment - '.($validated['name'] ?? 'Customer'),
                ]);

            if ($response->failed()) {
                Log::error('Stripe PaymentIntent Creation Failed', ['body' => $response->body()]);

                return response()->json([
                    'error' => $response->json('error.message') ?? 'Failed to initialize payment gateway.',
                ], 422);
            }

            return response()->json([
                'clientSecret' => $response->json('client_secret'),
                'paymentIntentId' => $response->json('id'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Stripe Connection Exception', ['message' => $e->getMessage()]);

            return response()->json([
                'error' => 'Unable to communicate with payment processor: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process and store the completed order in Processing status.
     */
    public function processOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'customer_secondary_phone' => ['nullable', 'string', 'max:50'],
            'shipping_address_line_1' => ['required', 'string', 'max:255'],
            'shipping_address_line_2' => ['nullable', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_state' => ['nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'shipping_country' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['nullable'],
            'items.*.variantId' => ['nullable'],
            'items.*.color' => ['nullable', 'string'],
            'items.*.name' => ['required', 'string'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.image' => ['nullable', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'payment_method_type' => ['nullable', 'in:online,cod'],
            'payment_intent_id' => ['nullable', 'string'],
        ]);

        $paymentMethodType = $validated['payment_method_type'] ?? 'online';
        $isCod = $paymentMethodType === 'cod';
        $settings = SystemSetting::first();
        $resolvedShippingFee = ShippingFee::resolveForCity($validated['shipping_city']);
        $codHandlingFee = $isCod ? max(0.0, (float) ($settings?->cod_fee ?? 0)) : 0.0;
        $computedSubtotal = (float) $validated['subtotal'];
        $computedDiscount = (float) ($validated['discount_amount'] ?? 0);
        $computedTotal = max(0.0, round($computedSubtotal + $resolvedShippingFee + $codHandlingFee - $computedDiscount, 2));

        if ($isCod) {
            $maxCod = max(0.0, (float) ($settings?->cod_max_order_amount ?? 0));
            if ($maxCod > 0 && $computedTotal > $maxCod) {
                return response()->json([
                    'error' => 'Cash on Delivery is only available for orders up to Rs. ' . number_format($maxCod, 2) . '. Please use Online Payment.',
                ], 422);
            }
        }

        $paymentIntentId = $isCod ? null : ($validated['payment_intent_id'] ?? null);
        $paymentStatus = $isCod ? 'Pending' : 'Paid';
        $paymentMethodLabel = $isCod ? 'Cash on Delivery' : 'Stripe Card Payment';
        $codStatus = $isCod ? 'pending' : null;

        // Optional verify with Stripe if payment_intent_id is provided
        if (! empty($paymentIntentId)) {
            $secretKey = (string) (config('services.stripe.secret') ?? '');
            if (! empty($secretKey)) {
                try {
                    $stripeRes = Http::withoutVerifying()
                        ->withBasicAuth($secretKey, '')
                        ->get("https://api.stripe.com/v1/payment_intents/{$paymentIntentId}");

                    if ($stripeRes->successful()) {
                        $status = $stripeRes->json('status');
                        if (! in_array($status, ['succeeded', 'processing', 'requires_capture'])) {
                            Log::warning('Stripe PaymentIntent status not succeeded', ['status' => $status]);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Stripe Intent verification notice', ['message' => $e->getMessage()]);
                }
            }
        }

        try {
            $lowStockAlerts = [];

            $order = DB::transaction(function () use ($validated, $request, $paymentStatus, $paymentIntentId, $paymentMethodLabel, $codStatus, $resolvedShippingFee, $codHandlingFee, $computedTotal, &$lowStockAlerts) {
                $authUser = $request->user();
                $isGuest = $authUser === null;
                $nameParts = preg_split('/\s+/', trim($validated['customer_name']), 2);
                $firstName = ! empty($nameParts[0]) ? $nameParts[0] : 'Guest';
                $lastName = ! empty($nameParts[1]) ? $nameParts[1] : 'Customer';

                $customerUser = $authUser;
                if (! $customerUser) {
                    $customerUser = User::where('email', $validated['customer_email'])->first();
                    if (! $customerUser) {
                        $customerUser = User::create([
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'email' => $validated['customer_email'],
                            'phone' => $validated['customer_phone'],
                            'secondary_phone' => $validated['customer_secondary_phone'] ?? null,
                            'password' => Hash::make(Str::random(32)),
                            'role' => 'user',
                            'status' => 'active',
                            'is_guest' => true,
                        ]);
                    }
                }

                $order = Order::create([
                    'order_number' => Order::generateOrderNumber(),
                    'user_id' => $customerUser->id,
                    'is_guest' => $isGuest,
                    'guest_token' => $isGuest ? Str::random(48) : null,
                    'status' => 'Processing',
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_secondary_phone' => $validated['customer_secondary_phone'] ?? null,
                    'shipping_address_line_1' => $validated['shipping_address_line_1'],
                    'shipping_address_line_2' => $validated['shipping_address_line_2'] ?? null,
                    'shipping_city' => $validated['shipping_city'],
                    'shipping_state' => $validated['shipping_state'] ?? null,
                    'shipping_postal_code' => $validated['shipping_postal_code'] ?? null,
                    'shipping_country' => $validated['shipping_country'] ?? 'Sri Lanka',
                    'subtotal' => $validated['subtotal'],
                    'shipping_fee' => $resolvedShippingFee + $codHandlingFee,
                    'discount_amount' => $validated['discount_amount'] ?? 0.00,
                    'total_amount' => $computedTotal,
                    'payment_method' => $paymentMethodLabel,
                    'payment_status' => $paymentStatus,
                    'cod_status' => $codStatus,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'courier_name' => 'Pronto Courier Service',
                    'tracking_number' => 'PRN-'.strtoupper(substr(uniqid(), -6)),
                ]);

                foreach ($validated['items'] as $item) {
                    $qty = (int) $item['quantity'];
                    $price = (float) $item['price'];
                    $prodId = is_numeric($item['productId'] ?? null)
                        ? (int) $item['productId']
                        : (is_numeric($item['product_id'] ?? null)
                            ? (int) $item['product_id']
                            : (is_numeric($item['id'] ?? null) ? (int) $item['id'] : null));

                    if (! $prodId && ! empty($item['name'])) {
                        $prodId = Product::where('name', $item['name'])->value('id');
                    }

                    // Verify product exists in database to prevent foreign key errors
                    if ($prodId && ! Product::where('id', $prodId)->exists()) {
                        $prodId = null;
                    }

                    $variantId = is_numeric($item['variantId'] ?? null)
                        ? (int) $item['variantId']
                        : (is_numeric($item['variant_id'] ?? null) ? (int) $item['variant_id'] : null);
                    $color = $item['color'] ?? null;

                    // Verify variant exists in database to prevent foreign key errors
                    if ($variantId && ! \App\Models\ProductVariant::where('id', $variantId)->exists()) {
                        $variantId = null;
                    }

                    // 1. Decrement specific color variant stock if applicable
                    if ($variantId) {
                        $variant = \App\Models\ProductVariant::lockForUpdate()->find($variantId);
                        if ($variant) {
                            $variant->stock = max(0, ((int) $variant->stock) - $qty);
                            $variant->show_quantity = max(0, ((int) $variant->show_quantity) - $qty);
                            $variant->save();
                            if (! $color) {
                                $color = $variant->color_name;
                            }
                            if ($variant->effective_price > 0) {
                                $price = (float) $variant->effective_price;
                            }
                        }
                    } elseif ($prodId && $color) {
                        $variant = \App\Models\ProductVariant::where('product_id', $prodId)
                            ->where(function ($q) use ($color) {
                                $q->where('color_name', $color)
                                    ->orWhere('variant_name', 'like', "%{$color}%");
                            })
                            ->lockForUpdate()
                            ->first();
                        if ($variant) {
                            $variant->stock = max(0, ((int) $variant->stock) - $qty);
                            $variant->show_quantity = max(0, ((int) $variant->show_quantity) - $qty);
                            $variant->save();
                            $variantId = $variant->id;
                            if ($variant->effective_price > 0) {
                                $price = (float) $variant->effective_price;
                            }
                        }
                    }

                    // 2. Decrement available product stock in database
                    $product = null;
                    if ($prodId) {
                        $product = Product::lockForUpdate()->find($prodId);
                        if ($product) {
                            $currentStock = (int) ($product->quantity ?? 0);
                            $product->quantity = max(0, $currentStock - $qty);
                            $product->save();

                            if ($product->quantity <= 3) {
                                $lowStockAlerts[$product->id] = [
                                    'name' => $product->name,
                                    'qty' => (int) $product->quantity,
                                ];
                            }
                        }
                    }

                    $resolvedCategory = null;
                    if (! empty($product)) {
                        $resolvedCategory = $product->categories->firstWhere('parent_id', null)?->name
                            ?: $product->categories->first()?->name;
                    }
                    $resolvedCategory = $resolvedCategory ?: ($item['category'] ?? 'Accessories');

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $prodId,
                        'variant_id' => $variantId,
                        'color' => $color,
                        'product_name' => $item['name'],
                        'product_image' => $item['image'] ?? '/images/placeholder.png',
                        'category_name' => $resolvedCategory,
                        'unit_price' => $price,
                        'quantity' => $qty,
                        'total_price' => round($price * $qty, 2),
                    ]);
                }

                // Save address to customer profile (logged-in or guest) if they have none saved
                if ($customerUser && ! $customerUser->addresses()->exists()) {
                    $addrFirstName = ! empty($nameParts[0]) ? $nameParts[0] : ($customerUser->first_name ?: 'Valued');
                    $addrLastName = ! empty($nameParts[1]) ? $nameParts[1] : ($customerUser->last_name ?: ($addrFirstName ?: 'Customer'));

                    $customerUser->addresses()->create([
                        'type' => 'shipping',
                        'is_default' => true,
                        'first_name' => $addrFirstName,
                        'last_name' => $addrLastName,
                        'address_line_1' => $validated['shipping_address_line_1'],
                        'address_line_2' => $validated['shipping_address_line_2'] ?? null,
                        'city' => $validated['shipping_city'],
                        'state' => $validated['shipping_state'] ?? null,
                        'postal_code' => $validated['shipping_postal_code'] ?? null,
                        'country' => $validated['shipping_country'] ?? 'Sri Lanka',
                        'phone' => $validated['customer_phone'],
                        'secondary_phone' => $validated['customer_secondary_phone'] ?? null,
                    ]);
                }

                return $order;
            });

            if (! empty($lowStockAlerts)) {
                try {
                    $admins = \App\Models\User::adminPanelUsers();
                    if ($admins->isNotEmpty()) {
                        $outCount = collect($lowStockAlerts)->where('qty', 0)->count();
                        $summaryLines = collect($lowStockAlerts)
                            ->take(3)
                            ->map(fn ($a) => $a['qty'] === 0 ? "{$a['name']} (OUT OF STOCK)" : "{$a['name']} ({$a['qty']} left)")
                            ->implode(', ');

                        \Filament\Notifications\Notification::make()
                            ->title($outCount > 0 ? 'Out of Stock Alert!' : 'Low Stock Alert')
                            ->body($summaryLines)
                            ->icon('heroicon-o-exclamation-triangle')
                            ->color($outCount > 0 ? 'danger' : 'warning')
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('stock')
                                    ->label('Check Stock')
                                    ->url(url('/admin/stock-count')),
                            ])
                            ->sendToDatabase($admins);
                    }
                } catch (\Throwable $stockNotifErr) {
                    Log::warning('Low stock admin notification failed: ' . $stockNotifErr->getMessage());
                }
            }

            // Send order confirmation email with View My Order, Receipt & Tracking links
            if (! empty($order->customer_email)) {
                try {
                    Mail::to($order->customer_email)->send(new OrderPlacedMail($order));
                } catch (\Throwable $mailErr) {
                    Log::warning('Order confirmation email failed to send', [
                        'order_id' => $order->id,
                        'error' => $mailErr->getMessage(),
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'is_guest' => (bool) $order->is_guest,
                'redirect_url' => $order->order_access_url,
            ]);
        } catch (\Throwable $e) {
            Log::error('Order Processing Failure', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return response()->json([
                'error' => 'Order creation failed: '.$e->getMessage(),
            ], 500);
        }
    }
}
