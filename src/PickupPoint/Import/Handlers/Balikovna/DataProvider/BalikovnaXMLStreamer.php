<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\DataProvider;

final class BalikovnaXMLStreamer
{
    /**
     * @return iterable<\SimpleXMLElement>
     */
    public function streamRows(string $filePath): iterable
    {
        $reader = new \XMLReader();

        if (!$reader->open($filePath)) {
            throw new \RuntimeException(sprintf('Unable to open XML file "%s".', $filePath));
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
                    throw new \RuntimeException(sprintf('Unable to parse XML row from file "%s".', $filePath));
                }

                yield $element;
            }
        } finally {
            $reader->close();
        }
    }
}
