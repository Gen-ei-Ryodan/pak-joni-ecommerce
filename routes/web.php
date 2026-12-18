<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Buyer\AddressController as BuyerAddressController;
use App\Http\Controllers\Buyer\CartController as BuyerCartController;
use App\Http\Controllers\Buyer\CheckoutController as BuyerCheckoutController;
use App\Http\Controllers\Buyer\MotorController as BuyerMotorController;
use App\Http\Controllers\Buyer\OrderController as BuyerOrderController;
use App\Http\Controllers\Buyer\PageController as BuyerPageController;
use App\Http\Controllers\Buyer\PartController as BuyerPartController;
use App\Http\Controllers\Buyer\WishlistController as BuyerWishlistController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MotorInvoiceController;
use App\Http\Controllers\Payment\MidtransController;
use App\Http\Controllers\Payment\OcbcController;
use App\Http\Controllers\RegionController;
use App\Mail\SalesOrderMail;
use App\Models\Item;
use App\Models\Order;
use App\Models\Part;
use Illuminate\Support\Facades\Route;

Route::get('/', [BuyerPageController::class, 'home'])->name('buyer.home');
Route::get('/about', [BuyerPageController::class, 'about'])->name('buyer.about');
Route::get('/kategori/{categoryType}/{brand}', [BuyerPageController::class, 'categoryBrand'])->name('buyer.category-brand');
Route::get('/pilih/{categoryType}', [BuyerPageController::class, 'productChoose'])->name('buyer.product.choose');
Route::get('/pilih/{categoryType}/{brand}/kategori', [BuyerPageController::class, 'productCategories'])->name('buyer.product.categories');
Route::get('/pilih/{categoryType}/brand-pdf/{brand}', [BuyerPageController::class, 'brandPdfCatalog'])->name('buyer.product.brand-pdf');
Route::get('/pilih/{categoryType}/brand-pdf/{brand}/{catalog}', [BuyerPageController::class, 'brandPdfCatalogGallery'])->name('buyer.product.brand-pdf.gallery');
Route::get('/cari', [BuyerPageController::class, 'search'])->name('buyer.search');

Route::get('/regions/provinces', [RegionController::class, 'provinces']);
Route::get('/regions/regencies/{provinceCode}', [RegionController::class, 'regencies']);
Route::get('/regions/districts/{regencyCode}', [RegionController::class, 'districts']);
Route::get('/regions/villages/{districtCode}', [RegionController::class, 'villages']);

Route::redirect('/motors', '/pilih/motor', 301);
Route::get('/parts/{part:slug}', [BuyerPartController::class, 'show'])->name('buyer.parts.show');
Route::get('/motors/{slug}', function ($slug) {
    $item = Item::where('slug', $slug)->where('status', 'active')->where('is_active', true)->first();
    if (! $item) {
        abort(404);
    }

    return redirect()->route('buyer.motors.show', ['categoryType' => $item->type->slug, 'slug' => $item->slug]);
})->name('buyer.motors.redirect');

Route::redirect('/sparepart', '/kategori/sparepart/all', 301);
Route::redirect('/parts', '/kategori/sparepart/all', 301);

// Route Dealer disembunyikan sementara
// Route::get('/diler', [BuyerPageController::class, 'dealer'])->name('buyer.dealer');

Route::get('/daftar-harga', [BuyerPageController::class, 'priceList'])->name('buyer.price-list');
Route::get('/part-katalog', [BuyerPageController::class, 'partCatalog'])->name('buyer.part-catalog');

// Quotation form diganti WhatsApp
// Route::post('/quotation', [BuyerPageController::class, 'quotationStore'])->name('buyer.quotation.store');

// WhatsApp redirect route
Route::get('/whatsapp/{type}/{id}', function ($type, $id) {
    $phone = config('app.whatsapp_number', '6281234567890');
    if ($type === 'motor') {
        $item = Item::with('brand')->findOrFail($id);
        $msg = "Halo, saya tertarik dengan {$item->name} ({$item->brand?->name})%0A%0A".
               'Link: '.route('buyer.motors.show', $item->slug).'%0A%0A'.
               'Mohon info lebih lanjut.';
    } else {
        $part = Part::with('category')->findOrFail($id);
        $msg = "Halo, saya tertarik dengan sparepart {$part->name} ({$part->category?->name})%0A%0A".
               'Link: '.route('buyer.parts.show', $part->slug).'%0A%0A'.
               'Mohon info lebih lanjut.';
    }

    return redirect("https://wa.me/{$phone}?text={$msg}");
})->name('buyer.whatsapp');

Route::get('/berita', [BuyerPageController::class, 'news'])->name('buyer.news.index');
Route::get('/berita/{news:slug}', [BuyerPageController::class, 'newsShow'])->name('buyer.news.show');

Route::get('/acara', [BuyerPageController::class, 'events'])->name('buyer.events.index');
Route::get('/acara/{event:slug}', [BuyerPageController::class, 'eventShow'])->name('buyer.events.show');

Route::get('/karir', [BuyerPageController::class, 'careers'])->name('buyer.careers.index');
Route::get('/karir/{career:slug}', [BuyerPageController::class, 'careerShow'])->name('buyer.careers.show');

Route::get('/kegiatan-internal', [BuyerPageController::class, 'internalActivities'])->name('buyer.internal-activities.index');

Route::get('/showroom', [BuyerPageController::class, 'showroom'])->name('buyer.showroom');
Route::get('/kegiatan-internal/{activity:slug}', [BuyerPageController::class, 'internalActivityShow'])->name('buyer.internal-activities.show');

// Midtrans Payment Routes
Route::post('/payment/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('payment.midtrans.notification')
    ->middleware('throttle:midtrans-webhook');
Route::post('/v1.0/qr/qr-mpm-notify', [OcbcController::class, 'notify'])
    ->name('payment.ocbc.notify')
    ->middleware('throttle:midtrans-webhook');
Route::get('/payment/midtrans/finish', [MidtransController::class, 'finish'])->name('payment.midtrans.finish');
Route::get('/payment/midtrans/unfinish', [MidtransController::class, 'unfinish'])->name('payment.midtrans.unfinish');
Route::get('/payment/midtrans/error', [MidtransController::class, 'error'])->name('payment.midtrans.error');

Route::middleware(['auth', 'throttle:payment-actions'])->group(function () {
    Route::get('/payment/midtrans/status/{order}', [MidtransController::class, 'status'])->name('payment.midtrans.status');
    Route::get('/payment/midtrans/snap-token/{order}', [MidtransController::class, 'snapToken'])->name('payment.midtrans.snap-token');
    Route::get('/payment/ocbc/qr/{order}', [OcbcController::class, 'qr'])->name('payment.ocbc.qr');
    Route::get('/payment/ocbc/status/{order}', [OcbcController::class, 'status'])->name('payment.ocbc.status');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/orders/{order:order_no}/credit/documents/{slot}', \App\Http\Controllers\AdminCreditDocumentController::class)->name('admin.orders.credit.document');
    Route::get('/orders/{order}/faktur-motor', MotorInvoiceController::class)->name('admin.orders.motor-invoice');
    Route::get('/orders/{order}/faktur-sukucadang', \App\Http\Controllers\PartsInvoiceController::class)->name('admin.orders.parts-invoice');
    Route::get('/orders/{order}/kwitansi', \App\Http\Controllers\ReceiptController::class)->name('admin.orders.receipt');
    Route::get('/orders/{order}/spk', \App\Http\Controllers\SpkController::class)->name('admin.orders.spk');
});

Route::middleware(['guest', 'throttle:auth'])->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('auth.login');
    Route::post('/login', [LoginController::class, 'store'])->name('auth.login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('auth.register');
    Route::post('/register', [RegisterController::class, 'store'])->name('auth.register.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('auth.password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('auth.password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('auth.password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('auth.logout');
    Route::view('/register/destination', 'auth.destination')->name('registration.destination');
    Route::get('/dashboard', DashboardController::class)->name('buyer.dashboard');
    Route::get('/profile', [\App\Http\Controllers\Buyer\ProfileController::class, 'edit'])->name('buyer.profile.edit');
    Route::put('/profile', [\App\Http\Controllers\Buyer\ProfileController::class, 'update'])->name('buyer.profile.update');

    Route::get('/wishlist', [BuyerWishlistController::class, 'index'])->name('buyer.wishlist.index');
    Route::post('/wishlist/{part}', [BuyerWishlistController::class, 'toggle'])->name('buyer.wishlist.toggle');

    Route::get('/cart', [BuyerCartController::class, 'index'])->name('buyer.cart.index');
    Route::post('/cart/items', [BuyerCartController::class, 'store'])->name('buyer.cart.store');
    Route::patch('/cart/items/{cartItem}', [BuyerCartController::class, 'update'])->name('buyer.cart.update');
    Route::patch('/cart/items/{cartItem}/indent', [BuyerCartController::class, 'updateWithIndent'])->name('buyer.cart.updateWithIndent');
    Route::delete('/cart/items/{cartItem}', [BuyerCartController::class, 'destroy'])->name('buyer.cart.destroy');
    Route::delete('/cart', [BuyerCartController::class, 'clear'])->name('buyer.cart.clear');
    Route::post('/cart/checkout-selected', [BuyerCartController::class, 'checkoutSelected'])->name('buyer.cart.checkoutSelected');

    Route::get('/account/addresses', [BuyerAddressController::class, 'index'])->name('buyer.addresses.index');
    Route::get('/account/addresses/create', [BuyerAddressController::class, 'create'])->name('buyer.addresses.create');
    Route::post('/account/addresses', [BuyerAddressController::class, 'store'])->name('buyer.addresses.store');
    Route::get('/account/addresses/{address}/edit', [BuyerAddressController::class, 'edit'])->name('buyer.addresses.edit');
    Route::put('/account/addresses/{address}', [BuyerAddressController::class, 'update'])->name('buyer.addresses.update');
    Route::delete('/account/addresses/{address}', [BuyerAddressController::class, 'destroy'])->name('buyer.addresses.destroy');

    Route::get('/checkout', [BuyerCheckoutController::class, 'address'])->name('buyer.checkout.address');
    Route::get('/checkout/address', fn () => redirect('/checkout'));
    Route::post('/checkout/address', [BuyerCheckoutController::class, 'setAddress'])->name('buyer.checkout.setAddress');
    Route::get('/checkout/shipping', [BuyerCheckoutController::class, 'shipping'])->name('buyer.checkout.shipping');
    Route::get('/checkout/shipping/rates', [BuyerCheckoutController::class, 'rates'])->name('buyer.checkout.rates');
    Route::post('/checkout/shipping', [BuyerCheckoutController::class, 'setShipping'])->name('buyer.checkout.setShipping');
    Route::get('/checkout/payment', [BuyerCheckoutController::class, 'payment'])->name('buyer.checkout.payment');
    Route::post('/checkout/voucher', [BuyerCheckoutController::class, 'applyVoucher'])->name('buyer.checkout.applyVoucher');
    Route::post('/checkout/voucher/remove', [BuyerCheckoutController::class, 'removeVoucher'])->name('buyer.checkout.removeVoucher');
    Route::post('/checkout/place', [BuyerCheckoutController::class, 'placeOrder'])->name('buyer.checkout.place');
    Route::get('/checkout/finish/{order}', [BuyerCheckoutController::class, 'finish'])->name('buyer.checkout.finish');

    Route::get('/my/orders', [BuyerOrderController::class, 'index'])->name('buyer.orders.index');
    Route::get('/my/orders/{order:order_no}', [BuyerOrderController::class, 'show'])->name('buyer.orders.show');
    Route::get('/my/orders/{order:order_no}/invoice', [BuyerOrderController::class, 'invoice'])->name('buyer.orders.invoice');
    Route::get('/my/orders/{order:order_no}/faktur-motor', MotorInvoiceController::class)->name('buyer.orders.motor-invoice');
    Route::get('/my/orders/{order:order_no}/faktur-sukucadang', \App\Http\Controllers\PartsInvoiceController::class)->name('buyer.orders.parts-invoice');
    Route::get('/my/orders/{order:order_no}/kwitansi', \App\Http\Controllers\ReceiptController::class)->name('buyer.orders.receipt');
    Route::get('/my/orders/{order:order_no}/spk', \App\Http\Controllers\SpkController::class)->name('buyer.orders.spk');
    Route::post('/my/orders/{order:order_no}/credit/simulation', [\App\Http\Controllers\Buyer\CreditController::class, 'decide'])->name('buyer.credit.decide');
    Route::get('/my/orders/{order:order_no}/credit/pages/{page}', [\App\Http\Controllers\Buyer\CreditController::class, 'page'])->name('buyer.credit.page');
    Route::post('/my/orders/{order:order_no}/credit/documents/submit', [\App\Http\Controllers\Buyer\CreditController::class, 'submit'])->name('buyer.credit.submit');
    Route::post('/my/orders/{order:order_no}/credit/shortfall/qr', [\App\Http\Controllers\Buyer\CreditController::class, 'shortfallQr'])->name('buyer.credit.shortfall.qr')->middleware('throttle:payment-actions');
    Route::get('/my/orders/{order:order_no}/credit/shortfall/status', [\App\Http\Controllers\Buyer\CreditController::class, 'shortfallStatus'])->name('buyer.credit.shortfall.status')->middleware('throttle:payment-actions');
    Route::get('/my/orders/{order:order_no}/credit/shortfall/receipt', [\App\Http\Controllers\Buyer\CreditController::class, 'shortfallReceipt'])->name('buyer.credit.shortfall.receipt');
    Route::get('/my/orders/{order:order_no}/credit/documents/{slot}', [\App\Http\Controllers\Buyer\CreditController::class, 'preview'])->name('buyer.credit.preview');
    Route::post('/my/orders/{order:order_no}/credit/upload', [\App\Http\Controllers\Buyer\CreditController::class, 'upload'])->name('buyer.credit.upload');
    Route::post('/my/orders/{order:order_no}/confirm-received', [BuyerOrderController::class, 'confirmReceived'])->name('buyer.orders.confirmReceived');
    Route::post('/my/orders/{order:order_no}/pay-remaining', [BuyerOrderController::class, 'payRemaining'])->name('buyer.orders.payRemaining');

    // Preview sales order email
    Route::get('/preview/sales-order/{order}', function (Order $order) {
        $order->load(['items', 'user']);

        return new SalesOrderMail($order);
    })->name('preview.sales-order');
});

// Catch-all for item detail — MUST be at the end after all other routes
Route::get('/{categoryType}/{slug}', [BuyerMotorController::class, 'show'])->name('buyer.motors.show');
