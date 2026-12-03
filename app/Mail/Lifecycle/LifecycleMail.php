<?php

namespace App\Mail\Lifecycle;

use App\PlatformSetting;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

abstract class LifecycleMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var User */
    public $recipient;

    /** @var array<string, mixed> */
    public $context;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(User $recipient, array $context = [])
    {
        $this->recipient = $recipient;
        $this->context = $context;

        // Idioma del cliente (sin idioma guardado, el de la petición en curso o español).
        if ($locale = $recipient->preferredLocale()) {
            $this->locale($locale);
        }
    }

    abstract protected function subjectLine(): string;

    /**
     * Texto del botón. El contexto se arma antes de enviar (cron, petición),
     * así que guarda la clave de traducción (`cta_label_key`) y aquí se traduce
     * ya con el idioma del cliente. Se acepta también un `cta_label` literal.
     */
    protected function ctaLabel(): string
    {
        if (! empty($this->context['cta_label_key'])) {
            return (string) __($this->context['cta_label_key']);
        }

        return (string) ($this->context['cta_label'] ?? __('mail.cta.go_to_panel'));
    }

    abstract protected function templateName(): string;

    public function build()
    {
        $fromAddress = PlatformSetting::mailFromAddress();
        $fromName = PlatformSetting::mailFromName();

        return $this
            ->from($fromAddress, $fromName)
            ->to($this->recipient->email, $this->recipient->name ?: $this->recipient->email)
            ->subject($this->subjectLine())
            ->view($this->templateName())
            ->with([
                'recipient' => $this->recipient,
                'logoUrl' => PlatformSetting::brandUrl('logo'),
                'panelUrl' => url('/admin'),
                'billingUrl' => url('/admin/billing'),
                'supportEmail' => PlatformSetting::contactPublicEmail(),
                'context' => $this->context,
                'ctaUrl' => $this->context['cta_url'] ?? url('/admin'),
                'ctaLabel' => $this->ctaLabel(),
            ]);
    }
}
