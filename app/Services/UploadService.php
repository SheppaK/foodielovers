<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class UploadService
{
    public static function store(?array $file, string $folder): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The upload did not finish. Please try again.');
        }
        $max = ((int) config('app.upload_max_kb', 2048)) * 1024;
        if (($file['size'] ?? 0) > $max) {
            throw new RuntimeException('Images must be 2 MB or smaller.');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('The upload could not be verified.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $allowed = config('app.upload_mimes', ['image/jpeg', 'image/png', 'image/webp']);
        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Upload a JPG, PNG, or WebP image.');
        }
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $folder = trim($folder, '/');
        if (!preg_match('/^[a-z0-9_\-]+$/', $folder)) {
            throw new RuntimeException('Invalid upload folder.');
        }
        $dir = base_path('public/assets/uploads/' . $folder);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the upload folder.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
            throw new RuntimeException('Could not store the image.');
        }
        return 'uploads/' . $folder . '/' . $name;
    }
}
