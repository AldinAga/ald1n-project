<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountSessionController;
use App\Http\Controllers\AfterSalesAttachmentController;
use App\Http\Controllers\AfterSalesController;
use App\Http\Controllers\Admin\AfterSalesController as AdminAfterSalesController;
use App\Http\Controllers\Admin\AfterSalesActionController as AdminAfterSalesActionController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\BankAccountController;
use App\Http\Controllers\Admin\CatalogDictionaryController;
use App\Http\Controllers\Admin\BrandManagerController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CustomerPortalController as AdminCustomerPortalController;
use App\Http\Controllers\Admin\DataQualityController;
use App\Http\Controllers\Admin\ExchangeRateController;
use App\Http\Controllers\Admin\FieldOperationsController;
use App\Http\Controllers\Admin\FieldServiceTeamController;
use App\Http\Controllers\Admin\FieldWorkOrderPartController;
use App\Http\Controllers\Admin\ServicePartController;
use App\Http\Controllers\Admin\ServicePartSupplierController;
use App\Http\Controllers\Admin\ServicePartPurchaseRequestController;
use App\Http\Controllers\Admin\CourierServiceController;
use App\Http\Controllers\Admin\DirectSaleController;
use App\Http\Controllers\Admin\DocumentSettingsController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderDocumentController as AdminOrderDocumentController;
use App\Http\Controllers\Admin\OrderEmailSettingsController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ManagementReportController;
use App\Http\Controllers\Admin\ReportScheduleController;
use App\Http\Controllers\Admin\SubagentSalesReportController;
use App\Http\Controllers\Admin\ReceivablesController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderShipmentController as AdminOrderShipmentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductBulkController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductPurchaseCostController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\PortalConversationController as AdminPortalConversationController;
use App\Http\Controllers\Admin\SiteAppearanceController;
use App\Http\Controllers\Admin\StockAdjustmentController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\TurnstileSettingsController;
use App\Http\Controllers\Admin\SettingsHubController;
use App\Http\Controllers\Admin\ModuleSettingsController;
use App\Http\Controllers\Admin\PublicMerchantSettingsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserGroupController;
use App\Http\Controllers\Admin\WarrantyController as AdminWarrantyController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleWebAuthController;
use App\Http\Controllers\Auth\CustomerActivationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CommissionController as UserCommissionController;
use App\Http\Controllers\CommissionStatementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDeliveryController;
use App\Http\Controllers\OrderDocumentController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\OrderShipmentProofController;
use App\Http\Controllers\PortalConversationController;
use App\Http\Controllers\ProductMediaController;
use App\Http\Controllers\ProductMediaDownloadController;
use App\Http\Controllers\FieldWorkOrderAttachmentController;
use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

// The public catalogue/cart remain browseable without sign-in; sale requires
// an active registered Kupac. Registration uses verified-email activation.
// Isolated public retail namespace, OFF until complete checkout/post-order release gates.
// Internal /catalog, /orders and /admin/* remain behind their existing auth/permission middleware.
// Token-protected partner feed (classified ads). Not part of the public shop.
Route::get('/feed/trazimnudim.json', [\App\Http\Controllers\AdFeedController::class, 'trazimnudim'])
    ->middleware('throttle:ad-feed')->name('ad-feed.trazimnudim');

// For public files that must not start a session or send any cookie.
$cookieless = [
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    // Laravel 13 web group CSRF middleware (adds the XSRF-TOKEN cookie).
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
];

// Public Meta catalog feed and its JPEG images; 404 while the storefront is OFF.
Route::get('/feed/meta-catalog.csv', [\App\Http\Controllers\MetaCatalogController::class, 'csv'])
    ->middleware('throttle:public-shop-browse')->withoutMiddleware($cookieless)->name('meta-catalog.feed');
Route::get('/feed/slika/{image}-{v}.jpg', [\App\Http\Controllers\MetaCatalogController::class, 'image'])
    ->whereNumber('image')->where('v', '[a-f0-9]{12}')
    ->middleware('throttle:public-shop-images')->withoutMiddleware($cookieless)->name('meta-catalog.image');

Route::name('public-shop.')->group(function () use ($cookieless): void {
    Route::get('/katalog',[\App\Http\Controllers\PublicShopController::class, 'catalog'])->middleware('throttle:public-shop-browse')->name('catalog');
    Route::get('/katalog/slika/{image}', [\App\Http\Controllers\PublicShopController::class, 'media'])
        ->whereNumber('image')->middleware('throttle:public-shop-images')
        ->withoutMiddleware($cookieless)->name('media');
    Route::get('/katalog/{slug}', [\App\Http\Controllers\PublicShopController::class, 'show'])->middleware('throttle:public-shop-browse')->name('show');
    Route::get('/korpa', [\App\Http\Controllers\PublicShopController::class, 'cart'])->middleware('throttle:public-shop-browse')->name('cart');
    Route::get('/porucivanje', [\App\Http\Controllers\PublicCheckoutController::class, 'form'])
        ->middleware('throttle:public-shop-browse')->name('checkout');
    Route::post('/porucivanje', [\App\Http\Controllers\PublicCheckoutController::class, 'store'])
        ->middleware('throttle:public-shop-checkout')->name('checkout.submit');
    Route::get('/porudzbina/{token}', [\App\Http\Controllers\PublicOrderAccessController::class, 'show'])
        ->where('token','[a-f0-9]{64}')->middleware('throttle:public-shop-private')->name('order.show');
    Route::get('/porudzbina/{token}/dokument/{document}', [\App\Http\Controllers\PublicOrderAccessController::class, 'document'])
        ->where('token','[a-f0-9]{64}')->whereNumber('document')
        ->middleware('throttle:public-shop-private')->name('order.document');
    Route::get('/porudzbina/{token}/garancija/{issuance}', [\App\Http\Controllers\PublicOrderAccessController::class, 'warranty'])
        ->where('token','[a-f0-9]{64}')->whereNumber('issuance')
        ->middleware('throttle:public-shop-private')->name('order.warranty');

    Route::post('/korpa/dodaj/{product}', [\App\Http\Controllers\PublicShopController::class, 'add'])
        ->whereNumber('product')->middleware('throttle:public-shop-cart-write')->name('cart.add');
    Route::patch('/korpa/{product}', [\App\Http\Controllers\PublicShopController::class, 'update'])
        ->whereNumber('product')->middleware('throttle:public-shop-cart-write')->name('cart.update');
    Route::delete('/korpa/{product}', [\App\Http\Controllers\PublicShopController::class, 'remove'])
        ->whereNumber('product')->middleware('throttle:public-shop-cart-write')->name('cart.remove');
    // Sitemap for crawlers: no session or cookies; own limiter key.
    Route::get('/sitemap.xml', [\App\Http\Controllers\PublicShopController::class, 'sitemap'])
        ->middleware('throttle:20,1,sitemap')
        ->withoutMiddleware($cookieless)
        ->name('sitemap');
    // Scriptless theme choice for the storefront and legal pages. Only sets
    // a first-party preference cookie; independent of the storefront switch.
    Route::post('/tema', \App\Http\Controllers\PublicThemeController::class)
        ->middleware('throttle:public-shop-theme')->name('theme');
});

// Static legal information pages. Always available (merchant settings need
// their HTTPS URLs before opening) and independent of the storefront switch.
// GET only, no shop data, outside the public-shop.* namespace.
Route::get('/pravne-informacije', [\App\Http\Controllers\PublicLegalPageController::class, 'index'])
    ->middleware('throttle:public-shop-browse')->name('legal.index');
foreach (\App\Support\PublicLegalTemplates::PAGES as $legalKey => $legalPage) {
    Route::get('/'.$legalPage['slug'], [\App\Http\Controllers\PublicLegalPageController::class, 'show'])
        ->defaults('page', $legalKey)
        ->middleware('throttle:public-shop-browse')->name('legal.'.$legalKey);
}

// Brisanje naloga (Google Play): javna stranica, potvrda e-poštom i poništavanje linkom.
// Potvrda i poništavanje su POST, da skeneri linkova ne pokrenu radnju.
Route::get('/brisanje-naloga', [\App\Http\Controllers\AccountDeletionController::class, 'show'])
    ->middleware('throttle:public-shop-browse')->name('account-deletion.show');
Route::post('/brisanje-naloga', [\App\Http\Controllers\AccountDeletionController::class, 'request'])
    ->middleware('throttle:account-deletion-request')->name('account-deletion.request');
Route::get('/brisanje-naloga/potvrda/{token}', [\App\Http\Controllers\AccountDeletionController::class, 'confirmShow'])
    ->where('token', '[A-Za-z0-9]{80}')->middleware('throttle:password-reset')->name('account-deletion.confirm.show');
Route::post('/brisanje-naloga/potvrda', [\App\Http\Controllers\AccountDeletionController::class, 'confirm'])
    ->middleware('throttle:password-reset')->name('account-deletion.confirm');
Route::get('/brisanje-naloga/ponisti/{token}', [\App\Http\Controllers\AccountDeletionController::class, 'cancelShow'])
    ->where('token', '[A-Za-z0-9]{80}')->middleware('throttle:password-reset')->name('account-deletion.cancel.show');
Route::post('/brisanje-naloga/ponisti', [\App\Http\Controllers\AccountDeletionController::class, 'cancel'])
    ->middleware('throttle:password-reset')->name('account-deletion.cancel');

// Public status page. Replaces the framework health route of the same URI:
// no session, cookies or CSRF, so monitors stay cheap.
Route::get('/up', \App\Http\Controllers\PublicStatusController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:120,1,status');

// Site logos, favicon and login backgrounds (SiteLogoAssetService), served
// without the /storage symlink. Public like the logo itself, throttled,
// strict stored-name pattern, SVG re-sanitized; no session or cookies so the
// long public cache never stores a Set-Cookie. Independent of the storefront
// switch: the admin and login layouts use the same files.
Route::get('/site-assets/{file}', \App\Http\Controllers\SiteAssetController::class)
    ->where('file', \App\Services\SiteLogoAssetService::FILE_PATTERN)
    // Own limiter key: an unnamed throttle shares the guest IP counter with
    // the other unnamed limits (e.g. registration POST 5/10 min).
    ->middleware('throttle:600,1,site-assets')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        // Laravel 13 web group CSRF middleware (adds the XSRF-TOKEN cookie).
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('site-assets.show');

// Product photos for the admin catalog, the mobile app and e-mail, served
// without the /storage symlink and without a login: the URL carries an HMAC
// signature (ProductMediaUrl) and a file version, so it is stable between
// responses and changes when the photo does. No session or cookies (an image
// request from the app has no cookie jar; a Set-Cookie would also defeat
// caching). No throttle middleware: a request with a valid signature is cheap
// and legitimate, and a shared client IP (proxy or CDN edge) must not let
// bad signatures lock the photos out; the controller counts bad ones itself.
// The storefront keeps its own gated public-shop.media route, and
// media.product stays as the signed-in route for legacy files.
Route::get('/media/p/{image}/{rendition}', \App\Http\Controllers\SignedProductMediaController::class)
    ->whereNumber('image')
    ->where('rendition', implode('|', \App\Support\ProductMediaUrl::RENDITIONS))
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        // Laravel 13 web group CSRF middleware (adds the XSRF-TOKEN cookie).
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('media.product.signed');

// Instagram carousel slides drawn from the catalogue (IgSlideController): public,
// no session or cookies, independent of the storefront switch. The SKU is only
// looked up in the database; n is 1..10 (more than the product has: 404).
Route::get('/ig/{sku}/{n}.jpg', \App\Http\Controllers\IgSlideController::class)
    ->where('sku', '[^/]{1,100}')
    ->where('n', \App\Services\IgSlides\IgSlideRenderer::slideNumberPattern().'|kvadrat')
    ->middleware('throttle:ig-slides')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        // Laravel 13 web group CSRF middleware (adds the XSRF-TOKEN cookie).
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('ig-slides.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/registracija', [\App\Http\Controllers\PublicBuyerRegistrationController::class, 'create'])
        ->middleware('throttle:public-shop-browse')->name('public-shop.register');
    Route::post('/registracija', [\App\Http\Controllers\PublicBuyerRegistrationController::class, 'store'])
        ->middleware('throttle:customer-registration')->name('public-shop.register.submit');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/auth/google', [GoogleWebAuthController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleWebAuthController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('auth.google.callback');

    Route::get('/forgot-password', [PasswordResetController::class, 'createLinkRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'storeLinkRequest'])
        ->middleware('throttle:password-reset-link')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'create'])
        ->where('token', '[A-Za-z0-9]{80}')
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');

    Route::get('/activate-account/{token}', [CustomerActivationController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{80}')
        ->name('customer-activation.show');
    Route::post('/activate-account', [CustomerActivationController::class, 'store'])
        ->middleware('throttle:customer-activation')
        ->name('customer-activation.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'tracked-session'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::permanentRedirect('/portal', '/');
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/media/product/{image}', ProductMediaController::class)->whereNumber('image')->name('media.product');
    Route::get('/media/product/{image}/download', ProductMediaDownloadController::class)->whereNumber('image')->name('media.product.download');
    Route::post('/account/deletion', [\App\Http\Controllers\AccountDeletionController::class, 'requestOwn'])
        ->middleware('throttle:account-deletion-own')->name('account.deletion.request');
    Route::put('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
    Route::put('/account/notifications', [AccountController::class, 'notifications'])->name('account.notifications');
    Route::delete('/account/sessions/{loginSession}', [AccountSessionController::class, 'destroy'])->whereNumber('loginSession')->name('account.sessions.destroy');
    Route::delete('/account/sessions', [AccountSessionController::class, 'destroyOthers'])->name('account.sessions.destroy-others');

    Route::middleware('permission:orders.view_own')->group(function (): void {
        Route::get('/portal/messages', [PortalConversationController::class, 'index'])->name('portal.messages.index');
        Route::post('/portal/messages', [PortalConversationController::class, 'store'])->middleware('throttle:portal-messages')->name('portal.messages.store');
        Route::get('/portal/messages/{conversation}', [PortalConversationController::class, 'show'])->whereNumber('conversation')->name('portal.messages.show');
        Route::post('/portal/messages/{conversation}', [PortalConversationController::class, 'reply'])->whereNumber('conversation')->middleware('throttle:portal-messages')->name('portal.messages.reply');
    });

    Route::middleware('permission:catalog.view')->group(function (): void {
        Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
        Route::get('/catalog/quick-search', [CatalogController::class, 'quickSearch'])
            ->middleware('throttle:120,1')
            ->name('catalog.quick-search');
        Route::get('/catalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
    });

    Route::middleware('permission:orders.create')->group(function (): void {
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/items/{product}', [CartController::class, 'store'])
            ->whereNumber('product')
            ->name('cart.items.store');
        Route::patch('/cart/items/{product}', [CartController::class, 'update'])
            ->whereNumber('product')
            ->name('cart.items.update');
        Route::delete('/cart/items/{product}', [CartController::class, 'destroy'])
            ->whereNumber('product')
            ->name('cart.items.destroy');
        Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
    });

    Route::get('/global-search', [\App\Http\Controllers\GlobalCommandSearchController::class, 'search'])
        ->middleware('throttle:120,1')
        ->name('global-search.quick');

    Route::middleware('permission:orders.view_own')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->whereNumber('order')->middleware('throttle:orders')->name('orders.update');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    });
    Route::middleware('permission:orders.create')->group(function (): void {
        Route::get('/order/new', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders')->name('orders.store');
    });
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->whereNumber('order')
        ->middleware('permission:orders.cancel_own')
        ->name('orders.cancel');

    Route::middleware('permission:invoices.view_own')->group(function (): void {
        Route::get('/orders/{order}/documents/confirmation', [OrderDocumentController::class, 'confirmation'])->whereNumber('order')->name('orders.documents.confirmation');
        Route::get('/orders/{order}/documents/{document}.pdf', [OrderDocumentController::class, 'show'])->whereNumber('order')->whereNumber('document')->name('orders.documents.show');
    });

    Route::middleware('permission:payments.view_own')->group(function (): void {
        Route::get('/orders/{order}/payments/{payment}/proof', [OrderPaymentController::class, 'proof'])
            ->whereNumber('order')->whereNumber('payment')->name('orders.payments.proof');
    });
    Route::post('/orders/{order}/payments/proof', [OrderPaymentController::class, 'storeProof'])
        ->whereNumber('order')->middleware(['permission:payments.upload_proof', 'throttle:uploads'])->name('orders.payments.proof.store');
    Route::get('/orders/{order}/delivery-proof', [OrderDeliveryController::class, 'proof'])
        ->whereNumber('order')->name('orders.delivery.proof');
    Route::get('/orders/{order}/shipment-proof', OrderShipmentProofController::class)
        ->whereNumber('order')->name('orders.shipment.proof');

    Route::middleware('permission:after_sales.view_own')->group(function (): void {
        Route::get('/after-sales', [AfterSalesController::class, 'index'])->name('after-sales.index');
        Route::get('/after-sales/{case}', [AfterSalesController::class, 'show'])->whereNumber('case')->name('after-sales.show');
        Route::post('/after-sales/{case}/messages', [AfterSalesController::class, 'message'])
            ->whereNumber('case')->middleware('throttle:uploads')->name('after-sales.messages.store');
    });
    Route::middleware('permission:after_sales.create')->group(function (): void {
        Route::get('/orders/{order}/after-sales/create', [AfterSalesController::class, 'create'])
            ->whereNumber('order')->name('after-sales.create');
        Route::post('/orders/{order}/after-sales', [AfterSalesController::class, 'store'])
            ->whereNumber('order')->middleware('throttle:uploads')->name('after-sales.store');
    });
    Route::get('/after-sales/attachments/{attachment}', AfterSalesAttachmentController::class)
        ->whereNumber('attachment')->name('after-sales.attachments.show');
    Route::get('/field-work-order-attachments/{attachment}', FieldWorkOrderAttachmentController::class)
        ->whereNumber('attachment')->name('field-work-order-attachments.show');

    Route::middleware('permission:warranties.view_own')->group(function (): void {
        Route::get('/warranties', [WarrantyController::class, 'index'])->name('warranties.index');
        Route::get('/warranties/{warranty}', [WarrantyController::class, 'show'])->whereNumber('warranty')->name('warranties.show');
    });
    Route::get('/warranties/issued/{issuance}.pdf', [WarrantyController::class, 'pendingPdf'])
        ->whereNumber('issuance')->name('warranties.issuances.pdf');
    Route::get('/warranties/{warranty}.pdf', [WarrantyController::class, 'pdf'])
        ->whereNumber('warranty')->name('warranties.pdf');

    Route::get('/commissions', [UserCommissionController::class, 'index'])
        ->middleware('permission:commissions.view_own')
        ->name('commissions.index');
    Route::middleware(['permission:commissions.view_own', 'throttle:exports'])->group(function (): void {
        Route::get('/commissions/statement.pdf', [CommissionStatementController::class, 'statement'])->name('commissions.statement.pdf');
        Route::get('/commissions/payouts/{batch}.pdf', [CommissionStatementController::class, 'payout'])->whereNumber('batch')->name('commissions.payout.pdf');
    });

    Route::middleware('permission:notifications.view')->group(function (): void {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    });

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::middleware('permission:catalog.manage_products')->group(function (): void {
            Route::get('/catalog', [AdminProductController::class, 'index'])->name('products.index');
            Route::get('/catalog/archived', [AdminProductController::class, 'archived'])->name('products.archived');
            Route::get('/catalog/create', [AdminProductController::class, 'create'])->name('products.create');
            Route::post('/catalog', [AdminProductController::class, 'store'])->middleware('throttle:admin-write')->name('products.store');
            Route::get('/catalog/bulk', [ProductBulkController::class, 'index'])->name('products.bulk');
            Route::post('/catalog/bulk', [ProductBulkController::class, 'process'])->middleware('throttle:admin-write')->name('products.bulk.process');
            // MOBILE_V0_8_SUPERADMIN_PURCHASE_COST_ENTRY_BATCH3
            Route::get('/catalog/purchase-costs', [ProductPurchaseCostController::class, 'index'])->name('products.purchase-costs');
            Route::post('/catalog/purchase-costs', [ProductPurchaseCostController::class, 'update'])->middleware('throttle:admin-write')->name('products.purchase-costs.update');
            Route::post('/catalog/name-preview', [AdminProductController::class, 'namePreview'])->middleware('throttle:admin-write')->name('products.name-preview');
            Route::get('/catalog/import', [ProductImportController::class, 'index'])->name('products.import');
            Route::post('/catalog/import/upload', [ProductImportController::class, 'upload'])->middleware('throttle:admin-write')->name('products.import.upload');
            Route::post('/catalog/import', [ProductImportController::class, 'process'])->middleware('throttle:admin-write')->name('products.import.process');
            Route::get('/catalog/duplicate-check', [AdminProductController::class, 'duplicateCheck'])->name('products.duplicate-check');
            Route::post('/catalog/{product}/direct-sale', DirectSaleController::class)
                ->whereNumber('product')
                ->middleware('throttle:admin-write')
                ->name('products.direct-sale');
            Route::get('/catalog/{product}', [AdminProductController::class, 'edit'])
                ->whereNumber('product')
                ->name('products.manage');
            Route::get('/catalog/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
            Route::get('/catalog/{product}/clone', [AdminProductController::class, 'cloneForm'])->name('products.clone');
            Route::post('/catalog/{product}/clone', [AdminProductController::class, 'cloneStore'])->middleware('throttle:admin-write')->name('products.clone.store');
            Route::post('/catalog/{product}/regenerate-name', [AdminProductController::class, 'regenerateName'])->middleware('throttle:admin-write')->name('products.regenerate-name');
            Route::put('/catalog/{product}', [AdminProductController::class, 'update'])->middleware('throttle:admin-write')->name('products.update');
            // V0_8_PRODUCT_STATUS_LIGHTWEIGHT_CONTROL_BATCH2
            Route::patch('/catalog/{product}/status', \App\Http\Controllers\Admin\ProductStatusController::class)->whereNumber('product')->middleware('throttle:admin-write')->name('products.status');
            Route::patch('/catalog/{product}/inline', \App\Http\Controllers\Admin\ProductInlineUpdateController::class)->whereNumber('product')->middleware('throttle:admin-write')->name('products.inline-update');
            Route::delete('/catalog/{product}', [AdminProductController::class, 'archive'])->middleware('throttle:admin-write')->name('products.archive');
            Route::post('/catalog/{product}/restore', [AdminProductController::class, 'restore'])->middleware('throttle:admin-write')->name('products.restore');
            Route::delete('/catalog/{product}/purge', [AdminProductController::class, 'purge'])->middleware('throttle:admin-write')->name('products.purge');
            Route::delete('/catalog/{product}/total-purge', [AdminProductController::class, 'totalPurge'])->middleware('throttle:admin-write')->name('products.total-purge');
        });
        Route::middleware('permission:catalog.manage_images')->group(function (): void {
            Route::get('/catalog/photo-check', [ProductImageController::class, 'check'])->name('products.photo-check');
            Route::get('/catalog/{product}/images', [ProductImageController::class, 'index'])->name('products.images.index');
            Route::post('/catalog/{product}/images', [ProductImageController::class, 'store'])->middleware('throttle:uploads')->name('products.images.store');
            Route::patch('/catalog/{product}/images/{image}/primary', [ProductImageController::class, 'primary'])->name('products.images.primary');
            Route::patch('/catalog/{product}/images/{image}/rotate', [ProductImageController::class, 'rotate'])->name('products.images.rotate');
            Route::put('/catalog/{product}/images/reorder', [ProductImageController::class, 'reorder'])->name('products.images.reorder');
            Route::delete('/catalog/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
        });
        Route::middleware('permission:catalog.audit')->group(function (): void {
            Route::get('/data-quality', [DataQualityController::class, 'index'])->name('data-quality.index');
            Route::post('/data-quality/repair', [DataQualityController::class, 'repair'])->middleware('throttle:admin-write')->name('data-quality.repair');
            Route::get('/data-quality/export', [DataQualityController::class, 'export'])->name('data-quality.export');
        });
        Route::middleware('permission:catalog.manage_taxonomy')->group(function (): void {
            // MOBILE_V0_9_GLOBAL_BRAND_MANAGER_BATCH3
            Route::get('/catalog-settings/brands', [BrandManagerController::class, 'index'])->name('brand-manager.index');
            Route::post('/catalog-settings/brands', [BrandManagerController::class, 'store'])->middleware('throttle:admin-write')->name('brand-manager.store');
            Route::put('/catalog-settings/brands/{brand}', [BrandManagerController::class, 'update'])->whereNumber('brand')->middleware('throttle:admin-write')->name('brand-manager.update');
            Route::get('/catalog-settings/product-type/{productType:slug}', [CatalogDictionaryController::class, 'productType'])->name('dictionary.product-type');
            Route::patch('/catalog-settings/product-type/{productType:slug}/fields/reorder', [CatalogDictionaryController::class, 'reorderTypeFields'])->middleware('throttle:admin-write')->name('dictionary.product-type.fields.reorder');
            Route::patch('/catalog-settings/{resource}/reorder', [CatalogDictionaryController::class, 'reorder'])->where('resource', 'categories|brands|product-lines|product-types|specification-fields')->middleware('throttle:admin-write')->name('dictionary.reorder');
            Route::delete('/catalog-settings/{resource}/{item}/purge', [CatalogDictionaryController::class, 'purge'])->where('resource', 'specification-fields')->middleware('throttle:admin-write')->name('dictionary.purge');
            Route::get('/catalog-settings/{resource}', [CatalogDictionaryController::class, 'index'])->where('resource', 'categories|brands|product-lines|product-types|specification-fields')->name('dictionary.index');
            Route::post('/catalog-settings/{resource}', [CatalogDictionaryController::class, 'store'])->where('resource', 'categories|brands|product-lines|product-types|specification-fields')->middleware('throttle:admin-write')->name('dictionary.store');
            Route::put('/catalog-settings/{resource}/{item}', [CatalogDictionaryController::class, 'update'])->where('resource', 'categories|brands|product-lines|product-types|specification-fields')->middleware('throttle:admin-write')->name('dictionary.update');
            Route::delete('/catalog-settings/{resource}/{item}', [CatalogDictionaryController::class, 'destroy'])->where('resource', 'categories|brands|product-lines|product-types|specification-fields')->middleware('throttle:admin-write')->name('dictionary.destroy');
        });
        Route::middleware('permission:orders.manage')->group(function (): void {
            Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
            Route::post('/orders/{order}/public-access/revoke',
                [\App\Http\Controllers\Admin\PublicOrderAccessController::class, 'revoke'])
                ->whereNumber('order')->middleware('throttle:admin-write')
                ->name('orders.public-access.revoke');
            Route::get('/orders/archived', [AdminOrderController::class, 'archived'])->name('orders.archived');
            Route::post('/orders/{order}/archive', [AdminOrderController::class, 'archive'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.archive');
            Route::post('/orders/archived/{orderId}/restore', [AdminOrderController::class, 'restore'])->whereNumber('orderId')->middleware('throttle:admin-write')->name('orders.restore');
            Route::delete('/orders/archived/{orderId}/purge', [AdminOrderController::class, 'purge'])->whereNumber('orderId')->middleware('throttle:admin-write')->name('orders.purge');
            Route::patch('/orders/{order}/status', [AdminOrderController::class, 'status'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.status');
            Route::post('/orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.confirm');
            Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.cancel');
            Route::post('/orders/{order}/complete', [AdminOrderController::class, 'complete'])
                ->whereNumber('order')->middleware('permission:orders.confirm_delivery')->middleware('throttle:admin-write')->name('orders.complete');
            Route::post('/orders/{order}/reopen', [AdminOrderController::class, 'reopen'])
                ->whereNumber('order')->middleware('permission:orders.reopen')->middleware('throttle:admin-write')->name('orders.reopen');
            Route::patch('/orders/{order}/sale-price', [AdminOrderController::class, 'correctDirectSalePrice'])
                ->whereNumber('order')->middleware(['permission:payments.manage', 'throttle:admin-write'])->name('orders.sale-price-correction');
            Route::post('/orders/{order}/shipment', [AdminOrderShipmentController::class, 'store'])
                ->whereNumber('order')->middleware('throttle:admin-write')->name('orders.shipment.store');
            Route::post('/orders/{order}/shipment/return', [AdminOrderShipmentController::class, 'returned'])
                ->whereNumber('order')->middleware('throttle:admin-write')->name('orders.shipment.return');
            Route::middleware('permission:after_sales.manage')->group(function (): void {
                Route::get('/orders/{order}/after-sales/create', [\App\Http\Controllers\Admin\OrderAfterSalesController::class, 'create'])
                    ->whereNumber('order')->name('orders.after-sales.create');
                Route::post('/orders/{order}/after-sales', [\App\Http\Controllers\Admin\OrderAfterSalesController::class, 'store'])
                    ->whereNumber('order')->middleware('throttle:uploads')->middleware('throttle:admin-write')->name('orders.after-sales.store');
            });
            Route::patch('/orders/{order}/deadlines', [AdminOrderController::class, 'deadlines'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.deadlines');
        });
        Route::middleware('permission:receivables.manage')->group(function (): void {
            Route::get('/receivables', [ReceivablesController::class, 'index'])->name('receivables.index');
            Route::get('/receivables/export.csv', [ReceivablesController::class, 'csv'])->middleware('throttle:exports')->name('receivables.csv');
            Route::put('/receivables/settings', [ReceivablesController::class, 'updateSettings'])->middleware('throttle:admin-write')->name('receivables.settings.update');
            Route::post('/receivables/scan', [ReceivablesController::class, 'scan'])->middleware('throttle:admin-write')->name('receivables.scan');
            Route::get('/receivables/{receivable}', [ReceivablesController::class, 'show'])->whereNumber('receivable')->name('receivables.show');
            Route::patch('/receivables/{receivable}', [ReceivablesController::class, 'update'])->whereNumber('receivable')->middleware('throttle:admin-write')->name('receivables.update');
            Route::put('/receivables/{receivable}/plan', [ReceivablesController::class, 'plan'])->whereNumber('receivable')->middleware('throttle:admin-write')->name('receivables.plan');
            Route::post('/receivables/{receivable}/payments', [ReceivablesController::class, 'payment'])->whereNumber('receivable')->middleware(['permission:payments.manage', 'throttle:admin-write'])->name('receivables.payments.store');
            Route::post('/receivables/{receivable}/contacts', [ReceivablesController::class, 'contact'])->whereNumber('receivable')->middleware('throttle:admin-write')->name('receivables.contacts.store');
            Route::post('/receivables/{receivable}/reminder', [ReceivablesController::class, 'reminder'])->whereNumber('receivable')->middleware('throttle:admin-write')->name('receivables.reminder');
        });
        Route::middleware('permission:after_sales.manage')->group(function (): void {
            Route::get('/after-sales', [AdminAfterSalesController::class, 'index'])->name('after-sales.index');
            Route::get('/after-sales/{case}', [AdminAfterSalesController::class, 'show'])->whereNumber('case')->name('after-sales.show');
            Route::patch('/after-sales/{case}', [AdminAfterSalesController::class, 'update'])->whereNumber('case')->middleware('throttle:admin-write')->name('after-sales.update');
            Route::post('/after-sales/{case}/messages', [AdminAfterSalesController::class, 'message'])
                ->whereNumber('case')->middleware('throttle:uploads')->middleware('throttle:admin-write')->name('after-sales.messages.store');
        });
        Route::middleware('permission:after_sales.execute')->group(function (): void {
            Route::post('/after-sales/{case}/actions', [AdminAfterSalesActionController::class, 'store'])
                ->whereNumber('case')->middleware('throttle:admin-write')->name('after-sales.actions.store');
            Route::post('/after-sales/{case}/actions/{action}/start', [AdminAfterSalesActionController::class, 'start'])
                ->whereNumber('case')->whereNumber('action')->middleware('throttle:admin-write')->name('after-sales.actions.start');
            Route::post('/after-sales/{case}/actions/{action}/complete', [AdminAfterSalesActionController::class, 'complete'])
                ->whereNumber('case')->whereNumber('action')->middleware('throttle:admin-write')->name('after-sales.actions.complete');
            Route::post('/after-sales/{case}/actions/{action}/cancel', [AdminAfterSalesActionController::class, 'cancel'])
                ->whereNumber('case')->whereNumber('action')->middleware('throttle:admin-write')->name('after-sales.actions.cancel');
        });
        Route::middleware('permission:field_operations.view')->group(function (): void {
            Route::get('/field-operations', [FieldOperationsController::class, 'index'])->name('field-operations.index');
            Route::get('/field-operations/{workOrder}', [FieldOperationsController::class, 'show'])->whereNumber('workOrder')->name('field-operations.show');
        });
        Route::middleware('permission:field_operations.manage')->group(function (): void {
            Route::patch('/field-operations/{workOrder}/schedule', [FieldOperationsController::class, 'schedule'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.schedule');
            Route::post('/field-operations/{workOrder}/en-route', [FieldOperationsController::class, 'enRoute'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.en-route');
            Route::post('/field-operations/{workOrder}/on-site', [FieldOperationsController::class, 'onSite'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.on-site');
            Route::post('/field-operations/{workOrder}/complete', [FieldOperationsController::class, 'complete'])->whereNumber('workOrder')->middleware('throttle:uploads')->middleware('throttle:admin-write')->name('field-operations.complete');
            Route::post('/field-operations/{workOrder}/cancel', [FieldOperationsController::class, 'cancel'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.cancel');
            Route::get('/field-service-teams', [FieldServiceTeamController::class, 'index'])->name('field-service-teams.index');
            Route::post('/field-service-teams', [FieldServiceTeamController::class, 'store'])->middleware('throttle:admin-write')->name('field-service-teams.store');
            Route::put('/field-service-teams/{team}', [FieldServiceTeamController::class, 'update'])->whereNumber('team')->middleware('throttle:admin-write')->name('field-service-teams.update');
            Route::delete('/field-service-teams/{team}', [FieldServiceTeamController::class, 'destroy'])->whereNumber('team')->middleware('throttle:admin-write')->name('field-service-teams.destroy');
        });

        Route::get('/service-parts', [ServicePartController::class, 'index'])->middleware('permission:service_parts.view')->name('service-parts.index');
        Route::middleware('permission:service_parts.manage')->group(function (): void {
            Route::post('/service-parts', [ServicePartController::class, 'store'])->middleware('throttle:admin-write')->name('service-parts.store');
            Route::put('/service-parts/{part}', [ServicePartController::class, 'update'])->whereNumber('part')->middleware('throttle:admin-write')->name('service-parts.update');
            Route::post('/service-parts/{part}/adjust', [ServicePartController::class, 'adjust'])->whereNumber('part')->middleware('throttle:admin-write')->name('service-parts.adjust');
            Route::post('/field-operations/{workOrder}/parts', [FieldWorkOrderPartController::class, 'store'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.parts.store');
            Route::post('/field-operations/{workOrder}/parts/reserve', [FieldWorkOrderPartController::class, 'reserve'])->whereNumber('workOrder')->middleware('throttle:admin-write')->name('field-operations.parts.reserve');
            Route::delete('/field-operations/{workOrder}/parts/{line}', [FieldWorkOrderPartController::class, 'destroy'])->whereNumber('workOrder')->whereNumber('line')->middleware('throttle:admin-write')->name('field-operations.parts.destroy');
        });
        Route::middleware('permission:warranties.manage')->group(function (): void {
            Route::get('/warranties', [AdminWarrantyController::class, 'index'])->name('warranties.index');
            Route::post('/warranties/rules', [AdminWarrantyController::class, 'storeRule'])->middleware('throttle:admin-write')->name('warranties.rules.store');
            Route::put('/warranties/rules/{rule}', [AdminWarrantyController::class, 'updateRule'])->whereNumber('rule')->middleware('throttle:admin-write')->name('warranties.rules.update');
            Route::post('/warranties/backfill', [AdminWarrantyController::class, 'backfill'])->middleware('throttle:admin-write')->name('warranties.backfill');
            Route::get('/warranties/{warranty}', [AdminWarrantyController::class, 'show'])->whereNumber('warranty')->name('warranties.show');
            Route::put('/warranties/{warranty}', [AdminWarrantyController::class, 'update'])->whereNumber('warranty')->middleware('throttle:admin-write')->name('warranties.update');
            Route::post('/warranties/{warranty}/void', [AdminWarrantyController::class, 'void'])->whereNumber('warranty')->middleware('throttle:admin-write')->name('warranties.void');
            Route::post('/warranties/{warranty}/maintenance/{record}/schedule', [AdminWarrantyController::class, 'schedule'])->whereNumber('warranty')->whereNumber('record')->middleware('throttle:admin-write')->name('warranties.maintenance.schedule');
            Route::post('/warranties/{warranty}/maintenance/{record}/complete', [AdminWarrantyController::class, 'complete'])->whereNumber('warranty')->whereNumber('record')->middleware('throttle:admin-write')->name('warranties.maintenance.complete');
        });

        Route::middleware('permission:service_parts.procurement')->group(function (): void {
            Route::get('/service-part-suppliers', [ServicePartSupplierController::class, 'index'])->name('service-part-suppliers.index');
            Route::post('/service-part-suppliers', [ServicePartSupplierController::class, 'store'])->middleware('throttle:admin-write')->name('service-part-suppliers.store');
            Route::put('/service-part-suppliers/{supplier}', [ServicePartSupplierController::class, 'update'])->whereNumber('supplier')->middleware('throttle:admin-write')->name('service-part-suppliers.update');
            Route::get('/service-part-purchases', [ServicePartPurchaseRequestController::class, 'index'])->name('service-part-purchases.index');
            Route::post('/service-part-purchases', [ServicePartPurchaseRequestController::class, 'store'])->middleware('throttle:admin-write')->name('service-part-purchases.store');
            Route::get('/service-part-purchases/{purchaseRequest}', [ServicePartPurchaseRequestController::class, 'show'])->whereNumber('purchaseRequest')->name('service-part-purchases.show');
            Route::post('/service-part-purchases/{purchaseRequest}/submit', [ServicePartPurchaseRequestController::class, 'submit'])->whereNumber('purchaseRequest')->middleware('throttle:admin-write')->name('service-part-purchases.submit');
            Route::post('/service-part-purchases/{purchaseRequest}/order', [ServicePartPurchaseRequestController::class, 'order'])->whereNumber('purchaseRequest')->middleware('throttle:admin-write')->name('service-part-purchases.order');
            Route::post('/service-part-purchases/{purchaseRequest}/receive', [ServicePartPurchaseRequestController::class, 'receive'])->whereNumber('purchaseRequest')->middleware('throttle:admin-write')->name('service-part-purchases.receive');
            Route::post('/service-part-purchases/{purchaseRequest}/cancel', [ServicePartPurchaseRequestController::class, 'cancel'])->whereNumber('purchaseRequest')->middleware('throttle:admin-write')->name('service-part-purchases.cancel');
        });

        Route::post('/orders/{order}/internal-notes', [AdminOrderController::class, 'note'])
            ->whereNumber('order')->middleware('permission:orders.internal_notes')->middleware('throttle:admin-write')->name('orders.notes.store');
        Route::patch('/orders/{order}/reassign', [AdminOrderController::class, 'reassign'])
            ->whereNumber('order')->middleware('permission:orders.reassign')->middleware('throttle:admin-write')->name('orders.reassign');

        Route::middleware('permission:commissions.manage')->group(function (): void {
            Route::get('/commissions', [CommissionController::class, 'index'])->name('commissions.index');
            Route::patch('/commissions/{commission}/status', [CommissionController::class, 'transition'])->name('commissions.transition');
            Route::post('/commissions/bulk-pay', [CommissionController::class, 'bulkPay'])->name('commissions.bulk-pay');
            Route::post('/commissions/{commission}/reverse', [CommissionController::class, 'reverse'])->whereNumber('commission')->middleware('throttle:admin-write')->name('commissions.reverse');
            Route::post('/commissions/default-percent', [CommissionController::class, 'updateDefaultPercent'])->middleware('throttle:admin-write')->name('commissions.default-percent');
            Route::post('/commissions/adjustments/{adjustment}/confirm', [CommissionController::class, 'confirmDebit'])->whereNumber('adjustment')->middleware('throttle:admin-write')->name('commissions.debits.confirm');
            Route::post('/commissions/adjustments/{adjustment}/reject', [CommissionController::class, 'rejectDebit'])->whereNumber('adjustment')->middleware('throttle:admin-write')->name('commissions.debits.reject');
            Route::post('/commissions/adjustments/{adjustment}/settle-credit', [CommissionController::class, 'settleCredit'])->whereNumber('adjustment')->middleware('throttle:admin-write')->name('commissions.credits.settle');
            Route::get('/commissions.csv', [CommissionController::class, 'csv'])->middleware('throttle:exports')->name('commissions.csv');
            Route::get('/commissions.pdf', [CommissionController::class, 'pdf'])->middleware('throttle:exports')->name('commissions.pdf');
            Route::get('/commissions/statement.pdf', [CommissionStatementController::class, 'statement'])->middleware('throttle:exports')->name('commissions.statement.pdf');
            Route::get('/commissions/payouts/{batch}.pdf', [CommissionStatementController::class, 'payout'])->whereNumber('batch')->middleware('throttle:exports')->name('commissions.payout.pdf');
        });
        Route::middleware('permission:reports.view')->group(function (): void {
            Route::get('/reports', [ManagementReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/management.pdf', [ManagementReportController::class, 'pdf'])->middleware(['permission:reports.export','throttle:exports'])->name('reports.management.pdf');
            Route::get('/reports/management.csv', [ManagementReportController::class, 'csv'])->middleware(['permission:reports.export','throttle:exports'])->name('reports.management.csv');
            Route::get('/reports/orders.pdf', [ReportController::class, 'pdf'])->middleware(['permission:reports.export','throttle:exports'])->name('reports.orders.pdf');
            Route::get('/reports/orders.csv', [ReportController::class, 'csv'])->middleware(['permission:reports.export','throttle:exports'])->name('reports.orders.csv');
            Route::get('/reports/payments.csv', [ReportController::class, 'paymentsCsv'])->middleware(['permission:reports.export','throttle:exports'])->name('reports.payments.csv');
            Route::get('/reports/inventory.csv', [ReportController::class, 'inventoryCsv'])->middleware(['permission:inventory.export','throttle:exports'])->name('reports.inventory.csv');
        });
        Route::middleware('permission:reports.view')->group(function (): void {
            Route::get('/reports/subagents', [SubagentSalesReportController::class, 'index'])->name('reports.subagents');
            Route::get('/reports/subagents.csv', [SubagentSalesReportController::class, 'csv'])->middleware(['permission:reports.export', 'throttle:exports'])->name('reports.subagents.csv');
        });
        Route::middleware('permission:reports.manage')->group(function (): void {
            Route::post('/reports/schedules', [ReportScheduleController::class, 'store'])->middleware('throttle:admin-write')->name('report-schedules.store');
            Route::put('/reports/schedules/{schedule}', [ReportScheduleController::class, 'update'])->whereNumber('schedule')->middleware('throttle:admin-write')->name('report-schedules.update');
            Route::patch('/reports/schedules/{schedule}/toggle', [ReportScheduleController::class, 'toggle'])->whereNumber('schedule')->middleware('throttle:admin-write')->name('report-schedules.toggle');
            Route::post('/reports/schedules/{schedule}/run', [ReportScheduleController::class, 'run'])->whereNumber('schedule')->middleware('throttle:admin-write')->name('report-schedules.run');
            Route::delete('/reports/schedules/{schedule}', [ReportScheduleController::class, 'destroy'])->whereNumber('schedule')->middleware('throttle:admin-write')->name('report-schedules.destroy');
            Route::post('/reports/deliveries/{delivery}/retry', [ReportScheduleController::class, 'retry'])->whereNumber('delivery')->middleware('throttle:admin-write')->name('report-deliveries.retry');
        });
        Route::middleware('permission:invoices.manage')->group(function (): void {
            Route::post('/orders/{order}/documents', [AdminOrderDocumentController::class, 'store'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.documents.store');
            Route::post('/orders/{order}/invoice.pdf', [AdminOrderDocumentController::class, 'invoicePdf'])
                ->whereNumber('order')
                ->middleware('throttle:admin-write')
                ->name('orders.invoice.pdf');
            Route::post('/orders/{order}/documents/{document}/cancel', [AdminOrderDocumentController::class, 'cancel'])->whereNumber('order')->whereNumber('document')->middleware('throttle:admin-write')->name('orders.documents.cancel');
        });

        Route::middleware('permission:payments.manage')->group(function (): void {
            Route::get('/payments/pending', \App\Http\Controllers\Admin\PendingPaymentsController::class)->name('payments.pending');
            Route::post('/orders/{order}/payments', [AdminPaymentController::class, 'store'])->whereNumber('order')->middleware('throttle:admin-write')->name('orders.payments.store');
            Route::post('/orders/{order}/payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->whereNumber('order')->whereNumber('payment')->name('orders.payments.verify');
            Route::post('/orders/{order}/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->whereNumber('order')->whereNumber('payment')->name('orders.payments.reject');
            Route::post('/orders/{order}/payments/{payment}/void', [AdminPaymentController::class, 'void'])->whereNumber('order')->whereNumber('payment')->name('orders.payments.void');
        });
        Route::get('/stock-movements', StockMovementController::class)->middleware('permission:stock.view')->name('stock.index');
        Route::post('/stock/{product}/adjust', StockAdjustmentController::class)->middleware('permission:stock.adjust')->middleware('throttle:admin-write')->name('stock.adjust');

        Route::get('/inventory', [InventoryController::class, 'index'])->middleware('permission:stock.view')->name('inventory.index');
        Route::post('/inventory/receipts', [InventoryController::class, 'receive'])->middleware('permission:inventory.receive')->middleware('throttle:admin-write')->name('inventory.receive');
        Route::post('/inventory/counts', [InventoryController::class, 'count'])->middleware('permission:inventory.count')->middleware('throttle:admin-write')->name('inventory.count');
        Route::get('/inventory.csv', [InventoryController::class, 'csv'])->middleware(['permission:inventory.export','throttle:exports'])->name('inventory.csv');

        Route::middleware('permission:system.manage_users')->group(function (): void {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/retired', [AdminUserController::class, 'retired'])->name('users.retired');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::get('/users/{user}/retirement', [AdminUserController::class, 'retirementPreview'])->whereNumber('user')->name('users.retirement.preview');
            Route::post('/users/{user}/retirement', [AdminUserController::class, 'retire'])->whereNumber('user')->middleware('throttle:admin-write')->name('users.retirement.store');
            Route::post('/users/{user}/restore', [AdminUserController::class, 'restore'])->whereNumber('user')->middleware('throttle:admin-write')->name('users.restore');
            Route::get('/customer-portal', [AdminCustomerPortalController::class, 'index'])->name('customer-portal.index');
            Route::post('/customer-portal/users', [AdminCustomerPortalController::class, 'store'])->middleware('throttle:admin-write')->name('customer-portal.users.store');
            Route::get('/customer-portal/users/{user}', [AdminCustomerPortalController::class, 'show'])->whereNumber('user')->name('customer-portal.users.show');
            Route::post('/customer-portal/users/{user}/invite', [AdminCustomerPortalController::class, 'invite'])->whereNumber('user')->middleware('throttle:admin-write')->name('customer-portal.users.invite');
            Route::post('/customer-portal/users/{user}/orders/link', [AdminCustomerPortalController::class, 'linkOrder'])->whereNumber('user')->middleware('throttle:admin-write')->name('customer-portal.users.orders.link');
            Route::delete('/customer-portal/users/{user}/sessions', [AdminCustomerPortalController::class, 'revokeSessions'])->whereNumber('user')->middleware('throttle:admin-write')->name('customer-portal.users.sessions.revoke');
            Route::get('/customer-portal/conversations/{conversation}', [AdminPortalConversationController::class, 'show'])->whereNumber('conversation')->name('customer-portal.conversations.show');
            Route::post('/customer-portal/conversations/{conversation}/reply', [AdminPortalConversationController::class, 'reply'])->whereNumber('conversation')->middleware('throttle:portal-messages')->middleware('throttle:admin-write')->name('customer-portal.conversations.reply');
            Route::patch('/customer-portal/conversations/{conversation}', [AdminPortalConversationController::class, 'update'])->whereNumber('conversation')->middleware('throttle:admin-write')->name('customer-portal.conversations.update');
            Route::get('/user-groups', [UserGroupController::class, 'index'])->name('user-groups.index');
            Route::post('/user-groups', [UserGroupController::class, 'store'])->name('user-groups.store');
            Route::put('/user-groups/{userGroup}', [UserGroupController::class, 'update'])->name('user-groups.update');
            Route::delete('/user-groups/{userGroup}', [UserGroupController::class, 'destroy'])->name('user-groups.destroy');
        });

        Route::get('/settings', [SettingsHubController::class, 'index'])->name('settings.index');

        Route::prefix('settings')->name('settings.')->middleware('permission:system.manage_settings')->group(function (): void {
            Route::get('/public-storefront', [PublicMerchantSettingsController::class, 'index'])
                ->name('public-storefront.index');
            Route::put('/public-storefront', [PublicMerchantSettingsController::class, 'update'])
                ->middleware('throttle:admin-write')->name('public-storefront.update');
            Route::put('/public-storefront/registration-sender', [PublicMerchantSettingsController::class, 'updateRegistrationSender'])
                ->middleware('throttle:admin-write')->name('public-storefront.registration-sender');
            Route::get('/public-storefront/legal/{page}', [\App\Http\Controllers\Admin\PublicLegalTextController::class, 'edit'])
                ->whereIn('page', \App\Support\PublicLegalTemplates::EDITABLE)->name('public-storefront.legal.edit');
            Route::put('/public-storefront/legal/{page}', [\App\Http\Controllers\Admin\PublicLegalTextController::class, 'update'])
                ->whereIn('page', \App\Support\PublicLegalTemplates::EDITABLE)
                ->middleware('throttle:admin-write')->name('public-storefront.legal.update');
            Route::post('/public-storefront/legal/{page}/reset', [\App\Http\Controllers\Admin\PublicLegalTextController::class, 'reset'])
                ->whereIn('page', \App\Support\PublicLegalTemplates::EDITABLE)
                ->middleware('throttle:admin-write')->name('public-storefront.legal.reset');
            Route::get('/modules', [ModuleSettingsController::class, 'index'])->name('modules.index');
            Route::put('/modules', [ModuleSettingsController::class, 'update'])->middleware('throttle:admin-write')->name('modules.update');
            Route::put('/modules/operations', [ModuleSettingsController::class, 'updateOperations'])->middleware('throttle:admin-write')->name('modules.operations');
            Route::get('/automation', [AutomationController::class, 'index'])->middleware('permission:automation.manage')->name('automation.index');
            Route::put('/automation', [AutomationController::class, 'update'])->middleware('permission:automation.manage')->name('automation.update');
            Route::post('/automation/run', [AutomationController::class, 'run'])->middleware('permission:automation.manage')->name('automation.run');
            Route::post('/automation/alerts/{alert}/resolve', [AutomationController::class, 'resolve'])->middleware('permission:automation.manage')->name('automation.alerts.resolve');
            Route::get('/system-health', [SystemHealthController::class, 'index'])->middleware('permission:system.health')->name('system-health.index');
            Route::post('/system-health/run', [SystemHealthController::class, 'run'])->middleware(['permission:system.health','throttle:admin-write'])->name('system-health.run');
            Route::post('/system-health/backup', [SystemHealthController::class, 'backup'])->middleware(['permission:backups.manage','throttle:backup'])->name('system-health.backup');
            Route::post('/system-health/prune', [SystemHealthController::class, 'prune'])->middleware(['permission:backups.manage','throttle:admin-write'])->name('system-health.prune');
            Route::get('/smtp', [\App\Http\Controllers\Admin\SmtpSettingsController::class, 'index'])->name('smtp.index');
            Route::put('/smtp', [\App\Http\Controllers\Admin\SmtpSettingsController::class, 'update'])
                ->middleware('throttle:admin-write')->name('smtp.update');
            Route::post('/smtp/test', [\App\Http\Controllers\Admin\SmtpSettingsController::class, 'test'])
                ->middleware('throttle:smtp-test')->name('smtp.test');
            Route::post('/smtp/disable', [\App\Http\Controllers\Admin\SmtpSettingsController::class, 'disable'])
                ->middleware('throttle:admin-write')->name('smtp.disable');
            Route::delete('/smtp/password', [\App\Http\Controllers\Admin\SmtpSettingsController::class, 'clearPassword'])
                ->middleware('throttle:admin-write')->name('smtp.password.destroy');
            Route::get('/turnstile', [TurnstileSettingsController::class, 'index'])->name('turnstile.index');
            Route::put('/turnstile', [TurnstileSettingsController::class, 'update'])->middleware('throttle:admin-write')->name('turnstile.update');
            // SuperAdministrator only (checked in the controller): MCP tokens and the trazimnudim feed token.
            Route::get('/integrations', [\App\Http\Controllers\Admin\IntegrationsController::class, 'index'])->name('integrations.index');
            Route::post('/integrations/mcp', [\App\Http\Controllers\Admin\IntegrationsController::class, 'issueMcp'])
                ->middleware(['throttle:admin-write', 'throttle:integrations-issue'])->name('integrations.mcp.issue');
            Route::delete('/integrations/mcp/{token}', [\App\Http\Controllers\Admin\IntegrationsController::class, 'revokeMcp'])
                ->whereNumber('token')->middleware('throttle:admin-write')->name('integrations.mcp.revoke');
            Route::post('/integrations/feed', [\App\Http\Controllers\Admin\IntegrationsController::class, 'generateFeed'])
                ->middleware(['throttle:admin-write', 'throttle:integrations-issue'])->name('integrations.feed.generate');
            Route::delete('/integrations/feed', [\App\Http\Controllers\Admin\IntegrationsController::class, 'revokeFeed'])
                ->middleware('throttle:admin-write')->name('integrations.feed.revoke');
            Route::get('/appearance', [SiteAppearanceController::class, 'index'])->name('appearance');
            Route::put('/appearance', [SiteAppearanceController::class, 'update'])->name('appearance.update');
            Route::delete('/appearance/assets/{asset}', [SiteAppearanceController::class, 'removeAsset'])->name('appearance.asset');
            Route::get('/exchange-rate', [ExchangeRateController::class, 'index'])->name('exchange.index');
            Route::post('/exchange-rate/manual', [ExchangeRateController::class, 'manual'])->name('exchange.manual');
            Route::post('/exchange-rate/automatic', [ExchangeRateController::class, 'automatic'])->name('exchange.automatic');
            Route::post('/exchange-rate/refresh', [ExchangeRateController::class, 'refresh'])->name('exchange.refresh');
            Route::get('/couriers', [CourierServiceController::class, 'index'])->name('couriers.index');
            Route::post('/couriers', [CourierServiceController::class, 'store'])->middleware('throttle:admin-write')->name('couriers.store');
            Route::put('/couriers/{courier}', [CourierServiceController::class, 'update'])->whereNumber('courier')->middleware('throttle:admin-write')->name('couriers.update');
            Route::get('/order-emails', [OrderEmailSettingsController::class, 'index'])->name('order-emails.index');
            Route::put('/order-emails', [OrderEmailSettingsController::class, 'update'])->middleware('throttle:admin-write')->name('order-emails.update');
            Route::post('/order-emails/dispatch', [OrderEmailSettingsController::class, 'dispatch'])->middleware('throttle:admin-write')->name('order-emails.dispatch');
            Route::post('/order-emails/retry', [OrderEmailSettingsController::class, 'retry'])->middleware('throttle:admin-write')->name('order-emails.retry');
            Route::get('/documents', [DocumentSettingsController::class, 'index'])->name('documents.index');
            Route::put('/documents', [DocumentSettingsController::class, 'update'])->name('documents.update');
            Route::delete('/documents/logo', [DocumentSettingsController::class, 'removeLogo'])->name('documents.logo.destroy');
            Route::get('/bank-accounts', [BankAccountController::class, 'index'])->name('bank-accounts.index');
            Route::post('/bank-accounts', [BankAccountController::class, 'store'])->name('bank-accounts.store');
            Route::put('/bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('bank-accounts.update');
            Route::delete('/bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');
        });

        Route::get('/audit-log', AuditLogController::class)->middleware('permission:catalog.audit')->name('audit.index');
        Route::get('/audit-log.csv', [AuditLogController::class, 'csv'])->middleware(['permission:audit.export','throttle:exports'])->name('audit.csv');
    });
});
