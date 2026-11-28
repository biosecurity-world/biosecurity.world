<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\NotionData\LogoStore;
use InvalidArgumentException;
use Tests\TestCase;

final class LogoStoreTest extends TestCase
{
    private const PAGE_ID = '00000000-0000-0000-0000-logostoretest';

    protected function tearDown(): void
    {
        @unlink(LogoStore::path(self::PAGE_ID));
        parent::tearDown();
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public function test_large_icons_are_shrunk_to_fit_the_maximum_size(): void
    {
        $info = getimagesizefromstring(LogoStore::normalize($this->png(512, 256)));

        self::assertNotFalse($info);
        self::assertSame([LogoStore::MAX_SIZE, LogoStore::MAX_SIZE / 2], [$info[0], $info[1]]);
        self::assertSame('image/png', $info['mime']);
    }

    public function test_small_icons_are_kept_at_their_size(): void
    {
        $info = getimagesizefromstring(LogoStore::normalize($this->png(48, 48)));

        self::assertNotFalse($info);
        self::assertSame([48, 48], [$info[0], $info[1]]);
    }

    public function test_tiny_icons_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        LogoStore::normalize($this->png(16, 16));
    }

    public function test_svg_icons_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        LogoStore::normalize('<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"></svg>');
    }

    public function test_find_returns_null_without_a_synced_file(): void
    {
        self::assertNull(LogoStore::find(self::PAGE_ID));
    }

    public function test_find_returns_a_versioned_local_url_for_a_synced_file(): void
    {
        @mkdir(LogoStore::directory(), 0755, true);
        file_put_contents(LogoStore::path(self::PAGE_ID), $this->png(64, 64));

        $logo = LogoStore::find(self::PAGE_ID);
        self::assertNotNull($logo);
        self::assertMatchesRegularExpression(
            '#^/logos/00000000000000000000logostoretest\.png\?v=[0-9a-f]{8}$#',
            $logo->url
        );
    }
}
