<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NotionData\Hydrator;
use App\Services\NotionData\LogoStore;
use App\Services\NotionData\NotionClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Notion\Pages\Page;
use RuntimeException;

/**
 * Download the Notion page icons into public/logos/ so entries can show them as logos.
 *
 * Must run before anything builds the tree (export, server), because the hydrator
 * picks a self-hosted logo only when its file exists. Entries without a usable icon
 * (none, emoji, SVG, smaller than LogoStore::MIN_SIZE, download failure) keep the
 * logo.dev fallback. A failure here never fails the build.
 */
class SyncLogos extends Command
{
    protected $signature = 'app:sync-logos';

    protected $description = 'Download Notion page icons into public/logos to use them as entry logos';

    public function handle(NotionClient $notion): int
    {
        if (! function_exists('imagecreatefromstring')) {
            $this->warn('The GD extension is missing: entries keep their logo.dev logos.');

            return self::SUCCESS;
        }

        $directory = LogoStore::directory();
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error("Could not create directory: $directory");

            return self::FAILURE;
        }

        // Signed Notion file URLs expire about an hour after they are issued: start from fresh pages.
        $notion->forgetCache();

        $saved = [];
        $withoutIcon = 0;
        $skipped = 0;

        foreach ($notion->rawPages() as $page) {
            if ($page->archived || $this->isCategory($page)) {
                continue;
            }

            $url = $page->icon?->file?->url;
            if (! is_string($url) || $url === '') {
                $withoutIcon++;

                continue;
            }

            $title = $page->title()?->toString() ?? $page->id;

            try {
                $png = LogoStore::normalize($this->download($url));
            } catch (\Throwable $e) {
                $this->warn("Skipped {$title}: {$e->getMessage()}");
                $skipped++;

                continue;
            }

            file_put_contents(LogoStore::path($page->id), $png);
            $saved[LogoStore::filename($page->id)] = true;
        }

        // Remove logos of pages that lost their icon or no longer exist.
        $removed = 0;
        foreach (glob($directory.'/*.png') ?: [] as $file) {
            if (! isset($saved[basename($file)])) {
                unlink($file);
                $removed++;
            }
        }

        $this->info(sprintf(
            'Logos: %d saved, %d skipped (logo.dev fallback), %d entries without icon, %d stale files removed.',
            count($saved),
            $skipped,
            $withoutIcon,
            $removed
        ));

        return self::SUCCESS;
    }

    private function isCategory(Page $page): bool
    {
        try {
            return $page->properties()->getCheckboxById(Hydrator::SCHEMA['isCategory'])->checked;
        } catch (\Throwable) {
            return false;
        }
    }

    private function download(string $url): string
    {
        if (str_starts_with($url, 'data:')) {
            $comma = strpos($url, ',');
            $bytes = $comma === false ? false : base64_decode(substr($url, $comma + 1), true);
            if ($bytes === false) {
                throw new RuntimeException('invalid data URI');
            }

            return $bytes;
        }

        $response = Http::timeout(20)->retry(2, 500, throw: false)->get($url);
        if (! $response->successful()) {
            throw new RuntimeException("HTTP {$response->status()}");
        }

        return $response->body();
    }
}
