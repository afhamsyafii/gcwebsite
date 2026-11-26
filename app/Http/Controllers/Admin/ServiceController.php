<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceSection;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\PublicImageUploads;
use App\Services\Website\ServiceLandingContent;
use App\Support\ServiceIcon;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', ['service' => Service::with(['sections', 'linkedFaqs'])->inCatalogueOrder()->get()]);
    }

    public function create()
    {
        return $this->editor('create', new Service);
    }

    public function edit(Service $service)
    {
        return $this->editor('edit', $service);
    }

    private function editor(string $mode, Service $service)
    {
        if ($service->exists) {
            $service->load(['sections', 'linkedFaqs']);
        }
        $linked = $service->exists ? collect($service->linkedFaqs->modelKeys()) : collect();
        $eligible = Faq::published()->orderBy('question')->orderBy('id')->get(['id', 'question', 'service_id']);

        return view('admin.services.'.$mode, [
            'service' => $service,
            'sections' => $service->exists ? $service->sections->groupBy('kind') : collect(),
            'version' => $service->exists ? Administration::version($service) : null,
            'linkedFaqIds' => $linked,
            'eligibleFaqs' => $eligible,
            'unavailableFaqIds' => $linked->diff($eligible->modelKeys()),
        ]);
    }

    public function show(string $id)
    {
        abort(404);
    } // No existing admin detail screen or link.

    private function save(Request $r, ?Service $service = null)
    {
        $validateIcon = static function (string $attribute, string $value, Closure $fail): void {
            if (ServiceIcon::normalize($value) === null) {
                $fail('Enter a supported Bootstrap icon class, such as bi bi-briefcase.');
            }
        };
        $data = $r->validate([
            'service_title' => 'required|string|max:255',
            'service_desc' => 'required|string|max:255',
            'service_content' => 'required|string|max:200000',
            'service_icon' => ['bail', 'nullable', 'string', 'max:255', $validateIcon],
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'hero_tagline' => 'sometimes|nullable|string|max:160',
            'sort_order' => 'sometimes|required|integer|between:0,65535',
            'landing_content' => 'sometimes|accepted',
            'sections' => 'sometimes|array:capability,benefit,process',
            'sections.*' => 'array|list|max:20',
            'sections.capability.*' => 'array:title,description,icon',
            'sections.benefit.*' => 'array:title,description',
            'sections.process.*' => 'array:title,description',
            'sections.*.*.title' => 'required|string|max:140',
            'sections.*.*.description' => 'required|string|max:600',
            'sections.capability.*.icon' => ['bail', 'nullable', 'string', 'max:255', $validateIcon],
            'faq_ids' => 'sometimes|array|list|max:20',
            'faq_ids.*' => 'required|integer|min:1|distinct',
        ] + ($service ? ['_version' => 'required|string|size:64'] : []));
        $icon = array_key_exists('service_icon', $data) ? ServiceIcon::normalize($data['service_icon']) ?? ServiceIcon::DEFAULT : null;
        $prepared = [];
        $uploads = app(PublicImageUploads::class);
        try {
            $prepared = $uploads->prepare(array_filter(['file_path' => $r->file('file_path')]), ['file_path' => 'service_images']);
            Rbac::mutate(function () use ($r, $service, $data, $icon, $prepared) {
                $actor = Administration::actor($r->user(), (string) $r->session()->get('auth_version'), $service ? 'services.update' : 'services.create');
                $current = $service ? Service::whereKey($service->id)->lockForUpdate()->firstOrFail() : new Service;
                if ($service) {
                    abort_unless(hash_equals(Administration::version($current), $data['_version']), 409, 'Service changed. Reload before saving.');
                } else {
                    $slug = Str::slug($data['service_title']);
                    if ($slug === '') {
                        throw ValidationException::withMessages(['service_title' => 'Use a title with a valid URL representation.']);
                    }
                    $current->service_slug = substr($slug, 0, 180).'-'.Str::lower(Str::random(12));
                    $current->file_path = '';
                }
                $current->service_icon = $icon ?? $current->service_icon;
                $current->fill(Arr::only($data, ['service_title', 'service_desc', 'service_content', 'hero_tagline', 'sort_order']) + $prepared)->save();
                $content = app(ServiceLandingContent::class);
                $sections = $data['sections'] ?? [];
                if (isset($data['landing_content'])) {
                    $sections += array_fill_keys(array_keys(ServiceSection::KINDS), []);
                }
                $content->updateSections($current, $sections);
                if (isset($data['landing_content']) || array_key_exists('faq_ids', $data)) {
                    $content->updateFaqs($current, $data['faq_ids'] ?? []);
                }
                Rbac::audit($service ? 'service.updated' : 'service.created', 'service:'.$current->id, [], $actor->id);
            });
        } catch (\Throwable $e) {
            $uploads->discard($prepared);
            if ($e instanceof ProcessingFailure || $e instanceof QueryException) {
                return response()->json(['message' => 'Service could not be saved. Existing images have been retained.'], 503);
            }
            throw $e;
        }

        return redirect()->route('services.index')->with('success', 'Service saved; existing URL retained.');
    }

    public function store(Request $r)
    {
        return $this->save($r);
    }

    public function update(Service $service, Request $r)
    {
        return $this->save($r, $service);
    }

    public function destroy(Request $r, string $id)
    {
        $r->validate(['_version' => 'required|string|size:64']);
        Rbac::mutate(function () use ($r, $id) {
            $actor = Administration::actor($r->user(), (string) $r->session()->get('auth_version'), 'services.delete');
            $current = Service::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(Administration::version($current), $r->input('_version')), 409, 'Service changed. Reload before deleting.');
            $current->delete(); // Public assets retained for reviewed reconciliation; quote history retained by nullable FK.
            Rbac::audit('service.deleted', 'service:'.$id, [], $actor->id);
        });

        return redirect()->route('services.index')->with('success', 'Service deleted; quotation history retained.');
    }
}
