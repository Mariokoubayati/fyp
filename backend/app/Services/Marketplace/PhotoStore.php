<?php

namespace App\Services\Marketplace;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhotoStore
{
    private const MAX_SIDE = 1600;

    private const QUALITY = 80;

    /**
     * Save a clean copy of an uploaded photo and return its file name.
     *
     * The original bytes are never kept. Drawing the picture again removes everything hidden in the
     * file, above all the GPS position phones write into photos (often the seller's home), and
     * makes sure that what we serve is really an image.
     */
    public function save(UploadedFile $upload): string
    {
        $image = @imagecreatefromstring((string) $upload->getContent());

        if ($image === false) {
            throw ValidationException::withMessages(['photo' => 'This photo could not be read. Try another one.']);
        }

        // Smaller first: turning a full-size photo needs twice its memory.
        $image = $this->upright($this->shrink($image), $upload);

        ob_start();
        imagejpeg($image, null, self::QUALITY);
        $file = Str::random(40).'.jpg';
        Storage::disk('photos')->put($file, (string) ob_get_clean());

        return $file;
    }

    /**
     * Phones save photos sideways and note the rotation in the file. That note is about to be removed.
     */
    private function upright(GdImage $image, UploadedFile $upload): GdImage
    {
        $orientation = $upload->getMimeType() === 'image/jpeg'
            ? (@exif_read_data($upload->getRealPath())['Orientation'] ?? 1)
            : 1;

        $degrees = match ($orientation) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $degrees === 0 ? $image : imagerotate($image, $degrees, 0);
    }

    private function shrink(GdImage $image): GdImage
    {
        $scale = min(1, self::MAX_SIDE / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        // A white canvas, because JPEG has no transparency and a see-through PNG would turn black.
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $canvas;
    }
}
