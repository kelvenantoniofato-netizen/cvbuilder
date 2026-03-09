<?php

declare(strict_types=1);
require __DIR__ . '/config.php';
require_auth();

function load_template_by_id(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM templates WHERE id=:id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $tpl = $stmt->fetch();
    return $tpl ?: null;
}

$action = $_GET['action'] ?? 'render';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);
}

if ($action === 'render') {
    $templateId = (int)($_POST['template_id'] ?? 0);
    $cvData = json_decode($_POST['cv_data'] ?? '{}', true);
    if (!$templateId || !is_array($cvData)) {
        exit('Dados inválidos.');
    }

    $template = load_template_by_id($templateId);
    if (!$template) {
        exit('Template não encontrado.');
    }
    $templateFile = __DIR__ . '/' . $template['folder_path'];
    if (!is_file($templateFile)) {
        exit('Ficheiro de template ausente.');
    }
    $cv = $cvData;
    ob_start();
    include $templateFile;
    echo ob_get_clean();
    exit;
}

if ($action === 'pdf' || $action === 'docx') {
    $templateId = (int)($_POST['template_id'] ?? 0);
    $cvData = json_decode($_POST['cv_data'] ?? '{}', true);
    $template = load_template_by_id($templateId);
    if (!$template || !is_array($cvData)) {
        exit('Dados inválidos.');
    }

    $templateFile = __DIR__ . '/' . $template['folder_path'];
    $cv = $cvData;
    ob_start();
    include $templateFile;
    $html = ob_get_clean();

    $stamp = date('Ymd_His') . '_' . bin2hex(random_bytes(4));

    if ($action === 'pdf') {
        if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
            exit('Dompdf não instalado.');
        }
        require __DIR__ . '/vendor/autoload.php';
        $dompdf = new Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();
        $out = $dompdf->output();
        $path = __DIR__ . '/storage/cvs/cv_' . $stamp . '.pdf';
        file_put_contents($path, $out);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="cv_builder_pro.pdf"');
        echo $out;
        exit;
    }

    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        exit('PHPWord não instalado.');
    }
    require __DIR__ . '/vendor/autoload.php';
    $phpWord = new PhpOffice\PhpWord\PhpWord();
    $section = $phpWord->addSection();
    $section->addText(strip_tags($html));
    $path = __DIR__ . '/storage/cvs/cv_' . $stamp . '.docx';
    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($path);
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="cv_builder_pro.docx"');
    readfile($path);
    exit;
}
