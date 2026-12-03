<?php

namespace App\Mail\Lifecycle;

class TrialExpiredMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.trial_expired');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.trial-expired';
    }
}
