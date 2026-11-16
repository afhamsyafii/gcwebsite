<x-admin-layout>

    <main id="main" class="main">

        <div class="pagetitle d-flex justify-content-between align-items-center">
            <h1>Add Menu Item</h1>
            <a href="{{ route('menu.items.index', $menu->id) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <section class="section">
            <div class="row">
                <div class="col-lg-8">

                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Menu: {{ $menu->menu_name }}</h5>

                            <form action="{{ route('menu.items.store') }}" method="POST">
                            @csrf

                                <input type="hidden" name="menu_id" value="{{ $menu->id }}">

                                <!-- Title -->
                                <div class="mb-3">
                                <label class="form-label fw-bold">Menu Title</label>
                                <input type="text" name="item_name" class="form-control" required>
                                </div>

                                <!-- Parent -->
                                <div class="mb-3">
                                <label class="form-label fw-bold">Parent Menu</label>
                                <select name="parent_id" class="form-select">
                                    <option value="">Root (Top Level)</option>
                                    @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->item_name }}</option>
                                    @endforeach
                                </select>
                                </div>

                                <!-- Link Type -->
                                <div class="mb-3">
                                <label class="form-label fw-bold">Link Type</label>
                                <select name="link_type" id="linkType" class="form-select">
                                    <option value="custom">Custom URL</option>
                                    <option value="page">CMS Page</option>
                                    {{-- future --}}
                                    {{-- <option value="service">Service</option> --}}
                                </select>
                                </div>

                                <!-- Custom URL -->
                                <div class="mb-3" id="customUrlBox">
                                    <label class="form-label fw-bold">Custom URL</label>
                                    <input type="text" name="custom_url" class="form-control" placeholder="/about-us or https://example.com">
                                </div>

                                <!-- Internal Page + Service Dropdown -->
                                <div class="mb-3 d-none" id="internalBox">
                                    <label class="form-label fw-bold">Select Page or Service</label>
                                    <select name="internal_url" class="form-select">
                                        
                                        <optgroup label="Pages">
                                            @foreach($pages as $page)
                                            <option value="/page/{{ $page->slug }}">
                                                {{ $page->page_name }} (/page/{{ $page->slug }})
                                            </option>
                                            @endforeach
                                        </optgroup>

                                        <optgroup label="Services">
                                            @foreach($services as $service)
                                            <option value="/services/{{ $service->service_slug }}">
                                                {{ $service->service_name }} (/services/{{ $service->service_slug }})
                                            </option>
                                            @endforeach
                                        </optgroup>

                                    </select>
                                </div>

                                <!-- Sort Order -->
                                <div class="mb-3">
                                <label class="form-label fw-bold">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="0">
                                </div>

                                <!-- Visibility -->
                                <div class="form-check mb-3">
                                <input type="checkbox" name="visibility" class="form-check-input" checked>
                                <label class="form-check-label">Visible in Menu</label>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Save Menu Item
                                </button>

                            </form>


                        </div>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- Auto Disable URL if Page Selected -->
    <script>
    document.getElementById('linkType').addEventListener('change', function () {

        let customBox   = document.getElementById('customUrlBox');
        let internalBox = document.getElementById('internalBox');

        if (this.value === 'custom') {
            customBox.classList.remove('d-none');
            internalBox.classList.add('d-none');
        } 
        else {
            customBox.classList.add('d-none');
            internalBox.classList.remove('d-none');
        }
    });

    
    </script>

</x-admin-layout>
