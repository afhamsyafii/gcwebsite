<?php

namespace Tests\Support;

final class ConcurrencyScenarios
{
    public static function for(string $suite): array
    {
        return match ($suite) {
            'staff' => [
                ...array_map(fn ($case) => 'invitation.'.$case, ['accept', 'revoke', 'resend', 'issuer-revoke', 'issuer-suspend', 'roles', 'expire', 'create-user']),
                'invitation.duplicate-create', 'invitation.delayed-delivery', 'profile.suspension', 'root.competing-suspension', 'audit.acceptance', 'audit.suspension',
                ...array_map(fn ($case) => 'reservation.'.$case, ['verify-create', 'reclaim-verify', 'renew-cleanup', 'verify-cleanup', 'cleanup-renew', 'accept-verify', 'cleanup-invite']),
                'audit.reservation-expiry',
                ...array_map(fn ($case) => 'issuer.'.$case, ['create', 'resend', 'revoke-before', 'cleanup-before', 'revoke-after']),
                'audit.issuer-invitation',
            ],
            'rbac' => ['root.competing-demotion', 'account.target-promotion', 'account.actor-revocation', 'authentication.reset-login', 'audit.rollback', 'state.recovery-rollback'],
            'branding' => ['setup.concurrent-first-create', 'record.stale-update', 'record.competing-files', 'actor.session-stage', 'actor.permission-stage', 'files.changed-stage', 'record.audit-rollback', 'state.duplicates'],
            'website' => ['contact.duplicate', 'quote.delete-submit', 'quote.submit-delete', 'notification.revoked-session', 'notification.revoked-role', 'notification.deleted-target', 'contact.double-delete', 'mail.double-claim', 'contact.deleted-before-mail', 'service.stale-update', 'service.stale-sections', 'service.revoked-update', 'product.stale-features', 'corporate-profile.concurrent-create', 'corporate-profile.stale-children', 'employee.stale-photo', 'captcha.settings-rotation', 'captcha.form-closure', 'captcha.duplicate-acceptance', 'recovery.settings-rotation', 'recovery.delayed-mail', 'recovery.failed-mail', 'recovery.email-reassigned', 'recovery.concurrent-cap', 'institution.competing-logo', 'institution.revoked-logo', 'partner.competing-logo', 'partner.revoked-logo'],
            'clients' => ['replacement.competing', 'document.delete-first', 'document.download-first', 'document.revocation', 'publication.competing'],
            'careers' => ['vacancy.close-staged', 'vacancy.delete-submit', 'vacancy.submit-delete', 'receipt.duplicate', 'application.stale-status', 'application.revoked-session', 'application.revoked-role', 'application.delete-update', 'application.download-revoked', 'application.double-delete'],
            'insight-views' => ['counter.atomic', 'counter.withdrawal', 'counter.editor-version'],
            'knowledge' => [...array_merge(...array_map(fn ($module) => array_map(fn ($case) => $module.'.'.$case, ['draft', 'conflict', 'revoked', 'row']), ['article', 'faq'])), 'category.cycle', 'category.visibility', 'relation.article-stale', 'relation.faq-stale'],
            'publishing' => [
                ...array_merge(...array_map(fn ($module) => array_map(fn ($case) => $module.'.'.$case, ['draft', 'conflict', 'partial', 'revoked', 'permissions', 'row']), ['pages', 'insights'])),
                ...array_map(fn ($case) => 'taxonomy.'.$case, ['duplicate-create', 'duplicate-update', 'category-delete-assignment', 'tag-delete-assignment', 'stale-update', 'revoked']),
            ],
            default => throw new ConcurrencyFailure('Unknown concurrency suite'),
        };
    }
}
