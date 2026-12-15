<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DemoImages
{
    /**
     * Copies public/demo/<sector>/hero.jpg into storage/app/public/demo/<sector>/hero.jpg
     * if not already present, returning the relative storage path or null when absent.
     */
    public static function install(string $sector): ?string
    {
        $sector = trim($sector);

        if ($sector === '' || ! preg_match('/^[a-z0-9_-]+$/i', $sector)) {
            return null;
        }

        $sourcePath = public_path("demo/{$sector}/hero.jpg");

        if (! File::isFile($sourcePath)) {
            return null;
        }

        $relativePath = "demo/{$sector}/hero.jpg";
        $disk = Storage::disk('public');

        if (! $disk->exists($relativePath)) {
            $disk->makeDirectory("demo/{$sector}");
            $stream = fopen($sourcePath, 'rb');

            if ($stream === false) {
                return null;
            }

            try {
                $disk->writeStream($relativePath, $stream);
            } finally {
                fclose($stream);
            }
        }

        return $relativePath;
    }
}
