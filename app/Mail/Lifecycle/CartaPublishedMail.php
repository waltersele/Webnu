<?php

namespace App\Mail\Lifecycle;

class CartaPublishedMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.carta_published');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.carta-published';
    }
}
