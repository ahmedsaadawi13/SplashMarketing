// FILE: /app/helpers/FileUpload.php
<?php

class FileUpload {
    private $file;
    private $allowedTypes;
    private $maxSize;
    private $uploadDir;
    private $errors = [];

    public function __construct($file, $uploadDir = '/storage/uploads') {
        $this->file = $file;
        $config = require __DIR__ . '/../../config/app.php';
        $this->allowedTypes = $config['upload']['allowed_types'];
        $this->maxSize = $config['upload']['max_size'];
        $this->uploadDir = __DIR__ . '/../../' . ltrim($uploadDir, '/');
    }

    public function validate() {
        if (!isset($this->file['error']) || is_array($this->file['error'])) {
            $this->errors[] = 'Invalid file upload';
            return false;
        }

        if ($this->file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = 'Upload error: ' . $this->getUploadErrorMessage($this->file['error']);
            return false;
        }

        if ($this->file['size'] > $this->maxSize) {
            $this->errors[] = 'File size exceeds maximum allowed size';
            return false;
        }

        $extension = strtolower(pathinfo($this->file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedTypes)) {
            $this->errors[] = 'File type not allowed. Allowed: ' . implode(', ', $this->allowedTypes);
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $this->file['tmp_name']);
        finfo_close($finfo);

        $allowedMimeTypes = [
            'csv' => 'text/csv',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
        ];

        if (!isset($allowedMimeTypes[$extension]) || $mimeType !== $allowedMimeTypes[$extension]) {
            if ($extension !== 'csv' || !in_array($mimeType, ['text/plain', 'text/csv', 'application/csv'])) {
                $this->errors[] = 'Invalid file MIME type';
                return false;
            }
        }

        return true;
    }

    public function upload($subDir = '') {
        if (!$this->validate()) {
            return false;
        }

        $targetDir = $this->uploadDir . '/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $extension = strtolower(pathinfo($this->file['name'], PATHINFO_EXTENSION));
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $targetPath = $targetDir . '/' . $filename;

        $basename = pathinfo($targetPath, PATHINFO_FILENAME);
        $counter = 1;
        while (file_exists($targetPath)) {
            $filename = $basename . '_' . $counter . '.' . $extension;
            $targetPath = $targetDir . '/' . $filename;
            $counter++;
        }

        if (move_uploaded_file($this->file['tmp_name'], $targetPath)) {
            return $filename;
        }

        $this->errors[] = 'Failed to move uploaded file';
        return false;
    }

    public function getErrors() {
        return $this->errors;
    }

    private function getUploadErrorMessage($errorCode) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload',
        ];

        return $errors[$errorCode] ?? 'Unknown upload error';
    }
}
