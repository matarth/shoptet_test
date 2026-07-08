<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Client;

use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

readonly class BalikovnaClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $feedUrl,
    ) {
    }

    /**
     * @throws BalikovnaException
     */
    public function download(): string
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'balikovna_');

        if (false === $temporaryFile) {
            throw BalikovnaException::byFailedTempFileCreation();
        }

        $response = $this->httpClient->request('GET', $this->feedUrl);
        $content = $response->getContent();

        if (false === file_put_contents($temporaryFile, $content)) {
            unlink($temporaryFile);

            throw BalikovnaException::byFailedWrite($temporaryFile);
        }

        return $temporaryFile;
    }
}
