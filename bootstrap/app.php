<?php

use App\Http\Middleware\PrepareAnalyticsPage;
use App\Http\Middleware\PrivateSubmissionResponses;
use App\Http\Middleware\ProtectApplicantStorage;
use App\Http\Middleware\ProtectLegacyClientFiles;
use App\Http\Middleware\SeoHeaders;
use App\Http\Middleware\ServeLegacyInstitutionLogos;
use App\Http\Middleware\VerifyAuthVersion;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([ProtectApplicantStorage::class, ProtectLegacyClientFiles::class, ServeLegacyInstitutionLogos::class]);
        $middleware->web(prepend: [PrivateSubmissionResponses::class], append: [VerifyAuthVersion::class, PrepareAnalyticsPage::class, SeoHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token', 'invitation_token', 'internal_notes', 'secret_key', 'g-recaptcha-response', 'submission_token']);
    })->create();
