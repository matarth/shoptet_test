<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Client;

use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class BalikovnaClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $feedUrl,
    ) {
    }

    /**
     * @throws BalikovnaClientException
     */
    public function download(): string
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'balikovna_');

        if (false === $temporaryFile) {
            throw BalikovnaClientException::byFailedTempFileCreation();
        }

        $response = $this->httpClient->request('GET', $this->feedUrl);
        $content = $response->getContent();

        if (false === file_put_contents($temporaryFile, $content)) {
            unlink($temporaryFile);

            throw BalikovnaClientException::byFailedWrite($temporaryFile);
        }

        return $temporaryFile;
    }
}
