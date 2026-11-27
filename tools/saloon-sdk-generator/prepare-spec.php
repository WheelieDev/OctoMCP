<?php

/**
 * Makes Octopus's OpenAPI spec readable by the Saloon SDK generator, and organises its resources.
 *
 * Octopus marks optional authentication with an empty security requirement
 * (`- {}`), which is valid OpenAPI but crashes the generator's parser, so those
 * entries are removed. Authentication is set on the connector, not per request,
 * so the generated code is unaffected.
 *
 * Usage: php prepare-spec.php <input.yaml> <output.yaml>
 */

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

[, $input, $output] = $argv + [null, null, null];

if (! $input || ! $output) {
    fwrite(STDERR, "Usage: php prepare-spec.php <input.yaml> <output.yaml>\n");
    exit(64);
}

$spec = Yaml::parseFile($input);

$withoutEmptyRequirements = fn (array $security) => array_values(array_filter($security, fn ($requirement) => $requirement !== []));

/*
 * The generator makes one resource class per tag, but Octopus tags nearly
 * everything "v1", so retag each operation by its first path segment after the
 * version (products, electricity-meter-points, ...). Octopus's own schema and
 * health endpoints go in a "meta" resource.
 */
$tagFor = function (string $path): string {
    if (str_ends_with($path, '/schema/') || str_contains($path, 'healthcheck')) {
        return 'meta';
    }

    $segments = array_values(array_filter(explode('/', $path)));

    return preg_match('/^v\d+$/', $segments[0] ?? '') ? ($segments[1] ?? 'meta') : $segments[0];
};

foreach ($spec['paths'] as $path => $operations) {
    foreach ($operations as $method => $operation) {
        if (! is_array($operation) || ! isset($operation['operationId'])) {
            continue;
        }

        $spec['paths'][$path][$method]['tags'] = [$tagFor($path)];

        if (isset($operation['security'])) {
            $spec['paths'][$path][$method]['security'] = $withoutEmptyRequirements($operation['security']);
        }
    }
}

if (isset($spec['security'])) {
    $spec['security'] = $withoutEmptyRequirements($spec['security']);
}

file_put_contents($output, Yaml::dump($spec, 20, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK));
