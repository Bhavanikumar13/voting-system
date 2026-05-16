<?php
// src/helpers/ImageHandler.php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/Result.php';

class ImageHandler {
    public static function store(array $file): Result {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return Result::fail("File upload error.");
        }

        $tmpName = $file['tmp_name'];
        if (!is_uploaded_file($tmpName)) {
            return Result::fail("Invalid file upload.");
        }

        if ($file['size'] > 2 * 1024 * 1024) { // 2MB max
            return Result::fail("File too large. Maximum size is 2 MB.");
        }

        $mime = mime_content_type($tmpName);
        if (!in_array($mime, ['image/jpeg', 'image/png'])) {
            return Result::fail("Invalid file type. Only JPEG and PNG are accepted.");
        }

        $ext = ($mime === 'image/jpeg') ? 'jpg' : 'png';
        try {
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        } catch (Exception $e) {
            return Result::fail("Error generating filename.");
        }

        $destination = UPLOADS_ROOT . '/symbols/' . $filename;
        if (!move_uploaded_file($tmpName, $destination)) {
            return Result::fail("Failed to store image.");
        }

        return Result::ok('symbols/' . $filename);
    }
}
