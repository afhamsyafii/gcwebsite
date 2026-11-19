<?php

namespace App\Services\Forms;

use App\Models\RecaptchaSetting;
use App\Services\Security\SecuritySettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Recaptcha
{
    private ?RecaptchaSetting $settings = null;

    public function settings(): RecaptchaSetting
    {
        return $this->settings ??= RecaptchaSetting::find(1) ?? new RecaptchaSetting([
            'enabled' => false, 'public_forms' => true, 'auth_forms' => false, 'hostnames' => ['bestie.com.my'],
        ]);
    }

    public function required(string $context, bool $formRequired = true): bool
    {
        $s = $this->settings();
        if ($context === 'registration') {
            return app(SecuritySettings::class)->get('registration_captcha') || ($s->enabled && $s->auth_forms);
        }

        return $s->enabled && ($context === 'auth' ? $s->auth_forms : ($s->public_forms || $formRequired && $context === 'custom'));
    }

    public function verify(?string $token): void
    {
        $settings = $this->settings();
        $valid = false;
        if ($token && strlen($token) <= 8192 && $settings->secret_key && $settings->hostnames) {
            try {
                $response = Http::asForm()->connectTimeout(3)->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $settings->secret_key, 'response' => $token,
                ]);
                $json = $response->json();
                $valid = $response->successful() && is_array($json) && ($json['success'] ?? null) === true
                    && in_array($json['hostname'] ?? '', $settings->hostnames, true)
                    && empty($json['error-codes']);
            } catch (\Throwable $e) {
                // Never log request tokens, secret credentials or provider response bodies.
            }
        }
        if (! $valid) {
            throw ValidationException::withMessages(['g-recaptcha-response' => 'Please complete the security check again. Verification failed or expired.']);
        }
    }
}
