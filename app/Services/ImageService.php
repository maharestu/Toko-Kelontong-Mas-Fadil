<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageService
{
    /**
     * Konversi gambar yang diunggah menjadi format WebP dan simpan ke disk storage.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $quality = 82,
        int $maxDimension = 1200,
    ): string {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('File gambar yang diunggah tidak dapat dibaca.');
        }

        $raw = file_get_contents($realPath);
        if ($raw === false) {
            throw new RuntimeException('Gagal membaca isi file gambar.');
        }

        $image = @imagecreatefromstring($raw);
        if (! $image instanceof GdImage) {
            throw new RuntimeException('Format gambar tidak didukung untuk konversi WebP.');
        }

        $image = $this->fixExifOrientation($image, $realPath);
        $image = $this->resizeProportionally($image, $maxDimension);

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        $encoded = imagewebp($image, null, $quality);
        $webpBinary = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || $webpBinary === false || $webpBinary === '') {
            throw new RuntimeException('Gagal mengonversi gambar ke format WebP.');
        }

        $path = trim($directory, '/').'/'.Str::ulid().'.webp';

        Storage::disk($disk)->put($path, $webpBinary, 'public');

        return $path;
    }

    /**
     * Perbaiki orientasi foto JPEG dari kamera HP berdasarkan data EXIF.
     */
    private function fixExifOrientation(GdImage $image, string $realPath): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($realPath);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };

        if ($angle === null) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * Perkecil dimensi gambar secara proporsional jika melebihi batas maksimal.
     */
    private function resizeProportionally(GdImage $image, int $maxDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxDimension && $height <= $maxDimension) {
            return $image;
        }

        $ratio = min($maxDimension / $width, $maxDimension / $height);
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        if (! $resized instanceof GdImage) {
            return $image;
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }
}
