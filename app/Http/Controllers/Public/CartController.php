<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingFee;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Display the shopping cart page.
     */
    public function index(Request $request): Response
    {
        $settings = SystemSetting::first();
        $mode = $settings?->shipping_fee_mode ?? 'free';
        $fixedFee = max(0.0, (float) ($settings?->shipping_fixed_fee ?? 0));

        $user = $request->user();
        $userCity = null;
        if ($user) {
            $address = $user->addresses()->where('is_default', true)->first()
                ?? $user->addresses()->first();
            $userCity = $address?->city;
        }

        $estimatedFee = null;
        if ($mode === 'free') {
            $estimatedFee = 0.0;
        } elseif ($mode === 'fixed') {
            $estimatedFee = $fixedFee;
        } elseif ($userCity) {
            $estimatedFee = ShippingFee::resolveForCity($userCity);
        }

        return Inertia::render('Cart/Index', [
            'appName' => config('app.name', 'ComLink'),
            'shippingSummary' => [
                'mode' => $mode,
                'city' => $userCity,
                'fee' => $estimatedFee,
            ],
        ]);
    }

    /**
     * Return live available stock counts for items currently in the user's cart.
     */
    public function stockCheck(Request $request): JsonResponse
    {
        $items = $request->input('items', []);
        if (! is_array($items)) {
            return response()->json(['stocks' => []]);
        }

        $stocks = [];
        foreach ($items as $item) {
            $cartId = (string) ($item['id'] ?? '');
            if ($cartId === '') {
                continue;
            }

            $variantId = is_numeric($item['variantId'] ?? null) ? (int) $item['variantId'] : null;
            $productId = is_numeric($item['productId'] ?? null) ? (int) $item['productId'] : null;

            if ($variantId) {
                $variant = ProductVariant::find($variantId);
                if ($variant) {
                    $stocks[$cartId] = max(0, (int) ($variant->stock ?? $variant->show_quantity ?? 0));
                    continue;
                }
            }

            if ($productId) {
                $product = Product::find($productId);
                if ($product) {
                    $stocks[$cartId] = max(0, (int) ($product->quantity ?? 0));
                }
            }
        }

        return response()->json(['stocks' => $stocks]);
    }
}
