<?php

use App\Http\Controllers\Knowledge\ArticleAdminController;
use App\Http\Controllers\Knowledge\AssetController;
use App\Http\Controllers\Knowledge\CategoryAdminController;
use App\Http\Controllers\Knowledge\FaqAdminController;
use App\Http\Controllers\Knowledge\FeedbackAdminController;
use App\Http\Controllers\Knowledge\FeedbackController;
use App\Http\Controllers\Knowledge\PublicController;
use App\Http\Middleware\CmsPermission;
use App\Http\Middleware\VerifyAuthVersion;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/knowledge-center', [PublicController::class, 'index'])->name('knowledge.index');
Route::get('/knowledge-center/search', [PublicController::class, 'search'])->middleware('throttle:60,1,knowledge-search:')->name('knowledge.search');
Route::get('/knowledge-center/search/suggestions', [PublicController::class, 'suggestions'])->middleware('throttle:60,1,knowledge-suggestions:')->name('knowledge.suggestions');
Route::get('/knowledge-center/category/{slug}', [PublicController::class, 'category'])->name('knowledge.category');
Route::get('/knowledge-center/media/{asset}', [AssetController::class, 'show'])->whereNumber('asset')->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, VerifyAuthVersion::class])->name('knowledge.media');
Route::get('/knowledge-center/{slug}', [PublicController::class, 'show'])->name('knowledge.show');
Route::post('/knowledge-center/{slug}/feedback', [FeedbackController::class, 'article'])->middleware('throttle:10,1,knowledge-feedback:')->name('knowledge.feedback');
Route::get('/faqs', [PublicController::class, 'faqs'])->name('faqs.index');
Route::get('/faqs/{slug}', [PublicController::class, 'faq'])->name('faqs.show');
Route::post('/faqs/{slug}/feedback', [FeedbackController::class, 'faq'])->middleware('throttle:10,1,knowledge-feedback:')->name('faqs.feedback');

Route::middleware(['auth', 'can:admin', CmsPermission::class])->prefix('admin')->group(function () {
    Route::resource('knowledge/categories', CategoryAdminController::class)->except('show')->names('knowledge.admin.categories');
    Route::get('knowledge/feedback', [FeedbackAdminController::class, 'index'])->name('knowledge.admin.feedback');
    Route::delete('knowledge/feedback/{feedback}', [FeedbackAdminController::class, 'destroy'])->name('knowledge.admin.feedback.destroy');
    Route::get('knowledge/assets/{asset}', [AssetController::class, 'preview'])->name('knowledge.admin.assets.show');
    Route::delete('knowledge/assets/{asset}', [AssetController::class, 'destroy'])->name('knowledge.admin.assets.destroy');
    foreach ([['knowledge/articles', 'article', 'knowledge.admin.articles', ArticleAdminController::class], ['faqs', 'faq', 'faq.admin', FaqAdminController::class]] as [$uri,$param,$base,$controller]) {
        Route::get($uri, [$controller, 'index'])->name($base.'.index');
        Route::get($uri.'/create', [$controller, 'create'])->name($base.'.create');
        Route::post($uri, [$controller, 'store'])->name($base.'.store');
        Route::get($uri.'/{'.$param.'}/edit', [$controller, 'edit'])->name($base.'.edit');
        Route::put($uri.'/{'.$param.'}', [$controller, 'update'])->name($base.'.update');
        Route::delete($uri.'/{'.$param.'}', [$controller, 'destroy'])->name($base.'.destroy');
        Route::get($uri.'/{'.$param.'}/preview', [$controller, 'preview'])->name($base.'.preview');
    }
});
