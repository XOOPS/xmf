<?php

declare(strict_types=1);

namespace Xmf\ImportExport;

/**
 * RFC-style CSV adapter with multiline-field support.
 *
 * Text that a spreadsheet would run as a formula gets a leading apostrophe.
 * Numbers stay as they are. Pass CsvFormulaPolicy::Preserve for files that are
 * only read back by read(), which does not remove the apostrophe.
 */
final readonly class CsvFormat implements FormatInterface
{
    public function __construct(
        private string $delimiter = ',',
        private string $enclosure = '"',
        private string $escape = '',
        private CsvFormulaPolicy $formulaPolicy = CsvFormulaPolicy::Escape,
    ) {
        foreach (['delimiter' => $delimiter, 'enclosure' => $enclosure] as $name => $character) {
            if (1 !== strlen($character)) {
                throw new \InvalidArgumentException(sprintf('CSV %s must be exactly one byte.', $name));
            }
        }
        if (strlen($escape) > 1) {
            throw new \InvalidArgumentException('CSV escape must be empty or exactly one byte.');
        }
    }

    public function read(string $input): \Generator
    {
        // Before parsing: behind a byte order mark, the quotes of the first name would become part of it.
        if (str_starts_with($input, "\u{FEFF}")) {
            $input = substr($input, strlen("\u{FEFF}"));
        }
        if ('' === trim($input)) {
            return;
        }

        $stream = $this->inputStream($input);
        try {
            $headers = fgetcsv($stream, null, $this->delimiter, $this->enclosure, $this->escape);
            if (false === $headers) {
                return;
            }
            $headers = array_map(static fn(mixed $header): string => trim((string) $header), $headers);
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];
            if (in_array('', $headers, true)) {
                throw new \InvalidArgumentException('CSV headers cannot be empty.');
            }
            if (count($headers) !== count(array_unique($headers))) {
                throw new \InvalidArgumentException('CSV headers must be unique.');
            }

            while (false !== ($values = fgetcsv($stream, null, $this->delimiter, $this->enclosure, $this->escape))) {
                if ([null] === $values) {
                    continue;
                }
                if (count($values) !== count($headers)) {
                    throw new \InvalidArgumentException(sprintf(
                        'CSV row has %d fields; %d were expected.',
                        count($values),
                        count($headers),
                    ));
                }

                /** @var array<string, mixed> $row */
                $row = array_combine($headers, $values);
                yield $row;
            }
        } finally {
            fclose($stream);
        }
    }

    public function write(iterable $rows): string
    {
        $stream = fopen('php://temp', 'w+b');
        if (false === $stream) {
            throw new \RuntimeException('Unable to create the temporary CSV stream.');
        }

        try {
            $headers = null;
            foreach ($rows as $row) {
                if (null === $headers) {
                    $headers = array_keys($row);
                    if ([] === $headers || in_array('', $headers, true)) {
                        throw new \InvalidArgumentException('CSV rows must have non-empty string keys.');
                    }
                    // read() trims the names, drops a byte order mark of the first and rejects equal names.
                    foreach ($headers as $index => $header) {
                        $name = (string) $header;
                        if (trim($name) !== $name || (0 === $index && str_starts_with($name, "\u{FEFF}"))) {
                            throw new \InvalidArgumentException('CSV headers cannot start or end with whitespace or a byte order mark.');
                        }
                    }
                    $columns = array_map($this->normaliseValue(...), $headers);
                    if (count($columns) !== count(array_unique($columns))) {
                        throw new \InvalidArgumentException('CSV headers must be unique, also after formulas were escaped.');
                    }
                    $this->putRow($stream, $columns);
                }

                $unexpected = array_diff(array_keys($row), $headers);
                if ([] !== $unexpected) {
                    throw new \InvalidArgumentException('CSV row contains fields absent from the header: ' . implode(', ', $unexpected));
                }

                $values = [];
                foreach ($headers as $header) {
                    $values[] = $this->normaliseValue($row[$header] ?? null);
                }
                $this->putRow($stream, $values);
            }

            rewind($stream);
            $output = stream_get_contents($stream);

            return false === $output ? '' : $output;
        } finally {
            fclose($stream);
        }
    }

    public function name(): string
    {
        return 'csv';
    }

    /** @return resource */
    private function inputStream(string $input)
    {
        $stream = fopen('php://temp', 'w+b');
        if (false === $stream || false === fwrite($stream, $input)) {
            throw new \RuntimeException('Unable to create the temporary CSV stream.');
        }
        rewind($stream);

        return $stream;
    }

    /**
     * @param resource $stream
     * @param list<mixed> $values
     */
    private function putRow($stream, array $values): void
    {
        if (false === fputcsv($stream, $values, $this->delimiter, $this->enclosure, $this->escape, "\n")) {
            throw new \RuntimeException('Unable to write a CSV row.');
        }
    }

    private function normaliseValue(mixed $value): string
    {
        if (null === $value) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (!is_scalar($value) && !$value instanceof \Stringable) {
            throw new \InvalidArgumentException('CSV values must be scalar, null, or Stringable.');
        }

        $value = (string) $value;
        if (
            CsvFormulaPolicy::Escape === $this->formulaPolicy
            && 1 === preg_match('/^[=+\-@\t\r]/', $value)
            && !is_numeric($value)
        ) {
            return "'" . $value;
        }

        return $value;
    }
}
