<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class PublicMediaController extends Controller
{
    public function __invoke(string $path): RedirectResponse
    {
        abort_unless(config('filesystems.disks.public.driver') === 's3', 404);

        // This bucket contains public catalogue/user-visible media only, not documents or secrets.
        $parts = explode('/', $path);
        abort_if($path === '' || in_array('', $parts, true) || in_array('.', $parts, true)
            || in_array('..', $parts, true) || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(5)));
    }
}
