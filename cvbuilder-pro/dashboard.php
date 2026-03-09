<?php

declare(strict_types=1);
require __DIR__ . '/config.php';
require_auth();

$templates = db()->query('SELECT id, name, folder_path, preview_image FROM templates ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard - CV Builder Pro</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <h1>Dashboard</h1>
  <nav>
    <a href="create_cv.php" class="btn">Criar Novo CV</a>
    <a href="logout.php" class="btn btn-secondary">Logout</a>
  </nav>
</header>
<main class="container">
  <section class="card">
    <h2>Seção 1 – Criar CV</h2>
    <a href="create_cv.php" class="btn btn-primary btn-large">Criar Novo CV</a>
  </section>

  <section class="card">
    <h2>Seção 2 – Templates</h2>
    <form id="uploadTemplateForm" enctype="multipart/form-data" class="inline-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="text" name="name" placeholder="Nome do template" required>
      <input type="file" name="template_file" accept=".php,.zip" required>
      <button type="submit" class="btn">Upload Novo Template</button>
    </form>
    <div id="uploadFeedback"></div>
    <div class="template-grid" id="templateGrid">
      <?php foreach ($templates as $template): ?>
      <article class="template-card" data-id="<?= (int) $template['id'] ?>">
        <img src="<?= e($template['preview_image'] ?: 'https://via.placeholder.com/240x120?text=Template') ?>" alt="preview">
        <h3><?= e($template['name']) ?></h3>
        <div class="actions">
          <button class="btn btn-secondary" disabled>Editar</button>
          <button class="btn btn-danger delete-template" data-id="<?= (int) $template['id'] ?>">Eliminar</button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<script>window.CSRF_TOKEN = '<?= e(csrf_token()) ?>';</script>
<script src="assets/app.js"></script>
</body>
</html>
