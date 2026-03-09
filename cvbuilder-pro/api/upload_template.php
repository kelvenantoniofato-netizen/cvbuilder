<?php

declare(strict_types=1);
require __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método inválido'], 405);
}
verify_csrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

if (empty($_FILES['template_file']) || $_FILES['template_file']['error'] !== UPLOAD_ERR_OK) {
    json_response(['error' => 'Ficheiro inválido.'], 422);
}
if ($_FILES['template_file']['size'] > MAX_UPLOAD_SIZE) {
    json_response(['error' => 'Upload excede o limite.'], 422);
}

$name = trim($_POST['name'] ?? 'Template Custom');
$safe = sanitize_filename($name) . '_' . time();
$baseDir = __DIR__ . '/../uploads/templates/' . $safe;
if (!mkdir($baseDir, 0755, true) && !is_dir($baseDir)) {
    json_response(['error' => 'Falha ao criar pasta'], 500);
}

$tmp = $_FILES['template_file']['tmp_name'];
$ext = strtolower(pathinfo($_FILES['template_file']['name'], PATHINFO_EXTENSION));
$templatePath = '';
$previewPath = '';

if ($ext === 'php') {
    $templatePath = $baseDir . '/template.php';
    move_uploaded_file($tmp, $templatePath);
} elseif ($ext === 'zip') {
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        json_response(['error' => 'ZIP inválido'], 422);
    }
    $zip->extractTo($baseDir);
    $zip->close();
    $templatePath = $baseDir . '/template.php';
} else {
    json_response(['error' => 'Apenas .php ou .zip'], 422);
}

if (!is_file($templatePath)) {
    json_response(['error' => 'template.php não encontrado no upload'], 422);
}

if (is_file($baseDir . '/preview.png')) {
    $previewPath = 'uploads/templates/' . $safe . '/preview.png';
}

$folderPath = 'uploads/templates/' . $safe . '/template.php';
$stmt = db()->prepare('INSERT INTO templates (name, folder_path, preview_image, created_at) VALUES (:name,:folder_path,:preview_image,NOW())');
$stmt->execute([
    'name' => $name,
    'folder_path' => $folderPath,
    'preview_image' => $previewPath,
]);
json_response(['success' => true]);
