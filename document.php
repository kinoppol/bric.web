<?php
declare(strict_types=1);

/* เปิดเอกสารที่อัปโหลดไว้ — นับจำนวนครั้ง แล้วส่งไฟล์ (หรือพาไปลิงก์ภายนอก) */

require __DIR__ . '/app/bootstrap.php';

$d = Database::one('SELECT d.* FROM documents d JOIN doc_categories c ON c.id = d.category_id
                    WHERE d.id = ? AND d.is_active = 1 AND c.is_active = 1', [input_int('id')]);
if (!$d) {
    abort(404, 'ไม่พบเอกสารนี้');
}
if (empty($_SESSION['_dl'][$d['id']])) {
    Database::run('UPDATE documents SET downloads = downloads + 1 WHERE id = ?', [$d['id']]);
    $_SESSION['_dl'][$d['id']] = 1;
}
if (!$d['file']) {
    redirect(link_href((string) $d['url']));
}

// ไฟล์ต้องอยู่ใน uploads/ เท่านั้น
$base = realpath(BASE_PATH . '/uploads');
$path = realpath(BASE_PATH . '/' . $d['file']);
if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
    abort(404, 'ไม่พบไฟล์เอกสาร');
}
$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = [
    'pdf' => 'application/pdf', 'doc' => 'application/msword', 'xls' => 'application/vnd.ms-excel', 'ppt' => 'application/vnd.ms-powerpoint',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'zip' => 'application/zip', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
][$ext] ?? 'application/octet-stream';
$name = preg_replace('~[\\\\/:*?"<>|]+~u', ' ', $d['title']) . '.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: " . ($ext === 'pdf' ? 'inline' : 'attachment') . "; filename=\"document.$ext\"; filename*=UTF-8''" . rawurlencode($name));
header('Cache-Control: public, max-age=3600');
readfile($path);
