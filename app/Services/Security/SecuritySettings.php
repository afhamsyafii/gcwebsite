<?php

namespace App\Services\Security;

use App\Models\RegistrationSetting;
use Illuminate\Validation\Rules\Password;

class SecuritySettings
{
    private ?array $settings = null;

    public function all(): array
    {
        return $this->settings ??= array_replace([
            'registration_enabled' => false, 'require_verification' => true,
            'require_approval' => true, 'default_role' => 'registered-user',
            'registration_captcha' => false, 'registration_alerts' => false,
            'security_alerts' => true, 'rbac_enforced' => true,
            'require_privileged_mfa' => false, 'idle_minutes' => 120,
            'login_attempts' => 5, 'password_length' => 12,
            'terms_path' => '/legal-policies', 'privacy_path' => '/legal-policies',
            'terms_version' => '1', 'audit_retention_days' => 365,
        ], RegistrationSetting::find(1)?->values ?? []);
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key];
    }

    public function passwordRule(): Password
    {
        return Password::min(max(12, (int) $this->get('password_length')))->mixedCase()->numbers()->symbols();
    }
}
