<header class="admin-header">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <button type="button" class="admin-icon-button d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar"
                aria-controls="admin-sidebar" aria-label="Open navigation"><i class="bi bi-list" aria-hidden="true"></i></button>
        <button type="button" class="admin-icon-button d-none d-lg-inline-flex" data-admin-sidebar-toggle
                aria-controls="admin-sidebar" aria-expanded="true" aria-label="Collapse navigation"><i class="bi bi-layout-sidebar" aria-hidden="true"></i></button>
        <span class="admin-header-context d-none d-sm-block">{{ $location['group'] ?? 'Admin workspace' }}</span>
        <span class="admin-header-context d-sm-none">{{ $brandName }}</span>
    </div>

    <div class="admin-header-actions">
        <a class="btn btn-outline-secondary admin-website-link" href="{{ url('/') }}" target="_blank" rel="noopener" aria-label="Visit website (opens in a new tab)">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="d-none d-md-inline">Visit website</span>
        </a>
        @can('notifications.view')
            @include('admin.shared.notifications')
        @endcan
        <div class="dropdown">
            <button type="button" class="admin-profile-button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                <x-staff-avatar :user="$staff" :size="32"/>
                <span class="d-none d-md-inline text-truncate">{{ $staff->name }}</span>
                <i class="bi bi-chevron-down d-none d-sm-inline" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end admin-profile-menu">
                <li class="dropdown-header text-wrap">{{ $staff->name }}</li>
                <li><a class="dropdown-item" href="{{ route('admin.profile.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>My Profile</a></li>
                <li><a class="dropdown-item" href="{{ route('account.security') }}"><i class="bi bi-shield-check me-2" aria-hidden="true"></i>Account Security</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign Out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
