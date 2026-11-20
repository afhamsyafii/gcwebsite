<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title>Dashboard - DiGiTaL@GC</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  @php
    $company = \App\Models\CompanyDetails::first() ?? new \App\Models\CompanyDetails(['brand_name' => 'Gold-Cheers']);
  @endphp
  <!-- Favicons -->
  <link href="{{ \App\Support\PublicImages::url($company->favicon_path) }}" rel="icon">
  <link href="{{ \App\Support\PublicImages::url($company->favicon_path) }}" rel="apple-touch-icon">

  <!-- Google Fonts -->
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/quill/quill.snow.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/quill/quill.bubble.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/remixicon/remixicon.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/simple-datatables/style.css') }}" rel="stylesheet">

  <!-- Template Main CSS File -->
  <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
  @vite(['resources/css/admin.css', 'resources/js/admin.js'])


  <!-- =======================================================
  * Updated: March 6 2025 with Bootstrap v5.3.3
  * Author: Afham
  ======================================================== -->
</head>

<body>

  <!-- ======= Header ======= -->
  <header id="header" class="header fixed-top d-flex align-items-center">

    @php
        $company = \App\Models\CompanyDetails::first() ?? new \App\Models\CompanyDetails(['brand_name' => 'Gold-Cheers']);
    @endphp

    <div class="d-flex align-items-center justify-content-center">
        <a href="{{ route('admin.dashboard') }}" class="logo d-flex align-items-center">
            <img
                src="{{ \App\Support\PublicImages::url($company->logo_path) }}"
                alt="{{ $company->brand_name }}"
                style="max-height: 40px; width: auto;"
            >
        </a>

        <i class="bi bi-list toggle-sidebar-btn"></i>
    </div>

    

    <nav class="header-nav ms-auto">
      <ul class="d-flex align-items-center">


        <li class="nav-item dropdown">

          <a class="nav-link nav-icon" href="/" target="_blank" title="Homepage" >
            <i class="bi bi-globe"></i>
          </a>

        </li>

        @can('notifications.view')
        <li class="nav-item dropdown">
          <a class="nav-link nav-icon" href="#" data-bs-toggle="dropdown" title="Notifications">
            <i class="bi bi-bell"></i>
            @php
              $unreadCount = \App\Models\Notification::visibleTo(auth()->user())->where('is_read', false)->count();
            @endphp
            <span class="badge bg-primary badge-number">{{ $unreadCount }}</span>
          </a>

          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications">
            @php
              $notifications = \App\Models\Notification::visibleTo(auth()->user())->latest()->take(5)->get();
            @endphp

            <li class="dropdown-header">
              You have {{ $unreadCount }} new notification{{ $unreadCount !== 1 ? 's' : '' }}
              @can('notifications.update')
              <form method="POST" action="{{ route('admin.notifications.markAllRead') }}" class="d-inline">
                @csrf @method('PATCH')
                <button type="submit" class="border-0 bg-transparent p-0">
                <span class="badge rounded-pill bg-primary p-2 ms-2">Mark all as read</span>
                </button>
              </form>
              @endcan
            </li>
            <li><hr class="dropdown-divider"></li>

            @forelse($notifications as $note)
              <li class="notification-item position-relative {{ $note->is_read ? '' : 'fw-bold' }}">
                <i class="bi {{ $note->type === 'job' ? 'bi-briefcase text-success' : 'bi-envelope text-primary' }}"></i>
                <div>
                  <h4 >{{ $note->title }}</h4>
                  <p>{{ $note->message }}</p>
                  <small  >{{ $note->created_at->diffForHumans() }}</small>
                  @can('notifications.update')
                  <form method="POST" action="{{ route('notifications.read', $note->id) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="stretched-link border-0 bg-transparent p-0" aria-label="Read notification"></button>
                  </form>
                  @else
                  <a class="stretched-link" aria-label="Open notification" href="{{ \App\Services\Website\NotificationDestination::for($note) }}"></a>
                  @endcan
                </div>
              </li>
              <li><hr class="dropdown-divider"></li>
            @empty
              <li class="dropdown-header text-center">No notifications yet</li>
            @endforelse

            <li class="dropdown-footer"><a href="{{ route('admin.notifications') }}">View all notifications</a></li>
          </ul>
        </li>


        @endcan
        <li class="nav-item dropdown pe-3">

          <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
            <x-staff-avatar :user="Auth::user()" :size="36"/>
            <span class="d-none d-md-block dropdown-toggle ps-2">{{ Auth::user()->name }}</span>
          </a><!-- End Profile Iamge Icon -->

          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile">

            <li>
              <a class="dropdown-item d-flex align-items-center" href="/admin/profile">
                <i class="bi bi-person"></i>
                <span>My Profile</span>
              </a>
            </li>
            <li>
              <hr class="dropdown-divider">
            </li>

            

            <li>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item d-flex align-items-center">
                  <i class="bi bi-box-arrow-right me-2"></i>
                  <span>{{ __('Log Out') }}</span>
                </button>
              </form>
            </li>


          </ul><!-- End Profile Dropdown Items -->

          
        </li><!-- End Profile Nav -->

      </ul>
    </nav><!-- End Icons Navigation -->

  </header><!-- End Header -->

  <!-- ======= Sidebar ======= -->
  <aside id="sidebar" class="sidebar">

    <ul class="sidebar-nav" id="sidebar-nav">
      @can('roles.view')
      <li class="nav-item"><a class="nav-link collapsed" href="{{ route('access.roles') }}"><i class="bi bi-shield-lock"></i><span>Roles & Permissions</span></a></li>
      @endcan
      @can('users.view')
      @can('roles.view')
      <li class="nav-item"><a class="nav-link collapsed" href="{{ route('access.users') }}"><i class="bi bi-person-gear"></i><span>User Roles</span></a></li>
      @endcan
      @endcan
      @can('audit.view')
      <li class="nav-item"><a class="nav-link collapsed" href="{{ route('access.audit') }}"><i class="bi bi-journal-check"></i><span>Security Audit</span></a></li>
      @endcan


      @can('dashboard.view')
<li class="nav-item">
        <a class="nav-link " href="/admin/dashboard">
          <i class="bi bi-grid"></i>
          <span>Dashboard</span>
        </a>
      </li>
@endcan<!-- End Dashboard Nav -->

      @can('users.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/users">
          <i class="bi bi-person-circle"></i>
          <span>User</span>
        </a>
      </li>
@endcan<!-- End Dashboard Nav -->

      @can('partners.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/partners">
          <i class="bi bi-menu-button-wide"></i>
          <span>Partners</span>
          <i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Components Nav -->

      @can('institutions.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/institutions">
          <i class="bi bi-mortarboard"></i><span>Institution</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Forms Nav -->

      @can('employees.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/employees">
          <i class="bi bi-person-vcard"></i><span>Employee</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Tables Nav -->

      @can('services.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/services">
          <i class="bi bi-bar-chart"></i><span>Service</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Charts Nav -->

      @can('clients.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/clients">
          <i class="bi bi-gem"></i><span>Client</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->
      
      @can('products.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/products">
          <i class="bi bi-layout-wtf"></i><span>Product</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->

      @can('menus.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/menus">
          <i class="bi bi-layout-wtf"></i><span>Manage Menu</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->

      @can('insights.view')
<li class="nav-item">
        <a class="nav-link collapsed" data-bs-target="#news-nav" data-bs-toggle="collapse" href="#">
          <i class="bi bi-newspaper"></i><span>Insights</span><i class="bi bi-chevron-down ms-auto"></i>
        </a>
        <ul id="news-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
          <li>
            <a class="nav-link collapsed" href="/admin/insights">
              <i class="bi bi-circle"></i><span>Insight List</span><i class=" ms-auto"></i>
            </a>
          </li>
          <li>
            <a class="nav-link collapsed" href="/admin/tags">
              <i class="bi bi-circle"></i><span>Tags</span><i class=" ms-auto"></i>
            </a>
          </li>
          <li>
            <a class="nav-link collapsed" href="/admin/categories">
              <i class="bi bi-circle"></i><span>Category</span><i class=" ms-auto"></i>
            </a>
          </li>
        </ul>
      </li><!-- End Tables Nav -->
      @endcan

      @if(auth()->user()->can('careers.view') || auth()->user()->can('applications.view'))
<li class="nav-item">
        <a class="nav-link collapsed" data-bs-target="#career-nav" data-bs-toggle="collapse" href="#">
          <i class="bi bi-person-workspace"></i><span>Career</span><i class="bi bi-chevron-down ms-auto"></i>
        </a>
        <ul id="career-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
          @can('careers.view')
          <li>
            <a class="nav-link collapsed" href="/admin/careers">
              <i class="bi bi-circle"></i><span>Job List</span><i class=" ms-auto"></i>
            </a>
          </li>
@endcan
          @can('applications.view')
          <li>
            <a class="nav-link collapsed" href="/admin/applications">
              <i class="bi bi-circle"></i><span>Job Applicants</span><i class=" ms-auto"></i>
            </a>
          </li>
          @endcan
        </ul>
      </li><!-- End Tables Nav -->
      @endif


      @if(auth()->user()->can('knowledge.view') || auth()->user()->can('knowledge.categories') || auth()->user()->can('faqs.view') || auth()->user()->can('knowledge.feedback'))
      <li class="nav-item"><a class="nav-link collapsed" data-bs-target="#knowledge-nav" data-bs-toggle="collapse" href="#"><i class="bi bi-book" aria-hidden="true"></i><span>Knowledge Center</span><i class="bi bi-chevron-down ms-auto" aria-hidden="true"></i></a><ul id="knowledge-nav" class="nav-content collapse" data-bs-parent="#sidebar-nav">
        @can('knowledge.view')<li><a href="{{ route('knowledge.admin.articles.index') }}">Knowledge Articles</a></li>@endcan
        @can('knowledge.categories')<li><a href="{{ route('knowledge.admin.categories.index') }}">Article Categories</a></li>@endcan
        @can('faqs.view')<li><a href="{{ route('faq.admin.index') }}">FAQ Management</a></li>@endcan
        @can('knowledge.feedback')<li><a href="{{ route('knowledge.admin.feedback') }}">Feedback Management</a></li>@endcan
      </ul></li>
      @endif
      @can('forms.view')<li class="nav-item"><a class="nav-link collapsed" href="{{ route('forms.index') }}"><i class="bi bi-ui-checks" aria-hidden="true"></i><span>Custom Forms</span></a></li>@endcan
      @can('submissions.view')<li class="nav-item"><a class="nav-link collapsed" href="{{ route('forms.submissions.index') }}"><i class="bi bi-inbox" aria-hidden="true"></i><span>Form Submissions</span></a></li>@endcan
      @can('recaptcha.manage')<li class="nav-item"><a class="nav-link collapsed" href="{{ route('forms.security') }}"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Form Security</span></a></li>@endcan
      @can('settings.view')
      <li class="nav-item"><a class="nav-link collapsed" href="{{ route('seo.index') }}"><i class="bi bi-search" aria-hidden="true"></i><span>SEO Management</span></a></li>
      @endcan

      @can('pages.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/page-groups">
          <i class="bi bi-layout-wtf"></i><span>Custom Page</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->


      @can('contacts.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/contacts">
          <i class="bi bi-chat-left-text"></i><span>Message</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->

      @can('settings.view')
<li class="nav-item">
        <a class="nav-link collapsed" href="/admin/company-setting">
          <i class="bi bi-sliders"></i><span>Company Settings</span><i class=" ms-auto"></i>
        </a>
      </li>
@endcan<!-- End Icons Nav -->

    </ul>

  </aside><!-- End Sidebar-->

  {{ $slot }}

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>
  <script src="{{ asset('vendor/quill/quill.js') }}"></script>
  <script src="{{ asset('vendor/simple-datatables/simple-datatables.js') }}"></script>
  <script src="{{ asset('vendor/tinymce/tinymce.min.js') }}"></script>
  <script src="{{ asset('vendor/php-email-form/validate.js') }}"></script>
 
  <!-- Template Main JS File -->
  <script src="{{ asset('js/admin.js') }}"></script>

</body>

</html>