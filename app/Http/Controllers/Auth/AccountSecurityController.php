<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\SendAccountMessage;
use App\Security\Rbac;
use App\Services\EmailReservations;
use App\Services\StaffLifecycle;
use App\Services\StaffMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountSecurityController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.security', ['user' => $request->user()->load('roles'), 'logs' => DB::table('security_audit_logs')->where('subject', 'user:'.$request->user()->id)->orderByDesc('id')->paginate(20)]);
    }

    public function revokeSessions(Request $request, StaffLifecycle $service)
    {
        $request->validate(['current_password' => 'required|string']);
        $user = $service->otherSessions($request->user(), (string) $request->session()->get('auth_version'), $request->input('current_password'));
        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $user->auth_version);

        return back()->with('success', 'Other sessions and remembered logins have been revoked.');
    }

    public function verify(Request $request, StaffLifecycle $service)
    {
        $user = $service->verifyEmail($request->user(), (string) $request->session()->get('auth_version'), (string) $request->query('hash'), (string) $request->query('version'));
        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $user->auth_version);

        return redirect()->route('account.security')->with('success', 'Your email address has been verified and updated.');
    }

    public function resend(Request $request)
    {
        $current = Rbac::mutate(function () use ($request) {
            $user = Rbac::actor($request->user(), (string) $request->session()->get('auth_version'));
            abort_unless($user->pending_email || ! $user->email_verified_at, 409);
            if (! EmailReservations::active($user)) {
                app(EmailReservations::class)->stage($user, $user->pending_email ?? $user->email);
                $user->save();
            }
            StaffMail::schedule(new SendAccountMessage($user->id, 'verify-email', hash('sha256', $user->auth_version)));
            Rbac::audit('user.email_verification_requested', 'user:'.$user->id, [], $user->id);

            return $user;
        });

        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $current->auth_version);

        return back()->with('success', 'Verification requested. Check the pending email address; delivery may be delayed.');
    }

    public function cancel(Request $request, EmailReservations $reservations)
    {
        $current = Rbac::mutate(function () use ($request, $reservations) {
            $user = Rbac::actor($request->user(), (string) $request->session()->get('auth_version'));
            if ($user->pending_email !== null) {
                $reservations->clear($user, 'user.email_reservation_cancelled', $user->id);
            }

            return $user;
        });
        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $current->auth_version);

        return back()->with('success', 'Pending email request cancelled. Your current address is unchanged.');
    }
}
