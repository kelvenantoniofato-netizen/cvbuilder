<?php

declare(strict_types=1);
require __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método inválido'], 405);
}
verify_csrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
$id = (int)($_POST['id'] ?? 0);
if (!$id) {
    json_response(['error' => 'ID inválido'], 422);
}
$stmt = db()->prepare('SELECT folder_path FROM templates WHERE id=:id LIMIT 1');
$stmt->execute(['id' => $id]);
$template = $stmt->fetch();
if (!$template) {
    json_response(['error' => 'Template não existe'], 404);
}

$del = db()->prepare('DELETE FROM templates WHERE id=:id');
$del->execute(['id' => $id]);

$full = __DIR__ . '/../' . $template['folder_path'];
$dir = dirname($full);
if (str_contains($dir, '/uploads/templates/') && is_dir($dir)) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
    }
    @rmdir($dir);
}
json_response(['success' => true]);
