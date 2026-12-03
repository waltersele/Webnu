<?php

namespace App\Mail\Subscription;

class PaymentSucceededMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.payment_succeeded');
    }

    protected function templateName(): string
    {
        return 'emails.subscriptions.payment-succeeded';
    }
}
