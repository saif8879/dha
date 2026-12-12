<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    protected function imageUpload(string $name): File
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $fixture = __DIR__.'/Fixtures/uploads/sample.'.$extension;

        return UploadedFile::fake()->createWithContent($name, file_get_contents($fixture));
    }
}
