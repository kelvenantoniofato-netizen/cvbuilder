# CV Builder Pro (PHP + MySQL)

Sistema web para criar CVs modernos com IA em menos de 3 minutos, com dashboard de templates, preview em tempo real e exportação PDF/DOCX.

## Requisitos
- cPanel com PHP 8+
- MySQL 5.7+ / MariaDB
- Extensões PHP: `pdo_mysql`, `curl`, `zip`, `mbstring`
- Composer (para Dompdf e PHPWord)

## Instalação no cPanel
1. Faça upload da pasta `cvbuilder-pro` para `public_html/`.
2. Crie base MySQL no cPanel e importe `database.sql`.
3. Edite `config.php`:
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `OPENAI_API_KEY`
4. No terminal do cPanel (ou local):
   ```bash
   composer require dompdf/dompdf phpoffice/phpword
   ```
5. Permissões:
   - `uploads/templates`, `uploads/photos`, `storage/cvs` com escrita (755/775 conforme servidor).

## Criar admin
Gere hash:
```php
<?php echo password_hash('SUA_SENHA_FORTE', PASSWORD_DEFAULT);
```
Depois insira:
```sql
INSERT INTO users (name, email, password_hash) VALUES ('Admin', 'admin@site.com', 'HASH_AQUI');
```

## Segurança implementada
- Sessões seguras e `password_hash/password_verify`
- CSRF token em formulários e APIs
- Sanitização e escape de output (XSS)
- Validação de upload e limite de tamanho
- Rotas protegidas por login

## Fluxo
- Login em `index.php`
- Dashboard em `dashboard.php` (criar CV + gestão templates)
- Criação do CV em `create_cv.php` (single-page sem refresh)
- Parsing IA via `api/parse_cv.php`
- Preview/template switch instantâneo via `preview.php?action=render`
- Exportações via `preview.php?action=pdf|docx`

