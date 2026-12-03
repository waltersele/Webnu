<?php

namespace App\Mail\Subscription;

class TrialEndingMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.trial_ending');
    }

    protected function templateName(): string
    {
        return 'emails.subscriptions.trial-ending';
    }
}
