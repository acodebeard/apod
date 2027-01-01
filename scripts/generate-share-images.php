#!/usr/bin/env php
<?php
/**
 * generate-share-images.php
 *
 * Scan images/full and write 1200x630 WebP crops to images/share.
 */

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$sourceDir = $projectRoot . '/images/full';
$destDir   = $projectRoot . '/images/share';
$ogW       = 1200;
$ogH       =  630;

function write_share_with_convert(string $srcPath, string $destPath, int $width, int $height): void
{
    $command = [
        'convert',
        $srcPath,
        '-auto-orient',
        '-resize',
        "{$width}x{$height}^",
        '-gravity',
        'center',
        '-extent',
        "{$width}x{$height}",
        '-strip',
        '-quality',
        '80',
        $destPath,
    ];

    $escaped = array_map('escapeshellarg', $command);
    exec(implode(' ', $escaped) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        throw new RuntimeException("ImageMagick failed: " . implode("\n", $output));
    }
}

// make sure destination exists
if (! is_dir($destDir)) {
    if (! mkdir($destDir, 0755, true)) {
        fwrite(STDERR, "Error: could not create {$destDir}\n");
        exit(1);
    }
}

// grab all image formats used by local APOD originals
$patterns = ['jpg','jpeg','png','webp','gif','tif','tiff'];
$files = [];
foreach ($patterns as $ext) {
    $files = array_merge($files, glob("{$sourceDir}/*.{$ext}"));
}

if (empty($files)) {
    fwrite(STDOUT, "No images found in {$sourceDir}\n");
    exit(0);
}

foreach ($files as $srcPath) {
    $base     = pathinfo($srcPath, PATHINFO_FILENAME);
    $destPath = "{$destDir}/{$base}.webp";

    try {
        if (is_file($destPath) && filemtime($destPath) >= filemtime($srcPath)) {
            continue;
        }

        if (extension_loaded('imagick')) {
            // Imagick: easy center-crop and resize.
            $im = new Imagick($srcPath);
            $im->cropThumbnailImage($ogW, $ogH);
            $im->setImageFormat('webp');
            $im->writeImage($destPath);
            $im->clear();
            $im->destroy();
        } else {
            // GD fallback
            [$w, $h, $type] = getimagesize($srcPath);
            switch ($type) {
                case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($srcPath); break;
                case IMAGETYPE_PNG:  $src = imagecreatefrompng($srcPath);  break;
                case IMAGETYPE_WEBP: $src = imagecreatefromwebp($srcPath); break;
                case IMAGETYPE_GIF:  $src = imagecreatefromgif($srcPath);  break;
                case IMAGETYPE_TIFF_II:
                case IMAGETYPE_TIFF_MM:
                    write_share_with_convert($srcPath, $destPath, $ogW, $ogH);
                    fwrite(STDOUT, "Created share/{$base}.webp\n");
                    continue 2;
                default:
                    throw new RuntimeException("Unsupported image type: {$srcPath}");
            }

            // compute resized dimensions to cover OG box
            $srcRatio = $w / $h;
            $ogRatio  = $ogW / $ogH;
            if ($srcRatio > $ogRatio) {
                // Too wide: resize to full height.
                $newH = $ogH;
                $newW = (int) round($ogH * $srcRatio);
            } else {
                // Too tall: resize to full width.
                $newW = $ogW;
                $newH = (int) round($ogW / $srcRatio);
            }

            // resize
            $tmp = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($tmp, $src, 0,0, 0,0, $newW, $newH, $w, $h);

            // Center-crop to exact 1200x630.
            $dst = imagecreatetruecolor($ogW, $ogH);
            $x = (int)(($newW - $ogW) / 2);
            $y = (int)(($newH - $ogH) / 2);
            imagecopy($dst, $tmp, 0,0, $x,$y, $ogW, $ogH);

            // write WebP
            if (! imagewebp($dst, $destPath, 80)) {
                throw new RuntimeException("Failed to save WebP: {$destPath}");
            }

            // clean up GD resources
            imagedestroy($src);
            imagedestroy($tmp);
            imagedestroy($dst);
        }

        fwrite(STDOUT, "Created share/{$base}.webp\n");
    } catch (\Throwable $e) {
        fwrite(STDERR, "Error processing {$srcPath}: {$e->getMessage()}\n");
    }
}

fwrite(STDOUT, "Done.\n");
