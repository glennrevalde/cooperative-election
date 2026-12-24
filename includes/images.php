<?php
/*
 * Uploaded images and documents. Photos are re-encoded with GD, which strips
 * EXIF data and anything hidden in the file, and saved under random names
 * in storage/, where the web server cannot run scripts.
 */

const PHOTO_MAX_BYTES = 5242880;

function upload_error_text(int $code): string
{
    $map = [
        UPLOAD_ERR_INI_SIZE => 'The file is larger than the server allows.',
        UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
        UPLOAD_ERR_PARTIAL => 'The upload did not finish. Try again.',
        UPLOAD_ERR_NO_FILE => 'No file was chosen.',
    ];
    return $map[$code] ?? 'The upload failed.';
}

/** Checks the real file type of an uploaded image. Returns 'jpg', 'png' or null. */
function image_real_type(string $tmp): ?string
{
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $info = @getimagesize($tmp);
    if (!$info) {
        return null;
    }
    if ($mime === 'image/jpeg' && $info[2] === IMAGETYPE_JPEG) {
        return 'jpg';
    }
    if ($mime === 'image/png' && $info[2] === IMAGETYPE_PNG) {
        return 'png';
    }
    return null;
}

/** Crops the centre of $src to the ratio w:h and resizes to exactly w x h. */
function image_cover($src, int $w, int $h)
{
    $sw = imagesx($src);
    $sh = imagesy($src);
    $ratio = $w / $h;
    if ($sw / $sh > $ratio) {
        $cw = (int) round($sh * $ratio);
        $ch = $sh;
        $cx = (int) (($sw - $cw) / 2);
        $cy = 0;
    } else {
        $cw = $sw;
        $ch = (int) round($sw / $ratio);
        $cx = 0;
        $cy = (int) max(0, ($sh - $ch) / 3);
    }
    $dst = imagecreatetruecolor($w, $h);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    return $dst;
}

/**
 * Validates and stores a portrait. Returns ['ok'=>true, 'photo'=>file, 'thumb'=>file] or ['ok'=>false, 'error'=>..].
 */
function photo_store(array $file, string $folder = 'photos'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE))];
    }
    if ($file['size'] > PHOTO_MAX_BYTES) {
        return ['ok' => false, 'error' => 'The photo is larger than 5 MB.'];
    }
    return photo_store_path($file['tmp_name'], $folder);
}

function photo_store_path(string $tmp, string $folder = 'photos'): array
{
    $type = image_real_type($tmp);
    if (!$type) {
        return ['ok' => false, 'error' => 'Only real JPG or PNG images are accepted.'];
    }
    $src = $type === 'jpg' ? @imagecreatefromjpeg($tmp) : @imagecreatefrompng($tmp);
    if (!$src) {
        return ['ok' => false, 'error' => 'The image could not be read.'];
    }
    if ($type === 'jpg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp);
        $o = (int) ($exif['Orientation'] ?? 1);
        if ($o === 3) {
            $src = imagerotate($src, 180, 0);
        } elseif ($o === 6) {
            $src = imagerotate($src, -90, 0);
        } elseif ($o === 8) {
            $src = imagerotate($src, 90, 0);
        }
    }
    $dir = storage_path('uploads/' . $folder);
    ensure_dir($dir);
    $name = bin2hex(random_bytes(12));
    $big = image_cover($src, 600, 750);
    $small = image_cover($src, 240, 300);
    imagejpeg($big, $dir . '/' . $name . '.jpg', 86);
    imagejpeg($small, $dir . '/' . $name . '_t.jpg', 82);
    imagedestroy($big);
    imagedestroy($small);
    imagedestroy($src);
    return ['ok' => true, 'photo' => $name . '.jpg', 'thumb' => $name . '_t.jpg'];
}

/** Stores a logo (PNG or JPG, max 600 px wide). */
function logo_store(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int) ($file['error'] ?? 4))];
    }
    $type = image_real_type($file['tmp_name']);
    if (!$type || $file['size'] > PHOTO_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Use a JPG or PNG image under 5 MB.'];
    }
    $src = $type === 'jpg' ? imagecreatefromjpeg($file['tmp_name']) : imagecreatefrompng($file['tmp_name']);
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, 600 / $w);
    $nw = (int) round($w * $scale);
    $nh = (int) round($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $dir = storage_path('uploads/logos');
    ensure_dir($dir);
    $name = bin2hex(random_bytes(10)) . '.png';
    imagepng($dst, $dir . '/' . $name);
    return ['ok' => true, 'file' => $name];
}

/** Stores a screening document (PDF, JPG or PNG up to 10 MB). */
function document_store(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int) ($file['error'] ?? 4))];
    }
    if ($file['size'] > 10485760) {
        return ['ok' => false, 'error' => 'The document is larger than 10 MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if (!$ext) {
        return ['ok' => false, 'error' => 'Only PDF, JPG or PNG documents are accepted.'];
    }
    $dir = storage_path('uploads/docs');
    ensure_dir($dir);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['ok' => false, 'error' => 'The document could not be saved.'];
    }
    return ['ok' => true, 'file' => $name, 'mime' => $mime, 'original' => mb_substr(basename((string) $file['name']), 0, 190)];
}

/** Draws a simple initials portrait (used for demo data and as a fallback). */
function initials_avatar(string $initials, string $hex, string $path): void
{
    $img = imagecreatetruecolor(600, 750);
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
    $light = imagecolorallocatealpha($img, 255, 255, 255, 100);
    imagefilledellipse($img, 300, 300, 270, 270, $light);
    imagefilledellipse($img, 300, 770, 540, 440, $light);
    $white = imagecolorallocate($img, 255, 255, 255);
    $fonts = ['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf', 'C:/Windows/Fonts/arialbd.ttf', 'C:/Windows/Fonts/segoeuib.ttf'];
    $font = null;
    foreach ($fonts as $f) {
        if (is_file($f) && function_exists('imagettftext')) {
            $font = $f;
            break;
        }
    }
    if ($font) {
        $box = imagettfbbox(96, 0, $font, $initials);
        $tw = $box[2] - $box[0];
        $th = $box[1] - $box[7];
        imagettftext($img, 96, 0, (int) (300 - $tw / 2 - $box[0]), (int) (300 + $th / 2), $white, $font, $initials);
    } else {
        $scale = 6;
        $fw = imagefontwidth(5) * strlen($initials);
        $fh = imagefontheight(5);
        $tmp = imagecreatetruecolor($fw, $fh);
        $key = imagecolorallocate($tmp, 1, 2, 3);
        imagefill($tmp, 0, 0, $key);
        imagecolortransparent($tmp, $key);
        imagestring($tmp, 5, 0, 0, $initials, imagecolorallocate($tmp, 255, 255, 255));
        imagecopyresized($img, $tmp, (int) (300 - $fw * $scale / 2), (int) (300 - $fh * $scale / 2), 0, 0, $fw * $scale, $fh * $scale, $fw, $fh);
        imagedestroy($tmp);
    }
    imagejpeg($img, $path, 88);
    imagedestroy($img);
}

function image_url(?string $file, string $kind = 'photo'): string
{
    if (!$file) {
        return asset('img/no-photo.svg');
    }
    return purl('image.php', ['k' => $kind, 'f' => $file]);
}
