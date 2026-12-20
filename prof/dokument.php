<?php
/**
 * Shfaq një dokument aplikimi (qertifikatë lindjeje / dëftesë) vetëm për profesorët e kyçur.
 * Qasja direkte në dosjen uploads/ është e bllokuar me .htaccess, sepse këto janë të dhëna personale.
 */
require_once __DIR__ . '/../config/config.php';
require_role('prof');

$name = safe_filename(isset($_GET['f']) ? (string) $_GET['f'] : null);
$dir  = realpath(APP_ROOT . '/public/public-backend/uploads');
$path = ($name && $dir) ? realpath($dir . DIRECTORY_SEPARATOR . $name) : false;

if (!$path || dirname($path) !== $dir || !is_file($path)) {
    http_response_code(404);
    exit('Dokumenti nuk u gjet.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
    http_response_code(415);
    exit('Lloj skedari i palejuar.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=600');
header('Content-Disposition: inline; filename="' . rawurlencode($name) . '"');
readfile($path);
exit;
