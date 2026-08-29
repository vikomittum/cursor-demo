<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\MarkdownConverter;

$markdown = '';
$html = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $markdown = (string) ($_POST['markdown'] ?? '');
    $html = (new MarkdownConverter())->toHtml($markdown);
}

$escapedMarkdown = htmlspecialchars($markdown, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Markdown a HTML</title>
    <style>
        :root {
            color-scheme: light dark;
        }
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, sans-serif;
            margin: 0;
            padding: 1.5rem;
            line-height: 1.5;
        }
        h1 { font-size: 1.5rem; margin: 0 0 1rem; }
        form { margin: 0; }
        .layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            min-height: 70vh;
        }
        label { display: block; font-weight: 600; margin-bottom: 0.5rem; }
        textarea {
            width: 100%;
            min-height: 60vh;
            padding: 0.75rem;
            font-family: ui-monospace, monospace;
            font-size: 0.95rem;
            resize: vertical;
        }
        .actions { margin-top: 0.75rem; }
        button {
            padding: 0.5rem 1rem;
            font-size: 1rem;
            cursor: pointer;
        }
        .preview {
            border: 1px solid #8884;
            border-radius: 4px;
            padding: 0.75rem 1rem;
            min-height: 60vh;
            overflow: auto;
        }
        .preview :first-child { margin-top: 0; }
        @media (max-width: 800px) {
            .layout { grid-template-columns: 1fr; }
            textarea, .preview { min-height: 40vh; }
        }
    </style>
</head>
<body>
    <h1>Convertir Markdown a HTML</h1>
    <form method="post" action="">
        <div class="layout">
            <div>
                <label for="markdown">Markdown</label>
                <textarea id="markdown" name="markdown"><?= $escapedMarkdown ?></textarea>
                <div class="actions">
                    <button type="submit">Convertir</button>
                </div>
            </div>
            <div>
                <label>Vista previa</label>
                <div class="preview"><?= $html ?></div>
            </div>
        </div>
    </form>
</body>
</html>
