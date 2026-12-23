<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PhotoController extends Controller
{
    /**
     * Send a listing photo. The random 40-letter name is the key: it is only given to signed-in students.
     * A photo never changes, so phones may keep it instead of downloading it again.
     */
    public function __invoke(string $file): Response
    {
        abort_unless(Storage::disk('photos')->exists($file), 404);

        return Storage::disk('photos')->response($file, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=2592000, immutable',
        ]);
    }
}
