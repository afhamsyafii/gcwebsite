<a class="admin-nav-link {{ $item['active'] ? 'is-active' : '' }}" href="{{ $item['url'] }}"
   title="{{ $item['label'] }}" @if($item['active']) aria-current="{{ $item['current'] ? 'page' : 'location' }}" @endif>
    <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>
    <span>{{ $item['label'] }}</span>
</a>
