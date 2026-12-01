<?php

namespace App\Services\Legacy;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class LegacyArticleMediaPreparer
{
    private const MAX_SOURCE_BYTES = 25 * 1024 * 1024;

    /**
     * @return array{content: string, files: list<string>, image_count: int, warnings: list<string>}
     */
    public function prepareInlineImages(string $html, string $legacyId, string $outputDirectory): array
    {
        if (trim($html) === '') {
            return ['content' => '', 'files' => [], 'image_count' => 0, 'warnings' => []];
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="legacy-content-root">'.$html.'</div></body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if (! $loaded || ! ($root = $document->getElementById('legacy-content-root'))) {
            throw new RuntimeException("Konten artikel {$legacyId} tidak dapat dibaca sebagai HTML.");
        }

        $files = [];
        $warnings = [];
        $images = iterator_to_array($root->getElementsByTagName('img'));

        foreach ($images as $index => $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $source = trim($image->getAttribute('src'));

            if ($source === '') {
                $image->parentNode?->removeChild($image);

                continue;
            }

            try {
                $file = $this->prepareImage(
                    $source,
                    $legacyId,
                    'inline-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    $outputDirectory,
                );
            } catch (\Throwable $exception) {
                if (str_starts_with($source, 'data:')) {
                    throw $exception;
                }

                $warnings[] = "Gambar inline artikel {$legacyId} tetap memakai URL eksternal: {$exception->getMessage()}";

                continue;
            }
            $files[] = $file;
            $image->setAttribute('src', '/storage/'.$file);
            $image->setAttribute('loading', 'lazy');
        }

        $content = '';

        foreach ($root->childNodes as $child) {
            $content .= $document->saveHTML($child);
        }

        return [
            'content' => trim($content),
            'files' => array_values(array_unique($files)),
            'image_count' => count($images),
            'warnings' => $warnings,
        ];
    }

    public function prepareImage(
        string $source,
        string $legacyId,
        string $role,
        string $outputDirectory,
    ): string {
        $bytes = str_starts_with($source, 'data:')
            ? $this->decodeDataUri($source)
            : $this->download($source);

        if (strlen($bytes) > self::MAX_SOURCE_BYTES) {
            throw new RuntimeException("Gambar {$role} artikel {$legacyId} melebihi batas 25 MB.");
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            throw new RuntimeException("Format gambar {$role} artikel {$legacyId} tidak didukung: {$mime}.");
        }

        [$outputBytes, $extension] = $this->optimize($bytes, $mime);
        $safeId = Str::of($legacyId)->replaceMatches('/[^A-Za-z0-9_-]/', '-')->trim('-')->value();
        $hash = substr(hash('sha256', $outputBytes), 0, 16);
        $file = "legacy/articles/{$safeId}/{$role}-{$hash}.{$extension}";
        $absolutePath = rtrim($outputDirectory, '\\/').DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR
            .str_replace('/', DIRECTORY_SEPARATOR, $file);

        File::ensureDirectoryExists(dirname($absolutePath));
        File::put($absolutePath, $outputBytes);

        return $file;
    }

    private function decodeDataUri(string $source): string
    {
        if (! preg_match('/^data:image\/(?:jpeg|png|gif|webp);base64,(.+)$/s', $source, $matches)) {
            throw new RuntimeException('Data URI gambar tidak valid atau formatnya tidak didukung.');
        }

        $bytes = base64_decode(preg_replace('/\s+/', '', $matches[1]), true);

        if ($bytes === false) {
            throw new RuntimeException('Payload base64 gambar tidak valid.');
        }

        return $bytes;
    }

    private function download(string $url): string
    {
        $this->assertPublicHttpUrl($url);

        $response = Http::withHeaders([
            'Accept' => 'image/webp,image/png,image/jpeg,image/*;q=0.8',
            'User-Agent' => 'DerapSerayu-Legacy-Migrator/1.0',
        ])->connectTimeout(5)
            ->timeout(30)
            ->retry([250, 1000])
            ->get($url)
            ->throw();

        return $response->body();
    }

    private function assertPublicHttpUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException("URL gambar tidak valid: {$url}");
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP)
            ? [$host]
            : array_values(array_unique(array_filter([
                gethostbyname($host),
                ...array_map(
                    static fn (array $record): ?string => $record['ipv6'] ?? null,
                    dns_get_record($host, DNS_AAAA) ?: [],
                ),
            ])));

        if ($addresses === []) {
            throw new RuntimeException("Host gambar tidak dapat ditemukan: {$host}");
        }

        foreach ($addresses as $address) {
            if (! filter_var(
                $address,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            )) {
                throw new RuntimeException("Host gambar mengarah ke jaringan privat atau terlarang: {$host}");
            }
        }
    }

    /**
     * @return array{string, string}
     */
    private function optimize(string $bytes, string $mime): array
    {
        $image = @imagecreatefromstring($bytes);

        if ($image === false || ! function_exists('imagewebp')) {
            return [$bytes, match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            }];
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 2400 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($target === false) {
            imagedestroy($image);

            return [$bytes, $mime === 'image/jpeg' ? 'jpg' : substr($mime, 6)];
        }

        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefill($target, 0, 0, $transparent);
        imagecopyresampled(
            $target,
            $image,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height,
        );

        ob_start();
        $written = imagewebp($target, null, 82);
        $optimized = ob_get_clean();
        imagedestroy($target);
        imagedestroy($image);

        if (! $written || ! is_string($optimized) || $optimized === '') {
            return [$bytes, $mime === 'image/jpeg' ? 'jpg' : substr($mime, 6)];
        }

        return [$optimized, 'webp'];
    }
}
