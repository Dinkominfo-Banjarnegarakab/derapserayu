<?php

namespace Tests\Unit;

use App\Services\Legacy\PostgresCopyDumpReader;
use PHPUnit\Framework\TestCase;

class PostgresCopyDumpReaderTest extends TestCase
{
    public function test_it_streams_and_decodes_copy_rows(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pgsql-dump-');
        file_put_contents($path, implode("\n", [
            'COPY public."Article" (id, title, content, optional) FROM stdin;',
            implode("\t", ['old-1', 'Judul\\tArtikel', 'Baris satu\\nBaris dua dan \\\\ slash', '\\N']),
            '\\.',
            '',
        ]));

        try {
            $rows = iterator_to_array((new PostgresCopyDumpReader)->rows($path, 'Article'));
        } finally {
            @unlink($path);
        }

        $this->assertSame([
            [
                'id' => 'old-1',
                'title' => "Judul\tArtikel",
                'content' => "Baris satu\nBaris dua dan \\ slash",
                'optional' => null,
            ],
        ], $rows);
    }
}
