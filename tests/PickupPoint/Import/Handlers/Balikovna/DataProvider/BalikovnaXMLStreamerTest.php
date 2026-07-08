<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaXMLStreamer;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

final class BalikovnaXMLStreamerTest extends TestCase
{
    public function testStreamsRowsFromBalikovnaXmlFile(): void
    {
        $streamer = new BalikovnaXMLStreamer();

        $rows = iterator_to_array($streamer->streamRows(__DIR__.'/fixtures/balikovny.xml'), false);

        self::assertCount(2, $rows);
        self::assertContainsOnlyInstancesOf(SimpleXMLElement::class, $rows);

        $firstRow = $rows[0]->children('http://www.cpost.cz/schema/aict/zv_2');
        $secondRow = $rows[1]->children('http://www.cpost.cz/schema/aict/zv_2');

        self::assertSame('10000', (string) $firstRow->PSC);
        self::assertSame('Praha 10', (string) $firstRow->NAZEV);
        self::assertSame('posta', (string) $firstRow->TYP);
        self::assertSame('14.492777', (string) $firstRow->SOUR_X_WGS84);
        self::assertSame('50.076442', (string) $firstRow->SOUR_Y_WGS84);

        self::assertSame('10002', (string) $secondRow->PSC);
        self::assertSame('Praha 10 Allwyn Zabka Kodanska', (string) $secondRow->NAZEV);
        self::assertSame('balikovna partner', (string) $secondRow->TYP);
        self::assertSame('14.460133', (string) $secondRow->SOUR_X_WGS84);
        self::assertSame('50.070808', (string) $secondRow->SOUR_Y_WGS84);
    }
}
