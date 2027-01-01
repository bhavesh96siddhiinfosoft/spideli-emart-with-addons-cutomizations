<?php
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('lang/change', [App\Http\Controllers\LangController::class, 'change'])->name('changeLang');
Route::post('payments/razorpay/createorder', [App\Http\Controllers\RazorPayController::class, 'createOrderid']);
Route::post('payments/getpaytmchecksum', [App\Http\Controllers\PaymentController::class, 'getPaytmChecksum']);
Route::post('payments/validatechecksum', [App\Http\Controllers\PaymentController::class, 'validateChecksum']);
Route::post('payments/initiatepaytmpayment', [App\Http\Controllers\PaymentController::class, 'initiatePaytmPayment']);
Route::get('payments/paytmpaymentcallback', [App\Http\Controllers\PaymentController::class, 'paytmPaymentcallback']);
Route::post('payments/paypalclientid', [App\Http\Controllers\PaymentController::class, 'getPaypalClienttoken']);
Route::post('payments/paypaltransaction', [App\Http\Controllers\PaymentController::class, 'createBraintreePayment']);
Route::post('payments/stripepaymentintent', [App\Http\Controllers\PaymentController::class, 'createStripePaymentIntent']);

Auth::routes();
// F83: two-step sign-in with Google Authenticator (App\Http\Controllers\TwoFactorController)
Route::middleware(['guest'])->group(function () {
    Route::get('two-factor', [App\Http\Controllers\TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor', [App\Http\Controllers\TwoFactorController::class, 'verify'])->middleware('throttle:20,1')->name('two-factor.verify');
    Route::get('two-factor/setup', [App\Http\Controllers\TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('two-factor/setup', [App\Http\Controllers\TwoFactorController::class, 'setupConfirm'])->middleware('throttle:20,1')->name('two-factor.setup.confirm');
});
Route::middleware(['auth'])->group(function () {
    Route::get('two-factor/enable', [App\Http\Controllers\TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('two-factor/enable', [App\Http\Controllers\TwoFactorController::class, 'enableConfirm'])->middleware('throttle:20,1')->name('two-factor.enable.confirm');
    Route::post('two-factor/disable', [App\Http\Controllers\TwoFactorController::class, 'disable'])->middleware('throttle:20,1')->name('two-factor.disable');
    Route::post('two-factor/recovery-codes', [App\Http\Controllers\TwoFactorController::class, 'newCodes'])->middleware('throttle:20,1')->name('two-factor.recovery');
    Route::get('two-factor/codes', [App\Http\Controllers\TwoFactorController::class, 'codes'])->name('two-factor.codes');
});
// F83: browser notifications (App\Http\Controllers\WebPushController, App\Support\WebPush)
Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('web-push/subscribe', [App\Http\Controllers\WebPushController::class, 'subscribe'])->name('web-push.subscribe');
    Route::post('web-push/unsubscribe', [App\Http\Controllers\WebPushController::class, 'unsubscribe'])->name('web-push.unsubscribe');
    Route::post('web-push/test', [App\Http\Controllers\WebPushController::class, 'test'])->name('web-push.test');
    // F83: the header bell
    Route::get('notices', [App\Http\Controllers\NoticeController::class, 'index'])->name('notices.index');
    Route::post('notices/seen', [App\Http\Controllers\NoticeController::class, 'seen'])->name('notices.seen');
});
Route::middleware(['auth', 'permission:admins,admin.users.update'])->group(function () {
    Route::post('admin-users/two-factor-required', [App\Http\Controllers\TwoFactorController::class, 'required'])->name('admin.users.two-factor.required');
    Route::post('admin-users/{id}/two-factor-reset', [App\Http\Controllers\TwoFactorController::class, 'reset'])->where('id', '[0-9]+')->name('admin.users.two-factor.reset');
});

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/dashboard/{id?}/{type?}', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');

//customers
Route::middleware(['permission:users,users'])->group(function () {
    Route::get('/users', [App\Http\Controllers\UserController::class, 'index'])->name('users');
});
Route::middleware(['permission:users,users.create'])->group(function () {
    Route::get('/users/create', [App\Http\Controllers\UserController::class, 'create'])->name('users.create');
});
Route::middleware(['permission:users,users.edit'])->group(function () {
    Route::get('/users/edit/{id}', [App\Http\Controllers\UserController::class, 'edit'])->name('users.edit');
    /* Suspend / re-activate: Firebase sign-in follows, audited (spec 6.3). */
    Route::post('/users/{id}/active', [App\Http\Controllers\CustomerAccountController::class, 'setActive'])->name('users.active');
    Route::post('/users/{id}/email-verified', [App\Http\Controllers\EmailVerificationController::class, 'markVerified'])->name('users.email_verified');   // F39
});
/* Point 84: removes a Firebase sign-in when a driver, store, owner, provider,
 * worker, employee or fleet driver is deleted (the Cloud Function answered 403). */
Route::post('/firebase-auth/check', [App\Http\Controllers\FirebaseAuthController::class, 'check'])->name('firebase-auth.check');   // F30
Route::post('/firebase-auth/delete', [App\Http\Controllers\FirebaseAuthController::class, 'delete'])->name('firebase-auth.delete');
Route::middleware(['permission:users,users.delete'])->group(function () {
    /* Delete = soft delete: users/{uid} kept with isDeleted + isDeletedDate, sign-in removed (spec 6.3). */
    Route::post('/users/{id}/delete-check', [App\Http\Controllers\CustomerAccountController::class, 'deleteCheck'])->name('users.delete-check');
    Route::post('/users/{id}/soft-delete', [App\Http\Controllers\CustomerAccountController::class, 'softDelete'])->name('users.soft-delete');
});
Route::middleware(['permission:users,users.view'])->group(function () {
    Route::get('/users/view/{id}', [App\Http\Controllers\UserController::class, 'view'])->name('users.view');
});
Route::get('/users/profile', [App\Http\Controllers\UserController::class, 'profile'])->name('users.profile');
Route::post('/users/profile/update/{id}', [App\Http\Controllers\UserController::class, 'update'])->name('users.profile.update');

//vendors
Route::middleware(['permission:vendors,vendors'])->group(function () {
    Route::get('/vendors', [App\Http\Controllers\VendorController::class, 'index'])->name('vendors');
});
Route::middleware(['permission:approve_vendors,approve.vendors.list'])->group(function () {
    Route::get('/vendors/approved', [App\Http\Controllers\VendorController::class, 'index'])->name('vendors.approved');
});
Route::middleware(['permission:pending_vendors,pending.vendors.list'])->group(function () {
    Route::get('/vendors/pending', [App\Http\Controllers\VendorController::class, 'index'])->name('vendors.pending');
});
Route::middleware(['permission:vendors,vendors.create'])->group(function () {
    Route::get('/vendors/create', [App\Http\Controllers\VendorController::class, 'create'])->name('vendors.create'); 
});
Route::middleware(['permission:vendors,vendors.edit'])->group(function () {
    Route::get('/vendor/edit/{id}', [App\Http\Controllers\VendorController::class, 'edit'])->name('vendors.edit');
    Route::post('/vendor/{id}/email-verified', [App\Http\Controllers\EmailVerificationController::class, 'markVerified'])->name('vendors.email_verified');   // F39
});
Route::middleware(['permission:vendors-document,vendor.document.list'])->group(function () {
    Route::get('vendors/document-list/{id}', [App\Http\Controllers\VendorController::class, 'DocumentList'])->name('vendors.document');
});
Route::middleware(['permission:vendors-document,vendor.document.edit'])->group(function () {
    Route::get('/vendors/document/upload/{ownerId}/{id}', [App\Http\Controllers\VendorController::class, 'DocumentUpload'])->name('vendors.document.upload');
});


Route::middleware(['permission:stores,stores'])->group(function () {
    Route::get('/stores', [App\Http\Controllers\StoreController::class, 'index'])->name('stores');
});
Route::middleware(['permission:stores,stores.create'])->group(function () { 
    Route::get('/stores/create', [App\Http\Controllers\StoreController::class, 'create'])->name('stores.create');
});
Route::middleware(['permission:stores,stores.edit'])->group(function () {
    Route::get('/stores/edit/{id}', [App\Http\Controllers\StoreController::class, 'edit'])->name('stores.edit');
});
Route::middleware(['permission:stores,stores.view'])->group(function () {
    Route::get('/stores/view/{id}', [App\Http\Controllers\StoreController::class, 'view'])->name('stores.view');
});

//drivers
Route::middleware(['permission:drivers,drivers'])->group(function () {
    Route::get('/drivers', [App\Http\Controllers\DriverController::class, 'index'])->name('drivers');
});
Route::middleware(['permission:approve_drivers,approve.driver.list'])->group(function () {
    Route::get('/drivers/approved', [App\Http\Controllers\DriverController::class, 'index'])->name('drivers.approved');
});
Route::middleware(['permission:pending_drivers,pending.driver.list'])->group(function () {
    Route::get('/drivers/pending', [App\Http\Controllers\DriverController::class, 'index'])->name('drivers.pending');
});
Route::middleware(['permission:drivers,drivers.edit'])->group(function () {
    Route::get('/drivers/edit/{id}', [App\Http\Controllers\DriverController::class, 'edit'])->name('drivers.edit');
});
Route::middleware(['permission:drivers,drivers.create'])->group(function () {
    Route::get('/drivers/create', [App\Http\Controllers\DriverController::class, 'create'])->name('drivers.create');
});
Route::middleware(['permission:drivers,drivers.view'])->group(function () {
    Route::get('/drivers/view/{id}', [App\Http\Controllers\DriverController::class, 'view'])->name('drivers.view');
    /* Points 90 / 91: can this driver's phone receive push notifications? */
    Route::get('/drivers/push-status/{id}', [App\Http\Controllers\DriverPushController::class, 'status'])->name('drivers.push.status');
    Route::post('/drivers/push-test/{id}', [App\Http\Controllers\DriverPushController::class, 'test'])->name('drivers.push.test');
});
Route::middleware(['permission:drivers-document,driver.document.list'])->group(function () {
    Route::get('drivers/document-list/{id}', [App\Http\Controllers\DriverController::class, 'DocumentList'])->name('drivers.document');
});
Route::middleware(['permission:drivers-document,driver.document.edit'])->group(function () {
    Route::get('/drivers/document/upload/{driverId}/{id}', [App\Http\Controllers\DriverController::class, 'DocumentUpload'])->name('drivers.document.upload');
});
Route::middleware(['permission:fleet-drivers,fleet.drivers'])->group(function () {
    Route::get('/fleet-drivers', [App\Http\Controllers\DriverController::class, 'fleetDrivers'])->name('fleet.drivers');
});
Route::middleware(['permission:fleet-drivers,fleet.drivers.create'])->group(function () {
    Route::get('/fleet-drivers/create', [App\Http\Controllers\DriverController::class, 'fleetDriversCreate'])->name('fleet.drivers.create');
});
Route::middleware(['permission:fleet-drivers,fleet.drivers.edit'])->group(function () {
    Route::get('/fleet-drivers/edit/{id}', [App\Http\Controllers\DriverController::class, 'fleetDriversEdit'])->name('fleet.drivers.edit');
});
Route::middleware(['permission:fleet-drivers,fleet.drivers.view'])->group(function () {
    Route::get('/fleet-drivers/view/{id}', [App\Http\Controllers\DriverController::class, 'fleetDriversview'])->name('fleet.drivers.view');
    Route::get('/fleet-drivers/push-status/{id}', [App\Http\Controllers\DriverPushController::class, 'status'])->name('fleet.drivers.push.status');
    Route::post('/fleet-drivers/push-test/{id}', [App\Http\Controllers\DriverPushController::class, 'test'])->name('fleet.drivers.push.test');
});

Route::middleware(['permission:coupons,coupons'])->group(function () {
    Route::get('/coupon/{id}', [App\Http\Controllers\CouponController::class, 'index'])->name('vendors.coupons');
});
Route::middleware(['permission:items,items'])->group(function () {
    Route::get('/items/{id}', [App\Http\Controllers\ProductController::class, 'index'])->name('vendors.items');
});
Route::middleware(['permission:items,items.create'])->group(function () {
    Route::get('/item/create/{id}', [App\Http\Controllers\ProductController::class, 'create']);
});
Route::middleware(['permission:deliveryman,deliveryman.create'])->group(function () {
    Route::get('/deliveryman/create/{id}', [App\Http\Controllers\DeliverymanController::class, 'create']);
});
Route::middleware(['permission:coupons,coupons.create'])->group(function () {
    Route::get('/coupons/create/{id}', [App\Http\Controllers\CouponController::class, 'create']);
});

Route::middleware(['permission:advertisements,advertisements.create'])->group(function () {
    Route::get('/advertisements/create/{id}', [App\Http\Controllers\AdvertisementsController::class, 'create']);
});

Route::middleware(['permission:orders,orders'])->group(function () {
    Route::get('/orders/{id}', [App\Http\Controllers\OrderController::class, 'index'])->name('vendors.orders');
});
Route::get('/reviews/{id}', [App\Http\Controllers\OrderReviewController::class, 'index'])->name('vendors.reviews');
Route::get('/vendorFilters', [App\Http\Controllers\VendorFiltersController::class, 'index'])->name('vendorFilters');
Route::get('/vendorFilters/create', [App\Http\Controllers\VendorFiltersController::class, 'create'])->name('vendorFilters.create');
Route::get('/vendorFilters/edit/{id}', [App\Http\Controllers\VendorFiltersController::class, 'edit'])->name('vendorFilters.edit');

Route::middleware(['permission:categories,categories'])->group(function () {
    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index'])->name('categories');
});
Route::middleware(['permission:categories,categories.edit'])->group(function () {
    Route::get('/categories/edit/{id}', [App\Http\Controllers\CategoryController::class, 'edit'])->name('categories.edit');
});
Route::middleware(['permission:categories,categories.create'])->group(function () {
    Route::get('/categories/create', [App\Http\Controllers\CategoryController::class, 'create'])->name('categories.create');
});

Route::middleware(['permission:section-service,section-service.list'])->group(function () {
    Route::get('/section', [App\Http\Controllers\SectionController::class, 'index'])->name('section');
});
Route::middleware(['permission:section-service,section.service.edit'])->group(function () {
    Route::get('/section/edit/{id}', [App\Http\Controllers\SectionController::class, 'edit'])->name('section.edit');
    // F62: the 13 services' names in English and French
    Route::get('/section/service-names', [App\Http\Controllers\ServiceNamesController::class, 'index'])->name('section.service-names');
    Route::post('/section/service-names', [App\Http\Controllers\ServiceNamesController::class, 'save'])->name('section.service-names.save');
});
Route::middleware(['permission:section-service,section.service.save'])->group(function () {
    Route::get('/section/create', [App\Http\Controllers\SectionController::class, 'create'])->name('section.create');
});

Route::middleware(['permission:items,items'])->group(function () {
    Route::get('/items', [App\Http\Controllers\ProductController::class, 'index'])->name('items');
});
Route::middleware(['permission:items,items.edit'])->group(function () {
    Route::get('/items/edit/{id}', [App\Http\Controllers\ProductController::class, 'edit'])->name('items.edit');
});
Route::middleware(['permission:items,items.create'])->group(function () {
    Route::get('/item/create', [App\Http\Controllers\ProductController::class, 'create'])->name('items.create');
});
Route::get('/item/view/{id}', [App\Http\Controllers\ProductController::class, 'view'])->name('items.view');

Route::middleware(['permission:parcel-categories,parcel.categories'])->group(function () {
    Route::get('/parcelCategory', [App\Http\Controllers\ParcelController::class, 'index'])->name('parcelCategory');
});
Route::middleware(['permission:parcel-categories,parcel.categories.create'])->group(function () {
    Route::get('/parcelCategory/create', [App\Http\Controllers\ParcelController::class, 'create'])->name('parcelCategory.create');
});
Route::middleware(['permission:parcel-categories,parcel.categories.edit'])->group(function () {
    Route::get('/parcelCategory/edit/{id}', [App\Http\Controllers\ParcelController::class, 'edit'])->name('parcelCategory.edit');
});

Route::middleware(['permission:parcel-weight,parcel.weight'])->group(function () {
    Route::get('/parcel_weight', [App\Http\Controllers\ParcelController::class, 'parcelWeight'])->name('parcel_weight');
});

Route::middleware(['permission:parcel-coupons,parcel.coupons'])->group(function () {
    Route::get('/parcel_coupons', [App\Http\Controllers\ParcelController::class, 'parcelCoupons'])->name('parcel_coupons');
});
Route::middleware(['permission:parcel-coupons,parcel.coupons.edit'])->group(function () {
    Route::get('/parcel_coupons/edit/{id}', [App\Http\Controllers\ParcelController::class, 'parcelCouponsEdit'])->name('parcel_coupons.edit');
});
Route::middleware(['permission:parcel-coupons,parcel.coupons.create'])->group(function () {
    Route::get('/parcel_coupons/create', [App\Http\Controllers\ParcelController::class, 'parcelCouponsCreate'])->name('parcel_coupons.create');
});

Route::middleware(['permission:parcel-orders,parcel.orders'])->group(function () {
    Route::get('/parcel_orders', [App\Http\Controllers\ParcelController::class, 'parcelOrders'])->name('parcel_orders');
});
Route::get('/parcel_orders/{id}', [App\Http\Controllers\ParcelController::class, 'parcelOrders'])->name('parcel_orders.driver');
Route::middleware(['permission:parcel-orders,parcel.orders.edit'])->group(function () {
    Route::get('/parcel_orders/edit/{id}', [App\Http\Controllers\ParcelController::class, 'parcelOrderEdit'])->name('parcel_orders.edit');
});

Route::get('/rides/{id}', [App\Http\Controllers\RideController::class, 'index'])->name('drivers.ride');
Route::get('/rides/{driverId}', [App\Http\Controllers\RideController::class, 'index'])->name('drivers.rides');
Route::get('/ride/{sosId}', [App\Http\Controllers\RideController::class, 'index2'])->name('ride');

Route::middleware(['permission:rides,rides'])->group(function () {
    Route::get('/rides', [App\Http\Controllers\RideController::class, 'index'])->name('rides');
});
Route::get('/rides/view/{id}', [App\Http\Controllers\RideController::class, 'view'])->name('rides.view');
Route::middleware(['permission:rides,rides.edit'])->group(function () {
    Route::get('/rides/edit/{id}', [App\Http\Controllers\RideController::class, 'edit'])->name('rides.edit');
});

Route::middleware(['permission:orders,orders'])->group(function () {
    Route::get('/orders/', [App\Http\Controllers\OrderController::class, 'index'])->name('orders');
});
Route::middleware(['permission:orders,orders.edit'])->group(function () {
    Route::get('/orders/edit/{id}', [App\Http\Controllers\OrderController::class, 'edit'])->name('orders.edit');
});
Route::get('/orders/review/{oid}', [App\Http\Controllers\OrderController::class, 'review'])->name('orders.review');
Route::get('/orderReview', [App\Http\Controllers\OrderReviewController::class, 'index'])->name('orderReview');
Route::get('/orderReview/edit/{id}', [App\Http\Controllers\OrderReviewController::class, 'edit'])->name('orderReview.edit');

Route::middleware(['permission:coupons,coupons'])->group(function () {
    Route::get('/coupons', [App\Http\Controllers\CouponController::class, 'index'])->name('coupons');
});
Route::middleware(['permission:coupons,coupons.edit'])->group(function () {
    Route::get('/coupons/edit/{id}', [App\Http\Controllers\CouponController::class, 'edit'])->name('coupons.edit');
});
Route::middleware(['permission:coupons,coupons.create'])->group(function () {
    Route::get('/coupons/create', [App\Http\Controllers\CouponController::class, 'create'])->name('coupons.create');
});

Route::middleware(['permission:stores-payment,stores.payment'])->group(function () {
    Route::get('/payments', [App\Http\Controllers\AdminPaymentsController::class, 'index'])->name('payments');
});


Route::middleware(['permission:stores-payout,stores.payout'])->group(function () {
    Route::get('vendorsPayouts', [App\Http\Controllers\VendorsPayoutController::class, 'index'])->name('vendorsPayouts');
});
Route::middleware(['permission:stores-payout,stores.payout.create'])->group(function () {
    Route::get('vendorsPayouts/create', [App\Http\Controllers\VendorsPayoutController::class, 'create'])->name('vendorsPayouts.create');
});
Route::middleware(['permission:stores-payout,stores.payout'])->group(function () {
    Route::get('/vendorsPayouts/{id}', [App\Http\Controllers\VendorsPayoutController::class, 'index'])->name('vendors.payout');
});
Route::middleware(['permission:stores-payout,stores.payout.create'])->group(function () {
    Route::get('/vendorsPayouts/create/{id}', [App\Http\Controllers\VendorsPayoutController::class, 'create']);
});

Route::middleware(['permission:drivers-payment,drivers.payment'])->group(function () {
    Route::get('driverpayments', [App\Http\Controllers\AdminPaymentsController::class, 'driverIndex'])->name('driver.driverpayments');
});
Route::middleware(['permission:drivers-payout,drivers.payout.create'])->group(function () {
    Route::get('driversPayouts/create', [App\Http\Controllers\DriversPayoutController::class, 'create'])->name('driversPayouts.create');
});
Route::middleware(['permission:drivers-payout,drivers.payout.create'])->group(function () {
    Route::get('driversPayouts/create/{id}', [App\Http\Controllers\DriversPayoutController::class, 'create']);
});
Route::middleware(['permission:drivers-payout,drivers.payout'])->group(function () {
    Route::get('driversPayouts', [App\Http\Controllers\DriversPayoutController::class, 'index'])->name('driversPayouts');
}); 
Route::middleware(['permission:drivers-payout,drivers.payout'])->group(function () {
    Route::get('driversPayouts/{id}', [App\Http\Controllers\DriversPayoutController::class, 'index'])->name('driver.payouts');
});

Route::middleware(['permission:owners-payout,owners.payout'])->group(function () {
    Route::get('ownersPayouts/{id}', [App\Http\Controllers\OwnersPayoutController::class, 'index'])->name('owners.payouts');
});
Route::middleware(['permission:owners-payout,owners.payout.create'])->group(function () {
    Route::get('ownersPayouts/create', [App\Http\Controllers\OwnersPayoutController::class, 'create'])->name('ownersPayouts.create');
});
Route::middleware(['permission:owners-payout,owners.payout.create'])->group(function () {
    Route::get('ownersPayouts/create/{id}', [App\Http\Controllers\OwnersPayoutController::class, 'create']);
});
Route::middleware(['permission:wallet-transaction,wallet-transaction'])->group(function () {
    Route::get('walletstransaction', [App\Http\Controllers\TransactionController::class, 'index'])->name('walletstransaction');
});
Route::middleware(['permission:wallet-transaction,wallet-transaction'])->group(function () {
    Route::get('/walletstransaction/{id}', [App\Http\Controllers\TransactionController::class, 'index'])->name('users.walletstransaction');
});
Route::post('order-status-notification', [App\Http\Controllers\OrderController::class, 'sendNotification'])->name('order-status-notification');

Route::middleware(['permission:god-eye,map'])->group(function () {
    Route::get('/map/multivendor', [App\Http\Controllers\MapController::class, 'multivendor'])->name('map.multivendor');
});
Route::middleware(['permission:parcel-service-god-eye,parcel-service-map'])->group(function () {
    Route::get('/map/parcel', [App\Http\Controllers\MapController::class, 'parcel'])->name('map.parcel');
});
Route::middleware(['permission:rental-plural-god-eye,rental-plural-map'])->group(function () {
    Route::get('/map/rental', [App\Http\Controllers\MapController::class, 'rental'])->name('map.rental');
});
Route::middleware(['permission:cab-service-god-eye,cab-service-map'])->group(function () {
    Route::get('/map/cab', [App\Http\Controllers\MapController::class, 'cab'])->name('map.cab');
});

Route::prefix('settings')->group(function () {
    Route::middleware(['permission:currency,currencies'])->group(function () {
        Route::get('/currencies', [App\Http\Controllers\CurrencyController::class, 'index'])->name('currencies');
    });
    Route::middleware(['permission:currency,currencies.edit'])->group(function () {
        Route::get('/currencies/edit/{id}', [App\Http\Controllers\CurrencyController::class, 'edit'])->name('currencies.edit');
    });
    Route::middleware(['permission:currency,currencies.create'])->group(function () {
        Route::get('/currencies/create', [App\Http\Controllers\CurrencyController::class, 'create'])->name('currencies.create');
    });
    Route::middleware(['permission:global-setting,settings.app.globals'])->group(function () {
        Route::get('app/globals', [App\Http\Controllers\SettingsController::class, 'globals'])->name('settings.app.globals');
        // F65: Spideli's signature on every receipt (same permission as Global Settings)
        Route::get('app/receiptSignature', [App\Http\Controllers\ReceiptSignatureController::class, 'edit'])->name('settings.app.receiptSignature');
        Route::post('app/receiptSignature', [App\Http\Controllers\ReceiptSignatureController::class, 'save'])->name('settings.app.receiptSignature.save');
        // F93: who gets the wholesale prices (same permission as Global Settings)
        Route::get('app/wholesale', [App\Http\Controllers\WholesaleSettingsController::class, 'edit'])->name('settings.app.wholesale');
        Route::post('app/wholesale', [App\Http\Controllers\WholesaleSettingsController::class, 'save'])->name('settings.app.wholesale.save');
    });
    Route::middleware(['permission:app-banners-setting,settings.app.banners'])->group(function () {
        Route::get('app/banners', [App\Http\Controllers\SettingsController::class, 'banners'])->name('settings.app.banners');
    });
    Route::middleware(['permission:radius,settings.app.radiusConfiguration'])->group(function () {
        Route::get('app/radiusConfiguration', [App\Http\Controllers\SettingsController::class, 'radiosConfiguration'])->name('settings.app.radiusConfiguration');
    });
    Route::middleware(['permission:scheduleOrderNotification,settings.app.scheduleOrderNotification'])->group(function () {
        Route::get('app/scheduleOrderNotification', [App\Http\Controllers\SettingsController::class, 'scheduleOrderNotification'])->name('settings.app.scheduleOrderNotification');
    });
    Route::get('mobile/globals', [App\Http\Controllers\SettingsController::class, 'mobileGlobals'])->name('settings.mobile.globals');
    Route::middleware(['permission:payment-method,payment-method'])->group(function () {
        Route::get('payment/stripe', [App\Http\Controllers\SettingsController::class, 'stripe'])->name('payment.stripe');
        Route::get('payment/razorpay', [App\Http\Controllers\SettingsController::class, 'razorpay'])->name('payment.razorpay');
        Route::get('payment/cod', [App\Http\Controllers\SettingsController::class, 'cod'])->name('payment.cod');
        Route::get('payment/paypal', [App\Http\Controllers\SettingsController::class, 'paypal'])->name('payment.paypal');
        Route::get('payment/wallet', [App\Http\Controllers\SettingsController::class, 'wallet'])->name('payment.wallet');
        Route::get('payment/payfast', [App\Http\Controllers\SettingsController::class, 'payfast'])->name('payment.payfast');
        Route::get('payment/paystack', [App\Http\Controllers\SettingsController::class, 'paystack'])->name('payment.paystack');
        Route::get('payment/flutterwave', [App\Http\Controllers\SettingsController::class, 'flutterwave'])->name('payment.flutterwave');
        Route::get('payment/mercadopago', [App\Http\Controllers\SettingsController::class, 'mercadopago'])->name('payment.mercadopago');
        Route::get('payment/xendit', [App\Http\Controllers\SettingsController::class, 'xendit'])->name('payment.xendit');
        Route::get('payment/midtrans', [App\Http\Controllers\SettingsController::class, 'midTrans'])->name('payment.midTrans');
        Route::get('payment/orangepay', [App\Http\Controllers\SettingsController::class, 'orangePay'])->name('payment.orangePay');
        // #92: the client's gateways
        Route::get('payment/mycoolpay', [App\Http\Controllers\SettingsController::class, 'mycoolpay'])->name('payment.mycoolpay');
        Route::get('payment/mypvit', [App\Http\Controllers\SettingsController::class, 'mypvit'])->name('payment.mypvit');
        Route::get('payment/sebpay-{country}', [App\Http\Controllers\SettingsController::class, 'sebpay'])->where('country', 'cm|gn')->name('payment.sebpay');
        Route::get('payment/pispi', [App\Http\Controllers\SettingsController::class, 'pispi'])->name('payment.pispi');
        // F78: Wave and Kratos Pay
        Route::get('payment/wave', [App\Http\Controllers\SettingsController::class, 'wave'])->name('payment.wave');
        Route::get('payment/kratos', [App\Http\Controllers\SettingsController::class, 'kratos'])->name('payment.kratos');
    });
    Route::middleware(['permission:delivery-charge,settings.app.deliveryCharge'])->group(function () {
        Route::get('app/deliveryCharge', [App\Http\Controllers\SettingsController::class, 'deliveryCharge'])->name('settings.app.deliveryCharge');
        Route::get('app/multiStoreCart', [App\Http\Controllers\SettingsController::class, 'multiStoreCart'])->name('settings.app.multiStoreCart');   // #115, same permission as Delivery Charge
    });
    Route::middleware(['permission:sms-gateway,settings.app.smsGateway'])->group(function () {
        Route::get('app/smsGateway', [App\Http\Controllers\SettingsController::class, 'smsGateway'])->name('settings.app.smsGateway');
        Route::post('app/smsGateway/test', [App\Http\Controllers\SmsController::class, 'sendTest'])->name('settings.app.smsGateway.test');
        Route::get('app/smsGateway/balance', [App\Http\Controllers\SmsController::class, 'balance'])->name('settings.app.smsGateway.balance');
        // Travel T18 (client 22 Dec): WhatsApp tickets through Meta's WhatsApp Cloud API; blank and off until the client sends the keys
        Route::get('app/whatsapp', [App\Http\Controllers\SettingsController::class, 'whatsapp'])->name('settings.app.whatsapp');
    });
    Route::middleware(['permission:order-history,settings.app.orderHistory'])->group(function () {
        Route::get('app/orderHistory', [App\Http\Controllers\SettingsController::class, 'orderHistory'])->name('settings.app.orderHistory');
    });
    Route::middleware(['permission:region-defaults,settings.app.regionDefaults'])->group(function () {
        Route::get('app/regionDefaults', [App\Http\Controllers\SettingsController::class, 'regionDefaults'])->name('settings.app.regionDefaults');
    });
    Route::middleware(['permission:admin-commission,settings.app.adminCommission'])->group(function () {
        Route::get('app/adminCommission', [App\Http\Controllers\SettingsController::class, 'adminCommission'])->name('settings.app.adminCommission');
    });
    Route::middleware(['permission:openai-settings,settings.app.openai-settings'])->group(function () {
        Route::get('app/openai-settings', [App\Http\Controllers\SettingsController::class, 'openaiSettings'])->name('settings.app.openai-settings');
    });
    Route::middleware(['permission:document-verification,settings.app.documentVerification'])->group(function () {
        Route::get('app/documentVerification', [App\Http\Controllers\SettingsController::class, 'documentVerification'])->name('settings.app.documentVerification');
    });
    Route::middleware(['permission:settings-maintenance,settings.app.maintenance'])->group(function () {
        Route::get('app/maintenance', [App\Http\Controllers\SettingsController::class, 'maintenanceSettings'])->name('settings.app.maintenance');
    });
    Route::middleware(['permission:language,language'])->group(function () {
        Route::get('app/languages', [App\Http\Controllers\SettingsController::class, 'languages'])->name('settings.app.languages');
    });
    Route::middleware(['permission:language,language.create'])->group(function () {
        Route::get('app/languages/create', [App\Http\Controllers\SettingsController::class, 'languagescreate'])->name('settings.app.languages.create');
    });
    Route::middleware(['permission:language,language.edit'])->group(function () {
        Route::get('app/languages/edit/{id}', [App\Http\Controllers\SettingsController::class, 'languagesedit'])->name('settings.app.languages.edit');
    });
    Route::middleware(['permission:cab-promo,cab.promo'])->group(function () {
        Route::get('promos', [App\Http\Controllers\SettingsController::class, 'promos'])->name('settings.promos');
    });
    Route::middleware(['permission:cab-promo,cab.promo.create'])->group(function () {
        Route::get('promos/create', [App\Http\Controllers\SettingsController::class, 'promosCreate'])->name('settings.promos.create');
    });
    Route::middleware(['permission:cab-promo,cab.promo.edit'])->group(function () {
        Route::get('promos/edit/{id}', [App\Http\Controllers\SettingsController::class, 'promosEdit'])->name('settings.promos.edit');
    });
    Route::middleware(['permission:special-offer,setting.specialOffer'])->group(function () {
        Route::get('app/specialOffer', [App\Http\Controllers\SettingsController::class, 'specialOffer'])->name('settings.app.specialoffer');
    });
    Route::middleware(['permission:business-model,business-model'])->group(function () {
        Route::get('app/businessModel', [App\Http\Controllers\SettingsController::class, 'businessModel'])->name('businessModel');
    });
});

Route::middleware(['permission:make,make'])->group(function () {
    Route::get('carMake', [App\Http\Controllers\VehicleController::class, 'carMake'])->name('carMake');
});
Route::middleware(['permission:make,make.create'])->group(function () {
    Route::get('carMake/create', [App\Http\Controllers\VehicleController::class, 'carMakeCreate'])->name('carMake.create');
});
Route::middleware(['permission:make,make.edit'])->group(function () {
    Route::get('carMake/edit/{id}', [App\Http\Controllers\VehicleController::class, 'carMakeEdit'])->name('carMake.edit');
});

Route::middleware(['permission:model,model'])->group(function () {
    Route::get('carModel', [App\Http\Controllers\VehicleController::class, 'carModel'])->name('carModel');
});
Route::middleware(['permission:model,model.create'])->group(function () {
    Route::get('carModel/create', [App\Http\Controllers\VehicleController::class, 'carModelCreate'])->name('carModel.create');
});
Route::middleware(['permission:model,model.edit'])->group(function () {
    Route::get('carModel/edit/{id}', [App\Http\Controllers\VehicleController::class, 'carModelEdit'])->name('carModel.edit');
});

Route::middleware(['permission:cab-vehicle-type,cab-vehicle-type'])->group(function () {
    Route::get('vehicleType', [App\Http\Controllers\VehicleController::class, 'vehicleType'])->name('vehicleType');
});
Route::middleware(['permission:cab-vehicle-type,cab-vehicle-type.create'])->group(function () {
    Route::get('vehicleType/create', [App\Http\Controllers\VehicleController::class, 'vehicleTypeCreate'])->name('vehicleType.create');
});
Route::middleware(['permission:cab-vehicle-type,cab-vehicle-type.edit'])->group(function () {
    Route::get('vehicleType/edit/{id}', [App\Http\Controllers\VehicleController::class, 'vehicleTypeEdit'])->name('vehicleType.edit');
});

Route::middleware(['permission:terms,termsAndConditions'])->group(function () {
    Route::get('/termsAndConditions', [App\Http\Controllers\TermsAndConditionsController::class, 'index'])->name('termsAndConditions');
    // F53: the store links of the apps ("Rate the app", "Share app"), with the same permission as the Terms
    Route::get('settings/app/appLinks', [App\Http\Controllers\SettingsController::class, 'appLinks'])->name('settings.app.appLinks');
});
Route::middleware(['permission:privacy,privacyPolicy'])->group(function () {
    Route::get('/privacyPolicy', [App\Http\Controllers\TermsAndConditionsController::class, 'privacyindex'])->name('privacyPolicy');
});

Route::middleware(['permission:banners,banners'])->group(function () {
    Route::get('/banners', [App\Http\Controllers\BannerController::class, 'index'])->name('banners');
});
Route::middleware(['permission:banners,banners.create'])->group(function () {
    Route::get('/banners/create', [App\Http\Controllers\BannerController::class, 'create'])->name('banners.create');
});
Route::middleware(['permission:banners,banners.edit'])->group(function () {
    Route::get('/banners/edit/{id}', [App\Http\Controllers\BannerController::class, 'edit'])->name('banners.edit');
});

Route::middleware(['permission:brands,brands'])->group(function () {
    Route::get('/brands', [App\Http\Controllers\BrandController::class, 'brand'])->name('brands');
});
Route::middleware(['permission:brands,brands.create'])->group(function () {
    Route::get('/brands/create', [App\Http\Controllers\BrandController::class, 'brandCreate'])->name('brands.create');
});
Route::middleware(['permission:brands,brands.edit'])->group(function () {
    Route::get('/brands/edit/{id}', [App\Http\Controllers\BrandController::class, 'brandEdit'])->name('brands.edit');
});

Route::middleware(['permission:destinations,destinations'])->group(function () {
    Route::get('/destinations', [App\Http\Controllers\PopularDestinationController::class, 'index'])->name('destinations');
});
Route::middleware(['permission:destinations,destinations.create'])->group(function () {
    Route::get('/destinations/create', [App\Http\Controllers\PopularDestinationController::class, 'create'])->name('destinations.create');
});
Route::middleware(['permission:destinations,destinations.edit'])->group(function () {
    Route::get('/destinations/edit/{id}', [App\Http\Controllers\PopularDestinationController::class, 'edit'])->name('destinations.edit');
});

Route::middleware(['permission:home-page,homepageTemplate'])->group(function () {
    Route::get('/homepageTemplate', [App\Http\Controllers\SettingsController::class, 'homepageTemplate'])->name('homepageTemplate');
});

Route::middleware(['permission:rental-vehicle-type,rental-vehicle-type'])->group(function () {
    Route::get('rentalvehicleType', [App\Http\Controllers\SettingsController::class, 'rentalvehicleType'])->name('rentalvehicleType');
});
Route::middleware(['permission:rental-vehicle-type,rental-vehicle-type.edit'])->group(function () {
    Route::get('rentalvehicleType/edit/{id}', [App\Http\Controllers\SettingsController::class, 'rentalvehicleTypeEdit'])->name('rentalvehicleType.edit');
});
Route::middleware(['permission:rental-vehicle-type,rental-vehicle-type.create'])->group(function () {
    Route::get('rentalvehicleType/create', [App\Http\Controllers\SettingsController::class, 'rentalvehicleTypeCreate'])->name('rentalvehicleType.create');
});

Route::middleware(['permission:complaints,complaints'])->group(function () {
    Route::get('complaints', [App\Http\Controllers\SettingsController::class, 'complaints'])->name('complaints');
});
Route::middleware(['permission:complaints,complaints.edit'])->group(function () {
    Route::get('complaints/edit/{id}', [App\Http\Controllers\SettingsController::class, 'complaintsEdit'])->name('complaints.edit');
});

Route::middleware(['permission:sos-rides,sos.rides'])->group(function () {
    Route::get('sos', [App\Http\Controllers\SettingsController::class, 'sos'])->name('sos');
});
Route::middleware(['permission:sos-rides,sos.rides.edit'])->group(function () {
    Route::get('sos/edit/{id}', [App\Http\Controllers\SettingsController::class, 'sosEdit'])->name('sos.edit');
});

Route::middleware(['permission:general-notifications,notification.send'])->group(function () {
    Route::get('/notification/send', [App\Http\Controllers\NotificationController::class, 'send'])->name('notification/send');
});
Route::middleware(['permission:general-notifications,notification'])->group(function () {
    Route::get('/notification', [App\Http\Controllers\NotificationController::class, 'index'])->name('notification');
});

Route::post('broadcastnotification', [App\Http\Controllers\NotificationController::class, 'broadcastnotification'])->name('broadcastnotification');
Route::get('/booktable/{id}', [App\Http\Controllers\BookTableController::class, 'index'])->name('vendors.booktable');
Route::get('/booktable/edit/{id}', [App\Http\Controllers\BookTableController::class, 'edit'])->name('booktable.edit');
Route::post('/sendnotification', [App\Http\Controllers\BookTableController::class, 'sendnotification'])->name('sendnotification');

Route::middleware(['permission:payout-request-driver,payout-request.driver'])->group(function () {
    Route::get('/payoutRequests/drivers', [App\Http\Controllers\PayoutRequestController::class, 'index'])->name('payoutRequests.drivers');
    Route::get('/payoutRequests/drivers/{id}', [App\Http\Controllers\PayoutRequestController::class, 'index'])->name('payoutRequests.drivers.view');
});
Route::middleware(['permission:payout-request-vendor,payout-request.vendor'])->group(function () {
    Route::get('/payoutRequests/vendor', [App\Http\Controllers\PayoutRequestController::class, 'vendor'])->name('payoutRequests.vendor');
    Route::get('/payoutRequests/vendor/{id}', [App\Http\Controllers\PayoutRequestController::class, 'vendor'])->name('payoutRequests.vendor.view');
});

Route::middleware(['permission:payout-request-vendor,payout-request.vendor'])->group(function () {
    Route::get('/disbursements/vendor', [App\Http\Controllers\PayoutRequestController::class, 'vendorDisbursements'])->name('payoutRequests.vendor.disbursement');   
});
Route::middleware(['permission:payout-request-driver,payout-request.driver'])->group(function () {
    Route::get('/disbursements/drivers', [App\Http\Controllers\PayoutRequestController::class, 'driverDisbursements'])->name('payoutRequests.driver.disbursement');   
});
Route::middleware(['permission:payout-request-owner,payout-request.owner'])->group(function () {
    Route::get('/disbursements/owners', [App\Http\Controllers\PayoutRequestController::class, 'ownerDisbursements'])->name('payoutRequests.owner.disbursement');   
});
Route::middleware(['permission:payout-request-provider,payout-request.provider'])->group(function () {
    Route::get('/disbursements/providers', [App\Http\Controllers\PayoutRequestController::class, 'providerDisbursements'])->name('payoutRequests.providers.disbursement');
});

Route::get('order_transactions', [App\Http\Controllers\PaymentController::class, 'index'])->name('order_transactions');
Route::get('/order_transactions/{id}', [App\Http\Controllers\PaymentController::class, 'index'])->name('order_transactions.index');
Route::get('/orders/print/{id}', [App\Http\Controllers\OrderController::class, 'orderprint'])->name('vendors.orderprint');

Route::middleware(['permission:item-attributes,item.attributes'])->group(function () {
    Route::get('/attributes', [App\Http\Controllers\AttributeController::class, 'index'])->name('attributes');
});
Route::middleware(['permission:item-attributes,item.attributes.edit'])->group(function () {
    Route::get('/attributes/edit/{id}', [App\Http\Controllers\AttributeController::class, 'edit'])->name('attributes.edit');
});
Route::middleware(['permission:item-attributes,item.attributes.create'])->group(function () {
    Route::get('/attributes/create', [App\Http\Controllers\AttributeController::class, 'create'])->name('attributes.create');
});

Route::middleware(['permission:review-attributes,review.attributes'])->group(function () {
    Route::get('/reviewattributes', [App\Http\Controllers\ReviewAttributeController::class, 'index'])->name('reviewattributes');
});
Route::middleware(['permission:review-attributes,review.attributes.edit'])->group(function () {
    Route::get('/reviewattributes/edit/{id}', [App\Http\Controllers\ReviewAttributeController::class, 'edit'])->name('reviewattributes.edit');
});
Route::middleware(['permission:review-attributes,review.attributes.create'])->group(function () {
    Route::get('/reviewattributes/create', [App\Http\Controllers\ReviewAttributeController::class, 'create'])->name('reviewattributes.create');
});

Route::middleware(['permission:rental-discount,rental-discount'])->group(function () {
    Route::get('/rentaldiscount', [App\Http\Controllers\SettingsController::class, 'rentalDiscount'])->name('rentaldiscount');
});
Route::middleware(['permission:rental-discount,rental-discount.edit'])->group(function () {
    Route::get('/rentaldiscount/edit/{id}', [App\Http\Controllers\SettingsController::class, 'rentalDiscountEdit'])->name('rentaldiscount.edit');
});
Route::middleware(['permission:rental-discount,rental-discount.create'])->group(function () {
    Route::get('/rentaldiscount/create', [App\Http\Controllers\SettingsController::class, 'rentalDiscountCreate'])->name('rentaldiscount.create');
});

Route::middleware(['permission:rental-package,rental-package'])->group(function () {
    Route::get('rental-package', [App\Http\Controllers\RentalController::class, 'rentalPackage'])->name('rental-package');
});    
Route::middleware(['permission:rental-package,rental-package.create'])->group(function () {
    Route::get('rental-package/create', [App\Http\Controllers\RentalController::class, 'rentalPackageCreate'])->name('rental-package.create');
});    
Route::middleware(['permission:rental-package,rental-package.edit'])->group(function () {
    Route::get('rental-package/edit/{id}', [App\Http\Controllers\RentalController::class, 'rentalPackageEdit'])->name('rental-package.edit');
});    

Route::middleware(['permission:rental-orders,rental-orders'])->group(function () {
    Route::get('/rental_orders', [App\Http\Controllers\RentalController::class, 'rentalOrders'])->name('rental_orders');
});
Route::get('/rental_orders/{id}', [App\Http\Controllers\RentalController::class, 'rentalOrders'])->name('rental_orders.driver');
Route::middleware(['permission:rental-orders,rental-orders.edit'])->group(function () {
    Route::get('/rental_orders/edit/{id}', [App\Http\Controllers\RentalController::class, 'rentalOrderEdit'])->name('rental_orders.edit');
});

Route::middleware(['permission:rental-vehicle,rental-vehicle'])->group(function () {
    Route::get('rentalvehicle', [App\Http\Controllers\SettingsController::class, 'rentalvehicle'])->name('rentalvehicle');
});
Route::middleware(['permission:rental-vehicle,rental-vehicle.view'])->group(function () {
    Route::get('/rentalvehicle/view/{id}', [App\Http\Controllers\SettingsController::class, 'rentalVehicleView'])->name('drivers.vehicle');
});
Route::middleware(['permission:footer,footerTemplate'])->group(function () {
    Route::get('footerTemplate', [App\Http\Controllers\SettingsController::class, 'footerTemplate'])->name('footerTemplate');
});
Route::post('complaint_notification', [App\Http\Controllers\RideController::class, 'complaintNotification'])->name('complaint_notification');
Route::middleware(['permission:cms,cms'])->group(function () {
    Route::get('cms', [App\Http\Controllers\CmsController::class, 'index'])->name('cms');
});

Route::middleware(['permission:cms,cms.edit'])->group(function () {
    Route::get('/cms/edit/{id}', [App\Http\Controllers\CmsController::class, 'edit'])->name('cms.edit');
});
Route::middleware(['permission:cms,cms.create'])->group(function () {
    Route::get('/cms/create', [App\Http\Controllers\CmsController::class, 'create'])->name('cms.create');
});
Route::post('/firebase/config', [App\Http\Controllers\FirebaseController::class, 'config'])->name('firebase.config');
Route::middleware(['permission:dynamic-notifications,dynamic-notification.index'])->group(function () {
    Route::get('dynamic-notification', [App\Http\Controllers\DynamicNotificationController::class, 'index'])->name('dynamic-notification.index');
});
Route::middleware(['permission:dynamic-notifications,dynamic-notification.save'])->group(function () {
    Route::get('dynamic-notification/save/{id?}', [App\Http\Controllers\DynamicNotificationController::class, 'save'])->name('dynamic-notification.save');
});
Route::get('dynamic-notification/delete/{id}', [App\Http\Controllers\DynamicNotificationController::class, 'delete'])->name('dynamic-notification.delete');
Route::middleware(['permission:tax,tax'])->group(function () {
    Route::get('/tax', [App\Http\Controllers\TaxController::class, 'index'])->name('tax');
});

Route::middleware(['permission:tax,tax.edit'])->group(function () {
    Route::get('/tax/edit/{id}', [App\Http\Controllers\TaxController::class, 'edit'])->name('tax.edit');
});
Route::middleware(['permission:tax,tax.create'])->group(function () {
    Route::get('/tax/create', [App\Http\Controllers\TaxController::class, 'create'])->name('tax.create');
});

Route::middleware(['permission:email-template,email-templates.index'])->group(function () {
    Route::get('email-templates', [App\Http\Controllers\SettingsController::class, 'emailTemplatesIndex'])->name('email-templates.index');
});
Route::middleware(['permission:email-template,email-templates.edit'])->group(function () {
    Route::get('email-templates/save/{id?}', [App\Http\Controllers\SettingsController::class, 'emailTemplatesSave'])->name('email-templates.save');
});
Route::get('email-templates/delete/{id}', [App\Http\Controllers\SettingsController::class, 'emailTemplatesDelete'])->name('email-templates.delete');

Route::post('send-email', [App\Http\Controllers\SendEmailController::class, 'sendMail'])->name('sendMail');

Route::middleware(['permission:report,' . ((str_contains(Request::url(), 'report/')) ? explode("report/", Request::url())[1] : Request::url())])->group(function () {
    Route::get('report/{type}', [App\Http\Controllers\ReportController::class, 'index'])->name('report.index');
});

Route::middleware(['permission:gift-cards,gift-card.index'])->group(function () {
    Route::get('gift-card', [App\Http\Controllers\GiftCardController::class, 'index'])->name('gift-card.index');
});
Route::middleware(['permission:gift-cards,gift-card.save'])->group(function () {
    Route::get('gift-card/save/{id?}', [App\Http\Controllers\GiftCardController::class, 'save'])->name('gift-card.save');
});
Route::middleware(['permission:gift-cards,gift-card.edit'])->group(function () {
    Route::get('gift-card/edit/{id}', [App\Http\Controllers\GiftCardController::class, 'save'])->name('gift-card.edit');
});

Route::middleware(['permission:roles,role.index'])->group(function () {
    Route::get('role', [App\Http\Controllers\RoleController::class, 'index'])->name('role.index');
});
Route::middleware(['permission:roles,role.save'])->group(function () {
    Route::get('role/save', [App\Http\Controllers\RoleController::class, 'save'])->name('role.save');
});
Route::middleware(['permission:roles,role.store'])->group(function () {
    Route::post('role/store', [App\Http\Controllers\RoleController::class, 'store'])->name('role.store');
});
Route::middleware(['permission:roles,role.delete'])->group(function () {
    Route::get('role/delete/{id}', [App\Http\Controllers\RoleController::class, 'delete'])->name('role.delete');
});
Route::middleware(['permission:roles,role.edit'])->group(function () {
    Route::get('role/edit/{id}', [App\Http\Controllers\RoleController::class, 'edit'])->name('role.edit');
});
Route::middleware(['permission:roles,role.update'])->group(function () {
    Route::post('role/update/{id}', [App\Http\Controllers\RoleController::class, 'update'])->name('role.update');
});

Route::middleware(['permission:admins,admin.users'])->group(function () {
    Route::get('admin-users', [App\Http\Controllers\UserController::class, 'adminUsers'])->name('admin.users');
});
Route::middleware(['permission:admins,admin.users.create'])->group(function () {
    Route::get('admin-users/create', [App\Http\Controllers\UserController::class, 'createAdminUsers'])->name('admin.users.create');
});
Route::middleware(['permission:admins,admin.users.store'])->group(function () {
    Route::post('admin-users/store', [App\Http\Controllers\UserController::class, 'storeAdminUsers'])->name('admin.users.store');
});
Route::middleware(['permission:admins,admin.users.delete'])->group(function () {
    Route::get('admin-users/delete/{id}', [App\Http\Controllers\UserController::class, 'deleteAdminUsers'])->name('admin.users.delete');
});
Route::middleware(['permission:admins,admin.users.edit'])->group(function () {
    Route::get('admin-users/edit/{id}', [App\Http\Controllers\UserController::class, 'editAdminUsers'])->name('admin.users.edit');
});
Route::middleware(['permission:admins,admin.users.update'])->group(function () {
    Route::post('admin-users/update/{id}', [App\Http\Controllers\UserController::class, 'updateAdminUsers'])->name('admin.users.update');
});

Route::middleware(['permission:ondemand-categories,ondemand.categories'])->group(function () {
    Route::get('/ondemand-categories', [App\Http\Controllers\OnDemandServiceController::class, 'Category'])->name('ondemandcategory');
});
Route::middleware(['permission:ondemand-categories,ondemand.categories.create'])->group(function () {
    Route::get('/ondemand-categories/create', [App\Http\Controllers\OnDemandServiceController::class, 'CategoryCreate'])->name('ondemandcategory.create');
});
Route::middleware(['permission:ondemand-categories,ondemand.categories.edit'])->group(function () {
    Route::get('/ondemand-categories/edit/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'CategoryEdit'])->name('ondemandcategory.edit');
});

Route::middleware(['permission:providers,providers'])->group(function () {
    Route::get('/providers', [App\Http\Controllers\ProvidersController::class, 'index'])->name('providers');
});
Route::middleware(['permission:providers,providers.create'])->group(function () {
    Route::get('/providers/create', [App\Http\Controllers\ProvidersController::class, 'create'])->name('providers.create');
});
Route::middleware(['permission:providers,providers.edit'])->group(function () {
    Route::get('/providers/edit/{id}', [App\Http\Controllers\ProvidersController::class, 'edit'])->name('providers.edit');
    Route::post('/providers/{id}/email-verified', [App\Http\Controllers\EmailVerificationController::class, 'markVerified'])->name('providers.email_verified');   // F39
});
Route::middleware(['permission:providers,providers.view'])->group(function () {
    Route::get('/providers/view/{id}', [App\Http\Controllers\ProvidersController::class, 'view'])->name('providers.view');
});

Route::middleware(['permission:ondemand-coupons,ondemand.coupons'])->group(function () {
    Route::get('/ondemand-coupons/{id?}', [App\Http\Controllers\OnDemandServiceController::class, 'Coupons'])->name('ondemand.coupons');
});
Route::middleware(['permission:ondemand-coupons,ondemand.coupons.create'])->group(function () {
    Route::get('/ondemand-coupon/create', [App\Http\Controllers\OnDemandServiceController::class, 'CouponCreate'])->name('ondemand.coupons.create');
});
Route::middleware(['permission:ondemand-coupons,ondemand.coupons.edit'])->group(function () {
    Route::get('/ondemand-coupons/edit/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'CouponEdit'])->name('ondemand.coupons.edit');
});
Route::middleware(['permission:ondemand-services,ondemand.services.index'])->group(function () {
    Route::get('/ondemand-services/{id?}', [App\Http\Controllers\OnDemandServiceController::class, 'Services'])->name('ondemand.services.index');
});
Route::middleware(['permission:ondemand-services,ondemand.services.create'])->group(function () {
    Route::get('/ondemand-service/create', [App\Http\Controllers\OnDemandServiceController::class, 'ServicesCreate'])->name('ondemand.services.create');
});
Route::middleware(['permission:ondemand-services,ondemand.services.edit'])->group(function () {
    Route::get('/ondemand-services/edit/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'ServicesEdit'])->name('ondemand.services.edit');
});
Route::middleware(['permission:ondemand-bookings,ondemand.bookings.index'])->group(function () {
    Route::get('/ondemand-bookings/{id?}', [App\Http\Controllers\OnDemandServiceController::class, 'Bookings'])->name('ondemand.bookings.index');
});
Route::middleware(['permission:ondemand-bookings,ondemand.bookings.edit'])->group(function () {
    Route::get('/ondemand-bookings/edit/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'BookingsEdit'])->name('ondemand.bookings.edit');
});
Route::middleware(['permission:ondemand-bookings,ondemand.bookings.print'])->group(function () {
    Route::get('/ondemand-bookings/print/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'BookingsPrint'])->name('ondemand.bookings.print');
});
Route::middleware(['permission:ondemand-workers,ondemand.workers.index'])->group(function () {
    Route::get('/ondemand-workers/{id?}', [App\Http\Controllers\OnDemandServiceController::class, 'Workers'])->name('ondemand.workers.index');
});
Route::middleware(['permission:ondemand-workers,ondemand.workers.create'])->group(function () {
    Route::get('/ondemand-worker/create', [App\Http\Controllers\OnDemandServiceController::class, 'WorkersCreate'])->name('ondemand.workers.create');
});
Route::middleware(['permission:ondemand-workers,ondemand.workers.edit'])->group(function () {
    Route::get('/ondemand-worker/edit/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'WorkersEdit'])->name('ondemand.workers.edit');
});

Route::middleware(['permission:on-board,onboard.list'])->group(function () {
    Route::get('/on-board', [App\Http\Controllers\OnBoardController::class, 'index'])->name('on-board');
});
Route::middleware(['permission:on-board,onboard.edit'])->group(function () {
    Route::get('/on-board/save/{id}', [App\Http\Controllers\OnBoardController::class, 'save'])->name('on-board.save');
});

Route::middleware(['permission:provider-payout,provider.payout'])->group(function () {
    Route::get('providerPayouts', [App\Http\Controllers\ProviderPayoutsController::class, 'index'])->name('providerPayouts');
});
Route::middleware(['permission:provider-payout,provider.payout.create'])->group(function () {
    Route::get('providerPayouts/create', [App\Http\Controllers\ProviderPayoutsController::class, 'create'])->name('providerPayouts.create');
});
Route::middleware(['permission:provider-payout,provider.payout'])->group(function () {
    Route::get('/providerPayouts/{id}', [App\Http\Controllers\ProviderPayoutsController::class, 'index'])->name('providerPayouts.payout');
});
Route::middleware(['permission:provider-payout,provider.payout.create'])->group(function () {
    Route::get('/providerPayouts/create/{id}', [App\Http\Controllers\ProviderPayoutsController::class, 'create']);
});
Route::middleware(['permission:provider-payment,provider.payment'])->group(function () {
    Route::get('providerpayments', [App\Http\Controllers\AdminPaymentsController::class, 'providerIndex'])->name('providerpayments');
});
Route::middleware(['permission:payout-request-provider,payout-request.provider'])->group(function () {
    Route::get('/payoutRequests/providers/{id?}', [App\Http\Controllers\PayoutRequestController::class, 'provider'])->name('payoutRequests.providers');
});

Route::post('store-firebase-service', [App\Http\Controllers\HomeController::class,'storeFirebaseService'])->name('store-firebase-service');
Route::post('pay-to-user', [App\Http\Controllers\UserController::class,'payToUser'])->name('pay.user');
Route::post('check-payout-status', [App\Http\Controllers\UserController::class,'checkPayoutStatus'])->name('check.payout.status');

Route::middleware(['permission:subscription-plans,subscription-plans'])->group(function () {
    Route::get('/subscription-plans', [App\Http\Controllers\SubscriptionPlanController::class, 'index'])->name('subscription-plans.index');
    Route::get('/current-subscriber/{id}', [App\Http\Controllers\SubscriptionPlanController::class, 'currentSubscriberList'])->name('current-subscriber.list');
});
Route::middleware(['permission:subscription-plans,subscription-plans.'.((str_contains(Request::url(), 'save')) ? (explode("save", Request::url())[1] ? "edit" : "create") : Request::url())])->group(function () {
    Route::get('/subscription-plans/save/{id?}', [App\Http\Controllers\SubscriptionPlanController::class, 'save'])->name('subscription-plans.save');
});
// Subscriptions a store sells to its own customers - a separate system from the
// platform's own plans above, with its own collections. Read-only oversight.
Route::middleware(['permission:vendor-subscriptions,vendor-subscriptions'])->group(function () {
    Route::get('/vendor-subscriptions', [App\Http\Controllers\VendorSubscriptionController::class, 'plans'])->name('vendor-subscriptions.plans');
    Route::get('/vendor-subscriptions/subscribers', [App\Http\Controllers\VendorSubscriptionController::class, 'subscribers'])->name('vendor-subscriptions.subscribers');
    Route::get('/vendor-subscriptions/payments', [App\Http\Controllers\VendorSubscriptionController::class, 'payments'])->name('vendor-subscriptions.payments');
});
// #114: subscriptions a provider sells to its own clients - own collections, read-only oversight.
Route::middleware(['permission:provider-subscriptions,provider-subscriptions'])->group(function () {
    Route::get('/provider-subscriptions', [App\Http\Controllers\ProviderSubscriptionController::class, 'plans'])->name('provider-subscriptions.plans');
    Route::get('/provider-subscriptions/subscribers', [App\Http\Controllers\ProviderSubscriptionController::class, 'subscribers'])->name('provider-subscriptions.subscribers');
    Route::get('/provider-subscriptions/payments', [App\Http\Controllers\ProviderSubscriptionController::class, 'payments'])->name('provider-subscriptions.payments');
});

// F5: Event Management (event tickets), its own service type event-service.
Route::middleware(['permission:events,events'])->group(function () {
    Route::get('/events', [App\Http\Controllers\EventController::class, 'index'])->name('events');
    Route::get('/events/view/{id}', [App\Http\Controllers\EventController::class, 'show'])->name('events.show');
});
Route::middleware(['permission:events,events.create'])->group(function () {
    Route::get('/events/create', [App\Http\Controllers\EventController::class, 'create'])->name('events.create');
    Route::post('/events/create', [App\Http\Controllers\EventController::class, 'store'])->name('events.store');
});
Route::middleware(['permission:events,events.edit'])->group(function () {
    Route::get('/events/edit/{id}', [App\Http\Controllers\EventController::class, 'edit'])->name('events.edit');
    Route::post('/events/edit/{id}', [App\Http\Controllers\EventController::class, 'update'])->name('events.update');
    Route::post('/events/refund/{id}', [App\Http\Controllers\EventController::class, 'refund'])->name('events.refund');
    Route::post('/events/toggle/{id}', [App\Http\Controllers\EventController::class, 'toggle'])->name('events.toggle');
});
Route::middleware(['permission:events,events.delete'])->group(function () {
    Route::post('/events/delete/{id}', [App\Http\Controllers\EventController::class, 'destroy'])->name('events.delete');
    Route::post('/events/delete-many', [App\Http\Controllers\EventController::class, 'destroyMany'])->name('events.delete-many');
});
Route::middleware(['permission:event-categories,event.categories'])->group(function () {
    Route::get('/event-categories', [App\Http\Controllers\EventCategoryController::class, 'index'])->name('event-categories');
});
Route::middleware(['permission:event-categories,event.categories.create'])->group(function () {
    Route::get('/event-categories/create', [App\Http\Controllers\EventCategoryController::class, 'create'])->name('event-categories.create');
    Route::post('/event-categories/create', [App\Http\Controllers\EventCategoryController::class, 'store'])->name('event-categories.store');
});
Route::middleware(['permission:event-categories,event.categories.edit'])->group(function () {
    Route::get('/event-categories/edit/{id}', [App\Http\Controllers\EventCategoryController::class, 'edit'])->name('event-categories.edit');
    Route::post('/event-categories/edit/{id}', [App\Http\Controllers\EventCategoryController::class, 'update'])->name('event-categories.update');
    Route::post('/event-categories/toggle/{id}', [App\Http\Controllers\EventCategoryController::class, 'toggle'])->name('event-categories.toggle');
});
Route::middleware(['permission:event-categories,event.categories.delete'])->group(function () {
    Route::post('/event-categories/delete/{id}', [App\Http\Controllers\EventCategoryController::class, 'destroy'])->name('event-categories.delete');
    Route::post('/event-categories/delete-many', [App\Http\Controllers\EventCategoryController::class, 'destroyMany'])->name('event-categories.delete-many');
});
Route::middleware(['permission:event-organizers,event.organizers'])->group(function () {
    Route::get('/event-organizers', [App\Http\Controllers\EventOrganizerController::class, 'index'])->name('event-organizers');
});
Route::middleware(['permission:event-organizers,event.organizers.create'])->group(function () {
    Route::get('/event-organizers/create', [App\Http\Controllers\EventOrganizerController::class, 'create'])->name('event-organizers.create');
    Route::post('/event-organizers/create', [App\Http\Controllers\EventOrganizerController::class, 'store'])->name('event-organizers.store');
});
Route::middleware(['permission:event-organizers,event.organizers.edit'])->group(function () {
    Route::get('/event-organizers/edit/{id}', [App\Http\Controllers\EventOrganizerController::class, 'edit'])->name('event-organizers.edit');
    Route::post('/event-organizers/edit/{id}', [App\Http\Controllers\EventOrganizerController::class, 'update'])->name('event-organizers.update');
    Route::post('/event-organizers/toggle/{id}', [App\Http\Controllers\EventOrganizerController::class, 'toggle'])->name('event-organizers.toggle');
});
Route::middleware(['permission:event-organizers,event.organizers.delete'])->group(function () {
    Route::post('/event-organizers/delete/{id}', [App\Http\Controllers\EventOrganizerController::class, 'destroy'])->name('event-organizers.delete');
    Route::post('/event-organizers/delete-many', [App\Http\Controllers\EventOrganizerController::class, 'destroyMany'])->name('event-organizers.delete-many');
});
Route::middleware(['permission:event-sales,event.sales'])->group(function () {
    Route::get('/event-sales', [App\Http\Controllers\EventSalesController::class, 'index'])->name('event-sales');
    Route::get('/event-sales/view/{id}', [App\Http\Controllers\EventSalesController::class, 'show'])->name('event-sales.show');
});
Route::middleware(['permission:event-checkin,event.checkin'])->group(function () {
    Route::get('/event-checkin', [App\Http\Controllers\EventCheckinController::class, 'index'])->name('event-checkin');
    Route::post('/event-checkin', [App\Http\Controllers\EventCheckinController::class, 'check'])->name('event-checkin.check');
});
Route::middleware(['permission:event-payouts,event.payouts'])->group(function () {
    Route::get('/event-payouts', [App\Http\Controllers\EventPayoutController::class, 'index'])->name('event-payouts');
});
Route::middleware(['permission:event-payouts,event.payouts.create'])->group(function () {
    Route::post('/event-payouts', [App\Http\Controllers\EventPayoutController::class, 'store'])->name('event-payouts.store');
});

// Spideli Carpool (second client document OF3 a, built from Poolmate; docs/CARPOOL-POOLMATE-INTEGRATION-PLAN.txt), service type carpool-service.
// Poolmate's carpool menus only (user, 8 Dec): Rides, with their passengers; the customer's carpool card on
// the existing customer page; cancelling a ride / a booking and removing a review from those pages.
Route::middleware(['permission:carpool-rides,cp.rides'])->group(function () {
    Route::get('/carpool/rides', [App\Http\Controllers\CarpoolRideController::class, 'index'])->name('cp.rides');
    Route::get('/carpool/rides/view/{id}', [App\Http\Controllers\CarpoolRideController::class, 'show'])->name('cp.rides.show');
    Route::get('/carpool/customer/{id}', [App\Http\Controllers\CarpoolController::class, 'customer'])->name('cp.customer');
    // OF3 b second pass (user, 10 Dec): senders' parcel requests and the travellers' offers
    Route::get('/carpool/parcel-requests', [App\Http\Controllers\CarpoolRequestController::class, 'index'])->name('cp.requests');
    Route::get('/carpool/parcel-requests/view/{id}', [App\Http\Controllers\CarpoolRequestController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.requests.show');
    // Carpool > Parcel item types (user, 10 Dec): the admin's own item types with icon, unit and price limits per region
    Route::get('/carpool/item-types', [App\Http\Controllers\CarpoolItemTypeController::class, 'index'])->name('cp.items');
    // Carpool's own vehicle catalogue (user, 11 Dec, D30: as Poolmate; the other sections keep Vehicle Type / Car Make / Car Model)
    Route::get('/carpool/vehicle-types', [App\Http\Controllers\CarpoolCatalogueController::class, 'index'])->defaults('kind', 'types')->name('cp.vtypes');
    Route::get('/carpool/vehicle-brands', [App\Http\Controllers\CarpoolCatalogueController::class, 'index'])->defaults('kind', 'brands')->name('cp.brands');
    Route::get('/carpool/vehicle-models', [App\Http\Controllers\CarpoolCatalogueController::class, 'index'])->defaults('kind', 'models')->name('cp.models');
});
Route::middleware(['permission:carpool-rides,cp.rides.edit'])->group(function () {
    Route::post('/carpool/rides/{id}/cancel', [App\Http\Controllers\CarpoolRideController::class, 'cancel'])->name('cp.rides.cancel');
    Route::post('/carpool/rides/{id}/complete', [App\Http\Controllers\CarpoolRideController::class, 'complete'])->name('cp.rides.complete');   // D11
    Route::post('/carpool/bookings/{id}/cancel', [App\Http\Controllers\CarpoolRideController::class, 'cancelBooking'])->name('cp.bookings.cancel');
    Route::post('/carpool/bookings/{id}/delivered', [App\Http\Controllers\CarpoolRideController::class, 'deliver'])->name('cp.bookings.deliver');   // OF3 b
    Route::post('/carpool/parcel-requests/{id}/close', [App\Http\Controllers\CarpoolRequestController::class, 'cancel'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.requests.cancel');
    Route::get('/carpool/item-types/create', [App\Http\Controllers\CarpoolItemTypeController::class, 'create'])->name('cp.items.create');
    Route::post('/carpool/item-types', [App\Http\Controllers\CarpoolItemTypeController::class, 'store'])->name('cp.items.store');
    Route::post('/carpool/item-types/copy-categories', [App\Http\Controllers\CarpoolItemTypeController::class, 'copyCategories'])->name('cp.items.copy');
    Route::post('/carpool/item-types/delete-selected', [App\Http\Controllers\CarpoolItemTypeController::class, 'destroyMany'])->name('cp.items.deleteMany');   // the list's delete all
    Route::get('/carpool/item-types/edit/{id}', [App\Http\Controllers\CarpoolItemTypeController::class, 'edit'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.items.edit');
    Route::post('/carpool/item-types/{id}', [App\Http\Controllers\CarpoolItemTypeController::class, 'update'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.items.update');
    Route::post('/carpool/item-types/{id}/toggle', [App\Http\Controllers\CarpoolItemTypeController::class, 'toggle'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.items.toggle');
    Route::post('/carpool/item-types/{id}/delete', [App\Http\Controllers\CarpoolItemTypeController::class, 'destroy'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.items.delete');
    Route::get('/carpool/vehicle-types/create', [App\Http\Controllers\CarpoolCatalogueController::class, 'create'])->defaults('kind', 'types')->name('cp.vtypes.create');
    Route::post('/carpool/vehicle-types', [App\Http\Controllers\CarpoolCatalogueController::class, 'store'])->defaults('kind', 'types')->name('cp.vtypes.store');
    Route::post('/carpool/vehicle-types/copy', [App\Http\Controllers\CarpoolCatalogueController::class, 'copy'])->defaults('kind', 'types')->name('cp.vtypes.copy');
    Route::post('/carpool/vehicle-types/delete-selected', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'types')->name('cp.vtypes.deleteMany');
    Route::get('/carpool/vehicle-types/edit/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'edit'])->defaults('kind', 'types')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.vtypes.edit');
    Route::post('/carpool/vehicle-types/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'update'])->defaults('kind', 'types')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.vtypes.update');
    Route::post('/carpool/vehicle-types/{id}/toggle', [App\Http\Controllers\CarpoolCatalogueController::class, 'toggle'])->defaults('kind', 'types')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.vtypes.toggle');
    Route::post('/carpool/vehicle-types/{id}/delete', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'types')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.vtypes.delete');
    Route::get('/carpool/vehicle-brands/create', [App\Http\Controllers\CarpoolCatalogueController::class, 'create'])->defaults('kind', 'brands')->name('cp.brands.create');
    Route::post('/carpool/vehicle-brands', [App\Http\Controllers\CarpoolCatalogueController::class, 'store'])->defaults('kind', 'brands')->name('cp.brands.store');
    Route::post('/carpool/vehicle-brands/copy', [App\Http\Controllers\CarpoolCatalogueController::class, 'copy'])->defaults('kind', 'brands')->name('cp.brands.copy');
    Route::post('/carpool/vehicle-brands/delete-selected', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'brands')->name('cp.brands.deleteMany');
    Route::get('/carpool/vehicle-brands/edit/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'edit'])->defaults('kind', 'brands')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.brands.edit');
    Route::post('/carpool/vehicle-brands/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'update'])->defaults('kind', 'brands')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.brands.update');
    Route::post('/carpool/vehicle-brands/{id}/toggle', [App\Http\Controllers\CarpoolCatalogueController::class, 'toggle'])->defaults('kind', 'brands')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.brands.toggle');
    Route::post('/carpool/vehicle-brands/{id}/delete', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'brands')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.brands.delete');
    Route::get('/carpool/vehicle-models/create', [App\Http\Controllers\CarpoolCatalogueController::class, 'create'])->defaults('kind', 'models')->name('cp.models.create');
    Route::post('/carpool/vehicle-models', [App\Http\Controllers\CarpoolCatalogueController::class, 'store'])->defaults('kind', 'models')->name('cp.models.store');
    Route::post('/carpool/vehicle-models/copy', [App\Http\Controllers\CarpoolCatalogueController::class, 'copy'])->defaults('kind', 'models')->name('cp.models.copy');
    Route::post('/carpool/vehicle-models/delete-selected', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'models')->name('cp.models.deleteMany');
    Route::get('/carpool/vehicle-models/edit/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'edit'])->defaults('kind', 'models')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.models.edit');
    Route::post('/carpool/vehicle-models/{id}', [App\Http\Controllers\CarpoolCatalogueController::class, 'update'])->defaults('kind', 'models')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.models.update');
    Route::post('/carpool/vehicle-models/{id}/toggle', [App\Http\Controllers\CarpoolCatalogueController::class, 'toggle'])->defaults('kind', 'models')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.models.toggle');
    Route::post('/carpool/vehicle-models/{id}/delete', [App\Http\Controllers\CarpoolCatalogueController::class, 'destroy'])->defaults('kind', 'models')->where('id', '[A-Za-z0-9_-]{1,128}')->name('cp.models.delete');
    Route::post('/carpool/reviews/{id}/remove', [App\Http\Controllers\CarpoolController::class, 'deleteReview'])->name('cp.reviews.delete');
});

// Spideli Commodities (second client document, Part 2; client's answers 16 Dec, docs/COMMODITIES-PLAN.md), service type commodities-service.
Route::middleware(['permission:commodities-items,com.items'])->group(function () {
    Route::get('/commodities/items', [App\Http\Controllers\CommoditiesController::class, 'index'])->name('com.items');
    Route::get('/commodities/document-verification', [App\Http\Controllers\CommoditiesController::class, 'verification'])->name('com.verification');   // C1 (user, 16 Dec)
    Route::get('/commodities/items/view/{id}', [App\Http\Controllers\CommoditiesController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.items.show');
});
Route::middleware(['permission:commodities-items,com.items.edit'])->group(function () {
    Route::post('/commodities/items/delete-selected', [App\Http\Controllers\CommoditiesController::class, 'destroy'])->name('com.items.deleteMany');   // user, 16 Dec
    Route::post('/commodities/items/{id}/delete', [App\Http\Controllers\CommoditiesController::class, 'destroy'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.items.delete');
    Route::post('/commodities/items/{id}/deal', [App\Http\Controllers\CommoditiesController::class, 'deal'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.items.deal');
    Route::post('/commodities/items/{id}/{action}', [App\Http\Controllers\CommoditiesController::class, 'act'])->where('id', '[A-Za-z0-9_-]{1,128}')->where('action', 'approve|refuse|progress|reopen|cancel|extend|fee')->name('com.items.act');
    Route::post('/commodities/deals/{id}/{action}', [App\Http\Controllers\CommoditiesController::class, 'dealAct'])->where('id', '[A-Za-z0-9_-]{1,128}')->where('action', 'settle|cancel|fee-received')->name('com.deals.act');
});
Route::middleware(['permission:commodities-products,com.products'])->group(function () {
    Route::get('/commodities/products', [App\Http\Controllers\CommodityProductController::class, 'index'])->defaults('kind', 'products')->name('com.products');
    Route::get('/commodities/categories', [App\Http\Controllers\CommodityProductController::class, 'index'])->defaults('kind', 'categories')->name('com.categories');   // own menu (user, 16 Dec)
});
Route::middleware(['permission:commodities-products,com.products.edit'])->group(function () {
    Route::get('/commodities/{kind}/create', [App\Http\Controllers\CommodityProductController::class, 'form'])->where('kind', 'categories|products')->name('com.products.create');
    Route::post('/commodities/{kind}', [App\Http\Controllers\CommodityProductController::class, 'save'])->where('kind', 'categories|products')->name('com.products.store');
    Route::get('/commodities/{kind}/edit/{id}', [App\Http\Controllers\CommodityProductController::class, 'form'])->where('kind', 'categories|products')->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.products.edit');
    Route::post('/commodities/{kind}/delete-selected', [App\Http\Controllers\CommodityProductController::class, 'destroy'])->where('kind', 'categories|products')->name('com.products.deleteMany');   // before {id} (user, 16 Dec)
    Route::post('/commodities/{kind}/{id}', [App\Http\Controllers\CommodityProductController::class, 'save'])->where('kind', 'categories|products')->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.products.update');
    Route::post('/commodities/{kind}/{id}/toggle', [App\Http\Controllers\CommodityProductController::class, 'toggle'])->where('kind', 'categories|products')->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.products.toggle');
    Route::post('/commodities/{kind}/{id}/delete', [App\Http\Controllers\CommodityProductController::class, 'destroy'])->where('kind', 'categories|products')->where('id', '[A-Za-z0-9_-]{1,128}')->name('com.products.delete');
});
Route::middleware(['permission:commodities-settings,com.settings'])->group(function () {
    Route::get('/commodities/settings', [App\Http\Controllers\CommoditiesController::class, 'settings'])->name('com.settings');
});
Route::middleware(['permission:commodities-settings,com.settings.edit'])->group(function () {
    Route::post('/commodities/settings', [App\Http\Controllers\CommoditiesController::class, 'settingsSave'])->name('com.settings.save');
});
Route::middleware(['permission:commodities-reports,com.reports'])->group(function () {
    Route::get('/commodities/reports', [App\Http\Controllers\CommoditiesController::class, 'reports'])->name('com.reports');
    Route::get('/commodities/reports/export/{format}', [App\Http\Controllers\CommoditiesController::class, 'reportsExport'])->where('format', 'csv|xlsx')->name('com.reports.export');
});

// Car Rental marketplace (client's point 79, answers 28 Dec, docs/CAR-RENTAL-PLAN.md), service type rental-service.
Route::middleware(['permission:rental-listings,rm.listings'])->group(function () {
    Route::get('/rental-market/vehicles', [App\Http\Controllers\RentalMarketController::class, 'listings'])->name('rm.listings');
    Route::get('/rental-market/vehicles/view/{id}', [App\Http\Controllers\RentalMarketController::class, 'listing'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.listings.show');
});
Route::middleware(['permission:rental-listings,rm.listings.edit'])->group(function () {
    Route::post('/rental-market/vehicles/{id}/decide', [App\Http\Controllers\RentalMarketController::class, 'listingDecide'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.listings.decide');
});
Route::middleware(['permission:rental-companies,rm.companies'])->group(function () {
    Route::get('/rental-market/companies', [App\Http\Controllers\RentalCompanyController::class, 'index'])->name('rm.companies');
    Route::get('/rental-market/companies/view/{id}', [App\Http\Controllers\RentalCompanyController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.companies.show');
});
Route::middleware(['permission:rental-companies,rm.companies.create'])->group(function () {
    Route::get('/rental-market/companies/create', [App\Http\Controllers\RentalCompanyController::class, 'create'])->name('rm.companies.create');
    Route::post('/rental-market/companies/create', [App\Http\Controllers\RentalCompanyController::class, 'store'])->name('rm.companies.store');
});
Route::middleware(['permission:rental-companies,rm.companies.edit'])->group(function () {
    Route::get('/rental-market/companies/edit/{id}', [App\Http\Controllers\RentalCompanyController::class, 'edit'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.companies.edit');
    Route::post('/rental-market/companies/edit/{id}', [App\Http\Controllers\RentalCompanyController::class, 'update'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.companies.update');
    Route::post('/rental-market/companies/toggle/{id}', [App\Http\Controllers\RentalCompanyController::class, 'toggle'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.companies.toggle');
    Route::post('/rental-market/companies/{id}/verify', [App\Http\Controllers\RentalCompanyController::class, 'verify'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.companies.verify');
});
Route::middleware(['permission:rental-bookings,rm.bookings'])->group(function () {
    Route::get('/rental-market/bookings', [App\Http\Controllers\RentalMarketController::class, 'bookings'])->name('rm.bookings');
    Route::get('/rental-market/bookings/view/{id}', [App\Http\Controllers\RentalMarketController::class, 'booking'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.bookings.show');
});
Route::middleware(['permission:rental-bookings,rm.bookings.edit'])->group(function () {
    Route::post('/rental-market/bookings/{id}/cancel', [App\Http\Controllers\RentalMarketController::class, 'bookingCancel'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.bookings.cancel');
    Route::post('/rental-market/bookings/{id}/damage', [App\Http\Controllers\RentalMarketController::class, 'bookingDamage'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.bookings.damage');
});
Route::middleware(['permission:rental-features,rm.features'])->group(function () {
    Route::get('/rental-market/features', [App\Http\Controllers\RentalMarketController::class, 'featuresList'])->name('rm.features');
});
Route::middleware(['permission:rental-features,rm.features.edit'])->group(function () {
    Route::post('/rental-market/features', [App\Http\Controllers\RentalMarketController::class, 'featureSave'])->name('rm.features.save');
    Route::post('/rental-market/features/toggle/{id}', [App\Http\Controllers\RentalMarketController::class, 'featureToggle'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.features.toggle');
    Route::post('/rental-market/features/delete/{id}', [App\Http\Controllers\RentalMarketController::class, 'featureDelete'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('rm.features.delete');
});
Route::middleware(['permission:rental-withdrawals,rm.withdrawals'])->group(function () {
    Route::get('/rental-market/withdrawals', [App\Http\Controllers\RentalMarketController::class, 'withdrawals'])->name('rm.withdrawals');
});
Route::middleware(['permission:rental-withdrawals,rm.withdrawals.edit'])->group(function () {
    Route::post('/rental-market/withdrawals/{id}/accept', [App\Http\Controllers\RentalMarketController::class, 'withdrawalAccept'])->where('id', 'rmw_[0-9]+_[a-z0-9]{10}')->name('rm.withdrawals.accept');
    Route::post('/rental-market/withdrawals/{id}/reject', [App\Http\Controllers\RentalMarketController::class, 'withdrawalReject'])->where('id', 'rmw_[0-9]+_[a-z0-9]{10}')->name('rm.withdrawals.reject');
});
Route::middleware(['permission:rental-settings,rm.settings'])->group(function () {
    Route::get('/rental-market/settings', [App\Http\Controllers\RentalMarketController::class, 'settings'])->name('rm.settings');
});
Route::middleware(['permission:rental-settings,rm.settings.edit'])->group(function () {
    Route::post('/rental-market/settings', [App\Http\Controllers\RentalMarketController::class, 'settingsSave'])->name('rm.settings.save');
});

// Spideli Travel (second client document, TR1-TR10; client's answers 22 Dec, docs/TRAVEL-PLAN.md), service type travel-service.
Route::middleware(['permission:travel-companies,tr.companies'])->group(function () {
    Route::get('/travel/companies', [App\Http\Controllers\TravelCompanyController::class, 'index'])->name('tr.companies');
    Route::get('/travel/companies/view/{id}', [App\Http\Controllers\TravelCompanyController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.companies.show');
});
Route::middleware(['permission:travel-companies,tr.companies.create'])->group(function () {
    Route::get('/travel/companies/create', [App\Http\Controllers\TravelCompanyController::class, 'create'])->name('tr.companies.create');
    Route::post('/travel/companies/create', [App\Http\Controllers\TravelCompanyController::class, 'store'])->name('tr.companies.store');
});
Route::middleware(['permission:travel-companies,tr.companies.edit'])->group(function () {
    Route::get('/travel/companies/edit/{id}', [App\Http\Controllers\TravelCompanyController::class, 'edit'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.companies.edit');
    Route::post('/travel/companies/edit/{id}', [App\Http\Controllers\TravelCompanyController::class, 'update'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.companies.update');
    Route::post('/travel/companies/toggle/{id}', [App\Http\Controllers\TravelCompanyController::class, 'toggle'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.companies.toggle');
    Route::post('/travel/companies/{id}/verify', [App\Http\Controllers\TravelCompanyController::class, 'verify'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.companies.verify');
});
Route::middleware(['permission:travel-bookings,tr.bookings'])->group(function () {
    Route::get('/travel/bookings', [App\Http\Controllers\TravelController::class, 'bookings'])->name('tr.bookings');
    Route::get('/travel/bookings/view/{id}', [App\Http\Controllers\TravelController::class, 'booking'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('tr.bookings.show');
    Route::get('/travel/routes', [App\Http\Controllers\TravelController::class, 'routes'])->name('tr.routes');
    Route::get('/travel/departures', [App\Http\Controllers\TravelController::class, 'departures'])->name('tr.departures');
});
Route::middleware(['permission:travel-withdrawals,tr.withdrawals'])->group(function () {
    Route::get('/travel/withdrawals', [App\Http\Controllers\TravelController::class, 'withdrawals'])->name('tr.withdrawals');
});
Route::middleware(['permission:travel-withdrawals,tr.withdrawals.edit'])->group(function () {
    Route::post('/travel/withdrawals/{id}/accept', [App\Http\Controllers\TravelController::class, 'withdrawalAccept'])->where('id', 'trw_[0-9]+_[a-z0-9]{10}')->name('tr.withdrawals.accept');
    Route::post('/travel/withdrawals/{id}/reject', [App\Http\Controllers\TravelController::class, 'withdrawalReject'])->where('id', 'trw_[0-9]+_[a-z0-9]{10}')->name('tr.withdrawals.reject');
});
Route::middleware(['permission:travel-settings,tr.settings'])->group(function () {
    Route::get('/travel/settings', [App\Http\Controllers\TravelController::class, 'settings'])->name('tr.settings');
});
Route::middleware(['permission:travel-settings,tr.settings.edit'])->group(function () {
    Route::post('/travel/settings', [App\Http\Controllers\TravelController::class, 'settingsSave'])->name('tr.settings.save');
});
Route::middleware(['permission:travel-reports,tr.reports'])->group(function () {
    Route::get('/travel/reports', [App\Http\Controllers\TravelController::class, 'reports'])->name('tr.reports');
    Route::get('/travel/reports/export/{format}', [App\Http\Controllers\TravelController::class, 'reportsExport'])->where('format', 'csv|xlsx')->name('tr.reports.export');
});

// Spideli Real Estate (second client document, RE1-RE9; docs/REAL-ESTATE-SPEC.txt), its own service type real-estate-service.
Route::middleware(['permission:realestate-types,re.types'])->group(function () {
    Route::get('/real-estate/property-types', [App\Http\Controllers\RealEstateTypeController::class, 'index'])->name('re.types');
});
Route::middleware(['permission:realestate-types,re.types.create'])->group(function () {
    Route::get('/real-estate/property-types/create', [App\Http\Controllers\RealEstateTypeController::class, 'create'])->name('re.types.create');
    Route::post('/real-estate/property-types/create', [App\Http\Controllers\RealEstateTypeController::class, 'store'])->name('re.types.store');
    Route::post('/real-estate/property-types/defaults', [App\Http\Controllers\RealEstateTypeController::class, 'seed'])->name('re.types.seed');
});
Route::middleware(['permission:realestate-types,re.types.edit'])->group(function () {
    Route::get('/real-estate/property-types/edit/{id}', [App\Http\Controllers\RealEstateTypeController::class, 'edit'])->name('re.types.edit');
    Route::post('/real-estate/property-types/edit/{id}', [App\Http\Controllers\RealEstateTypeController::class, 'update'])->name('re.types.update');
    Route::post('/real-estate/property-types/toggle/{id}', [App\Http\Controllers\RealEstateTypeController::class, 'toggle'])->name('re.types.toggle');
});
Route::middleware(['permission:realestate-types,re.types.delete'])->group(function () {
    Route::post('/real-estate/property-types/delete/{id}', [App\Http\Controllers\RealEstateTypeController::class, 'destroy'])->name('re.types.delete');
});
Route::middleware(['permission:realestate-agencies,re.agencies'])->group(function () {
    Route::get('/real-estate/agencies', [App\Http\Controllers\RealEstateAgencyController::class, 'index'])->name('re.agencies');
    Route::get('/real-estate/agencies/view/{id}', [App\Http\Controllers\RealEstateAgencyController::class, 'show'])->name('re.agencies.show');
});
Route::middleware(['permission:realestate-agencies,re.agencies.create'])->group(function () {
    Route::get('/real-estate/agencies/create', [App\Http\Controllers\RealEstateAgencyController::class, 'create'])->name('re.agencies.create');
    Route::post('/real-estate/agencies/create', [App\Http\Controllers\RealEstateAgencyController::class, 'store'])->name('re.agencies.store');
});
Route::middleware(['permission:realestate-agencies,re.agencies.edit'])->group(function () {
    Route::get('/real-estate/agencies/edit/{id}', [App\Http\Controllers\RealEstateAgencyController::class, 'edit'])->name('re.agencies.edit');
    Route::post('/real-estate/agencies/edit/{id}', [App\Http\Controllers\RealEstateAgencyController::class, 'update'])->name('re.agencies.update');
    Route::post('/real-estate/agencies/toggle/{id}', [App\Http\Controllers\RealEstateAgencyController::class, 'toggle'])->name('re.agencies.toggle');
    Route::post('/real-estate/agencies/{id}/documents/{key}', [App\Http\Controllers\RealEstateAgencyController::class, 'document'])->name('re.agencies.document');
    Route::post('/real-estate/agencies/{id}/verify', [App\Http\Controllers\RealEstateAgencyController::class, 'verify'])->name('re.agencies.verify');
});
Route::middleware(['permission:realestate-properties,re.properties'])->group(function () {
    Route::get('/real-estate/properties', [App\Http\Controllers\RealEstatePropertyController::class, 'index'])->name('re.properties');
    Route::get('/real-estate/properties/view/{id}', [App\Http\Controllers\RealEstatePropertyController::class, 'show'])->name('re.properties.show');
});
// RE4 (client, 10 Dec): management mandates (an owner hands a property to an agency); with the properties' permission
Route::middleware(['permission:realestate-properties,re.properties'])->group(function () {
    Route::get('/real-estate/mandates', [App\Http\Controllers\RealEstateMandateController::class, 'index'])->name('re.mandates');
    Route::get('/real-estate/mandates/view/{id}', [App\Http\Controllers\RealEstateMandateController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.mandates.show');
    // RE5 (client, 10 Dec): leases and monthly rents
    Route::get('/real-estate/leases', [App\Http\Controllers\RealEstateLeaseController::class, 'index'])->name('re.leases');
    // RE5 repairs (R11, D26-D29): tenants' reports and the repairs, read-only
    // RE9 (D16, D17; D30-D32): reports per region and period, monthly summaries of an agency / owner / tenant (print, CSV)
    // RE6 (D33-D36): construction projects and pre-sales, read-only
    Route::get('/real-estate/projects', [App\Http\Controllers\RealEstateProjectController::class, 'index'])->name('re.projects');
    Route::get('/real-estate/projects/view/{id}', [App\Http\Controllers\RealEstateProjectController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.projects.show');
    Route::get('/real-estate/reports', [App\Http\Controllers\RealEstateReportController::class, 'index'])->name('re.reports');
    Route::get('/real-estate/reports/export', [App\Http\Controllers\RealEstateReportController::class, 'export'])->name('re.reports.export');
    Route::get('/real-estate/reports/summary', [App\Http\Controllers\RealEstateReportController::class, 'summary'])->name('re.reports.summary');
    Route::get('/real-estate/reports/summary/export', [App\Http\Controllers\RealEstateReportController::class, 'summaryExport'])->name('re.reports.summary.export');
    Route::get('/real-estate/repairs', [App\Http\Controllers\RealEstateRepairController::class, 'index'])->name('re.repairs');
    Route::get('/real-estate/repairs/ticket/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'ticket'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.repairs.ticket');
    Route::get('/real-estate/repairs/view/{id}', [App\Http\Controllers\RealEstateRepairController::class, 'repair'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.repairs.show');
    Route::get('/real-estate/leases/view/{id}', [App\Http\Controllers\RealEstateLeaseController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.leases.show');
});
Route::middleware(['permission:realestate-properties,re.properties.edit'])->group(function () {
    Route::post('/real-estate/mandates/{id}/fee', [App\Http\Controllers\RealEstateMandateController::class, 'fee'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.mandates.fee');
    Route::post('/real-estate/mandates/{id}/end', [App\Http\Controllers\RealEstateMandateController::class, 'end'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.mandates.end');
    Route::post('/real-estate/projects/{id}/hide', [App\Http\Controllers\RealEstateProjectController::class, 'hide'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.projects.hide');
    Route::post('/real-estate/leases/{id}/end', [App\Http\Controllers\RealEstateLeaseController::class, 'end'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.leases.end');
    Route::post('/real-estate/leases/{id}/rents/{rentId}', [App\Http\Controllers\RealEstateLeaseController::class, 'settle'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'rentId' => '[A-Za-z0-9_-]{1,140}'])->name('re.leases.settle');
    Route::post('/real-estate/leases/{id}/rents/{rentId}/commission', [App\Http\Controllers\RealEstateLeaseController::class, 'commission'])->where(['id' => '[A-Za-z0-9_-]{1,128}', 'rentId' => '[A-Za-z0-9_-]{1,140}'])->name('re.leases.commission');
});
Route::middleware(['permission:realestate-properties,re.properties.edit'])->group(function () {
    Route::post('/real-estate/properties/{id}/review', [App\Http\Controllers\RealEstatePropertyController::class, 'review'])->name('re.properties.review');
    Route::post('/real-estate/properties/toggle/{id}', [App\Http\Controllers\RealEstatePropertyController::class, 'toggle'])->name('re.properties.toggle');
});
Route::middleware(['permission:realestate-requests,re.requests'])->group(function () {
    Route::get('/real-estate/requests', [App\Http\Controllers\RealEstateController::class, 'requests'])->name('re.requests');
    Route::get('/real-estate/requests/view/{id}', [App\Http\Controllers\RealEstateController::class, 'showRequest'])->name('re.requests.show');
});
// F100 (visit fees): decide a client's no-show report, mark a commission owed on an outside payment received
Route::middleware(['permission:realestate-requests,re.requests.edit'])->group(function () {
    Route::post('/real-estate/requests/{id}/visit-report', [App\Http\Controllers\RealEstateController::class, 'visitReport'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.requests.visit.report');
    Route::post('/real-estate/requests/{id}/visit-commission', [App\Http\Controllers\RealEstateController::class, 'visitCommission'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('re.requests.visit.commission');
});
// Company Owners > Company routes / Handovers (Carpool OF3 c, user 9 Dec): routes between delivery companies
Route::middleware(['permission:company-routes,company.routes'])->group(function () {
    Route::get('/company-routes', [App\Http\Controllers\CompanyRouteController::class, 'index'])->name('company.routes');
    Route::get('/company-routes/view/{id}', [App\Http\Controllers\CompanyRouteController::class, 'show'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('company.routes.show');
    Route::get('/company-handovers', [App\Http\Controllers\CompanyRouteController::class, 'handovers'])->name('company.handovers');
});
Route::middleware(['permission:company-routes,company.routes.edit'])->group(function () {
    Route::post('/company-handovers/{id}/cancel', [App\Http\Controllers\CompanyRouteController::class, 'cancel'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('company.handovers.cancel');
    Route::post('/company-handovers/{id}/delivered', [App\Http\Controllers\CompanyRouteController::class, 'deliver'])->where('id', '[A-Za-z0-9_-]{1,128}')->name('company.handovers.deliver');
});
// Real Estate > Withdrawals (user, 9 Dec): the agencies' withdrawal requests
Route::middleware(['permission:realestate-withdrawals,re.withdrawals'])->group(function () {
    Route::get('/real-estate/withdrawals', [App\Http\Controllers\RealEstateWithdrawalController::class, 'index'])->name('re.withdrawals');
});
Route::middleware(['permission:realestate-withdrawals,re.withdrawals.edit'])->group(function () {
    Route::post('/real-estate/withdrawals/{id}/accept', [App\Http\Controllers\RealEstateWithdrawalController::class, 'accept'])->where('id', 'rew_[0-9]+_[a-z0-9]{10}')->name('re.withdrawals.accept');
    Route::post('/real-estate/withdrawals/{id}/reject', [App\Http\Controllers\RealEstateWithdrawalController::class, 'reject'])->where('id', 'rew_[0-9]+_[a-z0-9]{10}')->name('re.withdrawals.reject');
});
Route::middleware(['permission:realestate-settings,re.settings'])->group(function () {
    Route::get('/real-estate/settings', [App\Http\Controllers\RealEstateController::class, 'settings'])->name('re.settings');
});
Route::middleware(['permission:realestate-settings,re.settings.edit'])->group(function () {
    Route::post('/real-estate/settings', [App\Http\Controllers\RealEstateController::class, 'saveSettings'])->name('re.settings.save');
});

Route::middleware(['permission:subscription-history,subscription.history'])->group(function () {
    Route::get('/subscription-plan/history/{id?}', [App\Http\Controllers\SubscriptionPlanController::class, 'SubscriptionPlanHistory'])->name('subscription.subscriptionPlanHistory');
});

// #113: advert price per day for each zone (same permission as editing adverts)
Route::middleware(['permission:advertisements,advertisements.edit'])->group(function () {
    Route::get('/advertisement-prices', [App\Http\Controllers\AdvertisementPricesController::class, 'index'])->name('advertisement-prices');
});
Route::middleware(['permission:advertisements,advertisements.edit'])->group(function () {
    Route::get('/advertisements/edit/{id}', [App\Http\Controllers\AdvertisementsController::class, 'edit'])->name('advertisements.edit');
});
Route::middleware(['permission:advertisements,advertisements.create'])->group(function () {
    Route::get('/advertisements/create', [App\Http\Controllers\AdvertisementsController::class, 'create'])->name('advertisements.create');
});
Route::middleware(['permission:advertisements,advertisements'])->group(function () {
    Route::get('advertisements', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('advertisements');
});
Route::middleware(['permission:advertisements,advertisements'])->group(function () {
    Route::get('/advertisements/{id}', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('restaurants.advertisements');
});
Route::middleware(['permission:advertisements,advertisements.view'])->group(function () {
    Route::get('/advertisements/view/{id}', [App\Http\Controllers\AdvertisementsController::class, 'view'])->name('advertisements.view');
    Route::get('/advertisement/chat/{id}', [App\Http\Controllers\AdvertisementsController::class, 'chat'])->name('advertisement.chat');
});
Route::middleware(['permission:advertisements-list,advertisements.request'])->group(function () {
    Route::get('advertisements-list/requestes', [App\Http\Controllers\AdvertisementsController::class, 'requested'])->name('advertisements.request');
});

Route::middleware(['permission:deliveryman,deliveryman.edit'])->group(function () {
    Route::get('/deliveryman/edit/{id}', [App\Http\Controllers\DeliverymanController::class, 'edit'])->name('deliveryman.edit');
});
Route::middleware(['permission:deliveryman,deliveryman.create'])->group(function () {
    Route::get('/deliveryman/create', [App\Http\Controllers\DeliverymanController::class, 'create'])->name('deliveryman.create');
});
Route::middleware(['permission:deliveryman,deliveryman'])->group(function () {
    Route::get('deliveryman', [App\Http\Controllers\DeliverymanController::class, 'index'])->name('deliveryman');
});
Route::middleware(['permission:deliveryman,deliveryman'])->group(function () {
    Route::get('restaurant/deliveryman/{id}', [App\Http\Controllers\DeliverymanController::class, 'index'])->name('restaurants.deliveryman');
});


Route::post('/send-ad-notification', [App\Http\Controllers\AdvertisementsController::class, 'sendNotification'])->name('advertisement.sendnotification');

/* Business account requests - APP-SPEC-CUSTOMER-APP.md section 6. The app
 * writes the request; this is the only place one can be approved. */
Route::middleware(['permission:business-account,business-account.list'])->group(function () {
    Route::get('business-accounts', [App\Http\Controllers\BusinessAccountController::class, 'index'])->name('business-accounts');
});

Route::middleware(['permission:pickup-point,pickup-point.list'])->group(function () {
    Route::get('pickup-points', [App\Http\Controllers\PickupPointController::class, 'index'])->name('pickup-points');
    Route::get('/pickup-points/parcels/{id}', [App\Http\Controllers\PickupPointController::class, 'parcels'])->name('pickup-points.parcels');
});
Route::middleware(['permission:pickup-point,pickup-point.create'])->group(function () {
    Route::get('/pickup-points/create', [App\Http\Controllers\PickupPointController::class, 'create'])->name('pickup-points.create');
});
Route::middleware(['permission:pickup-point,pickup-point.edit'])->group(function () {
    Route::get('/pickup-points/edit/{id}', [App\Http\Controllers\PickupPointController::class, 'edit'])->name('pickup-points.edit');
});
/* Point 104 - driver bonuses and levels. */
Route::middleware(['permission:driver-bonus,driver-bonus.list'])->group(function () {
    Route::get('driver-bonuses', [App\Http\Controllers\DriverBonusController::class, 'index'])->name('driver-bonuses');
});
Route::middleware(['permission:driver-bonus,driver-bonus.create'])->group(function () {
    Route::get('/driver-bonuses/create', [App\Http\Controllers\DriverBonusController::class, 'create'])->name('driver-bonuses.create');
});
Route::middleware(['permission:driver-bonus,driver-bonus.edit'])->group(function () {
    Route::get('/driver-bonuses/edit/{id}', [App\Http\Controllers\DriverBonusController::class, 'edit'])->name('driver-bonuses.edit');
});
Route::middleware(['permission:driver-bonus,driver-bonus.settings'])->group(function () {
    Route::get('/driver-bonuses/settings', [App\Http\Controllers\DriverBonusController::class, 'settings'])->name('driver-bonuses.settings');
});
Route::middleware(['permission:driver-bonus,driver-bonus.results'])->group(function () {
    Route::get('/driver-bonuses/results', [App\Http\Controllers\DriverBonusController::class, 'results'])->name('driver-bonuses.results');
});
Route::middleware(['permission:service-group,service-group.list'])->group(function () {
    Route::get('service-groups', [App\Http\Controllers\ServiceGroupController::class, 'index'])->name('service-groups');
});
Route::middleware(['permission:service-group,service-group.create'])->group(function () {
    Route::get('/service-groups/create', [App\Http\Controllers\ServiceGroupController::class, 'create'])->name('service-groups.create');
});
Route::middleware(['permission:service-group,service-group.edit'])->group(function () {
    Route::get('/service-groups/edit/{id}', [App\Http\Controllers\ServiceGroupController::class, 'edit'])->name('service-groups.edit');
});
Route::middleware(['permission:region,region.list'])->group(function () {
    Route::get('region', [App\Http\Controllers\RegionController::class, 'index'])->name('region');
});
Route::middleware(['permission:region,region.create'])->group(function () {
    Route::get('/region/create', [App\Http\Controllers\RegionController::class, 'create'])->name('region.create');
});
Route::middleware(['permission:region,region.edit'])->group(function () {
    Route::get('/region/edit/{id}', [App\Http\Controllers\RegionController::class, 'edit'])->name('region.edit');
});
Route::middleware(['permission:region,region.backfill'])->group(function () {
    Route::get('/region/backfill', [App\Http\Controllers\RegionController::class, 'backfill'])->name('region.backfill');
});

Route::middleware(['permission:carrier,carrier.list'])->group(function () {
    Route::get('carriers', [App\Http\Controllers\CarrierController::class, 'index'])->name('carriers');
});
Route::middleware(['permission:carrier,carrier.create'])->group(function () {
    Route::get('/carriers/create', [App\Http\Controllers\CarrierController::class, 'create'])->name('carriers.create');
});
Route::middleware(['permission:carrier,carrier.edit'])->group(function () {
    Route::get('/carriers/edit/{id}', [App\Http\Controllers\CarrierController::class, 'edit'])->name('carriers.edit');
});

Route::middleware(['permission:zone,zone.list'])->group(function () {
    Route::get('zone', [App\Http\Controllers\ZoneController::class, 'index'])->name('zone');
});
Route::middleware(['permission:zone,zone.create'])->group(function () {
    Route::get('/zone/create', [App\Http\Controllers\ZoneController::class, 'create'])->name('zone.create');
});
Route::middleware(['permission:zone,zone.edit'])->group(function () {
    Route::get('/zone/edit/{id}', [App\Http\Controllers\ZoneController::class, 'edit'])->name('zone.edit');
});

/* Reviewing one holder's uploaded documents - bug report items 24 and 25.
 * One screen parameterised by role, serving providers and workers, which had
 * no document review screen at all. */
Route::middleware(['permission:documents,documents.list'])->group(function () {
    Route::get('documents/review/{role}/{id}', [App\Http\Controllers\DocumentReviewController::class, 'index'])->name('documents.review');
    // Travel (user, 22 Dec): after a decision on a transport company's document, its company follows (approved documents = verified)
    Route::post('documents/review/travel-sync', [App\Http\Controllers\TravelCompanyController::class, 'documentSync'])->middleware('throttle:60,1')->name('tr.companies.docsync');
    Route::post('documents/review/rental-sync', [App\Http\Controllers\RentalCompanyController::class, 'documentSync'])->middleware('throttle:60,1')->name('rm.companies.docsync');
});
Route::middleware(['permission:documents,documents.list'])->group(function () {
    Route::get('documents', [App\Http\Controllers\DocumentController::class, 'index'])->name('documents');
});
Route::middleware(['permission:documents,documents.create'])->group(function () {
    Route::get('/documents/create', [App\Http\Controllers\DocumentController::class, 'create'])->name('documents.create');
});
Route::middleware(['permission:documents,documents.edit'])->group(function () {
    Route::get('/documents/edit/{id}', [App\Http\Controllers\DocumentController::class, 'edit'])->name('documents.edit');
});


Route::middleware(['permission:owners,owner.list'])->group(function () {
    Route::get('/owners', [App\Http\Controllers\OwnerController::class, 'index'])->name('owners');
});
Route::middleware(['permission:approve_owners,approve.owner.list'])->group(function () {
    Route::get('/owners/approved', [App\Http\Controllers\OwnerController::class, 'index'])->name('owners.approved');
});
Route::middleware(['permission:pending_owners,pending.owner.list'])->group(function () {
    Route::get('/owners/pending', [App\Http\Controllers\OwnerController::class, 'index'])->name('owners.pending');
});
Route::middleware(['permission:owners,owner.create'])->group(function () {
    Route::get('/owners/create', [App\Http\Controllers\OwnerController::class, 'create'])->name('owners.create');
});
Route::middleware(['permission:owners,owner.edit'])->group(function () {
    Route::get('/owners/edit/{id}', [App\Http\Controllers\OwnerController::class, 'edit'])->name('owners.edit');
});
Route::middleware(['permission:owners,owner.view'])->group(function () {
    Route::get('/owners/view/{id}', [App\Http\Controllers\OwnerController::class, 'view'])->name('owners.view');
    Route::get('/owners/carrier/{id}', [App\Http\Controllers\OwnerController::class, 'carrier'])->name('owners.carrier');
});
Route::middleware(['permission:owners-document,owner.document.list'])->group(function () {
    Route::get('/owners/document/{id}', [App\Http\Controllers\OwnerController::class, 'ownerDocuments'])->name('owners.document');
});
Route::middleware(['permission:owners-document,owner.document.edit'])->group(function () {
    Route::get('/owners/document/upload/{ownerId}/{id}', [App\Http\Controllers\OwnerController::class, 'ownerDocumentUpload'])->name('owners.document.upload');
});
Route::middleware(['permission:owners-wallet-transaction,owner.wallet.list'])->group(function () {
    Route::get('/walletTransaction/owner', [App\Http\Controllers\TransactionController::class, 'ownerWalletTranscation'])->name('walletTransaction.owner');
});
Route::middleware(['permission:owners-wallet-transaction,owner.wallet.list'])->group(function () {
    Route::get('/walletTransaction/owner/{id}', [App\Http\Controllers\TransactionController::class, 'ownerWalletTranscation'])->name('owners.walletTransaction');
});
Route::middleware(['permission:payout-request-owner,payout-request.owner'])->group(function () {
    Route::get('/payoutRequests/owners', [App\Http\Controllers\PayoutRequestController::class, 'owner'])->name('payoutRequests.owners');
    Route::get('/payoutRequests/owners/{id}', [App\Http\Controllers\PayoutRequestController::class, 'owner'])->name('payoutRequests.owners.view');
});
Route::get('/rides/owners/{ownerId}', [App\Http\Controllers\RideController::class, 'ownerRides'])->name('owner.rides');
Route::get('owner/rentalorders/{id}', [App\Http\Controllers\RentalController::class, 'rentalOrdersOwner'])->name('rental.orders.owner');
Route::middleware(['permission:orders,orders'])->group(function () {
    Route::get('owner/orders/{id}', [App\Http\Controllers\OrderController::class, 'ownerOrderList'])->name('orders.owner');
});
Route::get('owner/parcelorders/{id}', [App\Http\Controllers\ParcelController::class, 'parcelOrdersOwners'])->name('parcel_orders.owner');

Route::middleware(['permission:drivers,drivers'])->group(function () {
    Route::get('/owner/drivers/{id}', [App\Http\Controllers\OwnerController::class, 'driverList'])->name('owner.driver.list');
});

Route::middleware(['permission:pos,pos.view'])->group(function () {
    Route::get('point-of-sale', [App\Http\Controllers\POSController::class, 'pointOfSale'])->name('pos');
});
Route::middleware(['permission:pos,pos.order'])->group(function () {
    Route::get('pos-orders', [App\Http\Controllers\POSController::class, 'posOrder'])->name('pos.order');
});

Route::any('add-to-cart', [App\Http\Controllers\ProductController::class, 'addToCart'])->name('add-to-cart');
Route::any('cart-remove/{index}', [App\Http\Controllers\ProductController::class, 'remove'])->name('cart.remove');
Route::any('cart-update', [App\Http\Controllers\ProductController::class, 'update'])->name('cart.update');
Route::any('cart-addon-update', [App\Http\Controllers\ProductController::class, 'addonUpdate'])->name('cart.addon-update');
Route::post('/clear-cart', function () {
    session()->forget('cart');
    return response()->json(['success' => true]);
})->name('clear.cart');
Route::get('/get-session-cart', function () {
    return response()->json(session('cart', []));
});

Route::middleware(['permission:bulk_import_products,bulk_import_products'])->group(function () {
    Route::get('/bulk-import-products', [App\Http\Controllers\BulkImportProductsController::class, 'index'])->name('bulk_import_products');
});
Route::middleware(['permission:bulk_import_products,bulk_import_products.edit'])->group(function () {
    Route::get('/bulk-import-product/edit/{id}', [App\Http\Controllers\BulkImportProductsController::class, 'edit'])->name('bulk_import_products.edit');
});

Route::middleware(['permission:employee,employee'])->group(function () {
    Route::get('employee', [App\Http\Controllers\EmployeeController::class, 'index'])->name('employee');
}); 
Route::middleware(['permission:employee,employee'])->group(function () {
    Route::get('stores/employee/{id}', [App\Http\Controllers\EmployeeController::class, 'index'])->name('stores.employee');
});

Route::middleware(['permission:supportHistory,supportHistory.list'])->group(function () {
        Route::get('/support', [App\Http\Controllers\SupportHistoryController::class, 'index'])->name('users.support');
});
Route::middleware(['permission:drivers,drivers.chat'])->group(function () {
    Route::get('/drivers/chat/{id}', [App\Http\Controllers\DriverController::class, 'driverChat'])->name('drivers.chat');
});
Route::post('send-notification', [App\Http\Controllers\NotificationController::class, 'sendNotification'])->name('send-notification');
Route::middleware(['permission:vendors,vendors.chat'])->group(function () {
    Route::get('/vendors/chat/{id}', [App\Http\Controllers\VendorController::class, 'vendorChat'])->name('vendors.chat');
});
Route::middleware(['permission:users,users.chat'])->group(function () {
    Route::get('/users/chat/{id}', [App\Http\Controllers\UserController::class, 'userChat'])->name('users.chat');
});
Route::middleware(['permission:providers,providers.chat'])->group(function () {
    Route::get('/provider/chat/{id}', [App\Http\Controllers\ProvidersController::class, 'providerChat'])->name('providers.chat');
});
Route::middleware(['permission:ondemand-workers,ondemand.workers.chat'])->group(function () {
    Route::get('/worker/chat/{id}', [App\Http\Controllers\OnDemandServiceController::class, 'workerChat'])->name('ondemand.workers.chat');
});
/* F37: the system log of the admin panel (page and export: permission system-log; the browser's
 * Firestore writes are sent to system-log.record by every signed-in admin page). */
Route::post('system-log/record', [App\Http\Controllers\SystemLogController::class, 'record'])->name('system-log.record');
Route::middleware(['permission:system-log,system-log'])->group(function () {
    Route::get('system-log', [App\Http\Controllers\SystemLogController::class, 'index'])->name('system-log');
    Route::get('system-log/export', [App\Http\Controllers\SystemLogController::class, 'export'])->name('system-log.export');
});
/* Spideli Finance - admin Phase A: settings, platform accounts, ledger,
 * four-eyes approvals and the audit log (docs/FINANCE-ADMIN-PHASE-A.md). */
Route::middleware(['permission:finance-settings,finance.settings'])->group(function () {
    Route::get('finance/settings', [App\Http\Controllers\FinanceController::class, 'settings'])->name('finance.settings');
    Route::get('finance/settings/{doc}', [App\Http\Controllers\FinanceController::class, 'settingsEdit'])->name('finance.settings.edit');
});
Route::middleware(['permission:finance-settings,finance.settings.edit'])->group(function () {
    Route::post('finance/settings/{doc}', [App\Http\Controllers\FinanceController::class, 'settingsUpdate'])->name('finance.settings.update');
    Route::post('finance/settings/{doc}/service/{regionId}', [App\Http\Controllers\FinanceController::class, 'settingsService'])->name('finance.settings.service');   // F36
    Route::post('finance/four-eyes', [App\Http\Controllers\FinanceController::class, 'fourEyesUpdate'])->name('finance.four-eyes.update');
    Route::post('finance/regions/{regionId}/seed', [App\Http\Controllers\FinanceController::class, 'seedRegion'])->name('finance.regions.seed');
});
/* Region Management switches Finance on for a region and asks for its first settings. */
Route::middleware(['permission:region,region.edit'])->group(function () {
    Route::post('region/{regionId}/finance-seed', [App\Http\Controllers\FinanceController::class, 'seedRegion'])->name('region.finance.seed');
});
Route::middleware(['permission:finance-settings,finance.platform-accounts.create'])->group(function () {
    Route::post('finance/platform-accounts', [App\Http\Controllers\FinanceController::class, 'platformAccountStore'])->name('finance.platform-accounts.store');
});
/* Spideli Finance home (spec 6.1): every admin with a Finance permission; each tile checks its own. */
/* Daily bank reconciliation (spec 6.5.3), Finance: ledger > Bank reconciliation. */
Route::middleware(['permission:finance-ledger,finance.reconcile'])->group(function () {
    Route::get('finance/reconciliation', [App\Http\Controllers\FinanceReconciliationController::class, 'index'])->name('finance.reconciliation');
    Route::post('finance/reconciliation', [App\Http\Controllers\FinanceReconciliationController::class, 'save'])->name('finance.reconciliation.save');
});
Route::get('finance', [App\Http\Controllers\FinanceDashboardController::class, 'index'])->name('finance.dashboard');
Route::middleware(['permission:finance-ledger,finance.ledger'])->group(function () {
    Route::get('finance/ledger', [App\Http\Controllers\FinanceController::class, 'ledger'])->name('finance.ledger');
    Route::get('finance/statements', [App\Http\Controllers\FinanceStatementsController::class, 'index'])->name('finance.statements');   // F22, same permission as the ledger
    Route::get('finance/ledger-export.csv', [App\Http\Controllers\FinanceController::class, 'ledgerExport'])->name('finance.ledger.export');
    Route::get('finance/ledger/{txId}', [App\Http\Controllers\FinanceController::class, 'ledgerShow'])->name('finance.ledger.show')->where('txId', '[A-Za-z0-9_\-]+');
    Route::get('finance/approvals', [App\Http\Controllers\FinanceController::class, 'approvals'])->name('finance.approvals');
});
Route::middleware(['permission:finance-ledger,finance.ledger.reverse'])->group(function () {
    Route::post('finance/ledger/{txId}/reverse', [App\Http\Controllers\FinanceController::class, 'ledgerReverse'])->name('finance.ledger.reverse')->where('txId', '[A-Za-z0-9_\-]+');
});
Route::middleware(['permission:finance-ledger,finance.ledger.adjust'])->group(function () {
    Route::get('finance/adjustments/create', [App\Http\Controllers\FinanceController::class, 'adjustCreate'])->name('finance.adjust.create');
    Route::post('finance/adjustments', [App\Http\Controllers\FinanceController::class, 'adjustStore'])->name('finance.adjust.store');
});
Route::middleware(['permission:finance-ledger,finance.ledger.approve'])->group(function () {
    Route::post('finance/approvals/{id}/approve', [App\Http\Controllers\FinanceController::class, 'approve'])->name('finance.approvals.approve');
    Route::post('finance/approvals/{id}/reject', [App\Http\Controllers\FinanceController::class, 'reject'])->name('finance.approvals.reject');
});
Route::middleware(['permission:finance-audit,finance.audit'])->group(function () {
    Route::get('finance/audit', [App\Http\Controllers\FinanceController::class, 'audit'])->name('finance.audit');
});

/* Spideli Finance - admin Phase B: customers and restrictions, KYC review,
 * gateway receipts and the payout queues (docs/FINANCE-ADMIN-PHASE-B.md). */
Route::middleware(['permission:finance-customers,finance.customers'])->group(function () {
    Route::get('finance/customers', [App\Http\Controllers\FinanceDeskController::class, 'customers'])->name('finance.customers');
    Route::get('finance/customers/{uid}', [App\Http\Controllers\FinanceDeskController::class, 'customer'])->name('finance.customers.show');
    Route::post('finance/customers/{uid}/credit-score', [App\Http\Controllers\FinanceDeskController::class, 'creditScore'])->name('finance.customers.credit-score');
});
Route::middleware(['permission:finance-customers,finance.customers.restrict'])->group(function () {
    Route::post('finance/customers/{uid}/restrict', [App\Http\Controllers\FinanceDeskController::class, 'restrict'])->name('finance.customers.restrict');
    Route::post('finance/customers/{uid}/lift', [App\Http\Controllers\FinanceDeskController::class, 'lift'])->name('finance.customers.lift');
});
Route::middleware(['permission:finance-customers,finance.customers.two-step'])->group(function () {
    /* Remove a customer's second factors after an identity check (spec 6.3). */
    Route::post('finance/customers/{uid}/reset-two-step', [App\Http\Controllers\FinanceDeskController::class, 'resetTwoStep'])->name('finance.customers.reset-two-step');
});
Route::middleware(['permission:finance-kyc,finance.kyc'])->group(function () {
    Route::get('finance/kyc', [App\Http\Controllers\FinanceDeskController::class, 'kycQueue'])->name('finance.kyc');
    Route::get('finance/kyc/{id}', [App\Http\Controllers\FinanceDeskController::class, 'kycShow'])->name('finance.kyc.show');
});
Route::middleware(['permission:finance-kyc,finance.kyc.decide'])->group(function () {
    Route::post('finance/kyc/{id}/documents/{docId}', [App\Http\Controllers\FinanceDeskController::class, 'kycDocument'])->name('finance.kyc.document');
    Route::post('finance/kyc/{id}/{action}', [App\Http\Controllers\FinanceDeskController::class, 'kycAction'])->name('finance.kyc.action')->where('action', 'start|info|approve|reject');
});
Route::middleware(['permission:finance-payments,finance.payments'])->group(function () {
    Route::get('finance/payments', [App\Http\Controllers\FinanceDeskController::class, 'payments'])->name('finance.payments');
    // F11: the partners' withdrawal requests (Partner Panel)
    Route::get('finance/partner-withdrawals', [App\Http\Controllers\FinanceInsuranceController::class, 'partnerWithdrawals'])->name('finance.partner_withdrawals');
    Route::get('finance/payments/{kind}/{id}', [App\Http\Controllers\FinanceDeskController::class, 'paymentShow'])->name('finance.payments.show')->where('kind', 'withdrawals|transfers|bills|receipts');
});
Route::middleware(['permission:finance-payments,finance.payments.process'])->group(function () {
    Route::post('finance/partner-withdrawals/{wid}/{action}', [App\Http\Controllers\FinanceInsuranceController::class, 'partnerWithdrawalAction'])->name('finance.partner_withdrawals.action')
        ->where(['wid' => '[A-Za-z0-9_-]+', 'action' => 'pay|reject']);   // F11
    Route::post('finance/payments/{kind}/{id}/{action}', [App\Http\Controllers\FinanceDeskController::class, 'paymentAction'])->name('finance.payments.action')->where('kind', 'withdrawals|transfers|bills|receipts');
});

/* Spideli Finance - admin Phase C: collective savings, tontines, member loans
 * (docs/FINANCE-ADMIN-PHASE-C.md). Daily jobs: finance:daily, finance:close-votes. */
Route::middleware(['permission:finance-groups,finance.groups'])->group(function () {
    Route::get('finance/savings', [App\Http\Controllers\FinanceGroupsController::class, 'savings'])->name('finance.savings');
    Route::get('finance/savings/{id}', [App\Http\Controllers\FinanceGroupsController::class, 'saving'])->name('finance.savings.show');
    Route::get('finance/tontines', [App\Http\Controllers\FinanceGroupsController::class, 'tontines'])->name('finance.tontines');
    Route::get('finance/tontines/{id}', [App\Http\Controllers\FinanceGroupsController::class, 'tontine'])->name('finance.tontines.show');
    Route::get('finance/loans', [App\Http\Controllers\FinanceGroupsController::class, 'loans'])->name('finance.loans');
    Route::get('finance/loans-blacklist', [App\Http\Controllers\FinanceGroupsController::class, 'blacklist'])->name('finance.loans.blacklist');   // F24
    Route::get('finance/loans/{id}', [App\Http\Controllers\FinanceGroupsController::class, 'loan'])->name('finance.loans.show');
    Route::get('finance/loans/{id}/guarantor-signature', [App\Http\Controllers\FinanceGroupsController::class, 'guarantorSignature'])->name('finance.loans.guarantor_signature');   // F15
});
Route::middleware(['permission:finance-groups,finance.groups.manage'])->group(function () {
    Route::post('finance/savings/{id}/{action}', [App\Http\Controllers\FinanceGroupsController::class, 'savingAction'])->name('finance.savings.action')
        ->where('action', 'pay-withdrawal|refuse-withdrawal|cancel|complete|keep');
    Route::post('finance/tontines/{id}/{action}', [App\Http\Controllers\FinanceGroupsController::class, 'tontineAction'])->name('finance.tontines.action')
        ->where('action', 'approve-payout|suspend|resume|waive-penalty|dispute');
    Route::post('finance/loans-blacklist/{id}/lift', [App\Http\Controllers\FinanceGroupsController::class, 'blacklistLift'])->name('finance.loans.blacklist.lift')->where('id', '[A-Za-z0-9_-]+');   // F24
    Route::post('finance/loans/{id}/{action}', [App\Http\Controllers\FinanceGroupsController::class, 'loanAction'])->name('finance.loans.action')
        ->where('action', 'review|assessment|approve-public|open-vote|reject|close-vote|default|refund|pay-lenders|sweep');
});

/* Spideli Finance - admin Phase D1: investment funds, unit prices, orders and
 * customer reports (docs/FINANCE-ADMIN-PHASE-D.md). */
Route::middleware(['permission:finance-investments,finance.investments'])->group(function () {
    Route::get('finance/investments', [App\Http\Controllers\FinanceInvestmentsController::class, 'index'])->name('finance.investments');
    Route::get('finance/investments/reports', [App\Http\Controllers\FinanceInvestmentsController::class, 'reports'])->name('finance.investments.reports');
    Route::get('finance/investments/reports/{id}/file', [App\Http\Controllers\FinanceInvestmentsController::class, 'reportFile'])->name('finance.investments.reports.file');
    Route::get('finance/investments/{id}', [App\Http\Controllers\FinanceInvestmentsController::class, 'show'])->name('finance.investments.show');
    Route::get('finance/investments/{id}/document/{index}', [App\Http\Controllers\FinanceInvestmentsController::class, 'document'])->name('finance.investments.document')->where('index', '[0-9]+');
});
Route::middleware(['permission:finance-investments,finance.investments.manage'])->group(function () {
    Route::get('finance/investments-new', [App\Http\Controllers\FinanceInvestmentsController::class, 'create'])->name('finance.investments.create');
    Route::post('finance/investments-new', [App\Http\Controllers\FinanceInvestmentsController::class, 'save'])->name('finance.investments.store');
    Route::get('finance/investments/{id}/edit', [App\Http\Controllers\FinanceInvestmentsController::class, 'edit'])->name('finance.investments.edit');
    Route::post('finance/investments/{id}/edit', [App\Http\Controllers\FinanceInvestmentsController::class, 'save'])->name('finance.investments.update');
    Route::post('finance/investments/reports', [App\Http\Controllers\FinanceInvestmentsController::class, 'reportStore'])->name('finance.investments.reports.store');
    Route::post('finance/investments/{id}/{action}', [App\Http\Controllers\FinanceInvestmentsController::class, 'action'])->name('finance.investments.action')
        ->where('action', 'add-price|revalue|execute-subscriptions|refuse-subscription|execute-redemptions|refuse-redemption|settle|settle-due');
});

/* Spideli Finance - admin Phase D2: insurance partners, products, quotes,
 * policies, renewals, cancellations and claims (docs/FINANCE-ADMIN-PHASE-D.md). */
Route::middleware(['permission:finance-insurance,finance.insurance'])->group(function () {
    Route::get('finance/insurance', [App\Http\Controllers\FinanceInsuranceController::class, 'index'])->name('finance.insurance');
    Route::get('finance/insurance/partners', [App\Http\Controllers\FinanceInsuranceController::class, 'partners'])->name('finance.insurance.partners');
    // F11: the Partner Panel's companies (insurance, finance, project management)
    Route::get('finance/insurance/partners/{id}', [App\Http\Controllers\FinanceInsuranceController::class, 'partner'])->name('finance.insurance.partners.show')->where('id', '[A-Za-z0-9_-]+');
    Route::get('finance/insurance/products', [App\Http\Controllers\FinanceInsuranceController::class, 'products'])->name('finance.insurance.products');
    Route::get('finance/insurance/quotes/{id}', [App\Http\Controllers\FinanceInsuranceController::class, 'quote'])->name('finance.insurance.quotes.show');
    Route::get('finance/insurance/policies/{id}', [App\Http\Controllers\FinanceInsuranceController::class, 'policy'])->name('finance.insurance.policies.show');
    Route::get('finance/insurance/claims/{id}', [App\Http\Controllers\FinanceInsuranceController::class, 'claim'])->name('finance.insurance.claims.show');
    Route::get('finance/insurance/claims/{id}/file/{index}', [App\Http\Controllers\FinanceInsuranceController::class, 'claimFile'])->name('finance.insurance.claims.file')->where('index', '[0-9]+');
    Route::get('finance/insurance/{kind}/{id}/document/{index}', [App\Http\Controllers\FinanceInsuranceController::class, 'document'])->name('finance.insurance.document')
        ->where(['kind' => 'products|quotes|policies', 'index' => '[0-9]+']);
});
Route::middleware(['permission:finance-insurance,finance.insurance.manage'])->group(function () {
    Route::post('finance/insurance/partners', [App\Http\Controllers\FinanceInsuranceController::class, 'partnerSave'])->name('finance.insurance.partners.save');
    Route::post('finance/insurance/partners/{id}/{action}', [App\Http\Controllers\FinanceInsuranceController::class, 'partnerAction'])->name('finance.insurance.partners.action')
        ->where(['id' => '[A-Za-z0-9_-]+', 'action' => 'document|verify|active|commission']);   // F11
    Route::get('finance/insurance/products-new', [App\Http\Controllers\FinanceInsuranceController::class, 'productCreate'])->name('finance.insurance.products.create');
    Route::post('finance/insurance/products-new', [App\Http\Controllers\FinanceInsuranceController::class, 'productSave'])->name('finance.insurance.products.store');
    Route::get('finance/insurance/products/{id}/edit', [App\Http\Controllers\FinanceInsuranceController::class, 'productEdit'])->name('finance.insurance.products.edit');
    Route::post('finance/insurance/products/{id}/edit', [App\Http\Controllers\FinanceInsuranceController::class, 'productSave'])->name('finance.insurance.products.update');
    Route::post('finance/insurance/quotes/{id}/{action}', [App\Http\Controllers\FinanceInsuranceController::class, 'quoteAction'])->name('finance.insurance.quotes.action')->where('action', 'price|refuse');
    Route::post('finance/insurance/policies/{id}/{action}', [App\Http\Controllers\FinanceInsuranceController::class, 'policyAction'])->name('finance.insurance.policies.action')
        ->where('action', 'activate|refuse|start-renewal|renewal-premium|renew|cancel|keep');
    Route::post('finance/insurance/claims/{id}/{action}', [App\Http\Controllers\FinanceInsuranceController::class, 'claimAction'])->name('finance.insurance.claims.action')
        ->where('action', 'review|request-info|approve|pay|reject');
});

/* Spideli Finance - admin Phase D3a: project financing review, financial
 * resources, investment opportunities (docs/FINANCE-ADMIN-PHASE-D.md). */
Route::middleware(['permission:finance-financing,finance.financing'])->group(function () {
    Route::get('finance/financing', [App\Http\Controllers\FinanceFinancingController::class, 'index'])->name('finance.financing');
    Route::get('finance/financing/applications/{id}', [App\Http\Controllers\FinanceFinancingController::class, 'application'])->name('finance.financing.show');
    Route::get('finance/financing/documents/{id}/file', [App\Http\Controllers\FinanceFinancingController::class, 'documentFile'])->name('finance.financing.document');
    Route::get('finance/financing/resources', [App\Http\Controllers\FinanceFinancingController::class, 'resources'])->name('finance.financing.resources');
    Route::get('finance/financing/resources/{id}/file', [App\Http\Controllers\FinanceFinancingController::class, 'resourceFile'])->name('finance.financing.resources.file');
    Route::get('finance/financing/opportunities', [App\Http\Controllers\FinanceFinancingController::class, 'opportunities'])->name('finance.financing.opportunities');
    Route::get('finance/financing/opportunities/{id}', [App\Http\Controllers\FinanceFinancingController::class, 'opportunity'])->name('finance.financing.opportunities.show');
    Route::get('finance/financing/opportunities/{id}/document/{index}', [App\Http\Controllers\FinanceFinancingController::class, 'opportunityDocument'])->name('finance.financing.opportunities.document')->where('index', '[0-9]+');
});
Route::middleware(['permission:finance-financing,finance.financing.manage'])->group(function () {
    Route::post('finance/financing/applications/{id}/{action}', [App\Http\Controllers\FinanceFinancingController::class, 'applicationAction'])->name('finance.financing.action')
        ->where('action', 'review|request-info|approve|reject|fund|close|note|document');
    Route::post('finance/financing/resources', [App\Http\Controllers\FinanceFinancingController::class, 'resourceSave'])->name('finance.financing.resources.save');
    Route::get('finance/financing/opportunities-new', [App\Http\Controllers\FinanceFinancingController::class, 'opportunityForm'])->name('finance.financing.opportunities.create');
    Route::post('finance/financing/opportunities-new', [App\Http\Controllers\FinanceFinancingController::class, 'opportunitySave'])->name('finance.financing.opportunities.store');
    Route::get('finance/financing/opportunities/{id}/edit', [App\Http\Controllers\FinanceFinancingController::class, 'opportunityForm'])->name('finance.financing.opportunities.edit');
    Route::post('finance/financing/opportunities/{id}/edit', [App\Http\Controllers\FinanceFinancingController::class, 'opportunitySave'])->name('finance.financing.opportunities.update');
    Route::post('finance/financing/opportunities/{id}/{action}', [App\Http\Controllers\FinanceFinancingController::class, 'opportunityAction'])->name('finance.financing.opportunities.action')
        ->where('action', 'share|notify-matches');
});

/* Spideli Finance - admin Phase D3b: markets and content - indicators,
 * exchange rates, securities, IPOs, collections, news, billers (docs/FINANCE-ADMIN-PHASE-D.md). */
Route::middleware(['permission:finance-content,finance.content'])->group(function () {
    Route::get('finance/content', [App\Http\Controllers\FinanceContentController::class, 'index'])->name('finance.content');
    Route::get('finance/content/import/{what}/template', [App\Http\Controllers\FinanceContentController::class, 'template'])->name('finance.content.template')->where('what', 'indicators|rates|prices');
});
Route::middleware(['permission:finance-content,finance.content.manage'])->group(function () {
    Route::get('finance/content/{kind}/new', [App\Http\Controllers\FinanceContentController::class, 'form'])->name('finance.content.create')->where('kind', 'indicators|securities|ipos|collections|news|billers');
    Route::post('finance/content/{kind}/new', [App\Http\Controllers\FinanceContentController::class, 'save'])->name('finance.content.store')->where('kind', 'indicators|securities|ipos|collections|news|billers');
    Route::get('finance/content/{kind}/{id}/edit', [App\Http\Controllers\FinanceContentController::class, 'form'])->name('finance.content.edit')->where('kind', 'indicators|securities|ipos|collections|news|billers');
    Route::post('finance/content/{kind}/{id}/edit', [App\Http\Controllers\FinanceContentController::class, 'save'])->name('finance.content.update')->where('kind', 'indicators|securities|ipos|collections|news|billers');
    Route::post('finance/content/rates', [App\Http\Controllers\FinanceContentController::class, 'rateAdd'])->name('finance.content.rates.add');
    Route::post('finance/content/rates/{pair}/unfix', [App\Http\Controllers\FinanceContentController::class, 'rateUnfix'])->name('finance.content.rates.unfix');
    // F47: the fxapi.app feed: turn on / off, fetch now
    Route::post('finance/content/rates-feed/{action}', [App\Http\Controllers\FinanceContentController::class, 'rateFeed'])->name('finance.content.rates.feed')->where('action', 'on|off|run');
    Route::post('finance/content/import/{what}', [App\Http\Controllers\FinanceContentController::class, 'import'])->name('finance.content.import')->where('what', 'indicators|rates|prices');
    // F56: the World Bank feed of economic indicators: save (indicators, on / off), fetch now
    Route::post('finance/content/worldbank/{action}', [App\Http\Controllers\FinanceContentController::class, 'worldBank'])->name('finance.content.worldbank')->where('action', 'save|run');
});

/* Spideli Finance - admin Phase D4: support tickets and reports (docs/FINANCE-ADMIN-PHASE-D.md). */
Route::middleware(['permission:finance-tickets,finance.tickets'])->group(function () {
    Route::get('finance/tickets', [App\Http\Controllers\FinanceSupportController::class, 'tickets'])->name('finance.tickets');
    Route::get('finance/tickets/{id}', [App\Http\Controllers\FinanceSupportController::class, 'ticket'])->name('finance.tickets.show')->where('id', '(?!new$)[A-Za-z0-9]+');
});
Route::middleware(['permission:finance-tickets,finance.tickets.manage'])->group(function () {
    Route::get('finance/tickets-new', [App\Http\Controllers\FinanceSupportController::class, 'ticketForm'])->name('finance.tickets.create');
    Route::post('finance/tickets-new', [App\Http\Controllers\FinanceSupportController::class, 'ticketStore'])->name('finance.tickets.store');
    Route::post('finance/tickets/{id}/{action}', [App\Http\Controllers\FinanceSupportController::class, 'ticketAction'])->name('finance.tickets.action')->where('action', 'message|update|resolve|close|reopen');
});
Route::middleware(['permission:finance-reports,finance.reports'])->group(function () {
    Route::get('finance/reports', [App\Http\Controllers\FinanceSupportController::class, 'reports'])->name('finance.reports');
    Route::get('finance/reports/{section}.csv', [App\Http\Controllers\FinanceSupportController::class, 'reportExport'])->name('finance.reports.export');
});
