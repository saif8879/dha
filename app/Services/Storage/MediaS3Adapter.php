<?php

namespace App\Services\Storage;

use Illuminate\Filesystem\AwsS3V3Adapter;
use League\Flysystem\WhitespacePathNormalizer;
use RuntimeException;

/** S3 is authoritative; path() provides a private working copy for local parsers. */
class MediaS3Adapter extends AwsS3V3Adapter
{
    public function path($path)
    {
        $path = (new WhitespacePathNormalizer)->normalizePath($path);
        $root = $this->config['working_directory'];
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Media working directory is unavailable.');
        }
        if ($path === '') {
            return $root;
        }
        $destination = $root.DIRECTORY_SEPARATOR.hash('sha256', $path);
        $temporary = tempnam($root, 'transfer-');
        if ($temporary === false) {
            throw new RuntimeException('Media working file is unavailable.');
        }
        $input = null;
        $output = null;
        try {
            chmod($temporary, 0600);
            $input = $this->readStream($path);
            $output = fopen($temporary, 'wb');
            if (! is_resource($input) || ! is_resource($output) || stream_copy_to_stream($input, $output) === false) {
                throw new RuntimeException('Could not retrieve original media.');
            }
            fclose($output);
            $output = null;
            if (! rename($temporary, $destination)) {
                throw new RuntimeException('Could not materialize original media.');
            }

            return $destination;
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
