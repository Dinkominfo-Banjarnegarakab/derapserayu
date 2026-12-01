<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ImportLegacyArticles extends Command
{
    protected $signature = 'legacy:import-articles
        {manifest=storage/app/private/legacy-import/articles.json : Path manifest hasil persiapan}
        {--author-email= : Email akun yang menjadi pemilik seluruh artikel}
        {--dry-run : Validasi tanpa menulis database atau storage publik}
        {--published-only : Hanya impor artikel berstatus published}
        {--update-existing : Perbarui artikel legacy yang sebelumnya sudah diimpor}';

    protected $description = 'Import the prepared legacy article package into the configured MySQL database';

    public function handle(): int
    {
        $manifestPath = $this->absolutePath((string) $this->argument('manifest'));
        $authorEmail = trim((string) $this->option('author-email'));

        if (! File::isFile($manifestPath)) {
            $this->error("Manifest tidak ditemukan: {$manifestPath}");

            return self::FAILURE;
        }

        if ($authorEmail === '') {
            $this->error('Opsi --author-email wajib diisi.');

            return self::FAILURE;
        }

        try {
            $manifest = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
            $articles = $this->validatedArticles($manifest);
            $author = $this->resolveAuthor($authorEmail);

            if ($this->option('published-only')) {
                $articles = array_values(array_filter(
                    $articles,
                    static fn (array $article): bool => $article['status'] === 'published',
                ));
            }

            $this->preflight($articles, $manifestPath, (string) $manifest['legacy_source']);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Pemeriksaan', 'Nilai'], [
            ['Sumber', $manifest['legacy_source']],
            ['Artikel', count($articles)],
            ['Penulis', $author->email],
            ['Mode', $this->option('dry-run') ? 'dry-run' : 'import'],
        ]);

        if ($this->option('dry-run')) {
            $this->info('Dry-run berhasil. Tidak ada data atau file yang diubah.');

            return self::SUCCESS;
        }

        try {
            $this->copyMedia($articles, $manifestPath);
            [$created, $updated, $skipped] = $this->persist(
                $articles,
                $author,
                (string) $manifest['legacy_source'],
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Hasil', 'Jumlah'], [
            ['Dibuat', $created],
            ['Diperbarui', $updated],
            ['Dilewati', $skipped],
        ]);
        $this->info('Import artikel legacy selesai.');

        return self::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function validatedArticles(mixed $manifest): array
    {
        if (! is_array($manifest) || ($manifest['schema_version'] ?? null) !== 1) {
            throw new RuntimeException('Versi manifest tidak didukung.');
        }

        foreach ($manifest['articles'] ?? [] as $index => $article) {
            if (is_array($article) && is_string($article['summary'] ?? null)) {
                $manifest['articles'][$index]['summary'] = $this->limitSummary($article['summary']);
            }
        }

        $validator = Validator::make($manifest, [
            'legacy_source' => ['required', 'string', 'max:50'],
            'articles' => ['required', 'array', 'min:1'],
            'articles.*.legacy_id' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'articles.*.slug' => ['required', 'string', 'max:255'],
            'articles.*.title' => ['required', 'string', 'max:200'],
            'articles.*.summary' => ['required', 'string', 'max:500'],
            'articles.*.content' => ['required', 'string'],
            'articles.*.category' => [
                'required',
                Rule::in(['Berita', 'Cerita & Budaya', 'Opini', 'Sosok', 'Sudut Kota', 'Potensi', 'Teknologi', 'Humor']),
            ],
            'articles.*.status' => ['required', Rule::in(['draft', 'published'])],
            'articles.*.tags' => ['present', 'array'],
            'articles.*.tags.*' => ['string', 'max:100'],
            'articles.*.caption' => ['nullable', 'string', 'max:255'],
            'articles.*.photo_credit' => ['nullable', 'string', 'max:255'],
            'articles.*.cover_image_path' => ['nullable', 'string', 'max:255'],
            'articles.*.views' => ['required', 'integer', 'min:0'],
            'articles.*.published_at' => ['nullable', 'date'],
            'articles.*.created_at' => ['required', 'date'],
            'articles.*.updated_at' => ['required', 'date'],
            'articles.*.media_files' => ['present', 'array'],
            'articles.*.media_files.*' => ['string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Manifest tidak valid: '.$validator->errors()->first());
        }

        /** @var list<array<string, mixed>> $articles */
        $articles = $manifest['articles'];
        $legacyIds = array_column($articles, 'legacy_id');
        $slugs = array_column($articles, 'slug');

        if (count($legacyIds) !== count(array_unique($legacyIds))) {
            throw new RuntimeException('Manifest memiliki legacy_id duplikat.');
        }

        if (count($slugs) !== count(array_unique($slugs))) {
            throw new RuntimeException('Manifest memiliki slug duplikat.');
        }

        return $articles;
    }

    private function limitSummary(string $summary): string
    {
        if (Str::length($summary) <= 500) {
            return $summary;
        }

        return rtrim(Str::substr($summary, 0, 497)).'...';
    }

    private function resolveAuthor(string $email): User
    {
        $author = User::where('email', $email)->first();

        if (! $author) {
            throw new RuntimeException("Akun penulis tidak ditemukan: {$email}");
        }

        if (! in_array($author->role, ['writer', 'editor', 'admin'], true)) {
            throw new RuntimeException('Akun pemilik artikel harus memiliki peran writer, editor, atau admin.');
        }

        if (! $author->is_active) {
            throw new RuntimeException('Akun pemilik artikel sedang nonaktif.');
        }

        return $author;
    }

    /**
     * @param  list<array<string, mixed>>  $articles
     */
    private function preflight(array $articles, string $manifestPath, string $legacySource): void
    {
        foreach ($articles as $article) {
            $existing = Article::where('legacy_source', $legacySource)
                ->where('legacy_id', $article['legacy_id'])
                ->first();
            $slugCollision = Article::where('slug', $article['slug'])
                ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
                ->exists();

            if ($slugCollision) {
                throw new RuntimeException("Slug sudah digunakan artikel lain: {$article['slug']}");
            }

            foreach ($article['media_files'] as $file) {
                $this->assertSafeMediaPath($file);
                $source = $this->packageMediaPath($manifestPath, $file);

                if (! File::isFile($source)) {
                    throw new RuntimeException("File media paket tidak ditemukan: {$file}");
                }
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $articles
     */
    private function copyMedia(array $articles, string $manifestPath): void
    {
        foreach (array_unique(Arr::flatten(array_column($articles, 'media_files'))) as $file) {
            $source = $this->packageMediaPath($manifestPath, $file);
            $stream = fopen($source, 'rb');

            if ($stream === false) {
                throw new RuntimeException("File media tidak dapat dibuka: {$file}");
            }

            try {
                if (! Storage::disk('public')->put($file, $stream)) {
                    throw new RuntimeException("File media tidak dapat disimpan: {$file}");
                }
            } finally {
                fclose($stream);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $articles
     * @return array{int, int, int}
     */
    private function persist(array $articles, User $author, string $legacySource): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $articles,
            $author,
            $legacySource,
            &$created,
            &$updated,
            &$skipped,
        ): void {
            foreach ($articles as $data) {
                $article = Article::where('legacy_source', $legacySource)
                    ->where('legacy_id', $data['legacy_id'])
                    ->first();

                if ($article && ! $this->option('update-existing')) {
                    $skipped++;

                    continue;
                }

                $attributes = [
                    'legacy_source' => $legacySource,
                    'legacy_id' => $data['legacy_id'],
                    'user_id' => $author->getKey(),
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'summary' => $data['summary'],
                    'category' => $data['category'],
                    'kecamatan' => null,
                    'status' => $data['status'],
                    'author_name' => $author->pen_name ?: $author->name,
                    'tags' => $data['tags'],
                    'caption' => $data['caption'] ?? null,
                    'photo_credit' => $data['photo_credit'] ?? null,
                    'content' => $data['content'],
                    'document_path' => null,
                    'document_name' => null,
                    'cover_image_path' => $data['cover_image_path'] ?? null,
                    'review_note' => null,
                    'views' => $data['views'],
                    'published_at' => $data['status'] === 'published' ? $data['published_at'] : null,
                    'created_at' => $data['created_at'],
                    'updated_at' => $data['updated_at'],
                ];

                if ($article) {
                    $article->update($attributes);
                    $updated++;
                } else {
                    Article::create($attributes);
                    $created++;
                }
            }
        });

        return [$created, $updated, $skipped];
    }

    private function assertSafeMediaPath(string $path): void
    {
        if (str_contains($path, '..')
            || ! preg_match('#^legacy/articles/[A-Za-z0-9_.\-/]+$#', $path)) {
            throw new RuntimeException("Path media tidak aman: {$path}");
        }
    }

    private function packageMediaPath(string $manifestPath, string $relativePath): string
    {
        return dirname($manifestPath).DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR
            .str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    private function absolutePath(string $path): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path)) {
            return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        }

        return base_path(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path));
    }
}
