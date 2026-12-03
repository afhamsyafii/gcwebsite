<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Admin\ApplicantDocumentController;
use App\Http\Controllers\Auth\AccountSecurityController;
use App\Http\Controllers\Auth\StaffInvitationController;
use App\Http\Controllers\Forms\AdminFormController;
use App\Http\Controllers\Forms\PublicFormController;
use App\Http\Controllers\Forms\RecaptchaController;
use App\Http\Controllers\Forms\SubmissionController;
use App\Http\Controllers\Frontend;
use App\Http\Controllers\Seo\AdminController;
use App\Http\Controllers\Seo\DiscoveryController;
use App\Http\Middleware\CmsPermission;
use App\Http\Middleware\VerifyAuthVersion;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/generate-storage-link', function () {
    Artisan::call('storage:link');

    return 'The symbolic link has been created successfully.';
});

Route::get('/', Frontend\HomeController::class)->name('home');
Route::get('/about-us', [Frontend\AboutController::class, 'index'])->name('about.index');
Route::get('/about-us/captions.vtt', [Frontend\AboutController::class, 'captions'])->name('about.captions');
Route::get('/client-branding/{client}/{asset}', Frontend\ClientBrandingController::class)
    ->whereNumber('client')->where('asset', '[a-f0-9-]{36}\.(?:png|jpg|jpeg)')->name('clients.branding');
Route::get('/contact-us', [Frontend\ContactController::class, 'index'])->name('contact.index');
Route::get('/careers', [Frontend\CareerController::class, 'index'])->name('frontend.careers.index');
Route::get('/careers/{slug}/apply', [Frontend\CareerApplicationController::class, 'create'])->name('frontend.careers.apply');
Route::post('/careers/{slug}/apply', [Frontend\CareerApplicationController::class, 'store'])->middleware('throttle:5,1,career-submit:')->name('frontend.careers.submit');
Route::get('/careers/{slug}', [Frontend\CareerController::class, 'show'])->name('frontend.careers.show');
Route::get('/software-solutions', Frontend\SoftwareSolutionsController::class)->name('software.index');

Route::post('/analytics/preferences', [Frontend\AnalyticsController::class, 'preference'])
    ->middleware('throttle:12,1,analytics-preference:')->name('analytics.preference');
Route::post('/analytics/page-view', [Frontend\AnalyticsController::class, 'event'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, VerifyAuthVersion::class])
    ->name('analytics.event');

Route::get('/services', [Frontend\ServiceController::class, 'index'])->name('services.catalogue');
Route::get('/services/{slug}', [Frontend\ServiceController::class, 'show'])->name('services.show');
Route::post('/services/{slug}', [Frontend\ServiceController::class, 'quote'])->middleware('throttle:5,1')->name('services.quote');
Route::get('/insights', [Frontend\InsightController::class, 'index'])->name('frontend.insights.index');
Route::get('/insights/{slug}', [Frontend\InsightController::class, 'show'])->name('insights.show');
Route::post('/contact-us', [Frontend\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/page/{slug}', [Frontend\PageController::class, 'legacy'])->name('pages.show');
Route::get('/pages/{groupSlug}/{pageSlug}', [Frontend\PageController::class, 'show'])->name('custom.page.show');
Route::get('/pages/{pageSlug}', [Frontend\PageController::class, 'showSingle'])->name('custom.page.single');

$assetMiddleware = [StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, VerifyAuthVersion::class];
Route::get('/page-preview-assets/{pageId}/{scope}/{grant}/{assetPath}', [Frontend\PageController::class, 'previewAsset'])
    ->whereNumber('pageId')->where('scope', '[a-f0-9]{32}')->where('grant', '[A-Za-z0-9_-]{100,700}')->where('assetPath', '.+')
    ->withoutMiddleware($assetMiddleware)->name('custom.pages.preview-asset');
Route::get('/page-assets/{pageId}/v/{version}/{assetPath}', [Frontend\PageController::class, 'versionAsset'])->whereNumber('pageId')->where('assetPath', '.+')->withoutMiddleware($assetMiddleware)->name('custom.page.asset');
Route::get('/page-assets/{pageId}/{assetPath}', [Frontend\PageController::class, 'standaloneAsset'])->whereNumber('pageId')->where('assetPath', '.+')->withoutMiddleware($assetMiddleware);
Route::get('/pages/{groupSlug}/{pageSlug}/{assetPath}', [Frontend\PageController::class, 'asset'])->where('assetPath', '.+')->withoutMiddleware($assetMiddleware);
Route::get('/custom-pages/{pageId}/{assetPath?}', [Frontend\PageController::class, 'legacyAsset'])->whereNumber('pageId')->where('assetPath', '.*')->withoutMiddleware($assetMiddleware);

Route::get('/forms/{slug}', [PublicFormController::class, 'show'])->name('forms.public');
Route::post('/forms/{slug}', [PublicFormController::class, 'store'])->middleware('throttle:5,1')->name('forms.submit');

Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/sitemap-{part}.xml', [DiscoveryController::class, 'sitemap'])->where('part', '[1-9][0-9]*')->name('seo.sitemap.part');
Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('seo.robots');

Route::middleware(['auth', 'can:admin', CmsPermission::class])->group(function () {
    Route::get('admin/forms', [AdminFormController::class, 'index'])->name('forms.index');
    Route::get('admin/forms/create', [AdminFormController::class, 'create'])->name('forms.create');
    Route::post('admin/forms', [AdminFormController::class, 'store'])->name('forms.store');
    Route::get('admin/forms/{form}/edit', [AdminFormController::class, 'edit'])->name('forms.edit');
    Route::put('admin/forms/{form}', [AdminFormController::class, 'update'])->name('forms.update');
    Route::delete('admin/forms/{form}', [AdminFormController::class, 'destroy'])->name('forms.destroy');
    Route::post('admin/forms/{form}/duplicate', [AdminFormController::class, 'duplicate'])->name('forms.duplicate');
    Route::get('admin/forms/{form}/preview', [AdminFormController::class, 'preview'])->name('forms.preview');
    Route::get('admin/form-submissions', [SubmissionController::class, 'index'])->name('forms.submissions.index');
    Route::get('admin/form-submissions/export', [SubmissionController::class, 'export'])->name('forms.submissions.export');
    Route::get('admin/form-submissions/{submission}', [SubmissionController::class, 'show'])->name('forms.submissions.show');
    Route::patch('admin/form-submissions/{submission}', [SubmissionController::class, 'update'])->name('forms.submissions.update');
    Route::delete('admin/form-submissions/{submission}', [SubmissionController::class, 'destroy'])->name('forms.submissions.destroy');
    Route::get('admin/form-submissions/{submission}/files/{file}', [SubmissionController::class, 'download'])->whereNumber('file')->name('forms.submissions.download');
    Route::post('admin/form-submissions/{submission}/deliveries/{delivery}/retry', [SubmissionController::class, 'retry'])->whereNumber('delivery')->name('forms.submissions.retry');
    Route::get('admin/recaptcha', [RecaptchaController::class, 'edit'])->name('forms.security');
    Route::put('admin/recaptcha', [RecaptchaController::class, 'update'])->name('forms.security.update');
    Route::post('admin/recaptcha/test', [RecaptchaController::class, 'test'])->middleware('throttle:5,1')->name('forms.security.test');

    Route::get('admin/seo', [AdminController::class, 'index'])->name('seo.index');
    Route::get('admin/seo/settings', [AdminController::class, 'settings'])->name('seo.settings');
    Route::put('admin/seo/settings', [AdminController::class, 'saveSettings'])->name('seo.settings.update');
    Route::get('admin/seo/pages/{reference}', [AdminController::class, 'edit'])->name('seo.edit');
    Route::put('admin/seo/pages/{reference}', [AdminController::class, 'saveEntry'])->name('seo.update');
    Route::prefix('admin/access')->group(function () {
        Route::get('roles', [Admin\AccessController::class, 'index'])->middleware('can:roles.view')->name('access.roles');
        Route::get('roles/create', [Admin\AccessController::class, 'create'])->middleware(['can:roles.manage', 'can:permissions.manage'])->name('access.roles.create');
        Route::post('roles', [Admin\AccessController::class, 'store'])->middleware(['can:roles.manage', 'can:permissions.manage'])->name('access.roles.store');
        Route::get('roles/{role}/edit', [Admin\AccessController::class, 'edit'])->middleware(['can:roles.manage', 'can:permissions.manage'])->name('access.roles.edit');
        Route::put('roles/{role}', [Admin\AccessController::class, 'update'])->middleware(['can:roles.manage', 'can:permissions.manage'])->name('access.roles.update');
        Route::delete('roles/{role}', [Admin\AccessController::class, 'destroy'])->middleware('can:roles.manage')->name('access.roles.destroy');
        Route::get('users', [Admin\AccessController::class, 'users'])->middleware(['can:roles.view', 'can:users.view'])->name('access.users');
        Route::get('users/{user}/roles', [Admin\AccessController::class, 'assignment'])->middleware(['can:roles.manage', 'can:users.update'])->name('access.assignment');
        Route::put('users/{user}/roles', [Admin\AccessController::class, 'assign'])->middleware(['can:roles.manage', 'can:users.update'])->name('access.assign');
        Route::get('audit', [Admin\AccessController::class, 'audit'])->middleware('can:audit.view')->name('access.audit');
    });
    Route::redirect('/admin', '/admin/dashboard');
    Route::get('/admin/applications/{application}/documents/{document}', ApplicantDocumentController::class)
        ->whereIn('document', ['resume', 'additional'])->name('applications.document');

    // Dashboard Routes
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/admin/dashboard', [Admin\DashboardController::class, 'index'])
        ->name('admin.dashboard');

    Route::get('admin/users/overview', [Admin\UserController::class, 'overview'])->name('users.overview');
    Route::prefix('admin/users/invitations')->middleware(['can:users.view', 'can:users.create', 'can:users.update', 'can:roles.manage', 'throttle:20,1'])->group(function () {
        Route::get('/', [Admin\InvitationController::class, 'index'])->name('staff.invitations.index');
        Route::post('/', [Admin\InvitationController::class, 'store'])->name('staff.invitations.store');
        Route::post('{invitation}/resend', [Admin\InvitationController::class, 'resend'])->name('staff.invitations.resend');
        Route::delete('{invitation}', [Admin\InvitationController::class, 'revoke'])->name('staff.invitations.revoke');
    });
    Route::patch('admin/users/{user}/status', [Admin\UserController::class, 'setStatus'])->name('users.status');
    Route::get('admin/users/{user}/activity', [Admin\UserController::class, 'activity'])->middleware('can:audit.view')->name('users.activity');
    Route::resource('admin/users', Admin\UserController::class);
    Route::resource('admin/services', Admin\ServiceController::class)->names(['show' => 'admin.services.show']);
    Route::resource('admin/products', Admin\ProductController::class);
    Route::resource('admin/partners', Admin\PartnerController::class);
    Route::resource('admin/accomplishments', Admin\AccomplishmentController::class);
    // Route::resource('admin/categories', Admin\NewsCategoryController::class);
    // Route::resource('admin/news', Admin\NewsController::class);
    Route::resource('admin/categories', Admin\InsightCategoryController::class);
    Route::get('admin/insights/{insight}/read', [Admin\InsightController::class, 'read'])->name('admin.insights.read');
    Route::resource('admin/insights', Admin\InsightController::class)->names(['show' => 'admin.insights.show']);
    Route::resource('admin/tags', Admin\TagController::class);
    Route::resource('admin/institutions', Admin\InstitutionController::class);
    Route::resource('admin/employees', Admin\EmployeeController::class);
    Route::get('admin/corporate-profile', [Admin\CorporateProfileController::class, 'index'])->name('corporate-profile.index');
    Route::put('admin/corporate-profile', [Admin\CorporateProfileController::class, 'update'])->name('corporate-profile.update');
    Route::get('admin/corporate-profile/preview', [Frontend\AboutController::class, 'preview'])->name('corporate-profile.preview');
    Route::get('admin/clients/historical-files', [Admin\ClientController::class, 'history'])
        ->middleware('can:clients.download')->name('clients.history.index');
    Route::get('admin/clients/historical-files/{historical}/download', [Admin\ClientController::class, 'historicalDownload'])
        ->middleware('can:clients.view')->whereNumber('historical')->name('clients.history.download');
    Route::get('admin/clients/{client}/logo-preview', [Admin\ClientController::class, 'preview'])
        ->whereNumber('client')->name('clients.logo-preview');
    Route::get('admin/clients/{client}/document', [Admin\ClientController::class, 'download'])
        ->middleware('can:clients.view')->whereNumber('client')->name('clients.document');
    Route::resource('admin/clients', Admin\ClientController::class)->except('show');
    Route::resource('admin/careers', Admin\CareerController::class);

    Route::get('admin/products/{product}/pricing', [Admin\ProductPricingController::class, 'index'])->name('pricing.index');
    Route::post('admin/products/{product}/pricing', [Admin\ProductPricingController::class, 'store'])->name('pricing.store');
    Route::put('admin/pricing/{pricing}', [Admin\ProductPricingController::class, 'update'])->name('pricing.update');
    Route::delete('admin/pricing/{pricing}', [Admin\ProductPricingController::class, 'destroy'])->name('pricing.destroy');

    Route::get('admin/applications', [Admin\CareerApplicationController::class, 'index'])->name('admin.applications.index');
    Route::patch('admin/applications/{id}/update-status', [Admin\CareerApplicationController::class, 'updateStatus'])->name('applications.updateStatus');
    Route::get('admin/applications/{id}', [Admin\CareerApplicationController::class, 'show'])->name('applications.show');
    Route::get('admin/applications/{id}/edit', [Admin\CareerApplicationController::class, 'edit'])->name('applications.edit');
    Route::put('admin/applications/{id}', [Admin\CareerApplicationController::class, 'update'])->name('applications.update');
    Route::delete('admin/applications/{id}', [Admin\CareerApplicationController::class, 'destroy'])->name('applications.destroy');

    Route::get('admin/contacts', [Admin\ContactController::class, 'index'])->name('admin.contacts.index');
    Route::get('admin/contacts/{id}', [Admin\ContactController::class, 'show'])->name('admin.contacts.show');
    Route::delete('admin/contacts/{id}', [Admin\ContactController::class, 'destroy'])->name('admin.contacts.destroy');

    Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('admin.notifications');
    Route::patch('/notifications/read/{id}', [Admin\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifications/mark-all-read', [Admin\NotificationController::class, 'markAllRead'])->name('admin.notifications.markAllRead');

    Route::get('admin/company-setting', [Admin\CompanyDetailController::class, 'index'])->name('company_setting.index');
    Route::post('admin/company-setting', [Admin\CompanyDetailController::class, 'update'])->name('company_setting.update');

    Route::resource('admin/menus', Admin\MenuController::class);

    Route::get('admin/menus/{menu}/items', [Admin\MenuItemController::class, 'index'])->name('menu.items.index');
    Route::get('admin/menus/{menu}/items/create', [Admin\MenuItemController::class, 'create'])->name('menu.items.create');
    Route::post('admin/menu-items', [Admin\MenuItemController::class, 'store'])->name('menu.items.store');
    Route::get('admin/menu-items/{menuItem}/edit', [Admin\MenuItemController::class, 'edit'])->name('menu.items.edit');
    Route::put('admin/menu-items/{menuItem}', [Admin\MenuItemController::class, 'update'])->name('menu.items.update');
    Route::delete('admin/menu-items/{menuItem}', [Admin\MenuItemController::class, 'destroy'])->name('menu.items.destroy');

    Route::resource('admin/pages', Admin\PageController::class)->except('show');

    // Page groups use the existing index-page modals for create/edit.
    Route::resource('admin/page-groups', Admin\PageGroupController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('admin/page-groups/{group}/custom-pages', [Admin\PageController::class, 'index'])->name('custom.pages.index');
    Route::get('admin/page-groups/{group}/custom-pages/create', [Admin\PageController::class, 'create'])->name('custom.pages.create');
    Route::post('admin/custom-pages', [Admin\PageController::class, 'store'])->name('custom.pages.store');
    Route::get('admin/custom-pages/{page}/preview', [Frontend\PageController::class, 'preview'])->name('custom.pages.preview');
    Route::get('admin/custom-pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('custom.pages.edit');
    Route::put('admin/custom-pages/{page}', [Admin\PageController::class, 'update'])->name('custom.pages.update');
    Route::delete('admin/custom-pages/{page}', [Admin\PageController::class, 'destroy'])->name('custom.pages.destroy');

    // Route::prefix('insights')->group(function () {
    //     Route::get('/', [Admin\InsightController::class, 'index']);
    //     Route::post('/', [Admin\InsightController::class, 'store']);
    //     Route::get('/{slug}', [Admin\InsightController::class, 'show']);
    //     Route::put('/{id}', [Admin\InsightController::class, 'update']);
    //     Route::delete('/{id}', [Admin\InsightController::class, 'destroy']);
    // });

    // Profile Routes
    Route::get('admin/profile', [Admin\ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::patch('admin/profile', [Admin\ProfileController::class, 'update'])->name('admin.profile.update');
    Route::delete('admin/profile', [Admin\ProfileController::class, 'destroy'])->name('admin.profile.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [Admin\ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['guest', 'throttle:6,1'])->group(function () {
    Route::get('staff/invitations/{invitation}', [StaffInvitationController::class, 'create'])->name('staff.invitation.form');
    Route::post('staff/invitations/{invitation}', [StaffInvitationController::class, 'store'])->name('staff.invitation.accept');
});
Route::middleware('auth')->group(function () {
    Route::get('account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::post('account/security/sessions', [AccountSecurityController::class, 'revokeSessions'])->middleware('throttle:6,1')->name('account.sessions.revoke');
    Route::get('account/email/verify', [AccountSecurityController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('staff.email.verify');
    Route::post('account/email/resend', [AccountSecurityController::class, 'resend'])->middleware('throttle:3,1')->name('staff.email.resend');
    Route::post('account/email/cancel', [AccountSecurityController::class, 'cancel'])->middleware('throttle:6,1')->name('staff.email.cancel');
});

require __DIR__.'/knowledge.php';
