<?php
/**
 * Build script: package the package/ directory into sugarcrm-mcp.zip,
 * which can be uploaded to SugarCRM's Module Loader.
 *
 * Usage (run from the project root):
 *   php build.php
 *
 * The resulting zip is written to sugarcrm-mcp.zip and its root contains
 * manifest.php / modules / custom.
 */

$src = __DIR__ . '/package';
$zipPath = __DIR__ . '/sugarcrm-mcp.zip';

if (!is_dir($src)) {
    fwrite(STDERR, "package directory not found: $src\n");
    exit(1);
}

if (file_exists($zipPath)) {
    unlink($zipPath);
}

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "Unable to create zip: $zipPath\n");
    exit(1);
}

$base = realpath($src);
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS));
foreach ($rii as $file) {
    if ($file->isDir()) {
        continue;
    }
    $path = $file->getPathname();
    $rel = ltrim(str_replace('\\', '/', substr($path, strlen($base))), '/');
    $zip->addFile($path, $rel);
}

$count = $zip->numFiles;
$zip->close();

if ($count > 0) {
    echo "Built $zipPath ($count files)\n";
    exit(0);
} else {
    fwrite(STDERR, "Build failed: no files found\n");
    exit(1);
}
