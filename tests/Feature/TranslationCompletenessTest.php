<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cada idioma (en, fr, de, it, ca) debe tener todos los ficheros y claves de
 * resources/lang/es/. Las listas del idioma sustituyen por completo a las de
 * español, así que una clave que falta es contenido que no se muestra.
 */
class TranslationCompletenessTest extends TestCase
{
    private const LOCALES = ['en', 'fr', 'de', 'it', 'ca'];

    /** @return array<string, array{0: string, 1: string}> */
    public static function localeFileProvider(): array
    {
        $cases = [];
        $files = glob(dirname(__DIR__, 2).'/resources/lang/es/*.php') ?: [];

        foreach (self::LOCALES as $locale) {
            foreach ($files as $file) {
                $name = basename($file);
                $cases["{$locale}/{$name}"] = [$locale, $name];
            }
        }

        return $cases;
    }

    #[DataProvider('localeFileProvider')]
    public function test_locale_file_has_every_spanish_key(string $locale, string $file): void
    {
        $base = resource_path('lang');
        $path = "{$base}/{$locale}/{$file}";

        $this->assertFileExists($path, "Falta {$locale}/{$file}");

        $reference = $this->flatten(require "{$base}/es/{$file}");
        $translated = $this->flatten(require $path);

        $missing = array_keys(array_diff_key($reference, $translated));

        $this->assertSame([], $missing, "{$locale}/{$file}: faltan claves: ".implode(', ', $missing));
    }

    public function test_spanish_reference_files_exist(): void
    {
        $this->assertNotEmpty(glob(resource_path('lang/es/*.php')));
    }

    /** @return array<string, mixed> */
    private function flatten(array $values, string $prefix = ''): array
    {
        $flat = [];

        foreach ($values as $key => $value) {
            $flatKey = $prefix.$key;

            if (is_array($value)) {
                $flat += $this->flatten($value, $flatKey.'.');
            } else {
                $flat[$flatKey] = $value;
            }
        }

        return $flat;
    }
}
