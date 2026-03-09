<?php

declare(strict_types=1);
require __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método inválido'], 405);
}
verify_csrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

$cvJson = $_POST['cv_data'] ?? '';
$templateId = (int)($_POST['template_id'] ?? 0);
$cv = json_decode($cvJson, true);
if (!$templateId || !is_array($cv)) {
    json_response(['error' => 'Dados inválidos'], 422);
}

$email = filter_var($cv['email'] ?? '', FILTER_SANITIZE_EMAIL);
$phone = preg_replace('/[^\d+\-()\s]/', '', (string)($cv['phone'] ?? ''));

$stmt = db()->prepare('INSERT INTO cvs (user_id, template_id, cv_json, created_at) VALUES (:user_id,:template_id,:cv_json,NOW())');
$stmt->execute([
    'user_id' => $_SESSION['user_id'],
    'template_id' => $templateId,
    'cv_json' => json_encode($cv, JSON_UNESCAPED_UNICODE),
]);
$cvId = (int)db()->lastInsertId();

$cstmt = db()->prepare('INSERT INTO contacts (cv_id, email, phone, created_at) VALUES (:cv_id,:email,:phone,NOW())');
$cstmt->execute(['cv_id' => $cvId, 'email' => $email, 'phone' => $phone]);

json_response(['success' => true, 'cv_id' => $cvId]);
