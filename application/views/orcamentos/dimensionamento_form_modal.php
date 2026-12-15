<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$salvo = ! empty($salvo);
?><!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($titulo ?? 'Editar dimensionamento') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        body { background: #fff; margin: 0; padding: 0; }
        .painel { border: 0; box-shadow: none; margin: 0; }
        .modal-salvo { padding: 18px; font-family: Arial, sans-serif; }
        .modal-salvo .aviso { margin: 0 0 12px 0; padding: 10px 12px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 6px; }
    </style>
</head>
<body>
<?php if ($salvo): ?>
    <div class="modal-salvo">
        <div class="aviso">Dimensionamento salvo com sucesso.</div>
    </div>
    <script>
        (function () {
            try {
                window.parent.postMessage({ type: 'dimensionamento-salvo', numero: <?= (int) $registro['numero'] ?> }, '*');
            } catch (e) {}
        })();
    </script>
<?php else: ?>
    <?php $this->load->view('orcamentos/dimensionamento_form', array(
        'registro'     => $registro,
        'funcionarios' => $funcionarios,
        'modal'        => true,
        'salvo'        => false,
    )); ?>
    <script>
        (function () {
            // garante que form poste modal=1
            var form = document.querySelector('form');
            if (form && !form.querySelector('input[name="modal"]')) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'modal';
                inp.value = '1';
                form.appendChild(inp);
            }
        })();
    </script>
    <?php $this->load->view('layouts/confirmacao'); ?>
<?php endif; ?>
</body>
</html>
