<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\Validator;

use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaXMLStreamer;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use App\PickupPoint\Import\Handlers\Balikovna\Validator\BalikovnaPickupPointXMLValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

final class BalikovnaPickupPointXMLValidatorTest extends TestCase
{
    public function testValidatesValidPickupPointXml(): void
    {
        $validator = new BalikovnaPickupPointXMLValidator();

        $validator->validate($this->loadFirstPickupPoint());

        self::addToAssertionCount(1);
    }

    #[DataProvider('invalidPickupPointProvider')]
    public function testRejectsInvalidPickupPointXml(callable $invalidate): void
    {
        $pickupPoint = $this->loadFirstPickupPoint();
        $invalidate($pickupPoint);

        $validator = new BalikovnaPickupPointXMLValidator();

        $this->expectException(BalikovnaException::class);

        $validator->validate($pickupPoint);
    }

    /**
     * @return iterable<string, array{callable(SimpleXMLElement): void}>
     */
    public static function invalidPickupPointProvider(): iterable
    {
        yield 'PSC is not numeric' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->PSC = 'abc';
            },
        ];

        yield 'NAZEV is empty' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->NAZEV = '';
            },
        ];

        yield 'ADRESA is empty' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->ADRESA = '';
            },
        ];

        yield 'SOUR_X_WGS84 is not float' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->SOUR_X_WGS84 = 'not-float';
            },
        ];

        yield 'SOUR_X_WGS84 is outside longitude range' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->SOUR_X_WGS84 = '181';
            },
        ];

        yield 'SOUR_Y_WGS84 is not float' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->SOUR_Y_WGS84 = 'not-float';
            },
        ];

        yield 'SOUR_Y_WGS84 is outside latitude range' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->SOUR_Y_WGS84 = '91';
            },
        ];

        yield 'OBEC is empty' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->OBEC = '';
            },
        ];

        yield 'TYP is empty' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->TYP = '';
            },
        ];

        yield 'TYP is unknown' => [
            static function (SimpleXMLElement $pickupPoint): void {
                $pickupPoint->TYP = 'unexpected type';
            },
        ];
    }

    private function loadFirstPickupPoint(): SimpleXMLElement
    {
        $streamer = new BalikovnaXMLStreamer();
        $rows = iterator_to_array($streamer->streamRows(__DIR__.'/../DataProvider/fixtures/balikovny.xml'), false);

        self::assertNotEmpty($rows);
        self::assertInstanceOf(SimpleXMLElement::class, $rows[0]);

        return $rows[0];
    }
}
