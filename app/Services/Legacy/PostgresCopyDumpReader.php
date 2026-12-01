<?php

namespace App\Services\Legacy;

use Generator;
use RuntimeException;

class PostgresCopyDumpReader
{
    /**
     * @return Generator<int, array<string, string|null>>
     */
    public function rows(string $path, string $expectedTable): Generator
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuka dump PostgreSQL: {$path}");
        }

        $columns = null;
        $foundTable = false;

        try {
            while (($line = fgets($handle)) !== false) {
                $line = rtrim($line, "\r\n");

                if ($columns === null) {
                    if (! preg_match('/^COPY public\."([^"]+)" \((.+)\) FROM stdin;$/', $line, $matches)) {
                        continue;
                    }

                    if ($matches[1] !== $expectedTable) {
                        continue;
                    }

                    $columns = array_map(
                        static fn (string $column): string => trim(trim($column), '"'),
                        explode(',', $matches[2]),
                    );
                    $foundTable = true;

                    continue;
                }

                if ($line === '\\.') {
                    return;
                }

                $values = explode("\t", $line);

                if (count($values) !== count($columns)) {
                    throw new RuntimeException(sprintf(
                        'Baris COPY tabel %s memiliki %d kolom; seharusnya %d.',
                        $expectedTable,
                        count($values),
                        count($columns),
                    ));
                }

                yield array_combine(
                    $columns,
                    array_map($this->decodeField(...), $values),
                );
            }
        } finally {
            fclose($handle);
        }

        if (! $foundTable) {
            throw new RuntimeException("Tabel {$expectedTable} tidak ditemukan dalam dump PostgreSQL.");
        }

        throw new RuntimeException("Data COPY tabel {$expectedTable} tidak ditutup dengan penanda \\.");
    }

    public function decodeField(string $value): ?string
    {
        if ($value === '\\N') {
            return null;
        }

        $decoded = '';
        $length = strlen($value);

        for ($index = 0; $index < $length; $index++) {
            $character = $value[$index];

            if ($character !== '\\' || $index + 1 >= $length) {
                $decoded .= $character;

                continue;
            }

            $escaped = $value[++$index];
            $simpleEscapes = [
                'b' => "\x08",
                'f' => "\x0C",
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                'v' => "\x0B",
                '\\' => '\\',
            ];

            if (array_key_exists($escaped, $simpleEscapes)) {
                $decoded .= $simpleEscapes[$escaped];

                continue;
            }

            if ($escaped === 'x') {
                $hex = '';

                while ($index + 1 < $length && strlen($hex) < 2 && ctype_xdigit($value[$index + 1])) {
                    $hex .= $value[++$index];
                }

                $decoded .= $hex === '' ? 'x' : chr((int) hexdec($hex));

                continue;
            }

            if ($escaped >= '0' && $escaped <= '7') {
                $octal = $escaped;

                while ($index + 1 < $length && strlen($octal) < 3
                    && $value[$index + 1] >= '0' && $value[$index + 1] <= '7') {
                    $octal .= $value[++$index];
                }

                $decoded .= chr((int) octdec($octal));

                continue;
            }

            $decoded .= $escaped;
        }

        return $decoded;
    }
}
