<?php

namespace App\Mail\Lifecycle;

class WinBackMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.win_back');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.win-back';
    }
}
