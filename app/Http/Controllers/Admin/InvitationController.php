<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Security\Rbac;
use App\Services\StaffInvitations;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:pending,accepted,revoked,expired', 'q' => 'nullable|string|max:100']);
        $query = StaffInvitation::with('acceptedUser:id');
        if ($request->filled('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->input('q').'%')->orWhere('email', 'like', '%'.$request->input('q').'%'));
        }
        match ($request->input('status')) {
            'accepted' => $query->whereNotNull('accepted_at'),
            'revoked' => $query->whereNotNull('revoked_at'),
            'pending' => $query->whereNull('accepted_at')->whereNull('revoked_at')->whereNull('expired_at')->where('expires_at', '>', now()),
            'expired' => $query->whereNull('accepted_at')->whereNull('revoked_at')->where(fn ($q) => $q->whereNotNull('expired_at')->orWhere('expires_at', '<=', now())),
            default => null,
        };
        $roles = Role::where('guard_name', 'web')->where('name', '!=', 'Super Admin')->with('permissions')->orderBy('name')->get()->filter(fn ($r) => Rbac::isSuper($request->user()) || $r->permissions->every(fn ($p) => Rbac::assigned($request->user(), $p->name)));

        return view('admin.users.invitations', ['invitations' => $query->latest('id')->paginate(20)->withQueryString(), 'roles' => $roles, 'roleNames' => Role::pluck('name', 'id')]);
    }

    public function store(Request $request, StaffInvitations $service)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'role_ids' => 'required|array|min:1', 'role_ids.*' => 'integer|distinct|exists:roles,id']);
        $service->create($request->user(), (string) $request->session()->get('auth_version'), $data);

        return back()->with('success', 'Invitation created. Delivery is pending; check its mail status below.');
    }

    public function resend(Request $request, StaffInvitation $invitation, StaffInvitations $service)
    {
        $service->resend($request->user(), (string) $request->session()->get('auth_version'), $invitation);

        return back()->with('success', 'Invitation replaced. Delivery is pending; previous links are invalid.');
    }

    public function revoke(Request $request, StaffInvitation $invitation, StaffInvitations $service)
    {
        $service->revoke($request->user(), (string) $request->session()->get('auth_version'), $invitation);

        return back()->with('success', 'Invitation revoked.');
    }
}
