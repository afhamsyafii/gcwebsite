<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Edit Menu Item</x-slot:title>
    <a href="{{ route('menu.items.index', $menu->id) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
</x-admin.page-heading>
        <section class="section">
            <div class="row">
                <div class="col-lg-8">

                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Menu: {{ $menu->menu_name }}</h5>

                            <form action="{{ route('menu.items.update', $menuItem->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($menuItem) }}">

                                <!-- Title -->
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Menu Title</label>
                                    <input type="text" name="item_name" class="form-control" value="{{ $menuItem->item_name }}" required>
                                </div>

                                <!-- Parent -->
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Parent Menu</label>
                                    <select name="parent_id" class="form-select">
                                        <option value="">Root (Top Level)</option>
                                        @foreach($parents as $parent)
                                        <option value="{{ $parent->id }}" {{ $menuItem->parent_id == $parent->id ? 'selected' : '' }}>
                                            {{ $parent->item_name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <!-- Link Type -->
                                <div class="mb-3">
                                <label class="form-label fw-bold">Linked Page</label>
                                <select name="link_type" id="linkType" class="form-select">
                                    <option value="custom" @selected(old('link_type', $linkType) === 'custom')>Custom URL</option>
                                    <option value="page" @selected(old('link_type', $linkType) === 'page')>CMS Page</option>
                                    {{-- future --}}
                                    {{-- <option value="service">Service</option> --}}
                                </select>
                                </div>

                                <!-- Custom URL -->
                                <div class="mb-3" id="customUrlBox">
                                    <label class="form-label fw-bold">Custom URL</label>
                                    <input type="text" name="custom_url" id="customUrl" class="form-control" value="{{ $menuItem->url }}">
                                </div>

                                <!-- Internal Page + Service Dropdown -->
                                <div class="mb-3 d-none" id="internalBox">
                                    <label class="form-label fw-bold">Select Page or Service</label>
                                    <select name="internal_url" class="form-select">
                                        
                                        <optgroup label="Pages">
                                            @foreach($pages as $page)
                                            <option value="/page/{{ $page->slug }}" @selected(old('internal_url', $internalUrl) === '/page/'.$page->slug)>
                                                {{ $page->page_name }} (/page/{{ $page->slug }})
                                            </option>
                                            @endforeach
                                        </optgroup>

                                        <optgroup label="Services">
                                            @foreach($services as $service)
                                            <option value="/services/{{ $service->service_slug }}" @selected(old('internal_url', $internalUrl) === '/services/'.$service->service_slug)>
                                                {{ $service->service_name }} (/services/{{ $service->service_slug }})
                                            </option>
                                            @endforeach
                                        </optgroup>

                                    </select>
                                </div>

                                <!-- Sort -->
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Sort Order</label>
                                    <input type="number" name="sort_order" class="form-control" value="{{ $menuItem->sort_order }}">
                                </div>

                                <!-- Visibility -->
                                <div class="form-check mb-3">
                                    <input type="checkbox" name="visibility" class="form-check-input" {{ $menuItem->visibility ? 'checked' : '' }}>
                                    <label class="form-check-label">Visible in Menu</label>
                                </div>

                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Update Menu Item
                                </button>

                            </form>

                        </div>
                    </div>

                </div>
            </div>
        </section>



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

    window.addEventListener('DOMContentLoaded', function () {
        document.getElementById('linkType').dispatchEvent(new Event('change'));
    });
    </script>

</x-admin-layout>
