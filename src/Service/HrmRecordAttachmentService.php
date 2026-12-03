<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Log\Log;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use ZipArchive;

/** Protected storage shared with the V1 decisions that use the same database. */
final class HrmRecordAttachmentService
{
    private const MAX_BYTES = 10485760;
    private const TYPES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'png' => ['image/png'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    public function store(UploadedFileInterface $file, string $module): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Tải tệp thất bại hoặc vượt giới hạn tải của máy chủ.');
        }
        $size = $file->getSize();
        if ($size === null || $size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Tệp đính kèm phải từ 1 byte đến 10 MB.');
        }
        $extension = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        $stream = $file->getStream();
        $stream->rewind();
        $content = $stream->getContents();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        if (strlen($content) !== $size || !in_array($mime, self::TYPES[$extension] ?? [], true)) {
            throw new InvalidArgumentException('Chỉ chấp nhận tệp PDF, JPG, PNG hoặc DOCX hợp lệ.');
        }

        $directory = $this->directory($module, create: true);
        if ($directory === null) {
            throw new RuntimeException('Kho tệp hồ sơ chưa sẵn sàng.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Không tạo được tệp hồ sơ.');
        }
        @chmod($path, 0600);
        $stored = false;
        try {
            $written = fwrite($handle, $content);
            if ($written !== $size || !fflush($handle)) {
                throw new RuntimeException('Không lưu được đầy đủ tệp hồ sơ.');
            }
            if ($extension === 'docx') {
                $this->validateDocx($path);
            }
            $stored = true;
        } finally {
            fclose($handle);
            if (!$stored) {
                $this->remove($module . '/' . $name, $module);
            }
        }
        return $module . '/' . $name;
    }

    public function find(?string $relative, string $module): ?string
    {
        $name = $relative === null ? '' : substr($relative, strlen($module) + 1);
        if ($relative !== $module . '/' . $name || !preg_match('/\A[a-f0-9]{32}\.(?:pdf|jpg|png|docx)\z/', $name)) {
            return null;
        }
        $directory = $this->directory($module);
        $path = $directory === null ? false : realpath($directory . DIRECTORY_SEPARATOR . $name);
        if ($path === false || dirname($path) !== $directory || basename($path) !== $name || !is_file($path)) {
            return null;
        }

        return $path;
    }

    public function remove(?string $relative, string $module): void
    {
        $path = $this->find($relative, $module);
        if ($path !== null && !@unlink($path)) {
            Log::warning('Không thể dọn tệp quyết định sau cập nhật.');
        }
    }

    private function directory(string $module, bool $create = false): ?string
    {
        if (!in_array($module, ['rewards', 'disciplines'], true)) {
            return null;
        }
        $root = (string)Configure::read('HRM.recordAttachmentRoot', dirname(ROOT) . '/hrm/storage/hrm-files');
        $base = realpath($root);
        if ($base === false && $create && $root !== '') {
            @mkdir($root, 0700, true);
            $base = realpath($root);
        }
        if ($base === false || !is_dir($base)) {
            return null;
        }
        foreach ([WWW_ROOT, dirname(ROOT) . '/hrm/webroot'] as $public) {
            $public = realpath($public);
            if ($public !== false && (strcasecmp($base, $public) === 0 ||
                strncasecmp($base, $public . DIRECTORY_SEPARATOR, strlen($public) + 1) === 0)
            ) {
                return null;
            }
        }
        $directory = $base . DIRECTORY_SEPARATOR . $module;
        if ($create && !is_dir($directory)) {
            @mkdir($directory, 0700);
        }
        $resolved = realpath($directory);

        return $resolved === $directory && is_dir($resolved) ? $resolved : null;
    }

    private function validateDocx(string $path): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Máy chủ chưa bật phần mở rộng PHP Zip.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Tệp DOCX không hợp lệ.');
        }
        try {
            if ($zip->locateName('[Content_Types].xml') === false || $zip->locateName('word/document.xml') === false) {
                throw new InvalidArgumentException('Tệp DOCX không hợp lệ.');
            }
        } finally {
            $zip->close();
        }
    }
}
