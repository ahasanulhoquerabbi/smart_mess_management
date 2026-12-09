<?php
/**
 * Cross-Platform Linux-Compatible ZIP Builder (Forward Slashes /)
 * Smart House & Mess Management System
 */

$sourceDir = __DIR__;
$zipPath = 'C:/Users/tnrso/AndroidStudioProjects/smart_house_mess_management.zip';
$artifactZipPath = 'C:/Users/tnrso/AppData/Local/Google/AndroidStudio2026.1.1/projects/androidstudioprojects.612e1305/.artifacts/20261208-233113-9cbc4716-fed3-43b1-a73e-e084dc1b5994/smart_house_mess_management.zip';

if (file_exists($zipPath)) @unlink($zipPath);

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
    die("Failed to create zip file at $zipPath");
}

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$addedCount = 0;
foreach ($files as $name => $file) {
    if (!$file->isDir()) {
        $filePath = $file->getRealPath();
        $relativePath = substr($filePath, strlen($sourceDir) + 1);

        // ALWAYS Convert backslashes to forward slashes for Linux compatibility!
        $zipRelativePath = str_replace('\\', '/', $relativePath);

        // Skip temporary zip scripts and backups
        if ($zipRelativePath === 'create_linux_zip.php' || strpos($zipRelativePath, 'backups/') === 0) {
            continue;
        }

        $zip->addFile($filePath, $zipRelativePath);
        $addedCount++;
    }
}

$zip->close();

@copy($zipPath, $artifactZipPath);

echo "SUCCESS! Created Linux-compatible ZIP package with $addedCount files using forward slashes (/).\n";
echo "Output Size: " . round(filesize($zipPath) / 1024, 2) . " KB\n";
