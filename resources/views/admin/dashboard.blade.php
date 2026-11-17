<x-admin-layout>

  <main id="main" class="main">

    <div class="pagetitle">
      <h1>Dashboard</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.html">Home</a></li>
          <li class="breadcrumb-item active">Dashboard</li>
        </ol>
      </nav>
    </div><!-- End Page Title -->

    <section class="section dashboard">
      <div class="row">

        <!-- Left side columns -->
        <div class="col-lg-8">
          <div class="row">

            <!-- Visitors Card -->
            <div class="col-xxl-4 col-md-6">
              <div class="card info-card sales-card">

                <div class="filter">
                  <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
                  <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                    <li class="dropdown-header text-start">
                      <h6>Filter</h6>
                    </li>
                    <li><a class="dropdown-item visitor-filter" href="#" data-filter="today">Today</a></li>
                    <li><a class="dropdown-item visitor-filter" href="#" data-filter="month">This Month</a></li>
                    <li><a class="dropdown-item visitor-filter" href="#" data-filter="total">All Time</a></li>
                  </ul>
                </div>

                <div class="card-body">
                  <h5 class="card-title">Visitors <span id="visitor-filter-label">| Today</span></h5>

                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-people"></i>
                    </div>
                    <div class="ps-3">
                      <h6 id="visitor-count">{{ $todayCount }}</h6>
                      <span class="text-muted small pt-2 ps-1" id="visitor-count-label">Today</span>
                    </div>
                  </div>
                </div>

              </div>
            </div><!-- End Visitors Card -->

            <script>
            document.addEventListener("DOMContentLoaded", function () {
              const todayCount = {{ $todayCount }};
              const monthCount = {{ $monthCount }};
              const totalCount = {{ $totalCount }};

              const countElement = document.getElementById("visitor-count");
              const labelElement = document.getElementById("visitor-count-label");
              const filterLabel = document.getElementById("visitor-filter-label");

              document.querySelectorAll(".visitor-filter").forEach(item => {
                item.addEventListener("click", (e) => {
                  e.preventDefault();
                  const filter = e.target.getAttribute("data-filter");

                  if (filter === "today") {
                    countElement.textContent = todayCount;
                    labelElement.textContent = "Today";
                    filterLabel.textContent = "| Today";
                  } else if (filter === "month") {
                    countElement.textContent = monthCount;
                    labelElement.textContent = "This Month";
                    filterLabel.textContent = "| This Month";
                  } else if (filter === "total") {
                    countElement.textContent = totalCount;
                    labelElement.textContent = "All Time";
                    filterLabel.textContent = "| All Time";
                  }
                });
              });
            });
            </script>



            <!-- News Counter Card -->
            <div class="col-xxl-4 col-md-6">
              <div class="card info-card revenue-card">

                <div class="filter">
                  <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
                  <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                    <li class="dropdown-header text-start">
                      <h6>Filter</h6>
                    </li>
                    <li><a class="dropdown-item filter-option" data-count="{{ $totalInsight }}" href="#">Total Insight</a></li> 
                    <li><a class="dropdown-item filter-option" data-count="{{ $blogCount }}" href="#">Blog Posted</a></li> 
                    <li><a class="dropdown-item filter-option" data-count="{{ $eventCount }}" href="#">Event Posted</a></li> 
                  </ul>
                </div>

                <div class="card-body">
                  <h5 class="card-title"> Insight <span>| Posted</span></h5>

                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-newspaper"></i>
                    </div>
                    <div class="ps-3">
                      <h6 id="info-count">{{ $totalInsight }}</h6>
                      <span class="text-muted small pt-2 ps-1" id="selected-category"> Total Insight</span>

                    </div>
                  </div>
                </div>

              </div>
            </div><!-- End News Counter Card -->

            <script>
              document.addEventListener("DOMContentLoaded", function () {
                  const filterOptions = document.querySelectorAll(".filter-option");
                  const infoCount = document.getElementById("info-count");
                  const selectedCategory = document.getElementById("selected-category");

                  filterOptions.forEach(option => {
                      option.addEventListener("click", function (event) {
                          event.preventDefault(); 
                          let count = this.getAttribute("data-count"); 
                          let categoryText = this.textContent; 

                          infoCount.textContent = count; 
                          selectedCategory.textContent = categoryText; 
                      });
                  });
              });
            </script>

            @can('applications.view')
<!-- Customers Card -->
            <div class="col-xxl-4 col-xl-12">

              <div class="card info-card customers-card">

                <div class="filter">
                  <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
                  <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                    <li class="dropdown-header text-start"><h6>Filter</h6></li>
                    <li><a class="dropdown-item" href="{{ route('admin.dashboard', ['filter' => 'today']) }}">Today</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.dashboard', ['filter' => 'month']) }}">This Month</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.dashboard', ['filter' => 'year']) }}">This Year</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.dashboard', ['filter' => 'all']) }}">All Time</a></li>
                  </ul>
                </div>

                <div class="card-body">
                  <h5 class="card-title">Applicants <span>| {{ $filterLabel }}</span></h5>

                  <div class="d-flex align-items-center">
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                      <i class="bi bi-people"></i>
                    </div>
                    <div class="ps-3">
                      <h6>{{ $applicationsCount }}</h6>

                      @if ($applicationsChange > 0)
                        <span class="text-success small pt-1 fw-bold">+{{ number_format($applicationsChange, 1) }}%</span>
                        <span class="text-muted small pt-2 ps-1">increase</span>
                      @elseif ($applicationsChange < 0)
                        <span class="text-danger small pt-1 fw-bold">{{ number_format($applicationsChange, 1) }}%</span>
                        <span class="text-muted small pt-2 ps-1">decrease</span>
                      @else
                        <span class="text-muted small pt-1 fw-bold">0%</span>
                        <span class="text-muted small pt-2 ps-1">no change</span>
                      @endif
                    </div>
                  </div>
                </div>
              </div>


            </div><!-- End Customers Card -->
@endcan


            <!-- Visitor Reports -->
            <div class="col-12">
              <div class="card">

                <div class="card-body">
                  <h5 class="card-title">Visitors</h5>

                  <!-- Line Chart -->
                  <div id="visitorChart"></div>

                  <script>
                    document.addEventListener("DOMContentLoaded", () => {
                      // Blade data
                      const yearCount = {{ $yearCount ?? 0 }};
                      const last7Days = @json($last7Days); // e.g. ["2025-10-24","2025-10-25",...]
                      const last7Counts = @json($last7Counts); // e.g. [10,15,7,20,5,11,18]

                      // Initialize chart
                      const chart = new ApexCharts(document.querySelector("#visitorChart"), {
                        series: [{
                          name: 'Visitors',
                          data: last7Counts
                        }],
                        chart: {
                          height: 350,
                          type: 'area',
                          toolbar: { show: false }
                        },
                        markers: { size: 4 },
                        colors: ['#4154f1'],
                        fill: {
                          type: "gradient",
                          gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.3,
                            opacityTo: 0.4,
                            stops: [0, 90, 100]
                          }
                        },
                        dataLabels: { enabled: false },
                        stroke: { curve: 'smooth', width: 2 },
                        xaxis: {
                          type: 'datetime',
                          categories: last7Days
                        },
                        tooltip: {
                          x: { format: 'dd/MM/yy' }
                        }
                      });
                      chart.render();
                    });
                  </script>
                  <!-- End Line Chart -->
                </div>

              </div>
            </div><!-- End Visitor Reports -->


            @can('applications.view')
<!-- Recent Sales -->
            <div class="col-12">
              <div class="card recent-sales overflow-auto">

                <div class="card-body">
                  <h5 class="card-title">Recent Applicant </h5>

                  <table class="table table-borderless">
                    <thead>
                      <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Name</th>
                        <th scope="col">Job Applied</th>
                        <th scope="col">Application Date</th>
                        <th scope="col">Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($careerApplication as $career_applications)
                      <tr>
                        <th scope="row">{{ $loop->iteration }}</th>
                        <td>{{ $career_applications->full_name }}</td>
                        <td>{{ $career_applications->career->title }}</td>
                        <td>{{ \Carbon\Carbon::parse($career_applications->created_at)->format('F j, Y') }}</td>
                        <td><span class="badge bg-secondary">{{ $career_applications->status }}</span></td>
                      </tr>
                       @endforeach
                    </tbody>
                  </table>

                </div>

              </div>
            </div><!-- End Recent Sales -->
@endcan


            @can('analytics.view')
<!-- Top Selling -->
            <div class="col-12">
              <div class="card top-selling overflow-auto">

                <div class="card-body pb-0">
                  <h5 class="card-title">Visitor</h5>

                  <table class="table table-borderless">
                    <thead>
                      <tr>
                        <th scope="col">IP Address</th>
                        <th scope="col">Country</th>
                        <th scope="col">Visited At</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($visitors as $visitor)
                      <tr>
                          <td>{{ $visitor->ip_address }}</td>
                          <td>{{ $visitor->country }}</td>
                          <td>{{ $visitor->visited_at }}</td>
                      </tr>
                      @endforeach

                    </tbody>
                  </table>

                </div>

              </div>
            </div><!-- End Top Selling -->
@endcan


          </div>
        </div><!-- End Left side columns -->

        <!-- Right side columns -->
        <div class="col-lg-4">

          @can('contacts.view')
<!-- Recent Activity -->
          <div class="card">

            <div class="card-body">
              <h5 class="card-title">Recent Message</h5>

              <div class="activity">
                @foreach ( $mailReceived as $contact )
                  <div class="activity-item d-flex">
                    <div class="activite-label">{{ \Carbon\Carbon::parse($contact->created_at)->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</div>
                    <i class='bi bi-circle-fill activity-badge text-info align-self-start'></i>
                    <div class="activity-content">
                      <a href="/admin/contacts/{{ $contact->id }}" class="text-dark">New Message From <span class="fw-bold text-dark">{{ $contact->full_name }}</span></a>
                    </div>
                  </div><!-- End activity item-->
                @endforeach
              </div>

            </div>
          </div><!-- End Recent Activity -->


@endcan
<!-- News & Updates Traffic -->
          <div class="card">


            <div class="card-body pb-0">
              <h5 class="card-title">Insights &amp; Updates</h5>

              <div class="news">
                @php
                    $str = Illuminate\Support\Str::class;

                    // Get latest published insights
                    $latestInsights = \App\Models\Insight::with('category')
                                        ->where('status', 'published')
                                        ->select('created_at', 'slug', 'uuid', 'author', 'title', 'id', 'content', 'featured_image', 'category_id')
                                        ->latest('created_at')
                                        ->take(5)
                                        ->get();

                    $insightCategories = \App\Models\InsightCategory::with('insights')->get();

                @endphp

                @foreach ($latestInsights as $insight)
                <div class="post-item clearfix">
                  <img src="{{ asset('storage/' . $insight->featured_image) }}" alt="Insight Image">
                  @can('insights.view')
                  <h4><a href="{{ auth()->user()->can('insights.update') ? url('/admin/insights/'.$insight->id.'/edit') : route('admin.insights.read',$insight->id) }}">{{ \Illuminate\Support\Str::words(strip_tags($insight->title), 6, '...') }}</a></h4>
                  @else
                  <h4>{{ \Illuminate\Support\Str::words(strip_tags($insight->title), 6, '...') }}</h4>
                  @endcan
                  <p>{{ \Illuminate\Support\Str::words(strip_tags($insight->content), 10, '...') }}</p>
                </div>
                @endforeach
              </div><!-- End sidebar recent posts-->

            </div>
          </div><!-- End News & Updates -->

        </div><!-- End Right side columns -->

      </div>
    </section>

  </main><!-- End #main -->

</x-admin-layout>