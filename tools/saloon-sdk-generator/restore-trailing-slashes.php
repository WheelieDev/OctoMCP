<?php

/**
 * Puts back the trailing slash the generator strips from every endpoint.
 *
 * Octopus answers a path without its trailing slash with a 301 redirect, which
 * costs a round trip on GETs and turns POSTs into GETs.
 *
 * Usage: php restore-trailing-slashes.php <requests-directory>
 */
[, $directory] = $argv + [null, null];

if (! $directory || ! is_dir($directory)) {
    fwrite(STDERR, "Usage: php restore-trailing-slashes.php <requests-directory>\n");
    exit(64);
}

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $code = file_get_contents($file->getPathname());

    $fixed = preg_replace(
        '/(function resolveEndpoint\(\): string\s*\{\s*return\s+")([^"]*?)\/?(";)/',
        '$1$2/$3',
        $code,
        -1,
        $count,
    );

    if ($count !== 1) {
        fwrite(STDERR, "Could not find the endpoint in {$file->getPathname()}\n");
        exit(1);
    }

    file_put_contents($file->getPathname(), $fixed);
}
