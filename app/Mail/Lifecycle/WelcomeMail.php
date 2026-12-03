<?php

namespace App\Mail\Lifecycle;

class WelcomeMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.lifecycle_welcome');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.welcome';
    }
}
