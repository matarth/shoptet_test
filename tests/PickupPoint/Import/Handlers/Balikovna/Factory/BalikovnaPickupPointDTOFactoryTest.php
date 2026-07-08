<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\Factory;

use App\PickupPoint\Import\Handlers\Balikovna\Factory\BalikovnaPickupPointDTOFactory;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use PHPUnit\Framework\TestCase;

final class BalikovnaPickupPointDTOFactoryTest extends TestCase
{
    public function testCreatesStableExternalIdFromPickupPointContent(): void
    {
        $factory = new BalikovnaPickupPointDTOFactory();

        $first = $factory->create($this->createXmlElement('Same PSC, first address'));
        $second = $factory->create($this->createXmlElement('Same PSC, second address'));
        $firstAgain = $factory->create($this->createXmlElement('Same PSC, first address'));

        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->externalId);
        self::assertNotSame($first->externalId, $second->externalId);
        self::assertSame($first->externalId, $firstAgain->externalId);
    }

    public function testRejectsUnknownPickupPointType(): void
    {
        $factory = new BalikovnaPickupPointDTOFactory();

        $this->expectException(BalikovnaException::class);

        $factory->create($this->createXmlElement('Address', 'unexpected type'));
    }

    private function createXmlElement(string $address, string $type = 'posta'): \SimpleXMLElement
    {
        return new \SimpleXMLElement(sprintf(
            <<<'XML'
<row>
    <PSC>10000</PSC>
    <NAZEV>Praha 10</NAZEV>
    <ADRESA>%s</ADRESA>
    <TYP>%s</TYP>
    <OBEC>Praha</OBEC>
    <SOUR_X_WGS84>14.492777</SOUR_X_WGS84>
    <SOUR_Y_WGS84>50.076442</SOUR_Y_WGS84>
</row>
XML,
            htmlspecialchars($address, ENT_XML1),
            htmlspecialchars($type, ENT_XML1)
        ));
    }
}
