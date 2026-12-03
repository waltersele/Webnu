<?php

namespace App\Mail\Subscription;

class SubscriptionCanceledMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.subscription_canceled');
    }

    protected function templateName(): string
    {
        return 'emails.subscriptions.canceled';
    }
}
