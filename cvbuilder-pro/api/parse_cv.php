<?php

declare(strict_types=1);
require __DIR__ . '/../config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Método inválido.'], 405);
}

verify_csrf($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
$rawText = trim($_POST['raw_text'] ?? '');

if (strlen($rawText) < 20) {
    json_response(['error' => 'Texto insuficiente para parsing.'], 422);
}

$prompt = "Retornar apenas JSON válido com esta estrutura:\n{\nname,\nheadline,\nemail,\nphone,\naddress,\nsummary,\nexperience:[{company,role,period,description}],\neducation:[{institution,degree,period}],\nskills:[],\nlanguages:[],\nreferences:[]\n}\nTexto:\n" . $rawText;

$payload = [
    'model' => OPENAI_MODEL,
    'messages' => [
        ['role' => 'system', 'content' => 'Você é um parser de CV. Responda apenas JSON válido sem markdown.'],
        ['role' => 'user', 'content' => $prompt],
    ],
    'temperature' => 0.1,
];

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$err = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err || !$response || $status >= 400) {
    json_response(['error' => 'Falha na API OpenAI.', 'details' => $err ?: $response], 502);
}

$data = json_decode($response, true);
$content = $data['choices'][0]['message']['content'] ?? '';

if (!$content) {
    json_response(['error' => 'Resposta vazia da OpenAI.'], 502);
}

$content = trim($content);
$content = preg_replace('/^```json|```$/m', '', $content) ?? $content;
$parsed = json_decode($content, true);

if (!is_array($parsed)) {
    if (preg_match('/\{.*\}/s', $content, $m)) {
        $parsed = json_decode($m[0], true);
    }
}
if (!is_array($parsed)) {
    json_response(['error' => 'JSON inválido retornado pela IA.', 'raw' => $content], 422);
}

$defaults = [
    'name' => '', 'headline' => '', 'email' => '', 'phone' => '', 'address' => '', 'summary' => '',
    'experience' => [], 'education' => [], 'skills' => [], 'languages' => [], 'references' => [],
];
$normalized = array_merge($defaults, $parsed);
json_response(['cv' => $normalized]);
