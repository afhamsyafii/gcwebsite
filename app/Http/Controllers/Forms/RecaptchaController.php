<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\RecaptchaSetting;
use App\Services\Forms\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RecaptchaController extends Controller
{
    public function edit(Recaptcha $service)
    {
        return view('admin.forms.recaptcha', ['settings' => $service->settings()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'type' => 'required|in:v2_checkbox',
            'site_key' => 'nullable|string|regex:/^[a-zA-Z0-9_-]+$/|max:255',
            'secret_key' => 'nullable|string|max:1000', 'clear_secret' => 'nullable|boolean',
            'public_forms' => 'required|boolean', 'auth_forms' => 'required|boolean',
            'hostnames' => 'required|string|max:2000',
        ]);
        $hosts = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,]+/', $data['hostnames'])))));
        if (! $hosts || count($hosts) > 20 || collect($hosts)->contains(fn ($h) => $h !== 'localhost' && ! filter_var($h, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
            throw ValidationException::withMessages(['hostnames' => 'Enter exact hostnames only, separated by commas. No schemes, ports or wildcard hosts.']);
        }
        $settings = RecaptchaSetting::find(1) ?? new RecaptchaSetting(['id' => 1]);
        $secret = $data['secret_key'] ?? null;
        if ($request->boolean('clear_secret')) {
            $settings->secret_key = null;
        }
        if ($secret) {
            $settings->secret_key = $secret;
        }
        if ($request->boolean('enabled') && (! $settings->secret_key || empty($data['site_key']))) {
            throw ValidationException::withMessages(['site_key' => 'A matching v2 Checkbox site key and secret are required before enabling.']);
        }
        unset($data['secret_key'], $data['clear_secret']);
        $settings->fill(array_replace($data, ['hostnames' => $hosts, 'updated_by' => $request->user()->id]));
        $settings->save();

        return back()->with('success', 'Settings saved. Complete a real verification test before enabling enforcement on authentication flows.');
    }

    public function test(Request $request, Recaptcha $service)
    {
        $token = $request->input('g-recaptcha-response');
        $service->verify(is_string($token) ? $token : null);

        return back()->with('success', 'Google verified this token and hostname successfully.');
    }
}
