<?php

declare(strict_types=1);

namespace App\Tests\PickupPoint\Import\Handlers\Balikovna\Client;

use App\PickupPoint\Import\Handlers\Balikovna\Client\BalikovnaClient;
use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final class BalikovnaClientTest extends TestCase
{
    public function testDownloadsFeedToTemporaryFile(): void
    {
        $client = new BalikovnaClient(
            new MockHttpClient(new MockResponse(['<zv>', '<row/>', '</zv>'])),
            'https://example.com/balikovny.xml',
        );

        $filePath = $client->download();

        try {
            self::assertFileExists($filePath);
            self::assertSame('<zv><row/></zv>', file_get_contents($filePath));
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
    }

    public function testWrapsHttpClientFailureInBalikovnaException(): void
    {
        $client = new BalikovnaClient(
            new MockHttpClient(static function (): never {
                throw new class extends \RuntimeException implements TransportExceptionInterface {
                };
            }),
            'https://example.com/balikovny.xml',
        );

        $this->expectException(BalikovnaException::class);

        $client->download();
    }

    public function testWrapsUnsuccessfulHttpStatusInBalikovnaException(): void
    {
        $client = new BalikovnaClient(
            new MockHttpClient(new MockResponse('Server error', [
                'http_code' => 500,
                'response_headers' => ['HTTP/1.1 500 Internal Server Error'],
            ])),
            'https://example.com/balikovny.xml',
        );

        $this->expectException(BalikovnaException::class);

        $client->download();
    }
}
