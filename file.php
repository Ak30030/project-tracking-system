<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$fileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$query = db()->prepare('SELECT f.*, p.student_id, p.paid_kobo, p.total_kobo FROM project_files f JOIN projects p ON p.id=f.project_id WHERE f.id=?');
$query->execute([(int) $fileId]);
$file = $query->fetch();
if (!$file) {
    http_response_code(404);
    exit('File not found.');
}

$allowed = is_admin($user) || (int) $file['student_id'] === (int) $user['id'];
if ($user['role'] === 'developer') {
    $assigned = db()->prepare("SELECT 1 FROM assignments WHERE project_id=? AND developer_id=? AND status IN ('pending','accepted')");
    $assigned->execute([$file['project_id'], $user['id']]);
    $allowed = (bool) $assigned->fetchColumn();
}
if ($user['role'] === 'referrer') {
    $ref = db()->prepare('SELECT 1 FROM projects WHERE id=? AND referrer_id=?');
    $ref->execute([$file['project_id'], $user['id']]);
    $allowed = false;
}
if (!$allowed || ($file['type'] === 'deliverable' && (int) $file['paid_kobo'] < (int) $file['total_kobo'])) {
    http_response_code(403);
    exit('You do not have permission to download this file.');
}

$path = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($file['stored_name']);
if (!is_file($path)) {
    http_response_code(404);
    exit('The stored file is no longer available.');
}
header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', $file['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
