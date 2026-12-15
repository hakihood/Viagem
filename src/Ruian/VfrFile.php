<?php

declare(strict_types=1);

namespace Viagem\Ruian;

use DOMElement;
use Generator;
use RuntimeException;
use XMLReader;

/**
 * A zipped file in VFR, the RÚIAN exchange format. It is read as a stream, one element
 * at a time, so memory stays flat however large the file is.
 */
final readonly class VfrFile
{
    /**
     * Records sit at VymennyFormat/Data/<collection>/<record>. They are recognised by
     * depth, because some collections have the same name as their records.
     */
    private const int RECORD_DEPTH = 3;

    public function __construct(
        private string $path,
    ) {}

    public function header(): VfrElement
    {
        $reader = $this->open();
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'Hlavicka') {
                return $this->expand($reader);
            }
        }

        throw new RuntimeException(sprintf('%s has no VFR header.', $this->path));
    }

    /**
     * @return Generator<int, VfrElement> every record in file order, for example Obec, Parcela, AdresniMisto
     */
    public function records(): Generator
    {
        $reader = $this->open();
        $more = $reader->read();
        while ($more) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->depth === self::RECORD_DEPTH) {
                yield $this->expand($reader);
                $more = $reader->next();
                continue;
            }
            $more = $reader->read();
        }

        $error = libxml_get_last_error();
        if ($error !== false) {
            throw new RuntimeException(sprintf('%s is broken: %s', $this->path, trim($error->message)));
        }
    }

    private function open(): XMLReader
    {
        if (!is_file($this->path)) {
            throw new RuntimeException(sprintf('%s does not exist.', $this->path));
        }

        libxml_clear_errors();
        libxml_use_internal_errors(true);

        return XMLReader::fromUri(
            sprintf('zip://%s#%s', $this->path, basename($this->path, suffix: '.zip')),
            flags: LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE,
        );
    }

    private function expand(XMLReader $reader): VfrElement
    {
        $node = $reader->expand();
        if (!$node instanceof DOMElement) {
            throw new RuntimeException(sprintf('Cannot read %s in %s.', $reader->name, $this->path));
        }

        return new VfrElement($node);
    }
}
