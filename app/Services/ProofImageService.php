<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProofImageService
{
    public const int MAX_DIMENSION = 1920;

    public const int JPEG_QUALITY = 82;

    public const int WEBP_QUALITY = 82;

    public const int PNG_COMPRESSION = 7;

    /**
     * Store a proof file (image or PDF) on the given disk and directory.
     * Raster images are gently resized (max 1920px) and compressed without hurting legibility.
     *
     * @return array{path: string, mime_type: string, size_bytes: int}
     */
    public function store(UploadedFile $file, string $directory, string $disk = 'local'): array
    {
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType();
        $originalSize = (int) ($file->getSize() ?: 0);

        if (! $this->isCompressibleImage($mimeType) || ! extension_loaded('gd')) {
            return $this->storeOriginal($file, $directory, $disk, $mimeType, $originalSize);
        }

        $sourcePath = $file->getRealPath();
        if ($sourcePath === false || ! is_file($sourcePath)) {
            return $this->storeOriginal($file, $directory, $disk, $mimeType, $originalSize);
        }

        $compressed = $this->compress($sourcePath, $mimeType);

        if ($compressed === null || $compressed['size'] >= $originalSize && $originalSize > 0) {
            return $this->storeOriginal($file, $directory, $disk, $mimeType, $originalSize);
        }

        $path = trim($directory, '/').'/'.Str::random(40).'.'.$compressed['extension'];

        if (! Storage::disk($disk)->put($path, $compressed['contents'])) {
            throw new RuntimeException('File bukti tidak dapat disimpan.');
        }

        return [
            'path' => $path,
            'mime_type' => $compressed['mime_type'],
            'size_bytes' => $compressed['size'],
        ];
    }

    private function isCompressibleImage(string $mimeType): bool
    {
        return in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true);
    }

    /**
     * @return array{path: string, mime_type: string, size_bytes: int}
     */
    private function storeOriginal(UploadedFile $file, string $directory, string $disk, string $mimeType, int $originalSize): array
    {
        $storedPath = $file->store($directory, $disk);

        if ($storedPath === false) {
            throw new RuntimeException('File bukti tidak dapat disimpan.');
        }

        return [
            'path' => $storedPath,
            'mime_type' => $mimeType,
            'size_bytes' => $originalSize,
        ];
    }

    /**
     * @return array{contents: string, extension: string, mime_type: string, size: int}|null
     */
    private function compress(string $sourcePath, string $mimeType): ?array
    {
        $sourceImage = match ($mimeType) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if ($sourceImage === false) {
            return null;
        }

        try {
            if (in_array($mimeType, ['image/jpeg', 'image/jpg'], true)) {
                $sourceImage = $this->applyExifOrientation($sourceImage, $sourcePath);
            }

            $width = imagesx($sourceImage);
            $height = imagesy($sourceImage);

            $targetImage = $this->resizeIfNeeded($sourceImage, $width, $height, $mimeType);

            ob_start();
            $encoded = false;
            $extension = 'jpg';
            $outputMime = 'image/jpeg';

            if ($mimeType === 'image/png') {
                imagealphablending($targetImage, false);
                imagesavealpha($targetImage, true);
                $encoded = imagepng($targetImage, null, self::PNG_COMPRESSION);
                $extension = 'png';
                $outputMime = 'image/png';
            } elseif ($mimeType === 'image/webp' && function_exists('imagewebp')) {
                imagealphablending($targetImage, false);
                imagesavealpha($targetImage, true);
                $encoded = imagewebp($targetImage, null, self::WEBP_QUALITY);
                $extension = 'webp';
                $outputMime = 'image/webp';
            } else {
                $encoded = imagejpeg($targetImage, null, self::JPEG_QUALITY);
                $extension = 'jpg';
                $outputMime = 'image/jpeg';
            }

            $contents = ob_get_clean();

            if ($targetImage !== $sourceImage) {
                imagedestroy($targetImage);
            }

            if (! $encoded || $contents === false || $contents === '') {
                return null;
            }

            return [
                'contents' => $contents,
                'extension' => $extension,
                'mime_type' => $outputMime,
                'size' => strlen($contents),
            ];
        } finally {
            imagedestroy($sourceImage);
        }
    }

    private function resizeIfNeeded(\GdImage $source, int $width, int $height, string $mimeType): \GdImage
    {
        $maxSide = max($width, $height);

        if ($maxSide <= self::MAX_DIMENSION || $width <= 0 || $height <= 0) {
            return $source;
        }

        $scale = self::MAX_DIMENSION / $maxSide;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if ($canvas === false) {
            return $source;
        }

        if (in_array($mimeType, ['image/png', 'image/webp'], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent);
            }
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private function applyExifOrientation(\GdImage $image, string $sourcePath): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }
}
