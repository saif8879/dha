<?php

// Run from a checked-out release, as the owner of its .env. Never copy .env between hosts.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 2);
$path = $root.'/.env';
$example = file_get_contents($root.'/.env.example');
$original = file_get_contents($path);
if (! $original || ! $example || ! is_writable($path)) {
    throw new RuntimeException('A readable template and writable existing .env are required.');
}

$entries = ['BROADCAST_CONNECTION' => 'reverb'];
foreach (['APP_ID', 'APP_KEY', 'APP_SECRET', 'HOST', 'PORT', 'SCHEME', 'SERVER_HOST', 'SERVER_PORT', 'PUBLIC_URL'] as $name) {
    $key = 'REVERB_'.$name;
    if (! preg_match('/^'.$key.'=([^\r\n]*)/m', $example, $match)) {
        throw new RuntimeException("Missing template entry for $key.");
    }
    $entries[$key] = trim($match[1]);
}

$result = $original;
$newline = str_contains($original, "\r\n") ? "\r\n" : "\n";
foreach ($entries as $key => $value) {
    $pattern = '/^[ \t]*(?:export[ \t]+)?'.preg_quote($key, '/').'[ \t]*=([^\r\n]*)/m';
    $count = preg_match_all($pattern, $original, $matches);
    if ($count > 1) {
        throw new RuntimeException("Duplicate $key entries. Resolve them before setup.");
    }
    if (in_array($key, ['REVERB_APP_ID', 'REVERB_APP_KEY', 'REVERB_APP_SECRET'], true)) {
        $existing = trim($matches[1][0] ?? '', " \t\"'");
        if ($existing !== '' && $existing !== 'null') {
            continue;
        }
        $value = match ($key) {
            'REVERB_APP_ID' => (string) random_int(100000, 999999),
            'REVERB_APP_SECRET' => bin2hex(random_bytes(32)),
            default => $value,
        };
    }
    if ($value === '') {
        throw new RuntimeException("Missing value for $key.");
    }
    $line = $key.'='.$value;
    $result = $count ? preg_replace_callback($pattern, fn () => $line, $result)
        : rtrim($result, "\r\n").$newline.$line.$newline;
}
if ($original === $result) {
    echo "Reverb configuration already matches.\n";
    exit(0);
}

// Keep symlinks, permissions and ownership intact, including shared release environments.
$handle = fopen($path, 'r+b');
if (! $handle || ! flock($handle, LOCK_EX) || stream_get_contents($handle) !== $original) {
    throw new RuntimeException('Unable to lock .env or file changed during setup.');
}
rewind($handle);
if (fwrite($handle, $result) !== strlen($result) || ! ftruncate($handle, strlen($result)) || ! fflush($handle)) {
    rewind($handle);
    fwrite($handle, $original);
    ftruncate($handle, strlen($original));
    throw new RuntimeException('Could not write .env. Check the filesystem before continuing.');
}
fclose($handle);
echo "Reverb configured. Existing credentials preserved.\n";
