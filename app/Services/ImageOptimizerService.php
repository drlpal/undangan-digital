<?php

namespace App\Services;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;
use InvalidArgumentException;
use RuntimeException;
use SplFileInfo;
use Throwable;

class ImageOptimizerService
{
    public const DEFAULT_MAX_WIDTH = 1080;

    public const DEFAULT_MAX_BYTES = 200 * 1024;

    public const OG_IMAGE_WIDTH = 1200;

    public const OG_IMAGE_HEIGHT = 630;

    public const DEFAULT_INITIAL_QUALITY = 85;

    public const DEFAULT_MIN_QUALITY = 20;

    public const MIN_FALLBACK_WIDTH = 320;

    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const ALLOWED_OG_FORMATS = [
        'jpg',
        'jpeg',
        'webp',
    ];

    public function __construct(
        private readonly ImageManagerInterface $imageManager,
    ) {}

    /**
     * Optimize an uploaded or stored image into WebP under the target width and byte limit, then store it.
     */
    public function optimize(
        UploadedFile|SplFileInfo|string $source,
        string $directory,
        ?string $filename = null,
        string $disk = 'public',
        int $maxWidth = self::DEFAULT_MAX_WIDTH,
        int $maxBytes = self::DEFAULT_MAX_BYTES,
    ): string {
        $this->assertValidDirectory($directory);

        $encoded = $this->encodeToWebp($source, $maxWidth, $maxBytes, $disk);
        $path = $this->buildTargetPath($directory, $filename, 'webp');

        $this->storeEncodedImage($disk, $path, $encoded);

        return $path;
    }

    /**
     * Generate a 1200x630 Open Graph / WhatsApp thumbnail image and store it on the target disk.
     */
    public function optimizeOgImage(
        UploadedFile|SplFileInfo|string $source,
        string $directory,
        ?string $filename = null,
        string $format = 'jpg',
        string $disk = 'public',
        int $maxBytes = self::DEFAULT_MAX_BYTES,
    ): string {
        $this->assertValidDirectory($directory);

        $normalizedFormat = $this->normalizeOgFormat($format);
        $encoded = $this->encodeOgImage($source, $normalizedFormat, $maxBytes, $disk);
        $path = $this->buildTargetPath($directory, $filename, $normalizedFormat, 'og-');

        $this->storeEncodedImage($disk, $path, $encoded);

        return $path;
    }

    /**
     * Encode an image source to WebP scaled down to the maximum width and strictly under the byte limit.
     */
    public function encodeToWebp(
        UploadedFile|SplFileInfo|string $source,
        int $maxWidth = self::DEFAULT_MAX_WIDTH,
        int $maxBytes = self::DEFAULT_MAX_BYTES,
        string $disk = 'public',
    ): EncodedImageInterface {
        if ($maxWidth <= 0) {
            throw new InvalidArgumentException('Maximum width must be greater than zero.');
        }

        if ($maxBytes <= 0) {
            throw new InvalidArgumentException('Maximum file size must be greater than zero.');
        }

        $image = $this->decodeSource($source, $disk);

        if ($image->isAnimated()) {
            $image->removeAnimation();
        }

        $image->scaleDown(width: $maxWidth);

        return $this->compressToTargetSize($image, 'webp', $maxBytes, allowDownscaleFallback: true);
    }

    /**
     * Encode an image source as an exact 1200x630 Open Graph image compatible with WhatsApp thumbnails.
     */
    public function encodeOgImage(
        UploadedFile|SplFileInfo|string $source,
        string $format = 'jpg',
        int $maxBytes = self::DEFAULT_MAX_BYTES,
        string $disk = 'public',
    ): EncodedImageInterface {
        if ($maxBytes <= 0) {
            throw new InvalidArgumentException('Maximum file size must be greater than zero.');
        }

        $normalizedFormat = $this->normalizeOgFormat($format);
        $image = $this->decodeSource($source, $disk);

        if ($image->isAnimated()) {
            $image->removeAnimation();
        }

        $image->cover(width: self::OG_IMAGE_WIDTH, height: self::OG_IMAGE_HEIGHT);

        return $this->compressToTargetSize($image, $normalizedFormat, $maxBytes, allowDownscaleFallback: false);
    }

    /**
     * Decode and validate the real MIME type of an uploaded file, filesystem path, or storage path.
     */
    private function decodeSource(UploadedFile|SplFileInfo|string $source, string $disk): ImageInterface
    {
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);

        if ($source instanceof SplFileInfo) {
            $realPath = $source->getRealPath();

            if ($realPath === false || ! is_file($realPath) || ! is_readable($realPath)) {
                throw new InvalidArgumentException('The provided image file is not readable.');
            }

            $this->assertAllowedMimeType($fileInfo->file($realPath));

            return $this->decodeFilePath($realPath);
        }

        $trimmedSource = trim($source);

        if ($trimmedSource === '' || str_contains($trimmedSource, "\0")) {
            throw new InvalidArgumentException('Image source path cannot be empty.');
        }

        if (is_file($trimmedSource) && is_readable($trimmedSource)) {
            $this->assertAllowedMimeType($fileInfo->file($trimmedSource));

            return $this->decodeFilePath($trimmedSource);
        }

        if ($this->containsPathTraversal($trimmedSource) || ! Storage::disk($disk)->exists($trimmedSource)) {
            throw new InvalidArgumentException("Image source [{$trimmedSource}] could not be found.");
        }

        $binary = Storage::disk($disk)->get($trimmedSource);

        if ($binary === null || $binary === '') {
            throw new InvalidArgumentException("Image source [{$trimmedSource}] is empty or unreadable.");
        }

        $this->assertAllowedMimeType($fileInfo->buffer($binary));

        try {
            return $this->imageManager->decodeBinary($binary);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Failed to decode the provided image file.', previous: $exception);
        }
    }

    private function decodeFilePath(string $path): ImageInterface
    {
        try {
            return $this->imageManager->decodePath($path);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Failed to decode the provided image file.', previous: $exception);
        }
    }

    private function assertAllowedMimeType(string|false $mimeType): void
    {
        if ($mimeType === false || ! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            $reported = $mimeType === false ? 'unknown' : $mimeType;

            throw new InvalidArgumentException("Unsupported image MIME type [{$reported}]. Allowed types: JPG, PNG, WebP.");
        }
    }

    /**
     * Adaptively reduce quality (and optionally width) until the encoded output is strictly below maxBytes.
     */
    private function compressToTargetSize(
        ImageInterface $image,
        string $format,
        int $maxBytes,
        bool $allowDownscaleFallback,
    ): EncodedImageInterface {
        $initial = $this->encodeWithQuality($image, $format, self::DEFAULT_INITIAL_QUALITY);

        if ($initial->size() < $maxBytes) {
            return $initial;
        }

        $best = $this->findBestQuality(
            $image,
            $format,
            self::DEFAULT_MIN_QUALITY,
            self::DEFAULT_INITIAL_QUALITY - 1,
            $maxBytes,
        );

        if ($best !== null) {
            return $best;
        }

        if ($allowDownscaleFallback) {
            while ($image->width() > self::MIN_FALLBACK_WIDTH) {
                $nextWidth = max(self::MIN_FALLBACK_WIDTH, (int) floor($image->width() * 0.85));

                if ($nextWidth >= $image->width()) {
                    break;
                }

                $image->scaleDown(width: $nextWidth);

                $candidate = $this->findBestQuality($image, $format, 10, 75, $maxBytes);

                if ($candidate !== null) {
                    return $candidate;
                }
            }

            $minimumCandidate = $this->findBestQuality($image, $format, 1, 9, $maxBytes);

            if ($minimumCandidate !== null) {
                return $minimumCandidate;
            }
        } else {
            $lowQualityCandidate = $this->findBestQuality(
                $image,
                $format,
                1,
                self::DEFAULT_MIN_QUALITY - 1,
                $maxBytes,
            );

            if ($lowQualityCandidate !== null) {
                return $lowQualityCandidate;
            }
        }

        throw new RuntimeException("Unable to compress image below {$maxBytes} bytes.");
    }

    private function findBestQuality(
        ImageInterface $image,
        string $format,
        int $minQuality,
        int $maxQuality,
        int $maxBytes,
    ): ?EncodedImageInterface {
        $low = $minQuality;
        $high = $maxQuality;
        $best = null;

        while ($low <= $high) {
            $mid = intdiv($low + $high, 2);
            $encoded = $this->encodeWithQuality($image, $format, $mid);

            if ($encoded->size() < $maxBytes) {
                $best = $encoded;
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }

        return $best;
    }

    private function encodeWithQuality(
        ImageInterface $image,
        string $format,
        int $quality,
    ): EncodedImageInterface {
        if ($format === 'webp') {
            return $image->encode(new WebpEncoder(quality: $quality, strip: true));
        }

        // Baseline JPEG ensures consistent preview rendering across WhatsApp clients.
        return $image->encode(new JpegEncoder(quality: $quality, progressive: false, strip: true));
    }

    private function normalizeOgFormat(string $format): string
    {
        $normalized = strtolower(trim($format));

        if (! in_array($normalized, self::ALLOWED_OG_FORMATS, true)) {
            throw new InvalidArgumentException("Unsupported OG image format [{$format}]. Allowed formats: jpg, webp.");
        }

        return $normalized === 'jpeg' ? 'jpg' : $normalized;
    }

    private function assertValidDirectory(string $directory): void
    {
        if (str_contains($directory, "\0") || $this->containsPathTraversal($directory)) {
            throw new InvalidArgumentException('Target directory must not contain path traversal segments.');
        }
    }

    private function containsPathTraversal(string $path): bool
    {
        $segments = explode('/', str_replace('\\', '/', $path));

        return in_array('..', $segments, true);
    }

    private function buildTargetPath(
        string $directory,
        ?string $filename,
        string $extension,
        string $defaultPrefix = '',
    ): string {
        $normalizedDirectory = trim(str_replace('\\', '/', $directory), '/');

        if ($filename !== null) {
            $nameWithoutExtension = pathinfo(basename(str_replace('\\', '/', $filename)), PATHINFO_FILENAME);
            $baseName = Str::slug($nameWithoutExtension);
        } else {
            $baseName = '';
        }

        if ($baseName === '') {
            $baseName = $defaultPrefix.Str::ulid();
        }

        if ($normalizedDirectory === '') {
            return "{$baseName}.{$extension}";
        }

        return "{$normalizedDirectory}/{$baseName}.{$extension}";
    }

    private function storeEncodedImage(string $disk, string $path, EncodedImageInterface $encoded): void
    {
        $stored = Storage::disk($disk)->put($path, $encoded->toString());

        if ($stored === false) {
            throw new RuntimeException("Failed to store optimized image at [{$path}].");
        }
    }
}
