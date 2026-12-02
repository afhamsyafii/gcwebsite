<?php

// Reproduce the reviewed path comparisons with an ordinary temporary directory
// and file on Windows PHP, before running the portable application tests.
if (PHP_OS_FAMILY !== 'Windows') {
    throw new RuntimeException('This baseline probe requires Windows PHP.');
}

$root = realpath(sys_get_temp_dir()).DIRECTORY_SEPARATOR.'gc-org-path-'.bin2hex(random_bytes(8));
$directory = $root.DIRECTORY_SEPARATOR.'institutions_files';
if (! mkdir($directory, 0700, true)) {
    throw new RuntimeException('Could not create the Windows fixture.');
}
$native = $directory.DIRECTORY_SEPARATOR.'fixture.png';
try {
    file_put_contents($native, 'Synthetic identity fixture');
    $reviewedDirectory = $root.'/institutions_files';
    $reviewedFile = $reviewedDirectory.'/fixture.png';
    if (realpath($reviewedDirectory) !== $directory || realpath($reviewedFile) !== $native
        || realpath($reviewedDirectory) === $reviewedDirectory || realpath($reviewedFile) === $reviewedFile) {
        throw new RuntimeException('Reviewed strict comparisons did not show the expected canonical separator difference.');
    }
    $handle = fopen($native, 'rb');
    try {
        $named = lstat($native);
        $opened = fstat($handle);
        if (! $named['dev'] || ! $named['ino'] || $named['dev'] !== $opened['dev'] || $named['ino'] !== $opened['ino']
            || $named['nlink'] !== 1 || $opened['nlink'] !== 1) {
            throw new RuntimeException('The Windows filesystem did not supply usable file identity and link counts.');
        }
    } finally {
        fclose($handle);
    }
    printf("PHP %s x%d on Windows reproduced both reviewed comparisons and supplied volume, file identity and link count.\n", PHP_VERSION, PHP_INT_SIZE * 8);
} finally {
    unlink($native);
    rmdir($directory);
    rmdir($root);
}
