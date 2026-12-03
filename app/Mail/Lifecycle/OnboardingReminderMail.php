<?php

namespace App\Mail\Lifecycle;

class OnboardingReminderMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.onboarding_reminder');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.onboarding-reminder';
    }
}
