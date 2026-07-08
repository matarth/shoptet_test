<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Exception;

final class BalikovnaException extends \RuntimeException
{
    public static function byFailedWrite(string $filePath): self
    {
        return new self(sprintf('Unable to write Balikovna feed to temporary file "%s".', $filePath));
    }

    public static function byFailedDownload(string $feedUrl, \Throwable $previous): self
    {
        return new self(sprintf('Unable to download Balikovna feed from "%s".', $feedUrl), 0, $previous);
    }

    public static function byFailedTempFileCreation(): self
    {
        return new self('Unable to create a temporary file to save Balikovna feed.');
    }

    public static function byFailedXmlOpen(string $filePath): self
    {
        return new self(sprintf('Unable to open Balikovna XML file "%s".', $filePath));
    }

    public static function byFailedXmlRowParse(string $filePath): self
    {
        return new self(sprintf('Unable to parse Balikovna XML row from file "%s".', $filePath));
    }

    public static function byEmptyFeed(string $filePath): self
    {
        return new self(sprintf('Balikovna XML feed "%s" does not contain any pickup point rows.', $filePath));
    }

    public static function byDuplicateExternalId(string $externalId): self
    {
        return new self(sprintf('Balikovna XML feed contains duplicate external ID "%s".', $externalId));
    }

    public static function byInvalidXmlField(string $field, string $expected): self
    {
        return new self(sprintf('Balikovna XML field "%s" must be %s.', $field, $expected));
    }
}
