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

        $file = fopen($temporaryFile, 'wb');

        if (false === $file) {
            unlink($temporaryFile);

            throw BalikovnaException::byFailedWrite($temporaryFile);
        }

        $deleteTemporaryFile = false;

        try {
            $response = $this->httpClient->request('GET', $this->feedUrl);

            foreach ($this->httpClient->stream($response) as $chunk) {
                if ($chunk->isTimeout() || $chunk->isFirst() || $chunk->isLast()) {
                    continue;
                }

                if (false === fwrite($file, $chunk->getContent())) {
                    throw BalikovnaException::byFailedWrite($temporaryFile);
                }
            }
        } catch (BalikovnaException $exception) {
            $deleteTemporaryFile = true;

            throw $exception;
        } catch (\Throwable $exception) {
            $deleteTemporaryFile = true;

            throw BalikovnaException::byFailedDownload($this->feedUrl, $exception);
        } finally {
            fclose($file);

            if ($deleteTemporaryFile && is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }

        return $temporaryFile;
    }
}
