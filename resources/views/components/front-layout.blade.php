@props(['documentLayout' => false, 'previewTitle' => null, 'company' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $company ??= \App\Models\CompanyDetails::first() ?? new \App\Models\CompanyDetails(['brand_name' => 'Gold-Cheers']);
    @endphp
    @if($previewTitle !== null)
        <title>{{ $previewTitle }} · Preview</title>
        <meta name="robots" content="noindex, nofollow">
    @else
        @include('seo.head')
    @endif
    <meta name="keywords" content="{{ $company->meta_keywords }}" />
    <meta name="author" content="Gold-Cheers Holding (M) Sdn. Bhd">

    <!-- Favicon -->
    
    <!-- Favicons -->
    <link href="{{ \App\Support\PublicImages::url($company->favicon_path) }}" rel="icon">
    <link href="{{ \App\Support\PublicImages::url($company->favicon_path) }}" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Raleway:300,300i,400,400i,500,500i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Source+Sans+Pro:ital,wght@0,300;0,400;0,600;0,700;1,300;1,400;1,600;1,700&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="{{ asset('vendor/aos/aos.css') }}" rel="stylesheet">    
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/quill/quill.snow.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/quill/quill.bubble.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/remixicon/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/simple-datatables/style.css') }}" rel="stylesheet">

    <script src="https://unpkg.com/lenis@1.3.27/dist/lenis.min.js"></script>

    <!-- Template Main CSS File -->
    @vite(['resources/js/main1.js', 'resources/css/style.css'])
    {{ $head ?? '' }}

</head>
<body>

@php
    $menus = \App\Models\Menu::whereIn('location_name', ['header', 'footer', 'sidebar'])
        ->where('visibility', true)->orderBy('id')->get()->unique('location_name')->keyBy('location_name');
    $menus->load(['items' => fn ($items) => $items->whereNull('parent_id')->where('visibility', true)
        ->orderBy('sort_order')->orderBy('id')
        ->with(['children' => fn ($children) => $children->where('visibility', true)->orderBy('sort_order')->orderBy('id')])]);
    $headerMenu = $menus->get('header');
    $footerMenu = $menus->get('footer');
    $secondaryMenu = $menus->get('sidebar');
@endphp
<div class="header01" id="header01">
  <div class="utility">
    <div class="container">
      <span>{{ $company->company_name ?? 'Gold-Cheers Holding (M) Sdn. Bhd.' }}</span><span class="u-right">Technology.
          Partnership. Progress.</span>
    </div>
  </div>
  <header id="header" class="header d-flex align-items-center fixed-top">
    <div class="container header-row w-full">
        <a href="/" class="logo d-flex align-items-center me-auto me-xl-0">
            <img src="{{ \App\Support\PublicImages::url($company->logo_path) }}" alt="{{ $company->brand_name }}">
        </a>
        <!-- Desktop Nav -->
        <nav id="navmenu" class="navmenu d-none d-xl-block">
            <ul>
                @if($headerMenu)
                  @foreach($headerMenu->items as $menuItem)
                      @php
                          $visibleChildren = $menuItem->children;
                      @endphp

                      @if($visibleChildren->count())
                          <!-- Dropdown -->
                          <li class="dropdown">
                              <a href="{{ $menuItem->url ?? '#' }}">
                                  {{ $menuItem->item_name }}
                                  <i class="bi bi-chevron-down toggle-dropdown"></i>
                              </a>
                              <ul>
                                  @foreach($visibleChildren as $child)
                                      <li><a href="{{ $child->url ?? '#' }}">{{ $child->item_name }}</a></li>
                                  @endforeach
                              </ul>
                          </li>
                      @else
                          <li><a href="{{ $menuItem->url ?? '#' }}">{{ $menuItem->item_name }}</a></li>
                      @endif
                  @endforeach
                @endif
            </ul>
        </nav>

        <div class="btn-container d-flex align-items-center">
          <!-- @if (Route::has('login'))
            @auth
              <a class="a-log" href="{{ url('/admin/dashboard') }}" target="_blank">Dashboard</a>
            @else
              <a class="a-log" href="{{ route('login') }}" target="_blank">Login</a>
            @endauth
          @endif -->
          <a class="btn-getstarted" href="/contact-us/#contact">Let's talk <i class="bi bi-arrow-right"></i></a>

        </div>

        

      <button class="mobile-toggle d-xl-none" id="openSideMenu" aria-label="Open navigation menu" aria-controls="sideMenu" aria-expanded="false">
        <i class="bi bi-list"></i>
      </button>
    </div>
  </header>
</div>

<main class="{{ $documentLayout ? 'custom-page-document-layout' : 'mt-28 pt-2 md:pt-0' }}">

  @if(! $documentLayout && session('custom_form_receipt'))<div class="container my-3"><div class="alert alert-success" role="status">{{ session('custom_form_receipt') }}</div></div>@endif
  {{ $slot }}

</main>
  



<footer id="footer" class="footer dark-background"> 
  <div class="footer-top"> 
    <div class="container"> 
      <div class="row gy-4"> 
        <div class="col-lg-4 col-md-6 footer-about"> 
          <a href="/" class="logo d-flex align-items-center">
            <img src="{{ \App\Support\PublicImages::url($company->logo_path) }}" alt="{{ $company->brand_name }}">
          </a> 
          <div class="footer-contact pt-3"> 
            <p>{{ $company->address }}</p> 
            <p class="mt-3"><strong>Phone:</strong> <span>{{ $company->phone }}</span></p> 
            <p><strong>Email:</strong> <span>{{ $company->email }}</span></p> 
          </div> 
        </div> 

        @if($footerMenu)
            @foreach($footerMenu->items as $menuItem)
                @php
                    $visibleChildren = $menuItem->children;
                @endphp

                @if($visibleChildren->count())
                    <div class="col-lg-2 col-md-3 footer-links"> 
                      <h4>{{ $menuItem->item_name }}</h4> 
                      <ul> 
                        @foreach($visibleChildren as $child)
                          <li><a href="{{ $child->url ?? '#' }}">{{ $child->item_name }}</a></li>
                        @endforeach
                      </ul> 
                    </div> 
                @else
                    <div class="col-lg-2 col-md-3 footer-links">
                        <ul>
                            <li><a href="{{ $menuItem->url ?? '#' }}">{{ $menuItem->item_name }}</a></li>
                        </ul>
                    </div>
                @endif
            @endforeach
        @endif
      </div> 
    </div> 
  </div> 

  <div class="copyright text-center"> 
    <div class="container d-flex flex-column flex-lg-row justify-content-center justify-content-lg-between align-items-center"> 
      <div class="d-flex flex-column align-items-center align-items-lg-start"> 
        <div> © Copyright <strong><span>Gold-Cheers Holding (M) Sdn. Bhd. (167649-P)</span></strong>. {{ now()->year }}. All Rights Reserved </div>
      </div> 
      <div class="social-links order-first order-lg-last mb-3 mb-lg-0"> 
        <a href="{{ $company->tiktok ?: '#' }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
        <a href="{{ $company->facebook ?: '#' }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
        <a href="{{ $company->instagram ?: '#' }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
        <a href="{{ $company->youtube ?: '#' }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
      </div> 
    </div> 
  </div> 
</footer>




    
  <!-- Side Menu -->
  <div id="sideMenu" class="side-menu" aria-label="Mobile navigation" aria-hidden="true" inert>
    <div class="side-menu-header">
      <span>Menu</span>
      <i class="bi bi-x-lg" id="closeSideMenu" role="button" tabindex="0" aria-label="Close navigation menu"></i>
    </div>

    <!-- Primary Menu -->
    <ul class="side-menu-nav">
        @if($headerMenu)
            @foreach($headerMenu->items as $menuItem)
                @php
                    $visibleChildren = $menuItem->children;
                @endphp

                @if($visibleChildren->count())
                    <li class="has-dropdown">
                        <a href="#" class="dropdown-toggle" role="button" aria-expanded="false">{{ $menuItem->item_name }}</a>
                        <ul class="side-submenu">
                            @foreach($visibleChildren as $child)
                                <li><a href="{{ $child->url ?? '#' }}">{{ $child->item_name }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li><a href="{{ $menuItem->url ?? '#' }}">{{ $menuItem->item_name }}</a></li>
                @endif
            @endforeach
        @endif
    </ul>

    <!-- Secondary Menu (optional) -->
    @if($secondaryMenu)
        <ul class="side-menu-2">
            @foreach($secondaryMenu->items as $item)
                @php
                    $visibleChildren = $item->children;
                @endphp

                @if($visibleChildren->count())
                    <li class="has-dropdown">
                        <a href="#" class="dropdown-toggle" role="button" aria-expanded="false">{{ $item->item_name }}</a>
                        <ul class="side-submenu">
                            @foreach($visibleChildren as $child)
                                <li><a href="{{ $child->url ?? '#' }}">{{ $child->item_name }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li><a href="{{ $item->url ?? '#' }}">{{ $item->item_name }}</a></li>
                @endif
            @endforeach
        </ul>
    @endif

    <!-- Bottom Buttons -->
    <div class="side-menu-buttons">
        @if (Route::has('login'))
            @auth
                <a class="a-log" href="{{ url('/admin/dashboard') }}" target="_blank">Dashboard</a>
            @else
                <a class="a-log" href="{{ route('login') }}" target="_blank">Login</a>
            @endauth
        @endif
        <a href="/contact-us/#contact" class="btn-getstarted">Let's Talk</a>
        <div class="copyright">
            &copy; Copyright <strong><span>GCHSB</span></strong>. All Rights Reserved
        </div>
    </div>
  </div>

<!-- Overlay -->
<div id="sideMenuOverlay"></div>

  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script src="{{ asset('vendor/aos/aos.js') }}"></script>

  <script>
  // Toggle side menu open/close
  const openBtn = document.getElementById('openSideMenu');
  const closeBtn = document.getElementById('closeSideMenu');
  const sideMenu = document.getElementById('sideMenu');
  const overlay = document.getElementById('sideMenuOverlay');

  openBtn.addEventListener('click', () => {
    sideMenu.classList.add('active');
    overlay.classList.add('active');
    sideMenu.removeAttribute('inert');
    sideMenu.setAttribute('aria-hidden', 'false');
    openBtn.setAttribute('aria-expanded', 'true');
    closeBtn.focus();
  });

  closeBtn.addEventListener('click', closeMenu);
  overlay.addEventListener('click', closeMenu);
  closeBtn.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); closeMenu(); } });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && sideMenu.classList.contains('active')) closeMenu(); });

  function closeMenu() {
    sideMenu.classList.remove('active');
    overlay.classList.remove('active');
    sideMenu.setAttribute('inert', '');
    sideMenu.setAttribute('aria-hidden', 'true');
    openBtn.setAttribute('aria-expanded', 'false');
    openBtn.focus();
  }

  // Dropdown toggle inside side menu
  const dropdownToggles = document.querySelectorAll('.side-menu .dropdown-toggle');

  dropdownToggles.forEach(toggle => {
    toggle.addEventListener('keydown', e => { if (e.key === ' ') { e.preventDefault(); toggle.click(); } });
    toggle.addEventListener('click', function(e) {
      e.preventDefault(); // prevent link jump
      const submenu = this.nextElementSibling;
      if (submenu.style.display === 'block') {
        submenu.style.display = 'none';
        this.setAttribute('aria-expanded', 'false');
      } else {
        submenu.style.display = 'block';
        this.setAttribute('aria-expanded', 'true');
      }
    });
  });

  const header = document.getElementById('header01');
  let lastScrollPosition = window.scrollY;

  const updateHeader = () => {
    const currentScrollPosition = window.scrollY;

    if (currentScrollPosition > lastScrollPosition && currentScrollPosition > header.offsetHeight) {
      header.style.transform = 'translateY(-100%)';
    } else if (currentScrollPosition < lastScrollPosition) {
      header.style.transform = 'translateY(0)';
    }

    lastScrollPosition = currentScrollPosition;
  };

  header.style.transition = 'transform 300ms ease-in-out';
  window.addEventListener('scroll', updateHeader, { passive: true });
  </script>



</body>
</html>
