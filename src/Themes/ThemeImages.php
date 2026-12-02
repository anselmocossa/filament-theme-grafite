<?php

namespace Filament\Grafite\Themes;

use Filament\Grafite\Models\Theme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Stores the images of a theme on the themes disk, in grafite/themes/{id}.
 *
 * A background image is kept as a lighter copy: at most 2400px wide, saved
 * again as JPEG, which also drops what the camera wrote into the file (the
 * place it was taken, among the rest). It needs PHP's GD; without it the
 * image is kept as it came. The image is also shrunk to 48px wide, the
 * sample the contrast check measures the text against.
 */
class ThemeImages
{
    public const BACKGROUND_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public const BACKGROUND_MAX = 2 * 1024 * 1024;

    public const LOGO_TYPES = ['image/png', 'image/svg+xml', 'image/jpeg', 'image/webp'];

    public const LOGO_MAX = 1024 * 1024;

    public const MAX_WIDTH = 2400;

    public const SAMPLE_WIDTH = 48;

    public static function canProcess(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /**
     * @return array{path: string, name: string, sample: ?string}
     */
    public static function storeBackground(Theme $theme, UploadedFile $file): array
    {
        $type = (string) $file->getMimeType();

        if (! in_array($type, self::BACKGROUND_TYPES, true)) {
            throw new InvalidArgumentException('background-type');
        }

        if ($file->getSize() > self::BACKGROUND_MAX) {
            throw new InvalidArgumentException('background-size');
        }

        $contents = (string) file_get_contents($file->getRealPath());

        return static::putBackground($theme, $contents, static::extension($type), static::cleanName($file->getClientOriginalName()));
    }

    /**
     * The sample landscape of the plugin, stored as the theme's own copy.
     *
     * @return array{path: string, name: string, sample: ?string}
     */
    public static function storeSample(Theme $theme): array
    {
        $contents = (string) file_get_contents(static::samplePath());

        return static::putBackground($theme, $contents, 'jpg', 'sample-background.jpg');
    }

    public static function samplePath(): string
    {
        return dirname(__DIR__, 2).'/resources/images/sample-background.jpg';
    }

    /**
     * @return array{path: string, name: string, sample: ?string}
     */
    protected static function putBackground(Theme $theme, string $contents, string $extension, string $name): array
    {
        $sample = null;

        if (static::canProcess() && ($image = @imagecreatefromstring($contents)) !== false) {
            $sample = static::sampleOf($image);
            $contents = static::lighter($image);
            $extension = 'jpg';
        }

        $path = $theme->directory().'/background-'.Str::lower(Str::random(10)).'.'.$extension;
        Storage::disk(Theme::disk())->put($path, $contents, 'public');

        return ['path' => $path, 'name' => $name, 'sample' => $sample];
    }

    /**
     * @return array{path: string, name: string}
     */
    public static function storeLogo(Theme $theme, UploadedFile $file, string $kind): array
    {
        $type = (string) $file->getMimeType();
        $name = static::cleanName($file->getClientOriginalName());

        // An SVG uploaded from a phone or an editor may come as text/plain or text/xml.
        if (in_array($type, ['text/plain', 'text/xml', 'application/xml'], true) && Str::endsWith(Str::lower($name), '.svg')) {
            $type = 'image/svg+xml';
        }

        if (! in_array($type, self::LOGO_TYPES, true)) {
            throw new InvalidArgumentException('logo-type');
        }

        if ($file->getSize() > self::LOGO_MAX) {
            throw new InvalidArgumentException('logo-size');
        }

        $contents = (string) file_get_contents($file->getRealPath());

        if ($type === 'image/svg+xml' && ! static::isSafeSvg($contents)) {
            throw new InvalidArgumentException('logo-svg');
        }

        $path = $theme->directory().'/logo-'.($kind === 'dark' ? 'dark' : 'light').'-'.Str::lower(Str::random(10)).'.'.static::extension($type);
        Storage::disk(Theme::disk())->put($path, $contents, 'public');

        return ['path' => $path, 'name' => $name];
    }

    /**
     * An SVG is only taken without scripts, event handlers, links to scripts
     * or embedded HTML: opened on its own, the file would run them.
     */
    public static function isSafeSvg(string $contents): bool
    {
        if (! str_contains(Str::lower($contents), '<svg')) {
            return false;
        }

        return preg_match('/<\s*(script|foreignobject|iframe|embed|object)\b|\son[a-z]+\s*=|javascript:|<!entity/i', $contents) !== 1;
    }

    /**
     * The image shrunk to 48px wide, as hex "rrggbb" per pixel.
     */
    public static function sampleOf(\GdImage $image): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $w = self::SAMPLE_WIDTH;
        $h = max(1, (int) round($w * $height / max(1, $width)));

        $small = imagecreatetruecolor($w, $h);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $w, $h, $width, $height);

        $out = '';

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $out .= sprintf('%02x%02x%02x', ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
            }
        }

        return $out;
    }

    /**
     * The sample of an image file on the themes disk (for themes saved before
     * the sample existed, or a disk the editor cannot read in the browser).
     */
    public static function sampleOfFile(string $path): ?string
    {
        if (! static::canProcess()) {
            return null;
        }

        $contents = Storage::disk(Theme::disk())->get($path);
        $image = is_string($contents) ? @imagecreatefromstring($contents) : false;

        if ($image === false) {
            return null;
        }

        $sample = static::sampleOf($image);

        return $sample;
    }

    protected static function lighter(\GdImage $image): string
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $w = min($width, self::MAX_WIDTH);
        $h = max(1, (int) round($w * $height / max(1, $width)));

        // A flat white under transparent pixels, as JPEG has no transparency.
        $copy = imagecreatetruecolor($w, $h);
        imagefill($copy, 0, 0, (int) imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $w, $h, $width, $height);
        imageinterlace($copy, true);

        ob_start();
        imagejpeg($copy, null, 82);
        $jpeg = (string) ob_get_clean();

        return $jpeg;
    }

    protected static function extension(string $type): string
    {
        return match ($type) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => 'jpg',
        };
    }

    protected static function cleanName(string $name): string
    {
        $name = trim(preg_replace('/[^\pL\pN ._()-]+/u', '', basename($name)) ?? '');

        return Str::limit($name === '' ? 'image' : $name, 80, '');
    }
}
