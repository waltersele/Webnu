<?php

namespace App\Mail\Lifecycle;

class QrOnTableMail extends LifecycleMail
{
    protected function subjectLine(): string
    {
        return __('mail.subjects.qr_on_table');
    }

    protected function templateName(): string
    {
        return 'emails.lifecycle.qr-on-table';
    }
}
