<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Free edita sin límite: los correos de fin de prueba no dicen que se pierden los cambios. */
class TrialEmailsCopyTest extends TestCase
{
    public function test_los_correos_de_fin_de_prueba_cuentan_lo_que_de_verdad_se_pierde(): void
    {
        foreach (['es', 'en', 'fr', 'de', 'it', 'ca'] as $l) {
            foreach (['trial_ending_soon', 'trial_expired', 'win_back'] as $key) {
                $body = trans("mail.lifecycle.$key.body", [], $l);
                $this->assertDoesNotMatchRegularExpression('/ilimitad|sin límites|unlimited|illimit|unbegrenzt|il·limitad/iu', $body, "$l.$key");
                $this->assertMatchesRegularExpression('/v[íi]d[ée]o/iu', $body, "$l.$key");
            }
        }
    }
}
