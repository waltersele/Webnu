<?php

namespace App\Mail\Lifecycle;

class SubscriptionStartedMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.subscription_started');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.subscription-started';
    }
}
