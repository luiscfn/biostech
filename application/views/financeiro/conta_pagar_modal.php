<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
    html, body { background: #fff; }
    body { margin: 0; padding: 12px 14px 18px; }
    .painel { margin: 0; border: 0; box-shadow: none; }
    .painel-cabecalho { padding-top: 0; }
    </style>
</head>
<body>
<?php if ( ! empty($flash)): ?>
    <div class="alert alert-<?= html_escape($flash['tipo']) ?>" style="margin-bottom:12px;">
        <?= html_escape($flash['mensagem']) ?>
    </div>
<?php endif; ?>
<?= $conteudo ?>
<script src="<?= base_url('assets/js/enter_navegacao.js') ?>"></script>
</body>
</html>
