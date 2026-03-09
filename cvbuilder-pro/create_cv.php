<?php

declare(strict_types=1);
require __DIR__ . '/config.php';
require_auth();
$templates = db()->query('SELECT id, name FROM templates ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Criar CV - CV Builder Pro</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <h1>Criar CV com IA</h1>
  <nav><a href="dashboard.php" class="btn btn-secondary">Voltar</a></nav>
</header>
<main class="container two-col">
  <section class="card">
    <form id="cvForm" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <label>Texto base (cole aqui a experiência)</label>
      <textarea name="raw_text" rows="12" required></textarea>
      <label>Upload CV antigo (PDF/DOCX opcional)</label>
      <input type="file" name="cv_file" accept=".pdf,.docx">
      <label>Template</label>
      <select name="template_id" id="templateSelect" required>
        <?php foreach ($templates as $template): ?>
          <option value="<?= (int)$template['id'] ?>"><?= e($template['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>Foto</label>
      <select name="with_photo" id="withPhoto">
        <option value="0">Sem foto</option>
        <option value="1">Com foto</option>
      </select>
      <input type="file" name="photo" id="photoInput" accept="image/*" style="display:none;">
      <button type="submit" class="btn btn-primary btn-large">GERAR CV</button>
      <div id="cvFeedback"></div>
    </form>
    <div id="exportActions" style="display:none; margin-top:12px;">
      <button id="downloadPdf" class="btn">Download PDF</button>
      <button id="downloadDocx" class="btn">Download DOCX</button>
      <button id="saveCv" class="btn btn-secondary">Guardar CV</button>
    </div>
  </section>
  <section class="card">
    <h2>Preview em tempo real</h2>
    <iframe id="previewFrame" class="preview-frame"></iframe>
  </section>
</main>
<script>window.CSRF_TOKEN='<?= e(csrf_token()) ?>';</script>
<script src="assets/app.js"></script>
</body>
</html>
