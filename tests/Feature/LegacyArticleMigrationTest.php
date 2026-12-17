<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegacyArticleMigrationTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = storage_path('framework/testing/legacy-'.uniqid());
        File::ensureDirectoryExists($this->temporaryDirectory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryDirectory);

        parent::tearDown();
    }

    public function test_prepare_command_extracts_article_and_inline_images(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $dataUri = 'data:image/png;base64,'.base64_encode($png);
        $columns = [
            'id', 'slug', 'title', 'summary', 'content', 'category', 'author', 'image', 'gallery',
            'status', 'excerpt', 'imageCaption', 'imageCredit', 'metaTitle', 'metaDesc', 'tags',
            'editor', 'lastUpdatedBy', 'readTime', 'featured', 'trendingRank', 'createdAt',
            'updatedAt', 'views', 'authorId', 'publishedAt', 'scheduledAt',
        ];
        $values = [
            'legacy-1', 'cerita-lama', 'Cerita Lama', str_repeat('Ringkasan lama ', 40),
            '<p>Isi lama.</p><img src="'.$dataUri.'" alt="Foto">',
            'Cerita', 'Penulis Lama', $dataUri, '\\N', 'published', '\\N', 'Caption', 'Redaksi',
            '', '', '["Lokal"]', '\\N', '\\N', '3 menit', 'f', '\\N',
            '2026-02-01 10:00:00', '2026-02-02 10:00:00', '7', '\\N',
            '2026-02-01 12:00:00', '\\N',
        ];
        $source = $this->temporaryDirectory.'/dump.sql';
        $output = $this->temporaryDirectory.'/package';
        File::put($source, sprintf(
            "COPY public.\"Article\" (%s) FROM stdin;\n%s\n\\.\n",
            implode(', ', $columns),
            implode("\t", $values),
        ));

        $this->artisan('legacy:prepare-articles', [
            'source' => $source,
            '--output' => $output,
        ])->assertSuccessful();

        $manifest = json_decode(File::get($output.'/articles.json'), true, 512, JSON_THROW_ON_ERROR);
        $article = $manifest['articles'][0];

        $this->assertSame('Cerita & Budaya', $article['category']);
        $this->assertSame(['Lokal'], $article['tags']);
        $this->assertLessThanOrEqual(500, mb_strlen($article['summary']));
        $this->assertStringContainsString('/storage/legacy/articles/legacy-1/inline-', $article['content']);
        $this->assertStringNotContainsString('data:image', $article['content']);
        $this->assertCount(2, $article['media_files']);

        foreach ($article['media_files'] as $file) {
            $this->assertFileExists($output.'/media/'.$file);
        }
    }

    public function test_import_command_assigns_one_author_and_is_idempotent(): void
    {
        Storage::fake('public');
        $author = User::factory()->create([
            'email' => 'redaksi@example.com',
            'role' => 'writer',
            'pen_name' => 'Redaksi Derap Serayu',
            'is_active' => true,
        ]);
        $mediaPath = 'legacy/articles/legacy-1/cover.webp';
        File::ensureDirectoryExists($this->temporaryDirectory.'/media/'.dirname($mediaPath));
        File::put($this->temporaryDirectory.'/media/'.$mediaPath, 'image bytes');
        $manifestPath = $this->temporaryDirectory.'/articles.json';
        File::put($manifestPath, json_encode([
            'schema_version' => 1,
            'legacy_source' => 'derapserayu-node',
            'articles' => [[
                'legacy_id' => 'legacy-1',
                'slug' => 'cerita-lama',
                'title' => 'Cerita Lama',
                'summary' => str_repeat('x', 600),
                'content' => '<p>Isi lama.</p>',
                'category' => 'Cerita & Budaya',
                'status' => 'published',
                'tags' => ['Lokal'],
                'caption' => null,
                'photo_credit' => null,
                'cover_image_path' => $mediaPath,
                'views' => 7,
                'published_at' => '2026-02-01 12:00:00',
                'created_at' => '2026-02-01 10:00:00',
                'updated_at' => '2026-02-02 10:00:00',
                'media_files' => [$mediaPath],
            ]],
        ], JSON_THROW_ON_ERROR));

        $arguments = [
            'manifest' => $manifestPath,
            '--author-email' => $author->email,
        ];
        $this->artisan('legacy:import-articles', $arguments)->assertSuccessful();
        $this->artisan('legacy:import-articles', $arguments)->assertSuccessful();

        $this->assertDatabaseCount('articles', 1);
        $article = Article::firstOrFail();
        $this->assertSame($author->id, $article->user_id);
        $this->assertSame('Redaksi Derap Serayu', $article->author_name);
        $this->assertSame('derapserayu-node', $article->legacy_source);
        $this->assertSame('legacy-1', $article->legacy_id);
        $this->assertSame(500, mb_strlen($article->summary));
        Storage::disk('public')->assertExists($mediaPath);

        $other = $author->articles()->create([
            'title' => 'Artikel Baru',
            'slug' => 'artikel-baru',
            'summary' => 'Ringkasan.',
            'category' => 'Artikel',
            'status' => 'draft',
            'author_name' => $author->name,
        ]);
        $this->artisan('legacy:rollback-articles', ['--force' => true, '--delete-media' => true])
            ->assertSuccessful();

        $this->assertModelMissing($article);
        $this->assertModelExists($other);
        Storage::disk('public')->assertMissing($mediaPath);
    }

    public function test_public_article_renders_sanitized_inline_html(): void
    {
        $author = User::factory()->create(['role' => 'writer']);
        $article = $author->articles()->create([
            'title' => 'Artikel Inline',
            'slug' => 'artikel-inline',
            'summary' => 'Ringkasan.',
            'category' => 'Cerita & Budaya',
            'status' => 'published',
            'author_name' => $author->name,
            'published_at' => now(),
            'content' => '<p>Paragraf.</p><img src="/storage/legacy/articles/one/inline.webp" onerror="alert(1)"><script>alert(2)</script>',
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('<p>Paragraf.</p>', false)
            ->assertSee('src="/storage/legacy/articles/one/inline.webp"', false)
            ->assertDontSee('inline.webp" onerror=', false)
            ->assertDontSee('alert(2)', false);
    }
}
