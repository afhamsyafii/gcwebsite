<?php

namespace App\View\Components;

use App\Models\CompanyDetails;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Component;
use Illuminate\View\View;

class AdminLayout extends Component
{
    public function render(): View
    {
        $navigation = [
            'Overview' => ['speedometer2', [
                ['Dashboard', 'speedometer2', 'admin.dashboard', ['dashboard.view'], ['dashboard']],
            ]],
            'Content Management' => ['file-earmark-text', [
                ['Custom Pages', 'file-earmark-text', 'pages.index', ['pages.view'], ['pages.*', 'custom.pages.*']],
                ['Page Groups', 'folder2', 'page-groups.index', ['pages.view']],
                ['Insights & Company News', 'newspaper', 'insights.index', ['insights.view'], ['insights.*', 'admin.insights.*']],
                ['Insight Categories', 'collection', 'categories.index', ['insights.view'], ['categories.*']],
                ['Insight Tags', 'tags', 'tags.index', ['insights.view'], ['tags.*']],
                ['Knowledge Articles', 'book', 'knowledge.admin.articles.index', ['knowledge.view'], ['knowledge.admin.articles.*']],
                ['Knowledge Categories', 'folder2-open', 'knowledge.admin.categories.index', ['knowledge.categories'], ['knowledge.admin.categories.*']],
                ['FAQ Management', 'question-circle', 'faq.admin.index', ['faqs.view'], ['faq.admin.*']],
                ['Knowledge Feedback', 'chat-square-text', 'knowledge.admin.feedback', ['knowledge.feedback']],
            ]],
            'Business Management' => ['briefcase', [
                ['Services', 'grid', 'services.index', ['services.view'], ['services.*', 'admin.services.show']],
                ['Software Products', 'box-seam', 'products.index', ['products.view'], ['products.*', 'pricing.*']],
                ['Partners', 'diagram-3', 'partners.index', ['partners.view'], ['partners.*']],
                ['Accomplishments', 'award', 'accomplishments.index', ['accomplishments.view'], ['accomplishments.*']],
                ['Clients', 'buildings', 'clients.index', ['clients.view'], ['clients.*']],
                ['Institutions', 'bank', 'institutions.index', ['institutions.view'], ['institutions.*']],
                ['Employees', 'person-badge', 'employees.index', ['employees.view'], ['employees.*']],
            ]],
            'Engagement & Recruitment' => ['person-plus', [
                ['Contact Messages', 'envelope', 'admin.contacts.index', ['contacts.view'], ['admin.contacts.*']],
                ['Custom Forms', 'ui-checks', 'forms.index', ['forms.view'], ['forms.create', 'forms.edit']],
                ['Form Submissions', 'inbox', 'forms.submissions.index', ['submissions.view'], ['forms.submissions.*']],
                ['Form Security', 'shield-check', 'forms.security', ['recaptcha.manage']],
                ['Job Vacancies', 'briefcase', 'careers.index', ['careers.view'], ['careers.*']],
                ['Job Applications', 'person-lines-fill', 'admin.applications.index', ['applications.view'], ['applications.*']],
            ]],
            'Website Configuration' => ['sliders', [
                ['Menu Management', 'list-ul', 'menus.index', ['menus.view'], ['menus.*', 'menu.items.*']],
                ['SEO Management', 'search', 'seo.index', ['settings.view'], ['seo.*']],
                ['Company Profile & Branding', 'building', 'company_setting.index', ['settings.view']],
                ['Corporate Profile', 'journal-richtext', 'corporate-profile.index', ['corporate_profile.view'], ['corporate-profile.*']],
            ]],
            'Administration & Security' => ['shield-lock', [
                ['Users', 'people', 'users.index', ['users.view'], ['users.*']],
                ['Staff Invitations', 'envelope-plus', 'staff.invitations.index', ['users.view', 'users.create', 'users.update', 'roles.manage']],
                ['User Roles', 'person-gear', 'access.users', ['roles.view', 'users.view'], ['access.assignment']],
                ['Roles & Permissions', 'key', 'access.roles', ['roles.view'], ['access.roles.*']],
                ['Security Audit', 'journal-check', 'access.audit', ['audit.view']],
                ['Profile Settings', 'person-circle', 'admin.profile.edit', [], ['profile.edit']],
                ['Account Security', 'shield-check', 'account.security', []],
            ]],
        ];

        $groups = [];
        $allowedPermissions = [];
        $location = null;
        foreach ($navigation as $group => [$icon, $links]) {
            $items = [];
            foreach ($links as $link) {
                [$label, $itemIcon, $route, $permissions, $patterns] = $link + [4 => []];
                $current = request()->routeIs($route) || ($route === 'admin.dashboard' && request()->routeIs('dashboard'));
                $active = $current || request()->routeIs(...$patterns);
                $allowed = collect($permissions)->every(function (string $permission) use (&$allowedPermissions) {
                    return $allowedPermissions[$permission] ??= Gate::allows($permission);
                });
                if ($active) {
                    $location = ['group' => $group, 'label' => $label, 'url' => $allowed ? route($route) : null, 'current' => $current];
                }
                if ($allowed) {
                    $items[] = ['label' => $label, 'icon' => $itemIcon, 'url' => route($route), 'active' => $active, 'current' => $current];
                }
            }
            if ($items !== []) {
                $groups[] = ['label' => $group, 'icon' => $icon, 'items' => $items, 'active' => $location !== null && $location['group'] === $group];
            }
        }

        return view('layouts.admin', [
            'company' => CompanyDetails::orderBy('id')->first(),
            'groups' => $groups,
            'location' => $location,
        ]);
    }
}
