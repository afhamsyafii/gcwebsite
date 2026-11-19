<?php

namespace App\Services\Forms;

use App\Models\RecaptchaSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Recaptcha
{
    public function settings(bool $lock = false): RecaptchaSetting
    {
        return RecaptchaSetting::query()->when($lock, fn ($q) => $q->lockForUpdate())->find(1) ?? new RecaptchaSetting(['enabled' => false, 'public_forms' => true, 'type' => 'v2_checkbox', 'hostnames' => ['goldcheers.com.my', 'www.goldcheers.com.my']]);
    }

    public function required(bool $formRequired): bool
    {
        $s = $this->settings();

        return $formRequired || ($s->enabled && $s->public_forms);
    }

    public function verify(?string $token): void
    {
        $valid = false;
        try {
            $s = $this->settings(true);
            if ($s->enabled && $s->type === 'v2_checkbox' && $s->site_key && $s->secret_key && is_string($token) && $token !== '' && strlen($token) <= 8192) {
                $response = Http::asForm()->connectTimeout(3)->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', ['secret' => $s->secret_key, 'response' => $token]);
                $json = $response->json();
                $time = is_string($json['challenge_ts'] ?? null) ? Carbon::parse($json['challenge_ts']) : null;
                $valid = $response->successful() && ($json['success'] ?? null) === true && empty($json['error-codes'])
                    && in_array($json['hostname'] ?? '', array_intersect($s->hostnames ?? [], ['goldcheers.com.my', 'www.goldcheers.com.my']), true)
                    && $time && $time->gte(now()->subMinutes(2)) && $time->lte(now()->addSeconds(10));
            }
        } catch (\Throwable) {/* Provider requests, secrets and responses are never logged. */
        }
        if (! $valid) {
            throw ValidationException::withMessages(['g-recaptcha-response' => 'Security verification failed or expired. Please try again.']);
        }
    }
}
