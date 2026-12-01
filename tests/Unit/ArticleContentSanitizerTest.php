<?php

namespace Tests\Unit;

use App\Services\ArticleContentSanitizer;
use PHPUnit\Framework\TestCase;

class ArticleContentSanitizerTest extends TestCase
{
    public function test_it_keeps_article_markup_and_removes_executable_content(): void
    {
        $html = <<<'HTML'
<h3 style="color:red">Judul</h3>
<p onclick="alert(1)">Isi <strong>penting</strong>.</p>
<script>alert('xss')</script>
<a href="javascript:alert(1)" target="_blank">Tautan</a>
<img src="/storage/legacy/articles/one/inline.webp" onerror="alert(1)" alt="Foto">
HTML;

        $sanitized = (new ArticleContentSanitizer)->sanitize($html);

        $this->assertStringContainsString('<h3>Judul</h3>', $sanitized);
        $this->assertStringContainsString('<strong>penting</strong>', $sanitized);
        $this->assertStringContainsString('src="/storage/legacy/articles/one/inline.webp"', $sanitized);
        $this->assertStringNotContainsString('style=', $sanitized);
        $this->assertStringNotContainsString('onclick=', $sanitized);
        $this->assertStringNotContainsString('onerror=', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
        $this->assertStringNotContainsString('alert', $sanitized);
    }

    public function test_it_rejects_inline_data_uris_after_package_preparation(): void
    {
        $sanitized = (new ArticleContentSanitizer)->sanitize(
            '<p>Isi</p><img src="data:image/png;base64,AAAA">',
        );

        $this->assertSame('<p>Isi</p>', $sanitized);
    }
}
