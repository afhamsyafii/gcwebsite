<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\RecaptchaSetting;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\FormAccess;
use App\Services\Forms\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RecaptchaController extends Controller
{
    public function edit(Recaptcha $service)
    {
        $row = $service->settings();
        $settings = [
            'enabled' => $row->enabled,
            'site_key' => $row->site_key,
            'public_forms' => $row->public_forms,
            'hostnames' => $row->hostnames,
            'effective_hosts' => $service->hostnames($row),
            'version' => $row->exists ? $row->version : 0,
            'has_secret' => (bool) $row->getRawOriginal('secret_key'),
            'protected_scopes' => $row->protected_scopes ?? [],
            'ready' => $service->publicKey($row) !== null,
            'deployment_keys' => $service->usesDeploymentKeys(),
        ];

        return view('admin.forms.recaptcha', compact('settings'));
    }

    public function update(Request $request, Recaptcha $service)
    {
        $names = array_column(CaptchaScope::cases(), 'value');
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'type' => 'required|in:v2_checkbox',
            'site_key' => 'nullable|string|regex:/^[A-Za-z0-9_-]+$/|max:255',
            'secret_key' => 'nullable|string|max:1000',
            'clear_secret' => 'nullable|boolean',
            'public_forms' => 'required|boolean',
            'hostnames' => 'required|string|max:1000',
            'protected_scopes' => 'sometimes|array:'.implode(',', $names),
            'protected_scopes.*' => 'boolean',
            '_version' => 'required|integer|min:0',
        ]);
        $hosts = array_values(array_unique(array_filter(preg_split('/[\s,]+/', $data['hostnames']))));
        if (! $hosts || array_diff($hosts, Recaptcha::PRODUCTION_HOSTS)) {
            throw ValidationException::withMessages(['hostnames' => 'Use exact approved Gold-Cheers hostnames only.']);
        }

        Rbac::mutate(function () use ($request, $data, $hosts, $service) {
            $actor = FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'recaptcha.manage');
            $row = RecaptchaSetting::whereKey(1)->lockForUpdate()->first();
            abort_unless(($row ? $row->version : 0) === (int) $data['_version'], 409, 'Settings changed. Reload before saving.');
            $row ??= (new RecaptchaSetting)->forceFill(['id' => 1]);
            if ($request->boolean('clear_secret')) {
                if ($data['enabled']) {
                    throw ValidationException::withMessages(['clear_secret' => 'Disable the provider before clearing the saved secret.']);
                }
                $row->secret_key = null;
            }
            if (! empty($data['secret_key'])) {
                $row->secret_key = $data['secret_key'];
            }
            $row->fill(array_intersect_key($data, array_flip(['enabled', 'type', 'site_key', 'public_forms'])));
            $row->hostnames = $hosts;
            if (array_key_exists('protected_scopes', $data)) {
                $row->protected_scopes = array_filter(array_map(fn ($selected) => (bool) $selected, $data['protected_scopes']));
            }

            if ($row->enabled && $service->publicKey($row) === null) {
                throw ValidationException::withMessages(['site_key' => 'Compatible keys and exact hostnames are required before enabling verification.']);
            }
            $row->updated_by = $actor->id;
            $row->version = $row->exists ? $row->version + 1 : 1;
            $row->save();
            Rbac::audit('forms.captcha.updated', 'captcha:global', [
                'enabled' => $row->enabled,
                'public_forms' => $row->public_forms,
                'protected_scopes' => array_keys($row->protected_scopes ?? []),
            ], $actor->id);
        });

        return redirect()->route('forms.security')->with('success', 'CAPTCHA configuration saved.');
    }

    public function test(Request $request, Recaptcha $service)
    {
        $data = $request->validate(['g-recaptcha-response' => 'required|string|max:8192']);
        $actor = $request->user();
        $version = (string) $request->session()->get('auth_version');
        Rbac::mutate(fn () => FormAccess::actor($actor, $version, 'recaptcha.manage'));
        $settings = $service->settings();
        $service->verify($data['g-recaptcha-response'], $settings);
        $stamp = $service->testStamp($settings);
        Rbac::mutate(function () use ($actor, $version, $service, $stamp) {
            $current = FormAccess::actor($actor, $version, 'recaptcha.manage');
            $service->assertTestCurrent($stamp);
            Rbac::audit('forms.captcha.tested', 'captcha:global', [], $current->id);
        });

        return back()->with('success', 'Google verified the token, hostname and challenge freshness.');
    }
}
