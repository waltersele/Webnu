<?php

namespace Tests\Feature;

use Tests\TestCase;

/** El blog en catalán no reutiliza los textos en español. */
class BlogCatalanTextsTest extends TestCase
{
    public function test_los_textos_del_blog_en_catalan_estan_traducidos(): void
    {
        $es = trans('blog', [], 'es');
        $ca = trans('blog', [], 'ca');

        $this->assertSame(array_keys($es), array_keys($ca));
        foreach (['intro', 'read_more', 'empty', 'sidebar_latest', 'cta_register'] as $key) {
            $this->assertNotSame($es[$key], $ca[$key], $key);
        }
    }
}
