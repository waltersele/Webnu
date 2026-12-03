<?php

namespace App\Mail\Lifecycle;

class FeatureNudgeMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        if (! empty($this->context['subject_key'])) {
            return (string) __($this->context['subject_key']);
        }

        return (string) ($this->context['subject'] ?? __('mail.subjects.feature_nudge'));
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.feature-nudge';
    }
}
