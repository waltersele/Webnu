<?php

namespace App\Mail\Subscription;

class ManualPlanExpiringMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.manual_plan_expiring');
    }

    protected function templateName(): string
    {
        return 'emails.subscriptions.manual-plan-expiring';
    }
}
