<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RollbackLegacyArticles extends Command
{
    protected $signature = 'legacy:rollback-articles
        {--source=derapserayu-node : Nilai legacy_source yang akan dihapus}
        {--delete-media : Hapus juga direktori media legacy dari public storage}
        {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Remove articles imported from one legacy source';

    public function handle(): int
    {
        $source = trim((string) $this->option('source'));
        $articles = Article::where('legacy_source', $source)->get(['id', 'legacy_id']);

        if ($articles->isEmpty()) {
            $this->info("Tidak ada artikel dengan legacy_source {$source}.");

            return self::SUCCESS;
        }

        $this->warn("{$articles->count()} artikel legacy akan dihapus beserta relasi turunannya.");

        if (! $this->option('force') && ! $this->confirm('Lanjutkan rollback?')) {
            $this->info('Rollback dibatalkan.');

            return self::SUCCESS;
        }

        try {
            DB::transaction(
                fn () => Article::where('legacy_source', $source)->delete(),
            );

            if ($this->option('delete-media')) {
                foreach ($articles as $article) {
                    if (! preg_match('/\A[A-Za-z0-9_-]+\z/', $article->legacy_id)) {
                        $this->warn("Media legacy_id tidak aman dilewati: {$article->legacy_id}");

                        continue;
                    }

                    Storage::disk('public')->deleteDirectory('legacy/articles/'.$article->legacy_id);
                }
            }
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Rollback {$articles->count()} artikel selesai.");

        return self::SUCCESS;
    }
}
