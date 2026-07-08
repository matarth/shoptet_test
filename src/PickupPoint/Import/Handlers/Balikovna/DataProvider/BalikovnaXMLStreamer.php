<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\DataProvider;

use App\PickupPoint\Import\Handlers\Balikovna\Exception\BalikovnaException;

final class BalikovnaXMLStreamer
{
    /**
     * @return iterable<\SimpleXMLElement>
     */
    public function streamRows(string $filePath): iterable
    {
        $reader = new \XMLReader();

        if (!is_readable($filePath)) {
            throw BalikovnaException::byFailedXmlOpen($filePath);
        }

        if (!$reader->open($filePath)) {
            throw BalikovnaException::byFailedXmlOpen($filePath);
        }

        try {
            while ($reader->read()) {
                if (\XMLReader::ELEMENT !== $reader->nodeType || 'row' !== $reader->name) {
                    continue;
                }

                $xml = $reader->readOuterXml();

                if ('' === $xml) {
                    continue;
                }

                $element = simplexml_load_string($xml);

                if (!$element instanceof \SimpleXMLElement) {
                    throw BalikovnaException::byFailedXmlRowParse($filePath);
                }

                yield $element;
            }
        } finally {
            $reader->close();
        }
    }
}
