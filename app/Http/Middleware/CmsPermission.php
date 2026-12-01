<?php

namespace App\Http\Middleware;

use App\Security\Rbac;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;

class CmsPermission
{
    public static function requirement(Route $route): ?string
    {
        $uri = $route->uri();
        $formPermissions = [
            'forms.index' => 'forms.view', 'forms.create' => 'forms.create', 'forms.store' => 'forms.create', 'forms.edit' => 'forms.update', 'forms.update' => 'forms.update', 'forms.preview' => 'forms.view', 'forms.duplicate' => 'forms.create', 'forms.destroy' => 'forms.archive',
            'forms.submissions.index' => 'submissions.view', 'forms.submissions.show' => 'submissions.view', 'forms.submissions.update' => 'submissions.update', 'forms.submissions.destroy' => 'submissions.anonymize', 'forms.submissions.download' => 'submissions.download', 'forms.submissions.export' => 'submissions.export', 'forms.submissions.retry' => 'submissions.update',
            'forms.security' => 'recaptcha.manage', 'forms.security.update' => 'recaptcha.manage', 'forms.security.test' => 'recaptcha.manage',
        ];
        if (str_starts_with($uri, 'admin/forms') || str_starts_with($uri, 'admin/form-submissions') || str_starts_with($uri, 'admin/recaptcha')) {
            return $formPermissions[$route->getName()] ?? null;
        }

        $action = $route->getActionMethod();
        if (str_starts_with($uri, 'admin/knowledge') || str_starts_with($uri, 'admin/faqs')) {
            if (str_starts_with($uri, 'admin/knowledge/categories')) {
                return 'knowledge.categories';
            }
            if (str_starts_with($uri, 'admin/knowledge/feedback')) {
                return 'knowledge.feedback';
            }
            if (str_starts_with($uri, 'admin/knowledge/assets')) {
                return 'knowledge.media';
            }
            $module = str_starts_with($uri, 'admin/faqs') ? 'faqs' : 'knowledge';
            $verb = match ($action) {
                'index','preview' => 'view','create','store' => 'create','edit','update' => 'update','destroy' => 'delete',default => null
            };

            return $verb ? "$module.$verb" : null;
        }

        if ($uri === 'admin/users/invitations' || str_starts_with($uri, 'admin/users/invitations/')) {
            return 'users.create';
        }
        if (str_starts_with($uri, 'admin/access/')) {
            return null;
        } // Dedicated gates on every access route.
        if ($uri === 'admin' || $uri === 'dashboard' || $uri === 'admin/dashboard') {
            return 'dashboard.view';
        }
        if (str_starts_with($uri, 'admin/profile')) {
            return 'self';
        }
        $module = match (true) {
            str_starts_with($uri, 'admin/seo') => 'settings',
            str_starts_with($uri, 'admin/page-groups') || str_starts_with($uri, 'admin/custom-pages') => 'pages',
            str_starts_with($uri, 'notifications') => 'notifications',
            str_starts_with($uri, 'admin/applications') => 'applications',
            str_starts_with($uri, 'admin/contacts') => 'contacts',
            str_starts_with($uri, 'admin/company-setting') => 'settings',
            str_starts_with($uri, 'admin/corporate-profile') => 'corporate_profile',
            str_starts_with($uri, 'admin/pricing') || str_starts_with($uri, 'admin/products') => 'products',
            str_starts_with($uri, 'admin/menu-items') || str_starts_with($uri, 'admin/menus') => 'menus',
            str_starts_with($uri, 'admin/categories') || str_starts_with($uri, 'admin/tags') => 'insights',
            default => explode('/', $uri)[1] ?? '',
        };
        $verb = match ($action) {
            'index', 'show', 'preview', 'read', 'overview', 'activity', 'settings' => 'view',
            'create', 'store' => 'create',
            'edit', 'update', 'saveEntry', 'saveSettings', 'setStatus', 'updateStatus', 'markAsRead', 'markAllRead' => 'update',
            'destroy' => 'delete',
            default => null
        };
        if ($route->getName() === 'clients.history.index') {
            return 'clients.view';
        }
        if (in_array($route->getName(), ['applications.document', 'clients.document', 'clients.history.download'], true)) {
            $verb = 'download';
        }

        if (! $verb) {
            return null;
        }

        return in_array("$module.$verb", Rbac::catalog(), true) ? "$module.$verb" : null;
    }

    public function handle(Request $request, Closure $next)
    {
        if (str_starts_with($request->route()->uri(), 'admin/access/')) {
            return $next($request);
        }
        $permission = self::requirement($request->route());
        abort_unless($permission, 403);
        if ($permission !== 'self') {
            Gate::authorize($permission);
        }

        return $next($request);
    }
}
