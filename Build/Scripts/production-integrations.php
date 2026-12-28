<?php

declare(strict_types=1);

// Build-only distributions of the three linked DDEV extensions. Keep the public
// lock intact for the downloadable starter and fail on an upstream update.
$builds = [
    'georgringer/news' => ['b7ca5e3d15bed996a7378f421bf2a558a967602e', '15877350601555cfe50535d35b1df03e104214258a7d60dd629e91f5ee407add'],
    'in2code/femanager' => ['1cff39625975eae341838561696f5fc8a4ef2f53', 'd29fbdd8f0404d1b4036c65ae1e3ee08f6800787be47f4be2b9110f1305811d7'],
    'in2code/powermail' => ['0ec1cef1b0778d85021679ac010cae6aed05b565', '1e505463494acc4f49435b42d53f4ae500691bae8609963023f1f1322aab7730'],
];
$dir = realpath($argv[1] ?? throw new InvalidArgumentException('Missing build directory'));
if (!$dir || !is_dir($dir)) {
    throw new RuntimeException('Invalid build directory');
}
$lock = json_decode(file_get_contents('composer.lock'), false, 512, JSON_THROW_ON_ERROR);
foreach ($lock->packages as $package) {
    if (!isset($builds[$package->name])) {
        continue;
    }
    [$base, $digest] = $builds[$package->name];
    $file = $dir . '/' . basename($package->name) . '.zip';
    if ($package->dist->reference !== $base || hash_file('sha256', $file) !== $digest) {
        throw new RuntimeException('Review the pinned distribution for ' . $package->name);
    }
    // Local file only. Do not silently fall back to an upstream source checkout.
    unset($package->source);
    $package->dist = ['type' => 'zip', 'url' => $file, 'reference' => $digest];
    $archive = new ZipArchive();
    if ($archive->open($file) !== true) {
        throw new RuntimeException('Cannot open ' . $file);
    }
    $manifest = json_decode($archive->getFromName('composer.json'), false, 512, JSON_THROW_ON_ERROR);
    $archive->close();
    if ($manifest->name !== $package->name) {
        throw new RuntimeException('Unexpected package in ' . $file);
    }
    $package->extra = $manifest->extra;
    unset($builds[$package->name]);
}
if ($builds !== []) {
    throw new RuntimeException('Missing locked packages: ' . implode(', ', array_keys($builds)));
}
if (!copy('composer.json', '.lab-build.json')
    || !file_put_contents('.lab-build.lock', json_encode($lock, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
) {
    throw new RuntimeException('Cannot write the build manifest and lock.');
}
