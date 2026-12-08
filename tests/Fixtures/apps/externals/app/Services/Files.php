<?php

namespace App\Services;

use Aws\S3\S3Client;
use Illuminate\Support\Facades\Storage;

class Files
{
    public function save(): void
    {
        Storage::disk('media')->put('a.txt', 'a');
        Storage::disk('local')->put('a.txt', 'a');
        Storage::put('a.txt', 'a');
        Storage::disk('media')->url('a.txt');

        $disk = Storage::disk('media');
        $disk->delete('a.txt');

        $s3 = new S3Client([]);
        $s3->putObject([]);

        // A dynamic call has no name to follow.
        $made = $make();
        $built = ($this->factory)()->build();
    }
}
