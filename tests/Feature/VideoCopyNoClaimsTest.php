<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Sin datos ni promesas que no podemos respaldar al vender los vídeos. */
class VideoCopyNoClaimsTest extends TestCase
{
    public function test_la_ventana_de_mejora_de_videos_no_tiene_dato_ni_smart_tv(): void
    {
        foreach (['video', 'videos'] as $key) {
            $copy = config("upgrade_triggers.copy.$key");
            $this->assertArrayNotHasKey('stat', $copy);
            $text = json_encode($copy, JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('42', $text);
            $this->assertStringNotContainsString('Smart TV', $text);
            $this->assertStringNotContainsString('Compresión automática', $text);
        }
    }

    public function test_correo_y_portada_no_prometen_mas_ventas(): void
    {
        foreach (['es', 'en', 'fr', 'de', 'it', 'ca'] as $l) {
            $this->assertDoesNotMatchRegularExpression('/venden|sell more|vendent mieux|verkaufen|vendono|venen/i', trans('mail.nudges.videos.subject', [], $l), $l);
            $desc = trans('landing.reels.benefit1_desc', [], $l);
            $this->assertDoesNotMatchRegularExpression('/ticket|spend more|dépense plus|geben mehr aus|scontrino|tiquet/i', $desc, $l);
        }
    }
}
