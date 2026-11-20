<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RelatedContent
{
    public function options(string $type, array $selected = [], ?int $exclude = null): array
    {
        [$query, $label] = $this->query($type, auth()->user());
        if ($exclude) {
            $query->whereKeyNot($exclude);
        }
        $records = $query->orderBy($label)->get();
        $options = $records->mapWithKeys(fn ($record) => [$record->id => $record->{$label}.' ['.$record->status.']'])->all();
        foreach ($selected as $id) {
            // Keep an existing relationship without disclosing another module's private title.
            if (! isset($options[$id])) {
                $options[$id] = 'Existing unpublished '.$type.' #'.$id.' (link retained)';
            }
        }

        return $options;
    }

    public function validate(string $type, array $requested, array $existing, User $user, string $field): void
    {
        [$query] = $this->query($type, $user);
        $visible = $query->whereKey($requested)->pluck('id')->all();
        if (array_diff($requested, $visible, $existing)) {
            throw ValidationException::withMessages([$field => 'Select published related content or obtain permission to view its private records.']);
        }
    }

    private function query(string $type, User $user): array
    {
        [$query, $label, $module] = match ($type) {
            'article' => [KnowledgeArticle::query(), 'title', 'knowledge'],
            'faq' => [Faq::query(), 'question', 'faqs'],
            'service' => [Service::query(), 'service_title', 'services'],
        };
        if (! Gate::forUser($user)->allows($module.'.view') && ! Gate::forUser($user)->allows($module.'.update')) {
            if ($type !== 'service') {
                $query->published();
            }
        }

        return [$query, $label];
    }
}
