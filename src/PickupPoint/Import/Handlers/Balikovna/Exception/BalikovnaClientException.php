<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Exception;

final class BalikovnaClientException extends \RuntimeException
{
    public static function byFailedWrite(string $filePath): self
    {
        return new self(sprintf('Unable to write Balikovna feed to temporary file "%s".', $filePath));
    }

    public static function byFailedTempFileCreation(): self
    {
        return new self(sprintf('Unable to create a temporary file to save Balikovna feed.'));
    }
}
