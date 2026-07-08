<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;
use App\PickupPoint\Import\Handlers\Balikovna\Client\BalikovnaClient;
use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaDataProvider;
use App\PickupPoint\Import\Handlers\Balikovna\DataProvider\BalikovnaXMLStreamer;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use App\PickupPoint\Import\Handlers\Balikovna\Factory\BalikovnaPickupPointDTOFactory;
use App\PickupPoint\Import\Handlers\Balikovna\Validator\BalikovnaPickupPointXMLValidator;
use PHPUnit\Framework\TestCase;

final class BalikovnaDataProviderTest extends TestCase
{
    public function testReturnsDtosCreatedFromStreamedXmlRows(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'balikovna_fixture_');

        self::assertIsString($temporaryFixture);
        self::assertTrue(copy(__DIR__.'/fixtures/balikovny.xml', $temporaryFixture));

        $firstDto = new PickupPointImportDTO(
            externalId: hash('sha256', '10000|Praha 10|Cernokostelecka 2020/20, Strasnice, 10000, Praha 10|14.492777|50.076442'),
            carrier: 'balikovna',
            type: PickupPointTypeEnum::Point,
            status: PickupPointStatusEnum::Available,
            city: 'Praha',
            name: 'Praha 10',
            address: 'Cernokostelecka 2020/20, Strasnice, 10000, Praha 10',
            zipCode: '10000',
            country: 'CZ',
            latitude: '50.076442',
            longitude: '14.492777',
        );
        $secondDto = new PickupPointImportDTO(
            externalId: hash('sha256', '10002|Praha 10 Allwyn Zabka Kodanska|Kodanska 485/63, Vrsovice, 10100, Praha 10|14.460133|50.070808'),
            carrier: 'balikovna',
            type: PickupPointTypeEnum::Point,
            status: PickupPointStatusEnum::Available,
            city: 'Praha',
            name: 'Praha 10 Allwyn Zabka Kodanska',
            address: 'Kodanska 485/63, Vrsovice, 10100, Praha 10',
            zipCode: '10002',
            country: 'CZ',
            latitude: '50.070808',
            longitude: '14.460133',
        );

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($temporaryFixture);

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: new BalikovnaPickupPointXMLValidator(),
            pickupPointDTOFactory: new BalikovnaPickupPointDTOFactory(),
        );

        $data = iterator_to_array($dataProvider->getData(), false);

        self::assertEquals([$firstDto, $secondDto], $data);
        self::assertContainsOnlyInstancesOf(PickupPointImportDTO::class, $data);
    }

    public function testValidatesEveryStreamedXmlRowBeforeCreatingDto(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'balikovna_fixture_');

        self::assertIsString($temporaryFixture);
        self::assertTrue(copy(__DIR__.'/fixtures/balikovny.xml', $temporaryFixture));

        $firstDto = new PickupPointImportDTO(
            externalId: '10000',
            carrier: 'balikovna',
            type: PickupPointTypeEnum::Point,
            status: PickupPointStatusEnum::Available,
            city: 'Praha',
            name: 'Praha 10',
            address: 'Cernokostelecka 2020/20, Strasnice, 10000, Praha 10',
            zipCode: '10000',
            country: 'CZ',
            latitude: '50.076442',
            longitude: '14.492777',
        );
        $secondDto = new PickupPointImportDTO(
            externalId: '10002',
            carrier: 'balikovna',
            type: PickupPointTypeEnum::Point,
            status: PickupPointStatusEnum::Available,
            city: 'Praha',
            name: 'Praha 10 Allwyn Zabka Kodanska',
            address: 'Kodanska 485/63, Vrsovice, 10100, Praha 10',
            zipCode: '10002',
            country: 'CZ',
            latitude: '50.070808',
            longitude: '14.460133',
        );

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($temporaryFixture);

        $validator = $this->createMock(BalikovnaPickupPointXMLValidator::class);
        $validator
            ->expects($this->exactly(2))
            ->method('validate');

        $factory = $this->createMock(BalikovnaPickupPointDTOFactory::class);
        $factory
            ->expects($this->exactly(2))
            ->method('create')
            ->willReturnOnConsecutiveCalls($firstDto, $secondDto);

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: $validator,
            pickupPointDTOFactory: $factory,
        );

        iterator_to_array($dataProvider->getData(), false);
    }

    public function testDoesNotCreateDtoWhenValidationFails(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'balikovna_fixture_');

        self::assertIsString($temporaryFixture);
        self::assertTrue(copy(__DIR__.'/fixtures/balikovny.xml', $temporaryFixture));

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($temporaryFixture);

        $validator = $this->createMock(BalikovnaPickupPointXMLValidator::class);
        $validator
            ->expects($this->once())
            ->method('validate')
            ->willThrowException(BalikovnaException::byInvalidXmlField('PSC', 'numeric'));

        $factory = $this->createMock(BalikovnaPickupPointDTOFactory::class);
        $factory
            ->expects($this->never())
            ->method('create');

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: $validator,
            pickupPointDTOFactory: $factory,
        );

        $this->expectException(BalikovnaException::class);

        iterator_to_array($dataProvider->getData(), false);
    }

    public function testDoesNotCreateDtosBeforeReturnedIterableIsConsumed(): void
    {
        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->never())
            ->method('download');

        $factory = $this->createMock(BalikovnaPickupPointDTOFactory::class);
        $factory
            ->expects($this->never())
            ->method('create');

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: new BalikovnaPickupPointXMLValidator(),
            pickupPointDTOFactory: $factory,
        );

        $data = $dataProvider->getData();

        self::assertIsIterable($data);
    }

    public function testMissingDownloadedFileDoesNotRaiseUnlinkWarning(): void
    {
        $missingFile = sys_get_temp_dir().'/missing-balikovna-'.bin2hex(random_bytes(8)).'.xml';
        $warnings = [];

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($missingFile);

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: new BalikovnaPickupPointXMLValidator(),
            pickupPointDTOFactory: new BalikovnaPickupPointDTOFactory(),
        );

        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            try {
                iterator_to_array($dataProvider->getData(), false);
                self::fail('Expected BalikovnaException to be thrown.');
            } catch (BalikovnaException) {
                self::assertSame([], $warnings);
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testRejectsFeedWithoutRows(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'empty_balikovna_fixture_');

        self::assertIsString($temporaryFixture);
        self::assertNotFalse(file_put_contents($temporaryFixture, '<?xml version="1.0" encoding="UTF-8"?><zv><generated>2026-07-05T17:52:18</generated></zv>'));

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($temporaryFixture);

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: new BalikovnaPickupPointXMLValidator(),
            pickupPointDTOFactory: new BalikovnaPickupPointDTOFactory(),
        );

        $this->expectException(BalikovnaException::class);

        iterator_to_array($dataProvider->getData(), false);
    }

    public function testRejectsDuplicateExternalIdsInFeed(): void
    {
        $temporaryFixture = tempnam(sys_get_temp_dir(), 'duplicate_balikovna_fixture_');

        self::assertIsString($temporaryFixture);
        self::assertNotFalse(file_put_contents($temporaryFixture, <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <zv>
                <row>
                    <PSC>10000</PSC>
                    <NAZEV>Praha 10</NAZEV>
                    <ADRESA>Cernokostelecka 2020/20, Strasnice, 10000, Praha 10</ADRESA>
                    <TYP>pošta</TYP>
                    <OBEC>Praha</OBEC>
                    <SOUR_X_WGS84>14.492777</SOUR_X_WGS84>
                    <SOUR_Y_WGS84>50.076442</SOUR_Y_WGS84>
                </row>
                <row>
                    <PSC>10000</PSC>
                    <NAZEV>Praha 10</NAZEV>
                    <ADRESA>Cernokostelecka 2020/20, Strasnice, 10000, Praha 10</ADRESA>
                    <TYP>pošta</TYP>
                    <OBEC>Praha</OBEC>
                    <SOUR_X_WGS84>14.492777</SOUR_X_WGS84>
                    <SOUR_Y_WGS84>50.076442</SOUR_Y_WGS84>
                </row>
            </zv>
            XML));

        $client = $this->createMock(BalikovnaClient::class);
        $client
            ->expects($this->once())
            ->method('download')
            ->willReturn($temporaryFixture);

        $dataProvider = new BalikovnaDataProvider(
            client: $client,
            xmlStreamer: new BalikovnaXMLStreamer(),
            pickupPointXMLValidator: new BalikovnaPickupPointXMLValidator(),
            pickupPointDTOFactory: new BalikovnaPickupPointDTOFactory(),
        );

        $this->expectException(BalikovnaException::class);

        iterator_to_array($dataProvider->getData(), false);
    }
}
