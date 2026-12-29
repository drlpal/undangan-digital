<?php

use App\Services\ImageOptimizerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Build a deterministic high-entropy GdImage so initial Q85 compression genuinely exceeds 200 KB.
 */
function createHighEntropyGdImage(int $width, int $height): GdImage
{
    $stride = ($width * 3 + 3) & ~3;
    $imageSize = $stride * $height;
    $fileSize = 54 + $imageSize;

    $header = 'BM'.pack('VvvV', $fileSize, 0, 0, 54);
    $dib = pack('VVVvvVVVVVV', 40, $width, $height, 1, 24, 0, $imageSize, 2835, 2835, 0, 0);

    $pixelData = '';
    $chunkIndex = 0;

    while (strlen($pixelData) < $imageSize) {
        $pixelData .= hash('sha512', 'fixture-'.$chunkIndex, true);
        $chunkIndex++;
    }

    $bmp = $header.$dib.substr($pixelData, 0, $imageSize);
    $gdImage = imagecreatefromstring($bmp);

    if ($gdImage === false) {
        throw new RuntimeException('Failed to generate high-entropy test image.');
    }

    return $gdImage;
}

/**
 * Write a temporary JPEG file and return its path.
 */
function createTempJpeg(int $width, int $height, int $quality = 95, bool $highEntropy = false): string
{
    $path = tempnam(sys_get_temp_dir(), 'img-opt-').'.jpg';

    if ($highEntropy) {
        $image = createHighEntropyGdImage($width, $height);
    } else {
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 180, 120, 90);
        imagefilledrectangle($image, 0, 0, $width, $height, $color);
    }

    imagejpeg($image, $path, $quality);

    return $path;
}

/**
 * Write a temporary transparent RGBA PNG file and return its path.
 */
function createTempTransparentPng(int $width, int $height): string
{
    $path = tempnam(sys_get_temp_dir(), 'img-opt-').'.png';
    $image = imagecreatetruecolor($width, $height);

    imagealphablending($image, false);
    imagesavealpha($image, true);

    $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
    imagefilledrectangle($image, 0, 0, $width, $height, $transparent);

    $accent = imagecolorallocatealpha($image, 201, 162, 39, 0);
    imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv($width, 2), intdiv($height, 2), $accent);

    imagepng($image, $path);

    return $path;
}

/**
 * Write a temporary indexed 8-bit palette PNG file and return its path.
 */
function createTempIndexedPng(int $width, int $height): string
{
    $path = tempnam(sys_get_temp_dir(), 'img-opt-').'.png';
    $image = imagecreate($width, $height);

    $background = imagecolorallocate($image, 240, 235, 225);
    $foreground = imagecolorallocate($image, 45, 75, 110);
    imagefilledrectangle($image, 0, 0, $width, $height, $background);
    imagefilledrectangle($image, 40, 40, $width - 40, $height - 40, $foreground);

    imagepng($image, $path);

    return $path;
}

/**
 * Write a temporary file with arbitrary raw content and extension.
 */
function createTempFileWithContent(string $content, string $extension): string
{
    $path = tempnam(sys_get_temp_dir(), 'img-opt-').'.'.$extension;
    file_put_contents($path, $content);

    return $path;
}

it('converts a large high-entropy jpg upload into webp within 1080px width and under 200 kb', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 2200, height: 1600, quality: 95, highEntropy: true);

    try {
        $upload = new UploadedFile($tempPath, 'prewedding.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimize($upload, 'invitations/demo-adat-kutai/gallery');

        Storage::disk('public')->assertExists($storedPath);
        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($storedPath)->toStartWith('invitations/demo-adat-kutai/gallery/')->toEndWith('.webp');
        expect($info)->not->toBeFalse();
        expect($info['mime'])->toBe('image/webp');
        expect($info[0])->toBeLessThanOrEqual(1080);
        expect($info[1])->toBeLessThanOrEqual(785);
        expect(strlen($contents))->toBeLessThan(200 * 1024);
    } finally {
        @unlink($tempPath);
    }
});

it('converts transparent rgba png and indexed palette png uploads into webp', function (string $fixtureType) {
    Storage::fake('public');
    $tempPath = $fixtureType === 'rgba'
        ? createTempTransparentPng(width: 1600, height: 900)
        : createTempIndexedPng(width: 1400, height: 1000);

    try {
        $upload = new UploadedFile($tempPath, "sample-{$fixtureType}.png", 'image/png', test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimize($upload, 'invitations/demo-adat-kutai');

        Storage::disk('public')->assertExists($storedPath);
        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($storedPath)->toEndWith('.webp');
        expect($info)->not->toBeFalse();
        expect($info['mime'])->toBe('image/webp');
        expect($info[0])->toBe(1080);
        expect(strlen($contents))->toBeLessThan(200 * 1024);
    } finally {
        @unlink($tempPath);
    }
})->with(['rgba', 'indexed']);

it('does not upscale an image narrower than 1080px', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 640, height: 480);

    try {
        $upload = new UploadedFile($tempPath, 'small-photo.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimize($upload, 'invitations/demo-adat-kutai');

        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($info)->not->toBeFalse();
        expect($info['mime'])->toBe('image/webp');
        expect($info[0])->toBe(640);
        expect($info[1])->toBe(480);
    } finally {
        @unlink($tempPath);
    }
});

it('optimizes an image referenced by an existing storage path on the public disk', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 1500, height: 1000);

    try {
        Storage::disk('public')->put('raw/source-photo.jpg', file_get_contents($tempPath));
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimize('raw/source-photo.jpg', 'invitations/demo-adat-kutai', 'gallery-main');

        Storage::disk('public')->assertExists($storedPath);
        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($storedPath)->toBe('invitations/demo-adat-kutai/gallery-main.webp');
        expect($info['mime'])->toBe('image/webp');
        expect($info[0])->toBe(1080);
        expect($info[1])->toBe(720);
    } finally {
        @unlink($tempPath);
    }
});

it('sanitizes custom filenames and forces the webp extension', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 800, height: 600);

    try {
        $upload = new UploadedFile($tempPath, 'cover.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimize($upload, 'invitations/demo-adat-kutai', '../../Foto Cover!.png');

        Storage::disk('public')->assertExists('invitations/demo-adat-kutai/foto-cover.webp');
        expect($storedPath)->toBe('invitations/demo-adat-kutai/foto-cover.webp');
    } finally {
        @unlink($tempPath);
    }
});

it('generates a whatsapp-compatible 1200x630 jpg og image under 200 kb by default', function (string $fixtureType) {
    Storage::fake('public');
    $tempPath = match ($fixtureType) {
        'large-portrait-jpg' => createTempJpeg(width: 1400, height: 2100, quality: 95, highEntropy: true),
        'small-landscape-jpg' => createTempJpeg(width: 800, height: 600),
        'transparent-png' => createTempTransparentPng(width: 1000, height: 1000),
    };

    try {
        $mime = $fixtureType === 'transparent-png' ? 'image/png' : 'image/jpeg';
        $ext = $fixtureType === 'transparent-png' ? 'png' : 'jpg';
        $upload = new UploadedFile($tempPath, "og-source.{$ext}", $mime, test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimizeOgImage($upload, 'invitations/demo-adat-kutai');

        Storage::disk('public')->assertExists($storedPath);
        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($storedPath)->toStartWith('invitations/demo-adat-kutai/og-')->toEndWith('.jpg');
        expect($info)->not->toBeFalse();
        expect($info['mime'])->toBe('image/jpeg');
        expect($info[0])->toBe(1200);
        expect($info[1])->toBe(630);
        expect(strlen($contents))->toBeLessThan(200 * 1024);
    } finally {
        @unlink($tempPath);
    }
})->with(['large-portrait-jpg', 'small-landscape-jpg', 'transparent-png']);

it('generates a 1200x630 webp og image under 200 kb when webp format is requested', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 1800, height: 1200, quality: 95, highEntropy: true);

    try {
        $upload = new UploadedFile($tempPath, 'og-source.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        $storedPath = $service->optimizeOgImage($upload, 'invitations/demo-adat-kutai', 'share-cover', format: 'webp');

        Storage::disk('public')->assertExists($storedPath);
        $contents = Storage::disk('public')->get($storedPath);
        $info = getimagesizefromstring($contents);

        expect($storedPath)->toBe('invitations/demo-adat-kutai/share-cover.webp');
        expect($info)->not->toBeFalse();
        expect($info['mime'])->toBe('image/webp');
        expect($info[0])->toBe(1200);
        expect($info[1])->toBe(630);
        expect(strlen($contents))->toBeLessThan(200 * 1024);
    } finally {
        @unlink($tempPath);
    }
});

it('rejects unsupported file contents even when disguised with a jpg extension', function (string $content, string $extension) {
    Storage::fake('public');
    $tempPath = createTempFileWithContent($content, $extension);

    try {
        $upload = new UploadedFile($tempPath, 'disguised.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        expect(fn () => $service->optimize($upload, 'invitations/demo-adat-kutai'))
            ->toThrow(InvalidArgumentException::class);

        expect(Storage::disk('public')->allFiles())->toBe([]);
    } finally {
        @unlink($tempPath);
    }
})->with([
    'svg payload' => ['<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>', 'jpg'],
    'plain text' => ['not an image at all', 'jpg'],
    'gif header' => ["GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;", 'jpg'],
]);

it('rejects directory traversal, invalid og formats, missing sources, and non-positive constraints', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 400, height: 300);

    try {
        $upload = new UploadedFile($tempPath, 'valid.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        expect(fn () => $service->optimize($upload, '../outside'))
            ->toThrow(InvalidArgumentException::class);

        expect(fn () => $service->optimizeOgImage($upload, 'invitations/demo', format: 'png'))
            ->toThrow(InvalidArgumentException::class);

        expect(fn () => $service->optimize('invitations/missing.jpg', 'invitations/demo'))
            ->toThrow(InvalidArgumentException::class);

        expect(fn () => $service->encodeToWebp($upload, maxWidth: 0))
            ->toThrow(InvalidArgumentException::class);

        expect(fn () => $service->encodeOgImage($upload, maxBytes: 0))
            ->toThrow(InvalidArgumentException::class);
    } finally {
        @unlink($tempPath);
    }
});

it('throws a runtime exception when the byte limit cannot be satisfied', function () {
    Storage::fake('public');
    $tempPath = createTempJpeg(width: 1200, height: 800, quality: 95, highEntropy: true);

    try {
        $upload = new UploadedFile($tempPath, 'photo.jpg', 'image/jpeg', test: true);
        $service = app(ImageOptimizerService::class);

        expect(fn () => $service->optimize($upload, 'invitations/demo-adat-kutai', maxBytes: 50))
            ->toThrow(RuntimeException::class);

        expect(Storage::disk('public')->allFiles())->toBe([]);
    } finally {
        @unlink($tempPath);
    }
});
