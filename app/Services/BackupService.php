<?php

namespace Moothold\Services;

class BackupService
{
    private string $storageDir;
    private string $backupDir;

    public function __construct()
    {
        $this->storageDir = __DIR__ . '/../../storage';
        $this->backupDir = $this->storageDir . '/backups';
    }

    /**
     * Create a zip backup of storage directories.
     * @return array
     */
    public function create(): array
    {
        if (!class_exists('ZipArchive')) {
            return ['ok' => false, 'message' => 'zip extension not available'];
        }

        mkdir($this->backupDir, 0755, true);

        $timestamp = date('Ymd_His');
        $backupFile = $this->backupDir . "/backup_$timestamp.zip";

        $zip = new \ZipArchive();
        $zip->open($backupFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        $dirsToBack = [
            'data' => 'storage/data',
            'config' => 'storage/config',
        ];

        if (is_dir($this->storageDir . '/uploads')) {
            $dirsToBack['uploads'] = 'storage/uploads';
        }

        foreach ($dirsToBack as $relativePath => $dir) {
            if (is_dir($this->storageDir . '/' . $dir)) {
                $this->addDirToZip($zip, $this->storageDir . '/' . $dir, $relativePath);
            }
        }

        $zip->close();

        return ['ok' => true, 'path' => realpath($backupFile)];
    }

    /**
     * List available backups.
     * @return array
     */
    public function listBackups(): array
    {
        $backups = glob($this->backupDir . '/*.zip');

        $result = [];
        foreach ($backups as $file) {
            $result[] = [
                'name' => basename($file),
                'size' => filesize($file),
                'date' => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }

        usort($result, function ($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return $result;
    }

    /**
     * Download a backup file as base64.
     * @param string $filename
     * @return array
     */
    public function download(string $filename): array
    {
        $filePath = $this->backupDir . '/' . $filename;

        if (!file_exists($filePath)) {
            return ['ok' => false, 'message' => 'Backup not found'];
        }

        return [
            'ok' => true,
            'data' => base64_encode(file_get_contents($filePath)),
            'mime' => 'application/zip',
        ];
    }

    /**
     * Restore from a backup file.
     * @param string $filename
     * @return array
     */
    public function restore(string $filename): array
    {
        $filePath = $this->backupDir . '/' . $filename;

        if (!file_exists($filePath)) {
            return ['ok' => false, 'message' => 'Backup not found'];
        }

        $zip = new \ZipArchive();

        if ($zip->open($filePath) !== true) {
            return ['ok' => false, 'message' => 'Failed to open backup file'];
        }

        $zip->extractTo($this->storageDir);
        $zip->close();

        return ['ok' => true, 'message' => 'Restored successfully'];
    }

    private function addDirToZip(\ZipArchive $zip, string $dir, string $relativePath): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePathToDir = $relativePath . '/' . $file->getRelativePathname();
                $zip->addFile($filePath, $relativePathToDir);
            }
        }
    }
}
