<aside id="admin-sidebar" class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" aria-labelledby="admin-sidebar-label">
    <div class="admin-brand">
        <a href="{{ $home }}" class="admin-brand-link" aria-label="{{ $brandName }} administration">
            @if($brandLogo)
                <img src="{{ $brandLogo }}" alt="" class="admin-brand-image">
            @else
                <span class="admin-brand-mark" aria-hidden="true">GC</span>
            @endif
            <span id="admin-sidebar-label" class="admin-brand-text">
                <strong>{{ $brandName }}</strong>
                <small>Admin workspace</small>
            </span>
        </a>
        <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="Close navigation"></button>
    </div>

    <nav class="admin-navigation" aria-label="Administration">
        @foreach($groups as $group)
            @if($group['label'] === 'Overview')
                <div class="admin-nav-overview">
                    @foreach($group['items'] as $item)
                        @include('admin.shared.nav-link')
                    @endforeach
                </div>
            @else
                <details class="admin-nav-group" @if($group['active']) open @endif>
                    <summary class="admin-nav-summary {{ $group['active'] ? 'is-active' : '' }}" title="{{ $group['label'] }}">
                        <i class="bi bi-{{ $group['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $group['label'] }}</span>
                        <i class="bi bi-chevron-down admin-nav-chevron" aria-hidden="true"></i>
                    </summary>
                    <ul class="admin-nav-children">
                        @foreach($group['items'] as $item)
                            <li>@include('admin.shared.nav-link')</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endforeach
    </nav>
</aside>
