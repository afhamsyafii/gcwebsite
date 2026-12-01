<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\ContactRequest;
use App\Models\CompanyDetails;
use App\Models\Service;
use App\Services\Clients\ClientFiles;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\SubmissionTokens;
use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index(Request $request, ClientFiles $clients)
    {
        $cursor = null;
        if (($input = $request->query('client_logos')) !== null) {
            abort_unless(is_string($input) && strlen($input) <= 160, 404);
            $decoded = json_decode(base64_decode(strtr($input, '-_', '+/'), true) ?: '', true);
            abort_unless(is_array($decoded) && is_int($decoded['sort_order'] ?? null)
                && is_int($decoded['id'] ?? null) && is_bool($decoded['_pointsToNextItems'] ?? null), 404);
            $cursor = new Cursor(['sort_order' => $decoded['sort_order'], 'id' => $decoded['id']], $decoded['_pointsToNextItems']);
        }

        return view('frontend.services.index', [
            'services' => Service::inCatalogueOrder()->get(['id', 'service_slug', 'service_title', 'service_desc', 'service_icon', 'file_path']),
        ] + $clients->catalogue($cursor));
    }

    public function show(Request $request, string $slug)
    {
        $service = Service::where('service_slug', $slug)->firstOrFail();

        return view('frontend.services.show', $this->detail($request, $service));
    }

    public function quote(ContactRequest $request, string $slug)
    {
        $service = Service::where('service_slug', $slug)->firstOrFail();
        $key = app(SubmissionTokens::class)->key($request, 'quote:'.$service->id);
        try {
            app(ContactSubmissions::class)->accept($key, $request->validated(), $service->id, $request->input('g-recaptcha-response'));
        } catch (ValidationException $failure) {
            throw $failure->redirectTo(route('services.show', $service->service_slug));
        } catch (ProcessingFailure) {
            $request->session()->flashInput($request->only(['full_name', 'email', 'phone', 'message']));

            return response()->view('frontend.services.show', $this->detail($request, $service, $request->input('submission_token')) + [
                'submissionError' => 'Your quotation request was not accepted. Please try again shortly.',
            ], 503);
        }

        return redirect()->route('services.show', $service->service_slug)->with('success', 'Your quotation request has been received. Our team can review it even if email delivery is delayed.');
    }

    private function detail(Request $request, Service $service, ?string $submissionToken = null): array
    {
        $request->attributes->set(Service::class, $service);
        $sections = $service->sections()->get()->groupBy('kind');

        return [
            'service' => $service,
            'overview' => $this->presentRichText($service->service_content),
            'capabilities' => $sections->get('capability', collect()),
            'benefits' => $sections->get('benefit', collect()),
            'process' => $sections->get('process', collect()),
            'faqs' => $service->publicFaqs()->limit(20)->get(['id', 'question', 'answer', 'slug'])
                ->map(fn ($faq) => ['question' => $faq->question, 'slug' => $faq->slug, 'answer' => $this->presentRichText($faq->answer)]),
            'otherServices' => Service::whereKeyNot($service->id)->inCatalogueOrder()->limit(3)
                ->get(['id', 'service_slug', 'service_title', 'service_desc', 'service_icon']),
            'company' => CompanyDetails::first() ?? new CompanyDetails(['brand_name' => 'Gold-Cheers']),
            'submissionToken' => $submissionToken ?? app(SubmissionTokens::class)->issue($request, 'quote:'.$service->id),
        ];
    }

    private function presentRichText(string $content): string
    {
        // Keep saved HTML intact while nesting its already-sanitised headings below Overview.
        $offset = str_contains($content, '<h1>') ? 2 : 1;

        $content = preg_replace_callback('~<(/?h)([1-6])(?=>)~i', fn ($match) => '<'.$match[1].min(6, (int) $match[2] + $offset), $content);

        return preg_replace_callback('~<table\\b[^>]*>|</table>~i', fn ($match) => $match[0] === '</table>'
            ? '</table></div>'
            : '<div class="bs-table-scroll" role="region" aria-label="Service table" tabindex="0">'.$match[0], $content);
    }
}
