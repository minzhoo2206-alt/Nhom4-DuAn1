<?php

declare(strict_types=1);

namespace App\Core;

use DomainException;
use GdImage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class Upload
{
    public const DEFAULT_MAX_SIZE = 5242880;

    public const MAX_WIDTH = 6000;

    public const MAX_HEIGHT = 6000;

    public const MAX_PIXELS = 16000000;

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_DIRECTORIES = [
        'products',
        'banners',
        'brands',
        'avatars',
    ];

    private const PATH_PATTERN =
        '#\Auploads/(products|banners|brands|avatars)/'
        . '[a-f0-9]{32}\.(jpg|png|webp)\z#';

    private string $publicPath;

    private int $maxSize;

    /*
    |--------------------------------------------------------------------------
    | Constructor
    |--------------------------------------------------------------------------
    */

    public function __construct()
    {
        $publicPath = realpath(
            dirname(__DIR__, 2) . '/public'
        );

        if ($publicPath === false || !is_dir($publicPath)) {
            throw new RuntimeException(
                'Public directory does not exist.'
            );
        }

        $this->publicPath = $publicPath;

        $maxSize = filter_var(
            $_ENV['UPLOAD_MAX_SIZE']
                ?? self::DEFAULT_MAX_SIZE,
            FILTER_VALIDATE_INT
        );

        if ($maxSize === false || $maxSize <= 0) {
            throw new RuntimeException(
                'Invalid upload size configuration.'
            );
        }

        $this->maxSize = $maxSize;
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration
    |--------------------------------------------------------------------------
    */

    public function getMaxSize(): int
    {
        return $this->maxSize;
    }

    public function getAllowedMimeTypes(): array
    {
        return array_keys(self::ALLOWED_TYPES);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Uploaded Image
    |--------------------------------------------------------------------------
    */

    public function validateImage(array $file): array
    {
        $this->ensureExtensions();

        if (
            !isset(
                $file['error'],
                $file['tmp_name'],
                $file['size']
            )
            || !is_int($file['error'])
            || !is_string($file['tmp_name'])
            || !is_int($file['size'])
        ) {
            throw new InvalidArgumentException(
                'Invalid uploaded file structure.'
            );
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new DomainException(
                $this->getUploadErrorMessage(
                    $file['error']
                )
            );
        }

        $temporaryPath = $file['tmp_name'];

        if (
            $temporaryPath === ''
            || str_contains($temporaryPath, "\0")
            || !is_uploaded_file($temporaryPath)
        ) {
            throw new DomainException(
                'Invalid HTTP uploaded file.'
            );
        }

        clearstatcache(true, $temporaryPath);

        $size = filesize($temporaryPath);

        if ($size === false || $size <= 0) {
            throw new DomainException(
                'Uploaded file is empty or unreadable.'
            );
        }

        if ($size > $this->maxSize) {
            throw new DomainException(
                'Uploaded file exceeds the size limit.'
            );
        }

        /*
         * Detect the real MIME type.
         */

        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($temporaryPath);

        if (
            !is_string($mime)
            || !isset(self::ALLOWED_TYPES[$mime])
        ) {
            throw new DomainException(
                'Unsupported image format.'
            );
        }

        /*
         * Read image dimensions and image type.
         */

        $imageInfo = @getimagesize($temporaryPath);

        if ($imageInfo === false) {
            throw new DomainException(
                'Invalid image content.'
            );
        }

        if (($imageInfo['mime'] ?? null) !== $mime) {
            throw new DomainException(
                'Image MIME type does not match its content.'
            );
        }

        $width = (int) $imageInfo[0];

        $height = (int) $imageInfo[1];

        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_WIDTH
            || $height > self::MAX_HEIGHT
            || ($width * $height) > self::MAX_PIXELS
        ) {
            throw new DomainException(
                'Image dimensions exceed the allowed limit.'
            );
        }

        return [
            'tmp_name' => $temporaryPath,
            'mime' => $mime,
            'extension' => self::ALLOWED_TYPES[$mime],
            'size' => $size,
            'width' => $width,
            'height' => $height,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Single Image
    |--------------------------------------------------------------------------
    */

    public function uploadImage(
        array $file,
        string $directory = 'products'
    ): string {
        $this->validateDirectory($directory);

        $metadata = $this->validateImage($file);

        $image = $this->decodeImage(
            $metadata['tmp_name'],
            $metadata['mime']
        );

        $absolutePath = null;

        $stream = null;

        try {
            $targetDirectory = $this->ensureDirectory(
                $directory
            );

            $filename = bin2hex(random_bytes(16))
                . '.'
                . $metadata['extension'];

            $absolutePath = $targetDirectory
                . DIRECTORY_SEPARATOR
                . $filename;

            /*
             * Exclusive creation prevents overwriting
             * an existing file.
             */

            $stream = @fopen($absolutePath, 'xb');

            if ($stream === false) {
                $absolutePath = null;

                throw new RuntimeException(
                    'Unable to create destination image.'
                );
            }

            /*
             * Preserve transparency for PNG and WebP.
             */

            if ($metadata['mime'] !== 'image/jpeg') {
                if (!imageistruecolor($image)) {
                    if (!imagepalettetotruecolor($image)) {
                        throw new RuntimeException(
                            'Unable to convert image colors.'
                        );
                    }
                }

                imagealphablending($image, false);

                imagesavealpha($image, true);
            }

            $saved = match ($metadata['mime']) {
                'image/jpeg' => @imagejpeg(
                    $image,
                    $stream,
                    90
                ),

                'image/png' => @imagepng(
                    $image,
                    $stream,
                    6
                ),

                'image/webp' => @imagewebp(
                    $image,
                    $stream,
                    85
                ),

                default => false,
            };

            if (!$saved || !fflush($stream)) {
                throw new RuntimeException(
                    'Unable to encode uploaded image.'
                );
            }

            fclose($stream);

            $stream = null;

            clearstatcache(true, $absolutePath);

            $outputSize = filesize($absolutePath);

            if (
                $outputSize === false
                || $outputSize <= 0
                || $outputSize > $this->maxSize
            ) {
                throw new DomainException(
                    'Encoded image exceeds the size limit.'
                );
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);

            $outputInfo = @getimagesize($absolutePath);

            if (
                $finfo->file($absolutePath)
                    !== $metadata['mime']
                || $outputInfo === false
                || (int) $outputInfo[0]
                    !== $metadata['width']
                || (int) $outputInfo[1]
                    !== $metadata['height']
            ) {
                throw new RuntimeException(
                    'Encoded image verification failed.'
                );
            }

            return 'uploads/'
                . $directory
                . '/'
                . $filename;

        } catch (Throwable $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if (
                $absolutePath !== null
                && is_file($absolutePath)
            ) {
                if (!@unlink($absolutePath)) {
                    error_log(
                        '[Upload] Failed to clean up image.'
                    );
                }
            }

            throw $exception;

        } finally {
            imagedestroy($image);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Multiple Images
    |--------------------------------------------------------------------------
    */

    public function uploadMultiple(
        array $files,
        string $directory = 'products',
        int $maxFiles = 10
    ): array {
        $this->validateDirectory($directory);

        if ($maxFiles < 1 || $maxFiles > 20) {
            throw new InvalidArgumentException(
                'Invalid maximum number of files.'
            );
        }

        $normalized = $this->normalizeFiles($files);

        if (count($normalized) > $maxFiles) {
            throw new DomainException(
                'Too many uploaded images.'
            );
        }

        $paths = [];

        try {
            foreach ($normalized as $file) {
                if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $paths[] = $this->uploadImage(
                    $file,
                    $directory
                );
            }

            return $paths;

        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                try {
                    $this->deleteImage($path);
                } catch (Throwable $cleanupException) {
                    error_log(
                        '[Upload] Multiple image cleanup failed.'
                    );
                }
            }

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Multiple File Structure
    |--------------------------------------------------------------------------
    */

    public function normalizeFiles(array $files): array
    {
        $required = [
            'name',
            'type',
            'tmp_name',
            'error',
            'size',
        ];

        foreach ($required as $field) {
            if (!array_key_exists($field, $files)) {
                throw new InvalidArgumentException(
                    'Invalid multiple upload structure.'
                );
            }
        }

        if (!is_array($files['name'])) {
            foreach (['name', 'type', 'tmp_name'] as $field) {
                if (!is_string($files[$field])) {
                    throw new InvalidArgumentException(
                        'Invalid single upload structure.'
                    );
                }
            }

            if (
                !is_int($files['error'])
                || !is_int($files['size'])
            ) {
                throw new InvalidArgumentException(
                    'Invalid single upload structure.'
                );
            }

            return [$files];
        }

        $keys = array_keys($files['name']);

        foreach ($required as $field) {
            if (
                !is_array($files[$field])
                || array_keys($files[$field]) !== $keys
            ) {
                throw new InvalidArgumentException(
                    'Mismatched multiple upload fields.'
                );
            }
        }

        $normalized = [];

        foreach ($keys as $index) {
            $file = [];

            foreach ($required as $field) {
                $file[$field] = $files[$field][$index];
            }

            if (
                !is_string($file['name'])
                || !is_string($file['type'])
                || !is_string($file['tmp_name'])
                || !is_int($file['error'])
                || !is_int($file['size'])
            ) {
                throw new InvalidArgumentException(
                    'Invalid nested upload structure.'
                );
            }

            $normalized[] = $file;
        }

        return $normalized;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Managed Image Path
    |--------------------------------------------------------------------------
    */

    public function isValidPath(string $path): bool
    {
        return preg_match(
            self::PATH_PATTERN,
            $path
        ) === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Check Image Existence
    |--------------------------------------------------------------------------
    */

    public function exists(string $path): bool
    {
        return $this->resolveExistingPath($path) !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Managed Image
    |--------------------------------------------------------------------------
    */

    public function deleteImage(string $path): bool
    {
        $absolutePath = $this->resolveExistingPath(
            $path
        );

        if ($absolutePath === null) {
            return false;
        }

        if (!@unlink($absolutePath)) {
            throw new RuntimeException(
                'Unable to delete uploaded image.'
            );
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Existing Image Safely
    |--------------------------------------------------------------------------
    */

    private function resolveExistingPath(
        string $path
    ): ?string {
        if (!$this->isValidPath($path)) {
            throw new InvalidArgumentException(
                'Invalid managed image path.'
            );
        }

        $parts = explode('/', $path);

        $uploadsRoot = $this->publicPath
            . DIRECTORY_SEPARATOR
            . 'uploads';

        $directory = $uploadsRoot
            . DIRECTORY_SEPARATOR
            . $parts[1];

        $absolutePath = $directory
            . DIRECTORY_SEPARATOR
            . $parts[2];

        if (
            is_link($uploadsRoot)
            || is_link($directory)
            || is_link($absolutePath)
        ) {
            throw new RuntimeException(
                'Symbolic links are not allowed.'
            );
        }

        if (!is_file($absolutePath)) {
            return null;
        }

        $realPath = realpath($absolutePath);

        if (
            $realPath === false
            || $realPath !== $absolutePath
        ) {
            throw new RuntimeException(
                'Unsafe uploaded image location.'
            );
        }

        return $realPath;
    }

    /*
    |--------------------------------------------------------------------------
    | Create Upload Directory
    |--------------------------------------------------------------------------
    */

    private function ensureDirectory(
        string $directory
    ): string {
        $this->validateDirectory($directory);

        $uploadsRoot = $this->publicPath
            . DIRECTORY_SEPARATOR
            . 'uploads';

        $targetDirectory = $uploadsRoot
            . DIRECTORY_SEPARATOR
            . $directory;

        foreach ([
            $uploadsRoot,
            $targetDirectory,
        ] as $path) {
            if (is_link($path)) {
                throw new RuntimeException(
                    'Symbolic links are not allowed.'
                );
            }

            if (
                !is_dir($path)
                && !@mkdir($path, 0755)
                && !is_dir($path)
            ) {
                throw new RuntimeException(
                    'Unable to create upload directory.'
                );
            }

            if (
                is_link($path)
                || realpath($path) !== $path
            ) {
                throw new RuntimeException(
                    'Unsafe upload directory.'
                );
            }
        }

        if (!is_writable($targetDirectory)) {
            throw new RuntimeException(
                'Upload directory is not writable.'
            );
        }

        return $targetDirectory;
    }

    /*
    |--------------------------------------------------------------------------
    | Decode Image
    |--------------------------------------------------------------------------
    */

    private function decodeImage(
        string $path,
        string $mime
    ): GdImage {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),

            'image/png' => @imagecreatefrompng($path),

            'image/webp' => @imagecreatefromwebp($path),

            default => false,
        };

        if (!$image instanceof GdImage) {
            throw new DomainException(
                'Unable to decode uploaded image.'
            );
        }

        return $image;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Directory
    |--------------------------------------------------------------------------
    */

    private function validateDirectory(
        string $directory
    ): void {
        if (
            !in_array(
                $directory,
                self::ALLOWED_DIRECTORIES,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid upload directory.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Check PHP Extensions
    |--------------------------------------------------------------------------
    */

    private function ensureExtensions(): void
    {
        if (
            !extension_loaded('fileinfo')
            || !extension_loaded('gd')
        ) {
            throw new RuntimeException(
                'Fileinfo and GD extensions are required.'
            );
        }

        foreach ([
            'imagecreatefromjpeg',
            'imagecreatefrompng',
            'imagecreatefromwebp',
            'imagejpeg',
            'imagepng',
            'imagewebp',
        ] as $function) {
            if (!function_exists($function)) {
                throw new RuntimeException(
                    'Required image format is not supported.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PHP Upload Error Messages
    |--------------------------------------------------------------------------
    */

    private function getUploadErrorMessage(
        int $error
    ): string {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE =>
                'File exceeds the PHP upload limit.',

            UPLOAD_ERR_FORM_SIZE =>
                'File exceeds the form upload limit.',

            UPLOAD_ERR_PARTIAL =>
                'File was only partially uploaded.',

            UPLOAD_ERR_NO_FILE =>
                'No file was uploaded.',

            UPLOAD_ERR_NO_TMP_DIR =>
                'Temporary upload directory is missing.',

            UPLOAD_ERR_CANT_WRITE =>
                'Unable to write uploaded file.',

            UPLOAD_ERR_EXTENSION =>
                'Upload was stopped by a PHP extension.',

            default =>
                'Unknown upload error.',
        };
    }
}
