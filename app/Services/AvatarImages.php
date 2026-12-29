<?php

namespace App\Services;

/**
 * Makes clean, square profile pictures with the GD extension: the photo is turned upright, cropped to a square
 * and scaled down in steps with smooth resampling, then lightly sharpened. This keeps small pictures from
 * looking jagged or pixelated, which happens when the browser has to shrink a large photo by itself.
 */
class AvatarImages
{
    public function available(): bool
    {
        return extension_loaded('gd')
            && function_exists('imagecreatefromstring')
            && function_exists('imagecopyresampled')
            && function_exists('imagecrop');
    }

    /**
     * @return array{extension: string, data: string}|null  null when the picture cannot be processed here
     */
    public function render(string $path, int $size): ?array
    {
        if (! $this->available() || ! is_file($path)) {
            return null;
        }

        $info = @getimagesize($path);
        if ($info === false) {
            return null;
        }

        [$width, $height] = $info;
        $type = $info[2];

        // Very large pictures could run out of memory: they are stored as they are.
        if ($width < 1 || $height < 1 || ($width * $height) > 36000000) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));
        if ($source === false) {
            return null;
        }

        $source = $this->upright($source, $path, $type);

        // PNG, GIF and WebP can be transparent, so they stay PNG. Everything else becomes JPEG.
        $keepsAlpha = in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $square = imagecrop($source, [
            'x' => intdiv($width - $side, 2),
            'y' => intdiv($height - $side, 2),
            'width' => $side,
            'height' => $side,
        ]);
        if ($square === false) {
            return null;
        }

        // A small picture is never enlarged (that would only blur it).
        $target = min($size, $side);

        // Shrink in steps of at most half: one big jump is what makes edges jagged.
        while (imagesx($square) > $target * 2) {
            $square = $this->resample($square, max($target * 2, intdiv(imagesx($square), 2)), $keepsAlpha);
        }
        if (imagesx($square) !== $target) {
            $square = $this->resample($square, $target, $keepsAlpha);
        }

        if (! $keepsAlpha && $side > $target && function_exists('imageconvolution')) {
            imageconvolution($square, [[-1, -1, -1], [-1, 16, -1], [-1, -1, -1]], 8, 0);
        }

        ob_start();
        if ($keepsAlpha) {
            imagepng($square, null, 6);
            $extension = 'png';
        } else {
            imageinterlace($square, true);
            imagejpeg($square, null, 90);
            $extension = 'jpg';
        }
        $data = (string) ob_get_clean();

        return $data === '' ? null : ['extension' => $extension, 'data' => $data];
    }

    private function resample(\GdImage $image, int $size, bool $keepsAlpha): \GdImage
    {
        $canvas = imagecreatetruecolor($size, $size);

        if ($keepsAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $size, $size, imagesx($image), imagesy($image));

        return $canvas;
    }

    /** Phone photos are often stored sideways with a note about how to turn them. */
    private function upright(\GdImage $image, string $path, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }
}
