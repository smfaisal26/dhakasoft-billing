<?php

use App\Http\Controllers\Admin\AdminController as A;
use App\Http\Controllers\Admin\CouponController as CP;
use App\Http\Controllers\Admin\DomainController as AD;
use App\Http\Controllers\Admin\ServerController as S;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Client\ClientController as C;
use App\Http\Controllers\Client\DomainController as D;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController as P;
use App\Http\Controllers\TicketController as T;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/domains', [D::class, 'search'])->name('domains.search')->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Gateway callbacks (no auth: the session cookie may not survive the cross-site redirect)
Route::get('/pay/bkash/callback', [P::class, 'bkashCallback'])->name('pay.bkash.callback');
Route::match(['get', 'post'], '/pay/sslcommerz/return', [P::class, 'sslReturn'])->name('pay.ssl.return');
Route::post('/pay/sslcommerz/ipn', [P::class, 'sslIpn'])->name('pay.ssl.ipn');

Route::middleware('auth')->prefix('client')->name('client.')->group(function () {
    Route::get('/', [C::class, 'dashboard'])->name('dashboard');
    Route::get('/order/{product}', [C::class, 'orderForm'])->name('order');
    Route::post('/order/{product}', [C::class, 'placeOrder']);
    Route::post('/domains/order', [D::class, 'order'])->name('domains.order')->middleware('throttle:10,1');
    Route::get('/domains', [D::class, 'index'])->name('domains');
    Route::get('/domains/{domain}', [D::class, 'show'])->name('domains.show');
    Route::post('/domains/{domain}/nameservers', [D::class, 'nameservers'])->name('domains.nameservers');
    Route::post('/domains/{domain}/epp', [D::class, 'epp'])->name('domains.epp')->middleware('throttle:5,1');
    Route::post('/domains/{domain}/auto-renew', [D::class, 'toggleAutoRenew'])->name('domains.autorenew');
    Route::get('/services', [C::class, 'services'])->name('services');
    Route::get('/services/{service}', [C::class, 'service'])->name('services.show');
    Route::get('/invoices', [C::class, 'invoices'])->name('invoices');
    Route::get('/invoices/{invoice}', [C::class, 'invoice'])->name('invoices.show');
    Route::post('/invoices/{invoice}/bkash', [P::class, 'bkashStart'])->name('pay.bkash');
    Route::post('/invoices/{invoice}/sslcommerz', [P::class, 'sslStart'])->name('pay.ssl');
    Route::post('/invoices/{invoice}/manual', [P::class, 'manualSubmit'])->name('pay.manual');
    Route::get('/tickets', [T::class, 'index'])->name('tickets');
    Route::get('/tickets/new', [T::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [T::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [T::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [T::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/close', [T::class, 'close'])->name('tickets.close');
    Route::get('/profile', [C::class, 'profile'])->name('profile');
    Route::post('/profile', [C::class, 'updateProfile']);
});

Route::middleware(['auth', AdminOnly::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [A::class, 'dashboard'])->name('dashboard');
    Route::get('/clients', [A::class, 'clients'])->name('clients');
    Route::get('/clients/new', [A::class, 'clientForm'])->name('clients.create');
    Route::post('/clients', [A::class, 'clientSave'])->name('clients.store');
    Route::get('/clients/{user}', [A::class, 'client'])->name('clients.show');
    Route::get('/clients/{user}/edit', [A::class, 'clientForm'])->name('clients.edit');
    Route::post('/clients/{user}', [A::class, 'clientSave'])->name('clients.update');
    Route::post('/clients/{user}/services', [A::class, 'serviceCreate'])->name('clients.services.store');
    Route::get('/products', [A::class, 'products'])->name('products');
    Route::get('/products/new', [A::class, 'productForm'])->name('products.create');
    Route::post('/products', [A::class, 'productSave'])->name('products.store');
    Route::get('/products/{product}/edit', [A::class, 'productForm'])->name('products.edit');
    Route::post('/products/{product}', [A::class, 'productSave'])->name('products.update');
    Route::get('/services', [A::class, 'services'])->name('services');
    Route::get('/services/{service}', [A::class, 'service'])->name('services.show');
    Route::post('/services/{service}', [A::class, 'serviceUpdate'])->name('services.update');
    Route::post('/services/{service}/module', [A::class, 'serviceModule'])->name('services.module');
    Route::get('/domains', [AD::class, 'index'])->name('domains');
    Route::get('/domains/{domain}', [AD::class, 'show'])->name('domains.show');
    Route::post('/domains/{domain}', [AD::class, 'update'])->name('domains.update');
    Route::post('/domains/{domain}/action', [AD::class, 'action'])->name('domains.action');
    Route::get('/tlds', [AD::class, 'tlds'])->name('tlds');
    Route::post('/tlds', [AD::class, 'tldSave'])->name('tlds.store');
    Route::post('/tlds/{tld}', [AD::class, 'tldSave'])->name('tlds.update');
    Route::post('/tlds/{tld}/delete', [AD::class, 'tldDelete'])->name('tlds.delete');
    Route::get('/coupons', [CP::class, 'index'])->name('coupons');
    Route::get('/coupons/new', [CP::class, 'form'])->name('coupons.create');
    Route::post('/coupons', [CP::class, 'save'])->name('coupons.store');
    Route::get('/coupons/{coupon}/edit', [CP::class, 'form'])->name('coupons.edit');
    Route::post('/coupons/{coupon}', [CP::class, 'save'])->name('coupons.update');
    Route::post('/coupons/{coupon}/delete', [CP::class, 'delete'])->name('coupons.delete');
    Route::get('/servers', [S::class, 'index'])->name('servers');
    Route::get('/servers/new', [S::class, 'form'])->name('servers.create');
    Route::post('/servers', [S::class, 'save'])->name('servers.store');
    Route::get('/servers/{server}/edit', [S::class, 'form'])->name('servers.edit');
    Route::post('/servers/{server}', [S::class, 'save'])->name('servers.update');
    Route::post('/servers/{server}/test', [S::class, 'test'])->name('servers.test');
    Route::get('/invoices', [A::class, 'invoices'])->name('invoices');
    Route::get('/invoices/new', [A::class, 'invoiceForm'])->name('invoices.create');
    Route::post('/invoices', [A::class, 'invoiceStore'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [A::class, 'invoice'])->name('invoices.show');
    Route::post('/invoices/{invoice}/pay', [A::class, 'invoicePay'])->name('invoices.pay');
    Route::post('/invoices/{invoice}/cancel', [A::class, 'invoiceCancel'])->name('invoices.cancel');
    Route::get('/payments', [A::class, 'payments'])->name('payments');
    Route::post('/payments/{payment}/approve', [A::class, 'paymentApprove'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [A::class, 'paymentReject'])->name('payments.reject');
    Route::get('/tickets', [T::class, 'index'])->name('tickets');
    Route::get('/tickets/{ticket}', [T::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [T::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/close', [T::class, 'close'])->name('tickets.close');
    Route::get('/settings', [A::class, 'settings'])->name('settings');
    Route::post('/settings', [A::class, 'settingsSave']);
    Route::post('/cron/run', [A::class, 'runCron'])->name('cron.run');
});
