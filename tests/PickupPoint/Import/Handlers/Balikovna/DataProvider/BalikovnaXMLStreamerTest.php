<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaXMLStreamer;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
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

    public function testMalformedXmlThrowsBalikovnaExceptionWithoutWarnings(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'malformed_balikovna_fixture_');
        $warnings = [];

        self::assertIsString($temporaryFixture);
        self::assertNotFalse(file_put_contents($temporaryFixture, '<?xml version="1.0" encoding="UTF-8"?><zv><row><PSC>10000</PSC></zv>'));

        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $streamer = new BalikovnaXMLStreamer();

            try {
                iterator_to_array($streamer->streamRows($temporaryFixture), false);
                self::fail('Expected BalikovnaException to be thrown.');
            } catch (BalikovnaException) {
                self::assertSame([], $warnings);
            }
        } finally {
            restore_error_handler();

            if (is_file($temporaryFixture)) {
                unlink($temporaryFixture);
            }
        }
    }
}
