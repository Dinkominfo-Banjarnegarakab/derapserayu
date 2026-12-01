<?php

namespace App\Services\Legacy;

use App\Services\ArticleContentSanitizer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use Throwable;

class PrepareLegacyArticlePackage
{
    public function __construct(
        private PostgresCopyDumpReader $reader,
        private LegacyArticleMediaPreparer $mediaPreparer,
        private ArticleContentSanitizer $sanitizer,
    ) {}

    /**
     * @param  callable(int, string): void|null  $progress
     * @return array{manifest: string, report: string, article_count: int, published_count: int, draft_count: int, media_count: int, warning_count: int}
     *
     * @throws JsonException
     */
    public function handle(string $source, string $outputDirectory, ?callable $progress = null): array
    {
        File::ensureDirectoryExists($outputDirectory);

        $articles = [];
        $publishedCount = 0;
        $draftCount = 0;
        $mediaCount = 0;
        $warnings = [];

        foreach ($this->reader->rows($source, 'Article') as $index => $row) {
            $position = $index + 1;
            $legacyId = $this->required($row, 'id', $position);
            $title = $this->required($row, 'title', $position);
            if ($progress) {
                $progress($position, $title);
            }

            $status = $this->required($row, 'status', $position);

            if (! in_array($status, ['draft', 'published'], true)) {
                throw new RuntimeException("Status artikel {$legacyId} tidak didukung: {$status}");
            }

            $mediaFiles = [];
            $coverImagePath = null;

            if (! empty($row['image'])) {
                try {
                    $coverImagePath = $this->mediaPreparer->prepareImage(
                        $row['image'],
                        $legacyId,
                        'cover',
                        $outputDirectory,
                    );
                    $mediaFiles[] = $coverImagePath;
                } catch (Throwable $exception) {
                    if (str_starts_with($row['image'], 'data:')) {
                        throw $exception;
                    }

                    $warnings[] = "Sampul artikel {$legacyId} tidak dapat diunduh: {$exception->getMessage()}";
                }
            }

            $inline = $this->mediaPreparer->prepareInlineImages(
                (string) ($row['content'] ?? ''),
                $legacyId,
                $outputDirectory,
            );
            $content = $this->sanitizer->sanitize($inline['content']);
            $mediaFiles = array_values(array_unique([...$mediaFiles, ...$inline['files']]));
            $warnings = [...$warnings, ...$inline['warnings']];

            if (trim(strip_tags($content)) === '' && $inline['image_count'] === 0) {
                throw new RuntimeException("Artikel {$legacyId} tidak memiliki isi yang dapat diimpor.");
            }

            $tags = $this->decodeTags($row['tags'] ?? null, $legacyId);
            $category = $this->mapCategory($this->required($row, 'category', $position));

            $articles[] = [
                'legacy_id' => $legacyId,
                'slug' => $this->required($row, 'slug', $position),
                'title' => $title,
                'summary' => $this->summary($row, $legacyId),
                'content' => $content,
                'category' => $category,
                'status' => $status,
                'original_author' => $row['author'] ?? null,
                'tags' => $tags,
                'caption' => $this->nullable($row['imageCaption'] ?? null),
                'photo_credit' => $this->nullable($row['imageCredit'] ?? null),
                'cover_image_path' => $coverImagePath,
                'views' => max(0, (int) ($row['views'] ?? 0)),
                'published_at' => $status === 'published'
                    ? $this->nullable($row['publishedAt'] ?? null)
                    : null,
                'created_at' => $this->required($row, 'createdAt', $position),
                'updated_at' => $this->required($row, 'updatedAt', $position),
                'media_files' => $mediaFiles,
            ];

            $status === 'published' ? $publishedCount++ : $draftCount++;
            $mediaCount += count($mediaFiles);
        }

        if ($articles === []) {
            throw new RuntimeException('Dump PostgreSQL tidak berisi artikel.');
        }

        $manifest = [
            'schema_version' => 1,
            'legacy_source' => 'derapserayu-node',
            'source_sha256' => hash_file('sha256', $source),
            'generated_at' => now()->toIso8601String(),
            'articles' => $articles,
        ];
        $report = [
            'source' => basename($source),
            'source_sha256' => $manifest['source_sha256'],
            'article_count' => count($articles),
            'published_count' => $publishedCount,
            'draft_count' => $draftCount,
            'media_count' => $mediaCount,
            'category_counts' => array_count_values(array_column($articles, 'category')),
            'inline_image_count' => array_sum(array_map(
                static fn (array $article): int => max(0, count($article['media_files']) - ($article['cover_image_path'] ? 1 : 0)),
                $articles,
            )),
            'warnings' => $warnings,
            'warning_count' => count($warnings),
        ];
        $manifestPath = $outputDirectory.DIRECTORY_SEPARATOR.'articles.json';
        $reportPath = $outputDirectory.DIRECTORY_SEPARATOR.'report.json';
        $jsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

        File::put($manifestPath, json_encode($manifest, $jsonFlags).PHP_EOL);
        File::put($reportPath, json_encode($report, $jsonFlags).PHP_EOL);

        return [
            'manifest' => $manifestPath,
            'report' => $reportPath,
            'article_count' => count($articles),
            'published_count' => $publishedCount,
            'draft_count' => $draftCount,
            'media_count' => $mediaCount,
            'warning_count' => count($warnings),
        ];
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function required(array $row, string $field, int $position): string
    {
        $value = $row[$field] ?? null;

        if (! is_string($value) || $value === '') {
            throw new RuntimeException("Kolom {$field} kosong pada artikel urutan {$position}.");
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private function decodeTags(?string $tags, string $legacyId): array
    {
        if ($tags === null || trim($tags) === '') {
            return [];
        }

        try {
            $decoded = json_decode($tags, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Tags artikel {$legacyId} bukan JSON yang valid.", previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException("Tags artikel {$legacyId} harus berupa array JSON.");
        }

        return array_values(array_filter(array_map(
            static fn (mixed $tag): string => trim((string) $tag),
            $decoded,
        )));
    }

    private function mapCategory(string $category): string
    {
        return match ($category) {
            'Cerita', 'Budaya' => 'Cerita & Budaya',
            'Sosok Inspiratif' => 'Sosok',
            default => $category,
        };
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function summary(array $row, string $legacyId): string
    {
        foreach ([$row['summary'] ?? null, $row['excerpt'] ?? null, $row['content'] ?? null] as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            $plainText = html_entity_decode(strip_tags($candidate), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $plainText = trim((string) preg_replace('/\s+/u', ' ', $plainText));

            if ($plainText !== '') {
                return $this->limitSummary($plainText);
            }
        }

        throw new RuntimeException("Artikel {$legacyId} tidak memiliki ringkasan atau isi untuk membuat ringkasan.");
    }

    private function limitSummary(string $summary): string
    {
        if (Str::length($summary) <= 500) {
            return $summary;
        }

        return rtrim(Str::substr($summary, 0, 497)).'...';
    }

    private function nullable(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }
}
