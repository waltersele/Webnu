<?php

namespace App\Mail\Lifecycle;

class CartaInactiveMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.carta_inactive');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.carta-inactive';
    }
}
