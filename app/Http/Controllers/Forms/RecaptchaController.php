<?php

namespace App\Http\Controllers\Forms;

use App\Http\Controllers\Controller;
use App\Models\RecaptchaSetting;
use App\Security\Rbac;
use App\Services\Forms\FormAccess;
use App\Services\Forms\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RecaptchaController extends Controller
{
    public function edit(Recaptcha $service)
    {
        $s = $service->settings();

        return view('admin.forms.recaptcha', ['settings' => ['enabled' => $s->enabled, 'type' => $s->type, 'site_key' => $s->site_key, 'public_forms' => $s->public_forms, 'hostnames' => $s->hostnames, 'version' => $s->exists ? $s->version : 0, 'has_secret' => (bool) $s->getRawOriginal('secret_key')]]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['enabled' => 'required|boolean', 'type' => 'required|in:v2_checkbox', 'site_key' => 'nullable|string|regex:/^[A-Za-z0-9_-]+$/|max:255', 'secret_key' => 'nullable|string|max:1000', 'clear_secret' => 'nullable|boolean', 'public_forms' => 'required|boolean', 'hostnames' => 'required|string|max:1000', '_version' => 'required|integer|min:0']);
        $hosts = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,]+/', $data['hostnames'])))));
        if (! $hosts || array_diff($hosts, ['goldcheers.com.my', 'www.goldcheers.com.my'])) {
            throw ValidationException::withMessages(['hostnames' => 'Use exact approved Gold-Cheers hostnames only.']);
        }
        Rbac::mutate(function () use ($request, $data, $hosts) {
            $actor = FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'recaptcha.manage');
            $s = RecaptchaSetting::whereKey(1)->lockForUpdate()->first();
            abort_unless(($s ? $s->version : 0) === (int) $data['_version'], 409, 'Settings changed. Reload before saving.');
            $s ??= (new RecaptchaSetting)->forceFill(['id' => 1]);
            if ($request->boolean('clear_secret')) {
                $s->secret_key = null;
            }
            if (! empty($data['secret_key'])) {
                $s->secret_key = $data['secret_key'];
            }
            if ($data['enabled'] && (! $s->secret_key || empty($data['site_key']))) {
                throw ValidationException::withMessages(['site_key' => 'Site key and secret are required before enabling verification.']);
            }
            $s->fill(array_intersect_key($data, array_flip(['enabled', 'type', 'site_key', 'public_forms'])));
            $s->hostnames = $hosts;
            $s->updated_by = $actor->id;
            $s->version = $s->exists ? $s->version + 1 : 1;
            $s->save();
            Rbac::audit('forms.captcha.updated', 'captcha:global', ['enabled' => (bool) $s->enabled], $actor->id);
        });

        return redirect()->route('forms.security')->with('success', 'CAPTCHA configuration saved. Authentication pages are unchanged.');
    }

    public function test(Request $request, Recaptcha $service)
    {
        $data = $request->validate(['g-recaptcha-response' => 'required|string|max:8192']);
        Rbac::mutate(function () use ($request, $data, $service) {
            FormAccess::actor($request->user(), (string) $request->session()->get('auth_version'), 'recaptcha.manage');
            $service->verify($data['g-recaptcha-response']);
        });

        return back()->with('success', 'Google verified the token, hostname and challenge freshness.');
    }
}
