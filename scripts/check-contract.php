<?php
// Structural coverage of the hand-authored contract. HTTP behavior is tested separately.
if ($argc !== 3) {
    fwrite(STDERR, "Usage: php check-contract.php routes.json openapi.json\n");
    exit(1);
}
$routes = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$spec = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$actual = [];
foreach ($routes as $route) {
    if (str_starts_with($route['uri'], 'api/v1/')) {
        foreach (explode('|', $route['method']) as $method) {
            if (!in_array($method, ['HEAD', 'OPTIONS'], true)) {
                $actual[] = $method.' /'.substr($route['uri'], 7);
            }
        }
    }
}
$expected = [];
$ids = [];
$errors = [];
foreach ($spec['paths'] as $path => $operations) {
    foreach ($operations as $method => $operation) {
        if (!in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
            continue;
        }
        $label = strtoupper($method).' '.$path;
        $expected[] = $label;
        $id = $operation['operationId'] ?? '';
        if ($id === '' || isset($ids[$id])) {
            $errors[] = "Missing or duplicate operationId at $label";
        }
        $ids[$id] = true;
        preg_match_all('/\{([^}]+)\}/', $path, $matches);
        $declared = [];
        foreach (array_merge($operations['parameters'] ?? [], $operation['parameters'] ?? []) as $parameter) {
            if (isset($parameter['$ref']) && str_starts_with($parameter['$ref'], '#/components/parameters/')) {
                $parameter = $spec['components']['parameters'][substr($parameter['$ref'], strlen('#/components/parameters/'))] ?? [];
            }
            if (($parameter['in'] ?? '') === 'path' && ($parameter['required'] ?? false)) {
                $declared[$parameter['name']] = true;
            }
        }
        if (array_diff($matches[1], array_keys($declared)) || array_diff(array_keys($declared), $matches[1])) {
            $errors[] = "Path parameters differ at $label";
        }
    }
}
$references = 0;
array_walk_recursive($spec, static function ($value, $key) use ($spec, &$references, &$errors): void {
    if ($key !== '$ref' || !is_string($value) || !str_starts_with($value, '#/')) {
        return;
    }
    $target = $spec;
    foreach (explode('/', substr($value, 2)) as $part) {
        $part = str_replace(['~1', '~0'], ['/', '~'], rawurldecode($part));
        if (!is_array($target) || !array_key_exists($part, $target)) {
            $errors[] = "Unresolved local reference $value";
            return;
        }
        $target = $target[$part];
    }
    $references++;
});
sort($actual);
sort($expected);
if ($actual !== $expected) {
    $errors[] = 'Route/method coverage differs. Missing in routes: '.implode(', ', array_diff($expected, $actual))
        .'. Missing in contract: '.implode(', ', array_diff($actual, $expected));
}
if ($errors) {
    fwrite(STDERR, implode("\n", array_unique($errors))."\n");
    exit(1);
}
echo 'PASS route/method coverage: '.count($expected)." operations; $references local references resolved.\n";
