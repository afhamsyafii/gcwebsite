<?php

namespace App\Services\Forms;

enum CaptchaScope: string
{
    case Contact = 'contact';
    case ServiceQuote = 'service_quote';
    case CareerApplication = 'career_application';
    case CustomForms = 'custom_forms';
    case KnowledgeFeedback = 'knowledge_feedback';
    case FaqFeedback = 'faq_feedback';
    case Login = 'login';
    case ForgotPassword = 'forgot_password';
    case ResetPassword = 'reset_password';
    case StaffInvitation = 'staff_invitation';

    public function authentication(): bool
    {
        return in_array($this, [self::Login, self::ForgotPassword, self::ResetPassword, self::StaffInvitation], true);
    }
}
