<?php

declare(strict_types=1);

namespace App\Services\NotionData;

use App\Services\NotionData\Models\Logo;
use InvalidArgumentException;

/**
 * Self-hosted entry logos, taken from the Notion page icons.
 *
 * Notion only hands out signed icon URLs that expire about an hour after the API
 * returns them, so `app:sync-logos` downloads every icon at build time into
 * public/logos/{pageId}.png. The hydrator then prefers that file over logo.dev.
 */
final class LogoStore
{
    /** Icons smaller than this (e.g. 16px favicons) look worse than the logo.dev fallback. */
    public const MIN_SIZE = 32;

    /** Logos are displayed at 16–24px; 128px leaves room for high-density screens. */
    public const MAX_SIZE = 128;

    public static function directory(): string
    {
        return public_path('logos');
    }

    public static function path(string $pageId): string
    {
        return self::directory().'/'.self::filename($pageId);
    }

    public static function filename(string $pageId): string
    {
        return str_replace('-', '', $pageId).'.png';
    }

    /** The self-hosted logo of a Notion page, or null when none was synced. */
    public static function find(string $pageId): ?Logo
    {
        $path = self::path($pageId);
        if (! is_file($path)) {
            return null;
        }

        // The version string busts browser caches when the icon changes in Notion.
        $version = substr((string) md5_file($path), 0, 8);

        return new Logo('/logos/'.self::filename($pageId).'?v='.$version);
    }

    /**
     * Convert raw image bytes into a PNG that fits in MAX_SIZE × MAX_SIZE.
     *
     * @throws InvalidArgumentException when the bytes are not a usable raster image
     */
    public static function normalize(string $bytes): string
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false) {
            throw new InvalidArgumentException('not a raster image (SVG or unreadable)');
        }

        [$width, $height] = $info;
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException('image has no size');
        }
        if (min($width, $height) < self::MIN_SIZE) {
            throw new InvalidArgumentException("too small ({$width}×{$height})");
        }

        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            throw new InvalidArgumentException('image could not be decoded');
        }

        $scale = min(1, self::MAX_SIZE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefill($target, 0, 0, $transparent);
        }
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagepng($target, null, 9);
        $png = ob_get_clean();

        if (! is_string($png) || $png === '') {
            throw new InvalidArgumentException('PNG encoding failed');
        }

        return $png;
    }
}
