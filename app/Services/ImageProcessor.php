<?php
/**
 * ImageProcessor - GD-based image manipulation for passport-size profile photos.
 *
 * Responsibility:
 *   - Load source image from a temporary uploaded file path
 *   - Auto-detect orientation via EXIF (requires exif extension, graceful fallback)
 *   - Compute a center-weighted focal crop matrix
 *   - Hard-crop and resize to exact passport dimensions (400×500, 4:5 ratio)
 *   - Output a clean PNG file to a specified destination path
 *
 * Security notes:
 *   - All dimensions are hardcoded constants; no user input controls sizing.
 *   - GD imagecreatefromstring() only accepts binary data already validated
 *     by FileUploadHandler (MIME + extension checks happen upstream).
 *   - This class deliberately does NOT validate the upload — that is the
 *     responsibility of FileUploadHandler. This class only transforms.
 */

declare(strict_types=1);

namespace App\Services;

class ImageProcessor
{
    /** Target passport width in pixels (4:5 vertical ratio). */
    public const TARGET_WIDTH = 400;

    /** Target passport height in pixels (4:5 vertical ratio). */
    public const TARGET_HEIGHT = 500;

    /** Output format constant — PNG for lossless passport photos. */
    private const OUTPUT_FORMAT = 'png';

    /** JPEG quality when outputting as JPEG (only used if explicitly requested). */
    private const JPEG_QUALITY = 95;

    /** PNG compression level 0-9 (6 is a good balance). */
    private const PNG_COMPRESSION = 6;

    /**
     * Process an uploaded image: center-crop to passport dimensions and save.
     *
     * @param string $sourcePath  Absolute path to the validated temporary upload.
     * @param string $destPath    Absolute path including filename for the output.
     * @return array{width: int, height: int, path: string} Metadata of the processed image.
     * @throws \RuntimeException If GD operations fail at any stage.
     */
    public function processPassportPhoto(string $sourcePath, string $destPath): array
    {
        // ── Step 1: Read binary data from the validated temp file ────────────
        $binaryData = file_get_contents($sourcePath);
        if ($binaryData === false) {
            error_log("[ImageProcessor] Failed to read source file: {$sourcePath}");
            throw new \RuntimeException('Failed to read uploaded file for processing.');
        }

        // ── Step 2: Create GD resource from binary string ────────────────────
        // imagecreatefromstring() auto-detects format from the binary header
        // (JPEG/PNG/GIF/WBMP). Returns false on failure.
        $sourceImage = @imagecreatefromstring($binaryData);
        if ($sourceImage === false) {
            error_log("[ImageProcessor] GD could not parse image: {$sourcePath}");
            throw new \RuntimeException('Uploaded file could not be read as a valid image.');
        }

        $sourceWidth  = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);

        if ($sourceWidth === false || $sourceHeight === false) {
            imagedestroy($sourceImage);
            error_log("[ImageProcessor] Failed to read image dimensions: {$sourcePath}");
            throw new \RuntimeException('Could not determine image dimensions.');
        }

        error_log("[ImageProcessor] Source dimensions: {$sourceWidth}×{$sourceHeight}");

        // ── Step 3: Try EXIF auto-rotation (graceful fallback) ──────────────
        $rotation = $this->getExifOrientation($sourcePath);
        if ($rotation !== 0) {
            $sourceImage = imagerotate($sourceImage, $rotation, 0);
            $sourceWidth  = imagesx($sourceImage);
            $sourceHeight = imagesy($sourceImage);
            error_log("[ImageProcessor] EXIF rotation applied: {$rotation}°. New dims: {$sourceWidth}×{$sourceHeight}");
        }

        // ── Step 4: Compute center-weighted crop coordinates ─────────────────
        // Target aspect ratio: 4:5 (width:height = 0.8)
        $targetRatio = self::TARGET_WIDTH / self::TARGET_HEIGHT; // 0.8
        $sourceRatio = $sourceWidth / $sourceHeight;

        if ($sourceRatio > $targetRatio) {
            // Source is wider than target — crop horizontal edges (center crop)
            $cropHeight = $sourceHeight;
            $cropWidth   = (int)round($sourceHeight * $targetRatio);
            $cropX       = (int)(($sourceWidth - $cropWidth) / 2);
            $cropY       = 0;
        } else {
            // Source is taller than target — crop vertical edges (center crop)
            $cropWidth  = $sourceWidth;
            $cropHeight = (int)round($sourceWidth / $targetRatio);
            $cropX      = 0;
            $cropY      = (int)(($sourceHeight - $cropHeight) / 2);
        }

        // Ensure crop coordinates never go negative or exceed source bounds
        $cropX = max(0, $cropX);
        $cropY = max(0, $cropY);
        $cropWidth  = min($cropWidth, $sourceWidth - $cropX);
        $cropHeight = min($cropHeight, $sourceHeight - $cropY);

        error_log("[ImageProcessor] Crop matrix: x={$cropX} y={$cropY} w={$cropWidth} h={$cropHeight}");

        // ── Step 5: Create the output canvas at exact passport dimensions ────
        $destImage = imagecreatetruecolor(self::TARGET_WIDTH, self::TARGET_HEIGHT);
        if ($destImage === false) {
            imagedestroy($sourceImage);
            error_log("[ImageProcessor] Failed to create destination canvas.");
            throw new \RuntimeException('Failed to create image canvas for processing.');
        }

        // Preserve transparency for PNG uploads
        imagealphablending($destImage, false);
        imagesavealpha($destImage, true);
        $transparent = imagecolorallocatealpha($destImage, 0, 0, 0, 127);
        imagefilledrectangle($destImage, 0, 0, self::TARGET_WIDTH - 1, self::TARGET_HEIGHT - 1, $transparent);

        // ── Step 6: Resample (high-quality downscale) ────────────────────────
        // imagecopyresampled uses bilinear interpolation for smooth resizing.
        $result = imagecopyresampled(
            $destImage, $sourceImage,
            0, 0,                           // destination x, y
            $cropX, $cropY,                 // source x, y (crop offset)
            self::TARGET_WIDTH, self::TARGET_HEIGHT,  // destination w, h
            $cropWidth, $cropHeight          // source w, h (crop size)
        );

        if ($result === false) {
            imagedestroy($sourceImage);
            imagedestroy($destImage);
            error_log("[ImageProcessor] imagecopyresampled failed.");
            throw new \RuntimeException('Image resampling failed during processing.');
        }

        // ── Step 7: Write output to disk ────────────────────────────────────
        $outputDir = dirname($destPath);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $saved = false;
        $ext = strtolower(pathinfo($destPath, PATHINFO_EXTENSION));

        if ($ext === 'jpg' || $ext === 'jpeg') {
            $saved = imagejpeg($destImage, $destPath, self::JPEG_QUALITY);
        } else {
            // Default to PNG for lossless quality
            $saved = imagepng($destImage, $destPath, self::PNG_COMPRESSION);
        }

        // ── Step 8: Cleanup GD resources ────────────────────────────────────
        imagedestroy($sourceImage);
        imagedestroy($destImage);

        if (!$saved || !file_exists($destPath)) {
            error_log("[ImageProcessor] Failed to write output file: {$destPath}");
            throw new \RuntimeException('Failed to save processed image to disk.');
        }

        $fileSize = filesize($destPath);
        error_log("[ImageProcessor] Output saved: {$destPath} ({$fileSize} bytes, {$ext})");

        return [
            'width'  => self::TARGET_WIDTH,
            'height' => self::TARGET_HEIGHT,
            'path'   => $destPath,
            'size'   => $fileSize,
        ];
    }

    /**
     * Read EXIF orientation tag (1-8) from a JPEG file.
     *
     * Returns 0 if the extension is unavailable, the file is not JPEG,
     * or the orientation is already correct (1 = normal).
     *
     * @param string $filePath Absolute path to the image file.
     * @return int Rotation degrees to apply (0, 90, 180, 270).
     */
    private function getExifOrientation(string $filePath): int
    {
        if (!function_exists('exif_read_data')) {
            return 0; // exif extension not loaded — skip rotation
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext !== 'jpg' && $ext !== 'jpeg') {
            return 0; // EXIF orientation only applies to JPEG
        }

        $exif = @exif_read_data($filePath, 'IFD0', true);
        if ($exif === false || !isset($exif['Orientation'])) {
            return 0;
        }

        $orientation = (int)$exif['Orientation'];

        // Map EXIF orientation values to rotation degrees
        return match ($orientation) {
            3 => 180,   // Upside-down
            6 => 270,   // Rotated 90° CW (landscape phone held sideways)
            8 => 90,    // Rotated 270° CW (or 90° CCW)
            default => 0, // 1, 2, 4, 5, 7 — no rotation or mirror (we ignore mirrors)
        };
    }

    /**
     * Verify that the GD library is available at runtime.
     * Call this during application boot to fail fast.
     *
     * @return bool True if GD is loaded.
     */
    public static function isAvailable(): bool
    {
        return extension_loaded('gd');
    }
}
