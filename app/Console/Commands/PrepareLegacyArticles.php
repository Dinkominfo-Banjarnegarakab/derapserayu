<?php

namespace App\Console\Commands;

use App\Services\Legacy\PrepareLegacyArticlePackage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class PrepareLegacyArticles extends Command
{
    protected $signature = 'legacy:prepare-articles
        {source=storage/app/private/legacy/derapserayu_pgsql.sql : Path dump PostgreSQL lokal}
        {--output=storage/app/private/legacy-import : Direktori paket hasil ekstraksi}';

    protected $description = 'Prepare a sanitized article and media package from the legacy PostgreSQL dump';

    public function handle(PrepareLegacyArticlePackage $preparer): int
    {
        $source = $this->absolutePath((string) $this->argument('source'));
        $output = $this->absolutePath((string) $this->option('output'));

        if (! File::isFile($source)) {
            $this->error("Dump tidak ditemukan: {$source}");

            return self::FAILURE;
        }

        if ($this->isInsidePublicDirectory($output)) {
            $this->error('Direktori output tidak boleh berada di dalam public/.');

            return self::FAILURE;
        }

        $this->info('Menyiapkan artikel dan media dari dump lokal...');

        try {
            $result = $preparer->handle(
                $source,
                $output,
                fn (int $position, string $title) => $this->line("[{$position}] {$title}"),
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['Hasil', 'Jumlah'], [
            ['Artikel', $result['article_count']],
            ['Published', $result['published_count']],
            ['Draft', $result['draft_count']],
            ['File media', $result['media_count']],
            ['Peringatan', $result['warning_count']],
        ]);
        $this->info("Manifest: {$result['manifest']}");
        $this->info("Laporan: {$result['report']}");

        return self::SUCCESS;
    }

    private function absolutePath(string $path): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path)) {
            return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        }

        return base_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path));
    }

    private function isInsidePublicDirectory(string $path): bool
    {
        $public = rtrim(strtolower(str_replace('\\', '/', public_path())), '/').'/';
        $normalized = rtrim(strtolower(str_replace('\\', '/', $path)), '/').'/';

        return str_starts_with($normalized, $public);
    }
}
