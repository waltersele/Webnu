<?php

namespace Tests\Feature;

use App\MenuItem;
use App\Product;
use App\Services\MenuPriceFormatter;
use Tests\TestCase;

/**
 * price_unit/price_portion se guardan como texto y pueden llevar coma decimal.
 * (float) "8,50" vale 8: el precio mostrado nunca debe truncarse.
 */
class PriceDisplayTest extends TestCase
{
    public function test_formateador_respeta_coma_y_punto_decimal(): void
    {
        $f = app(MenuPriceFormatter::class);

        $this->assertSame('8,50 ' . MenuPriceFormatter::EURO, $f->formatAmount('8,50'));
        $this->assertSame('8,50 ' . MenuPriceFormatter::EURO, $f->formatAmount('8.50'));
        $this->assertSame('12,00 ' . MenuPriceFormatter::EURO, $f->formatAmount('12'));
        $this->assertNull($f->formatAmount(''));
        $this->assertNull($f->formatAmount(null));
    }

    public function test_item_de_menu_no_trunca_precio_con_coma(): void
    {
        $item = new MenuItem();
        $item->setRelation('product', new Product(['price_unit' => '8,50', 'price_portion' => null]));

        $this->assertSame('8,50 ' . MenuPriceFormatter::EURO, $item->displayPrice());
    }

    public function test_item_de_menu_usa_media_racion_si_no_hay_precio(): void
    {
        $item = new MenuItem();
        $item->setRelation('product', new Product(['price_unit' => '', 'price_portion' => '4,75']));

        $this->assertSame('4,75 ' . MenuPriceFormatter::EURO, $item->displayPrice());
    }
}
