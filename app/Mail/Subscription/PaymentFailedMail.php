<?php

namespace App\Mail\Subscription;

class PaymentFailedMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.payment_failed');
    }

    protected function templateName(): string
    {
        return 'emails.subscriptions.payment-failed';
    }
}
