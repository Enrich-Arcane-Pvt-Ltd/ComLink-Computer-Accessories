<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\AboutUsController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\BuildPcController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\ChatBotController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\CustomPagesController;
use App\Http\Controllers\Public\FAQController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\NewsletterController;
use App\Http\Controllers\Public\OrderController;
use App\Http\Controllers\Public\ShopController;
use App\Http\Controllers\Public\TestimonialController;
use App\Http\Controllers\Public\WishlistController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Redirects
Route::redirect('admin/login', '/login');
Route::redirect('/dashboard', '/admin')->name('dashboard');
Route::redirect('admin/dashboard', '/admin');

// Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// Shop & Category Pages
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/api/search-products', [ShopController::class, 'searchApi'])->name('api.search-products');
Route::get('/api/locations/sri-lanka', function () {
    $provinces = \Illuminate\Support\Facades\Cache::remember(
        'sri_lanka_locations_v1',
        86400 * 30,
        fn () => \App\Support\SriLankaLocations::provincesWithCities()
    );

    return response()->json(['provinces' => $provinces]);
})->name('api.locations.sri-lanka');
Route::get('/category/{category}', [ShopController::class, 'category'])->name('category.show');
Route::get('/category/{category}/{subcategory}', [ShopController::class, 'subcategory'])->name('category.subcategory');
Route::get('/product/{product}', [ShopController::class, 'showProduct'])->name('product.show');
Route::get('/build-my-pc', [BuildPcController::class, 'index'])->name('build-pc');
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/api/chat/query', [ChatBotController::class, 'query'])->name('api.chat.query');

// Public Cart & Fast Guest Checkout Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/api/cart/stock-check', [CartController::class, 'stockCheck'])->name('api.cart.stock-check');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout/payment-intent', [CheckoutController::class, 'createPaymentIntent'])->name('checkout.payment-intent');
Route::post('/checkout/process-order', [CheckoutController::class, 'processOrder'])->name('checkout.process-order');

// Guest Order Management (Tokenized private access sent via email)
Route::get('/guest/orders/{token}', [OrderController::class, 'showGuestOrder'])->name('guest.orders.show');
Route::get('/guest/orders/{token}/receipt', [OrderController::class, 'downloadGuestReceipt'])->name('guest.orders.receipt');
Route::post('/guest/orders/{token}/refund-request', [OrderController::class, 'submitGuestRefundRequest'])->name('guest.orders.refund-request');

// Authenticated Customer Routes (Requires login)
Route::middleware(['auth'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}/receipt', [OrderController::class, 'downloadReceipt'])->name('orders.receipt');
    Route::post('/orders/{order}/refund-request', [OrderController::class, 'submitRefundRequest'])->name('orders.refund-request');
});

// Blogs
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Protected Blogs Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/blog/{id}/like', [BlogController::class, 'like'])->name('blog.like');
    Route::post('/blog/{id}/comment', [BlogController::class, 'storeComment'])->name('blog.comment');
});

// AboutUs
Route::get('/about', [AboutUsController::class, 'index'])->name('about');

// FAQs
Route::get('/faqs', [FAQController::class, 'index'])->name('faqs');

// Testimonials
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials');

// ContactUs
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Legal Pages
Route::get('/terms-of-service', [CustomPagesController::class, 'terms'])->name('terms.show');
Route::get('/privacy-policy', [CustomPagesController::class, 'privacy'])->name('privacy.show');
Route::get('/shipping-delivery', [CustomPagesController::class, 'shipping'])->name('shipping.show');
Route::get('/return-refund', [CustomPagesController::class, 'refunds'])->name('refunds.show');

// Newsletter
Route::post('/newsletter/subscribe', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.subscribe');

// Route::get('/dashboard', function () {
//     return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// Admin GRN Print Route
Route::get('/admin/grn/{id}/print', [\App\Http\Controllers\Admin\GrnPrintController::class, 'show'])->name('admin.grn.print');

// Admin GRN Analyzer Report Routes
Route::prefix('admin/grn-analyzer')->name('admin.grn-analyzer.')->group(function () {
    Route::get('/{report}/view', [\App\Http\Controllers\Admin\GrnReportController::class, 'view'])->name('view');
    Route::get('/{report}/pdf', [\App\Http\Controllers\Admin\GrnReportController::class, 'downloadPdf'])->name('pdf');
    Route::get('/{report}/print', [\App\Http\Controllers\Admin\GrnReportController::class, 'print'])->name('print');
});

// Admin Stock Analyzer Report Routes
Route::prefix('admin/stock-analyzer')->name('admin.stock-analyzer.')->group(function () {
    Route::get('/report/pdf', [\App\Http\Controllers\Admin\StockAnalyzerReportController::class, 'downloadPdf'])->name('pdf');
    Route::get('/report/print', [\App\Http\Controllers\Admin\StockAnalyzerReportController::class, 'printView'])->name('print');
});

// Admin Profit & Loss Analysis Report Routes
Route::prefix('admin/profit-loss-report')->name('admin.profit-loss.')->group(function () {
    Route::get('/pdf', [\App\Http\Controllers\Admin\ProfitLossReportController::class, 'downloadPdf'])->name('pdf');
    Route::get('/print', [\App\Http\Controllers\Admin\ProfitLossReportController::class, 'printView'])->name('print');
});

// Unified Admin Reports Center Export Routes (PDF & Print)
Route::prefix('admin/reports-export')->name('admin.reports.')->group(function () {
    Route::get('/{type}/pdf', [\App\Http\Controllers\Admin\ReportCenterController::class, 'downloadPdf'])->name('pdf');
    Route::get('/{type}/print', [\App\Http\Controllers\Admin\ReportCenterController::class, 'printView'])->name('print');
});

// Admin Product Controller Excel Export Route
Route::get('/admin/product-controller/export', [\App\Http\Controllers\Admin\ProductControllerExportController::class, 'export'])
    ->name('admin.product-controller.export');

// Fallback Route (placed after all routes)
Route::fallback(function () {
    return Inertia::render('Error/Index', [
        'status' => 404,
        'statusText' => 'Page Not Found',
        'message' => 'Sorry, the page you are looking for could not be found.',
    ]);
});
