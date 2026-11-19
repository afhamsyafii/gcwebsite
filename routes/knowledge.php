<?php

use App\Http\Controllers\Knowledge\ArticleAdminController;
use App\Http\Controllers\Knowledge\AssetController;
use App\Http\Controllers\Knowledge\CategoryAdminController;
use App\Http\Controllers\Knowledge\FaqAdminController;
use App\Http\Controllers\Knowledge\FeedbackAdminController;
use App\Http\Controllers\Knowledge\FeedbackController;
use App\Http\Controllers\Knowledge\PublicController;
use App\Http\Middleware\AccountSecurity;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/knowledge-center', [PublicController::class, 'index'])->name('knowledge.index');
Route::get('/knowledge-center/search', [PublicController::class, 'search'])->middleware('throttle:60,1,knowledge-search:')->name('knowledge.search');
Route::get('/knowledge-center/search/suggestions', [PublicController::class, 'suggestions'])->middleware('throttle:60,1,knowledge-suggestions:')->name('knowledge.suggestions');
Route::get('/knowledge-center/category/{slug}', [PublicController::class, 'category'])->name('knowledge.category');
Route::get('/knowledge-center/media/{asset}', [AssetController::class, 'show'])->whereNumber('asset')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, AccountSecurity::class])->name('knowledge.media');
Route::get('/knowledge-center/{slug}', [PublicController::class, 'show'])->name('knowledge.show');
Route::post('/knowledge-center/{slug}/feedback', [FeedbackController::class, 'article'])->middleware('throttle:10,1,knowledge-feedback:')->name('knowledge.feedback');
Route::get('/faqs', [PublicController::class, 'faqs'])->name('faqs.index');
Route::get('/faqs/{slug}', [PublicController::class, 'faq'])->name('faqs.show');
Route::post('/faqs/{slug}/feedback', [FeedbackController::class, 'faq'])->middleware('throttle:10,1,knowledge-feedback:')->name('faqs.feedback');

Route::middleware('auth')->prefix('admin')->group(function () {
    foreach (['knowledge', 'faq'] as $module) {
        $prefix = $module === 'faq' ? 'faqs' : 'knowledge';
        Route::resource($prefix.'/categories', CategoryAdminController::class)->except('show')
            ->names($module.'.admin.categories')->middleware('can:'.$module.'.categories.manage');
        Route::get($prefix.'/feedback', [FeedbackAdminController::class, 'index'])->middleware('can:'.$module.'.feedback.view')->name($module.'.admin.feedback');
    }
    Route::get('knowledge/assets/{asset}', [AssetController::class, 'preview'])->name('knowledge.admin.assets.show'); // Parent-specific Gates in controller.
    Route::post('knowledge/articles/{article}/assets', [AssetController::class, 'store'])->middleware('can:knowledge.update')->name('knowledge.admin.assets.store');
    Route::delete('knowledge/assets/{asset}', [AssetController::class, 'destroy'])->middleware('can:knowledge.update')->name('knowledge.admin.assets.destroy');

    foreach ([['knowledge/articles', 'article', 'knowledge', 'knowledge.admin.articles', ArticleAdminController::class], ['faqs', 'faq', 'faq', 'faq.admin', FaqAdminController::class]] as [$uri, $parameter, $module, $base, $controller]) {
        Route::get($uri, [$controller, 'index'])->middleware('can:'.$module.'.view')->name($base.'.index');
        Route::get($uri.'/create', [$controller, 'create'])->middleware('can:'.$module.'.create')->name($base.'.create');
        Route::post($uri, [$controller, 'store'])->middleware('can:'.$module.'.create')->name($base.'.store');
        Route::get($uri.'/{'.$parameter.'}/edit', [$controller, 'edit'])->middleware('can:'.$module.'.update')->name($base.'.edit');
        Route::put($uri.'/{'.$parameter.'}', [$controller, 'update'])->middleware('can:'.$module.'.update')->name($base.'.update');
        Route::delete($uri.'/{'.$parameter.'}', [$controller, 'destroy'])->middleware('can:'.$module.'.delete')->name($base.'.destroy');
        Route::get($uri.'/{'.$parameter.'}/preview', [$controller, 'preview'])->middleware('can:'.$module.'.view')->name($base.'.preview');
        Route::post($uri.'/{'.$parameter.'}/status', [$controller, 'status'])->middleware('can:'.$module.'.publish')->name($base.'.status');
    }
});
