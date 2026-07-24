<?php
/**
 * 构建脚本：把 package/ 目录打包成可上传到 Module Loader 的 sugarcrm-mcp.zip。
 *
 * 用法（在项目根目录 sugarcrm-mcp/ 下执行）：
 *   php build.php
 *
 * 生成的 zip 位于 sugarcrm-mcp/sugarcrm-mcp.zip ，其根目录包含 manifest.php / modules / custom。
 */

$src = __DIR__ . '/package';
$zipPath = __DIR__ . '/sugarcrm-mcp.zip';

if (!is_dir($src)) {
    fwrite(STDERR, "找不到 package 目录：$src\n");
    exit(1);
}

if (file_exists($zipPath)) {
    unlink($zipPath);
}

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "无法创建 zip：$zipPath\n");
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
    echo "已生成 $zipPath （包含 $count 个文件）\n";
    exit(0);
} else {
    fwrite(STDERR, "打包失败：未包含任何文件\n");
    exit(1);
}
