<?php
// Logo images are kept in the authenticated PHP session, never in a public upload directory.
const LB_LOGO_UPLOAD_MAX = 2 * 1024 * 1024;
const LB_LOGO_JPEG_MAX = 512 * 1024;

function lb_logo_jpeg(string $bytes): array {
    $info = @getimagesizefromstring($bytes);
    if (!$info || $info[2] !== IMAGETYPE_JPEG || ($info['bits'] ?? 0) !== 8 || !in_array($info['channels'] ?? 0, [1,3], true)
        || $info[0] < 1 || $info[1] < 1 || $info[0] > 1600 || $info[1] > 1600 || strlen($bytes) > LB_LOGO_JPEG_MAX
        || substr($bytes,-2) !== "\xff\xd9") {
        throw new RuntimeException('Logo JPEG tidak valid atau terlalu besar. Gunakan JPG/PNG maksimal 2 MB; aktifkan JavaScript untuk penyesuaian otomatis.');
    }
    return ['bytes'=>$bytes,'width'=>$info[0],'height'=>$info[1],'channels'=>$info['channels']];
}
function lb_logo_upload(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload gagal. Periksa ukuran file dan batas upload PHP.');
    }
    $bytes = file_get_contents($file['tmp_name'], false, null, 0, LB_LOGO_UPLOAD_MAX+1);
    if ($bytes === false || strlen($bytes) > LB_LOGO_UPLOAD_MAX) throw new RuntimeException('Ukuran logo maksimal 2 MB.');
    $info = @getimagesizefromstring($bytes);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG,IMAGETYPE_PNG], true) || $info[0]<1 || $info[1]<1 || $info[0]>4096 || $info[1]>4096) {
        throw new RuntimeException('Gunakan gambar JPG atau PNG yang valid, maksimal 4096 × 4096 piksel.');
    }
    // Optional server-side fallback when browser conversion is unavailable.
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $src = @imagecreatefromstring($bytes);
        if (!$src) throw new RuntimeException('Gambar tidak dapat dibaca.');
        $scale=min(1,600/max($info[0],$info[1]));
        $w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
        $dst=imagecreatetruecolor($w,$h);
        imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
        imagecopyresampled($dst,$src,0,0,0,0,$w,$h,$info[0],$info[1]);
        ob_start();$ok=imagejpeg($dst,null,88);$bytes=ob_get_clean();
        if (!$ok || !is_string($bytes)) throw new RuntimeException('Konversi logo gagal.');
    } elseif ($info[2] !== IMAGETYPE_JPEG) {
        throw new RuntimeException('PNG memerlukan JavaScript aktif atau ekstensi PHP GD. Alternatif: unggah JPG.');
    }
    return lb_logo_jpeg($bytes);
}
function lb_logo_token($value): string {
    return is_string($value) && preg_match('/^[a-f0-9]{32}$/D',$value) ? $value : '';
}
function lb_logo_get(string $token): ?array {
    if ($token === '') return [];
    return $_SESSION['lb_pdf_logos'][$token] ?? null;
}
function lb_logo_save(array $logos): string {
    if (!$logos) return '';
    $token=bin2hex(random_bytes(16));
    $_SESSION['lb_pdf_logos'][$token]=$logos;
    // Limit retained snapshots per session. Each logo is at most 512 KiB.
    while(count($_SESSION['lb_pdf_logos'])>6) array_shift($_SESSION['lb_pdf_logos']);
    return $token;
}
