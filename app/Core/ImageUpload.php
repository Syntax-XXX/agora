<?php
namespace Moothold\Core;

/**
 * Safe image intake (M15). Never trusts the client name/MIME; checks dimensions BEFORE decoding (bomb guard),
 * decodes with GD and RE-ENCODES into a fresh file, which drops EXIF/metadata and any appended payload.
 */
final class ImageUpload
{
    public const MAX_PIXELS = 40000000;

    /** @return array{ok:true,filename:string,width:int,height:int}|array{ok:false,error:string} */
    public static function process(array $file, string $destDir, string $prefix, int $maxDim, bool $square = false, int $maxBytes = 5242880): array
    {
        $fail = fn(string $m): array => ['ok' => false, 'error' => $m];
        if (!preg_match('/^[a-z]{1,12}$/', $prefix) || $maxDim < 1) { return $fail('Invalid upload settings'); }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { return $fail('Upload failed'); }
        $tmp = (string)($file['tmp_name'] ?? '');
        $testMode = defined('MOOTHOLD_TEST_UPLOADS') && MOOTHOLD_TEST_UPLOADS;
        if ($tmp === '' || !(is_uploaded_file($tmp) || ($testMode && is_readable($tmp)))) { return $fail('Invalid upload'); }
        $size = (int)@filesize($tmp);
        if ($size < 1 || $size > $maxBytes) { return $fail('File is empty or too large'); }

        $info = @getimagesize($tmp);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) { return $fail('Not a supported image (png, jpg, gif, webp)'); }
        [$w, $h] = [(int)$info[0], (int)$info[1]];
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS) { return $fail('Image dimensions are not allowed'); }

        $type = $info[2];
        $img = match ($type) {
            IMAGETYPE_PNG => @imagecreatefrompng($tmp),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_GIF => @imagecreatefromgif($tmp),
            IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        };
        if (!$img) { return $fail('Not a valid image'); }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $angle = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 0)] ?? 0;
            if ($angle !== 0 && ($rot = imagerotate($img, $angle, 0))) { imagedestroy($img); $img = $rot; }
        }
        $w = imagesx($img); $h = imagesy($img);

        if ($square) {
            $side = min($w, $h); $dst = min($side, $maxDim);
            $out = imagecreatetruecolor($dst, $dst);
            $sx = intdiv($w - $side, 2); $sy = intdiv($h - $side, 2);
            $sw = $side; $sh = $side; $dw = $dst; $dh = $dst;
        } else {
            $scale = min(1.0, $maxDim / max($w, $h));
            $dw = max(1, (int)round($w * $scale)); $dh = max(1, (int)round($h * $scale));
            $out = imagecreatetruecolor($dw, $dh);
            $sx = $sy = 0; $sw = $w; $sh = $h;
        }
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $img, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);
        imagedestroy($img);

        if (!is_dir($destDir) && !mkdir($destDir, 0775, true) && !is_dir($destDir)) { imagedestroy($out); return $fail('Cannot store the file'); }
        $ext = match ($type) { IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp', default => 'png' };
        $name = $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        $path = rtrim($destDir, '/') . '/' . $name;
        if ($ext === 'jpg') {
            // JPEG has no alpha: flatten onto white
            $flat = imagecreatetruecolor($dw, $dh);
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagealphablending($flat, true);
            imagecopy($flat, $out, 0, 0, 0, 0, $dw, $dh);
            $ok = imagejpeg($flat, $path, 85);
            imagedestroy($flat);
        } elseif ($ext === 'webp') {
            $ok = imagewebp($out, $path, 85);
        } else {
            $ok = imagepng($out, $path, 6);
        }
        imagedestroy($out);
        if (!$ok) { @unlink($path); return $fail('Cannot store the file'); }
        @chmod($path, 0644);
        return ['ok' => true, 'filename' => $name, 'width' => $dw, 'height' => $dh];
    }
}
