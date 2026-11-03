<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Config;
use RuntimeException;

/**
 * Renders QR codes with PHP's GD extension.
 *
 * BaconQrCode's default image renderer requires Imagick, which is not
 * available on every server. This renderer draws the QR matrix itself so
 * PNG/JPEG downloads work with GD only.
 */
class QrGenerator
{
    protected int $size;

    protected string $errorCorrection;

    protected string $format;

    public function __construct()
    {
        $this->size = (int) Config::get('baconqr.size', 400);
        $this->errorCorrection = strtoupper((string) Config::get('baconqr.error_correction', 'H'));
        $this->format = strtolower((string) Config::get('baconqr.format', 'png'));
    }

    /**
     * Generate a QR code image as a binary string.
     *
     * @param  string  $payload  The data / URL to encode.
     * @param  int|null  $size  Override the default size in pixels.
     * @return string Binary image data (PNG or JPEG).
     */
    public function make(string $payload, ?int $size = null): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('The GD extension is required to render QR images.');
        }

        $size = $size ?? $this->size;
        $matrix = Encoder::encode($payload, $this->level(), 'UTF-8')->getMatrix();
        $modules = $matrix->getWidth();
        $quietZone = 4; // Required by the QR spec so scanners can find the code.
        $totalModules = $modules + ($quietZone * 2);

        $scale = max(1, (int) floor($size / $totalModules));
        $imageSize = $totalModules * $scale;

        $image = imagecreatetruecolor($imageSize, $imageSize);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $imageSize - 1, $imageSize - 1, $white);

        $rows = $matrix->getArray();
        for ($y = 0; $y < $modules; $y++) {
            $row = $rows[$y];
            for ($x = 0; $x < $modules; $x++) {
                if ((int) $row[$x] !== 1) {
                    continue;
                }

                $left = ($x + $quietZone) * $scale;
                $top = ($y + $quietZone) * $scale;
                imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
            }
        }

        ob_start();
        if ($this->format === 'jpeg' || $this->format === 'jpg') {
            imagejpeg($image, null, 90);
        } else {
            imagepng($image);
        }
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }

    public function mime(): string
    {
        return $this->isJpeg() ? 'image/jpeg' : 'image/png';
    }

    public function extension(): string
    {
        return $this->isJpeg() ? 'jpg' : 'png';
    }

    protected function isJpeg(): bool
    {
        return in_array($this->format, ['jpeg', 'jpg'], true);
    }

    protected function level(): ErrorCorrectionLevel
    {
        return match ($this->errorCorrection) {
            'L' => ErrorCorrectionLevel::L(),
            'M' => ErrorCorrectionLevel::M(),
            'Q' => ErrorCorrectionLevel::Q(),
            default => ErrorCorrectionLevel::H(),
        };
    }
}
