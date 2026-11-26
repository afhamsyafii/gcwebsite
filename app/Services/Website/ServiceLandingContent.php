<?php

namespace App\Services\Website;

use App\Models\Faq;
use App\Models\Service;
use App\Support\ServiceIcon;
use Illuminate\Validation\ValidationException;

final class ServiceLandingContent
{
    public function updateSections(Service $service, array $sections): void
    {
        foreach ($sections as $kind => $rows) {
            $next = [];
            foreach ($rows as $position => $row) {
                $next[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'icon' => ServiceIcon::normalize($row['icon'] ?? null),
                    'sort_order' => $position,
                ];
            }

            $current = $service->sections()->where('kind', $kind)->get(['title', 'description', 'icon', 'sort_order'])->toArray();
            if ($current === $next) {
                continue;
            }

            $service->sections()->where('kind', $kind)->delete();
            $service->sections()->createMany(array_map(fn (array $row) => $row + ['kind' => $kind], $next));
        }
    }

    public function updateFaqs(Service $service, array $ids): void
    {
        $ids = array_map('intval', $ids);
        $existing = $service->linkedFaqs()->pluck('faqs.id')->all();
        $new = array_diff($ids, $existing);

        if ($new && Faq::published()->whereKey($new)->count() !== count($new)) {
            throw ValidationException::withMessages(['faq_ids' => 'Choose FAQs that are publicly available.']);
        }

        $service->linkedFaqs()->sync($ids);
    }
}
