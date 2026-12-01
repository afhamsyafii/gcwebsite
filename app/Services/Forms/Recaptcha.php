<?php

namespace App\Services\Forms;

use App\Models\RecaptchaSetting;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class Recaptcha
{
    public const PRODUCTION_HOSTS = ['goldcheers.com.my', 'www.goldcheers.com.my'];

    private const ENDPOINT = 'https://www.google.com/recaptcha/api/siteverify';

    private const GOOGLE_TEST_KEYS = [
        '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI',
        '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe',
    ];

    private ?array $presentation = null;

    public function settings(bool $lock = false): RecaptchaSetting
    {
        return RecaptchaSetting::query()->when($lock, fn ($q) => $q->lockForUpdate())->find(1)
            ?? new RecaptchaSetting(['enabled' => false, 'public_forms' => true, 'type' => 'v2_checkbox', 'hostnames' => self::PRODUCTION_HOSTS]);
    }

    public function usesDeploymentKeys(): bool
    {
        return app()->environment(['local', 'development', 'staging']);
    }

    public function requiredFor(CaptchaScope $scope, bool $formRequired = false, ?RecaptchaSetting $settings = null): bool
    {
        $settings ??= $this->settings();
        $custom = $scope === CaptchaScope::CustomForms;

        return ($custom && $formRequired) || ($settings->enabled && (
            ($settings->protected_scopes[$scope->value] ?? false) === true || ($custom && $settings->public_forms)
        ));
    }

    public function widget(CaptchaScope $scope, bool $formRequired = false, bool $providerTest = false): array
    {
        if ($this->presentation === null) {
            $settings = $this->settings();
            $this->presentation = [$settings, $this->publicKey($settings)];
        }
        [$settings, $key] = $this->presentation;

        return [
            'required' => $providerTest || $this->requiredFor($scope, $formRequired, $settings),
            'siteKey' => $key,
        ];
    }

    public function publicKey(RecaptchaSetting $settings): ?string
    {
        return $this->credentials($settings)['site'] ?? null;
    }

    public function hostnames(RecaptchaSetting $settings): array
    {
        if (! $this->usesDeploymentKeys()) {
            return array_values(array_intersect(self::PRODUCTION_HOSTS, $settings->hostnames ?? []));
        }

        return array_values(array_filter(config('recaptcha.non_production.hostnames', []), fn ($host) => is_string($host)
            && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/D', $host)
            && ! in_array($host, self::PRODUCTION_HOSTS, true)));
    }

    public function isTestKey(?string $value): bool
    {
        return in_array($value, self::GOOGLE_TEST_KEYS, true);
    }

    public function verifyFor(CaptchaScope $scope, #[\SensitiveParameter] mixed $token, bool $formRequired = false, ?Request $authRequest = null): ?string
    {
        $settings = $this->settings();
        if (! $this->requiredFor($scope, $formRequired, $settings)) {
            return null;
        }

        if ($authRequest !== null) {
            $bucket = 'captcha:'.$scope->value.':'.hash('sha256', (string) $authRequest->ip());
            abort_if(RateLimiter::increment($bucket, 60) > 10, 429, 'Too many verification attempts. Please try again shortly.');
        }

        $this->verify($token, $settings);

        return $this->stamp($scope, $settings);
    }

    // Call inside the write transaction, after checking for an already accepted receipt.
    public function assertCurrent(CaptchaScope $scope, ?string $stamp, bool $formRequired = false): void
    {
        $settings = $this->settings(true);
        if ($stamp !== null || $this->requiredFor($scope, $formRequired, $settings)) {
            $this->assertStamp($scope, $stamp, $settings);
        }
    }

    public function testStamp(RecaptchaSetting $settings): string
    {
        return $this->stamp(CaptchaScope::CustomForms, $settings);
    }

    public function assertTestCurrent(string $stamp): void
    {
        $this->assertStamp(CaptchaScope::CustomForms, $stamp, $this->settings(true));
    }

    private function assertStamp(CaptchaScope $scope, ?string $stamp, RecaptchaSetting $settings): void
    {
        if ($stamp === null || ! hash_equals($this->stamp($scope, $settings), $stamp)) {
            throw ValidationException::withMessages(['g-recaptcha-response' => 'Verification settings changed. Reload the form and complete a new challenge.']);
        }
    }

    private function stamp(CaptchaScope $scope, RecaptchaSetting $settings): string
    {
        return hash('sha256', serialize([$scope->value, $settings->version, $settings->enabled, $settings->public_forms,
            $settings->protected_scopes, $settings->type, $this->credentials($settings)]));
    }

    public function verify(#[\SensitiveParameter] mixed $token, ?RecaptchaSetting $settings = null): void
    {
        $valid = false;
        try {
            $credentials = $this->credentials($settings ?? $this->settings());
            if ($credentials && is_string($token) && trim($token) !== '' && strlen($token) <= 8192) {
                $response = Http::asForm()->withoutRedirecting()->connectTimeout(3)->timeout(8)->post(self::ENDPOINT, [
                    'secret' => $credentials['secret'],
                    'response' => $token,
                ]);
                $payload = $response->json();
                $time = $this->challengeTime($payload['challenge_ts'] ?? null);
                $valid = $response->successful() && ($payload['success'] ?? null) === true
                    && (! array_key_exists('error-codes', $payload) || $payload['error-codes'] === [])
                    && in_array($payload['hostname'] ?? '', $credentials['hosts'], true)
                    && $time && $time->getTimestamp() >= now()->subMinutes(2)->timestamp
                    && $time->getTimestamp() <= now()->addSeconds(10)->timestamp;
            }
        } catch (\Throwable) {
            // Provider tokens, credentials and failures are deliberately excluded from logs.
        }
        if (! $valid) {
            throw ValidationException::withMessages(['g-recaptcha-response' => 'Security verification failed or expired. Please complete a new challenge.']);
        }
    }

    private function credentials(RecaptchaSetting $settings): ?array
    {
        if (! $settings->enabled || $settings->type !== 'v2_checkbox') {
            return null;
        }

        $hosts = $this->hostnames($settings);
        $site = $this->usesDeploymentKeys() ? config('recaptcha.non_production.site_key') : $settings->site_key;
        try {
            $secret = $this->usesDeploymentKeys() ? config('recaptcha.non_production.secret_key') : $settings->secret_key;
        } catch (\Throwable) {
            return null;
        }

        return $hosts && is_string($site) && preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $site)
            && is_string($secret) && trim($secret) !== '' && strlen($secret) <= 1000
            && ! (app()->isProduction() && ($this->isTestKey($site) || $this->isTestKey($secret)))
            ? ['site' => $site, 'secret' => $secret, 'hosts' => $hosts] : null;
    }

    private function challengeTime(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            return null;
        }

        $time = new DateTimeImmutable($value);

        return DateTimeImmutable::getLastErrors() === false ? $time : null;
    }
}
