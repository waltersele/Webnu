<?php

namespace App\Mail;

use App\Mail\Subscription\SubscriptionMail;

class WelcomeMail extends SubscriptionMail
{
    protected function subjectLine(): string
    {
        $days = (int) config('plans.trial_days', 30);

        return __('mail.subjects.welcome', ['days' => $days]);
    }

    protected function templateName(): string
    {
        return 'emails.welcome';
    }
}
