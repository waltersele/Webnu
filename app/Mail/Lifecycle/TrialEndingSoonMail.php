<?php

namespace App\Mail\Lifecycle;

class TrialEndingSoonMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        $days = (int) ($this->context['days_left'] ?? 7);

        return $days <= 1
            ? __('mail.subjects.trial_ending_tomorrow')
            : __('mail.subjects.trial_ending_days', ['days' => $days]);
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.trial-ending-soon';
    }
}
