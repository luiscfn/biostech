<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($titulo ? $titulo . ' - ' . APP_NOME : APP_NOME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        body { background: #f5f7fa; margin: 0; }
        .modal-conteudo { padding: 16px; }
        .modal-topo { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:12px; }
        .modal-topo h2 { margin:0; font-size:20px; }
    </style>
</head>
<body>
<div class="modal-conteudo">
    <div class="modal-topo">
        <h2><?= html_escape($titulo) ?></h2>
        <button type="button" id="modal-fechar-topo" class="botao secundario pequeno" onclick="if(window.parent && window.parent !== window){ window.parent.postMessage({type:'fechar-modal-estoque'}, '*'); } else { window.history.back(); }">Fechar</button>
    </div>

    <?php if ( ! empty($flash)): ?>
        <div class="flash <?= $flash['tipo'] === 'erro' ? 'erro' : 'ok' ?>" style="margin-bottom:12px;">
            <?= html_escape($flash['mensagem']) ?>
        </div>
        <?php if ($flash['tipo'] !== 'erro'): ?>
            <script>
                // Apos salvar com sucesso, fecha o modal e atualiza a tela pai.
                setTimeout(function () {
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({type:'fechar-modal-estoque', saved:true}, '*');
                    }
                }, 600);
            </script>
        <?php endif; ?>
    <?php endif; ?>
    <?php
    $CI_val =& get_instance();
    $erros_validacao_html = '';
    if (isset($CI_val->form_validation) && is_object($CI_val->form_validation)) {
        $erros_validacao_html = $CI_val->form_validation->error_string('<div class="msg-validacao-item">', '</div>');
    }
    ?>
    <?php if ($erros_validacao_html !== ''): ?>
        <div class="modal-confirmacao visivel" id="modal-validacao" role="dialog" aria-modal="true" aria-labelledby="modal-validacao-titulo">
            <div class="modal-confirmacao-caixa">
                <h4 id="modal-validacao-titulo">Atenção</h4>
                <div class="alert alert-warning"><?= $erros_validacao_html ?></div>
                <div class="modal-confirmacao-acoes">
                    <button type="button" class="botao pequeno" id="modal-validacao-ok">Ok</button>
                </div>
            </div>
        </div>
        <script>
        (function () {
            var modal = document.getElementById('modal-validacao');
            if (!modal) { return; }
            var ok = document.getElementById('modal-validacao-ok');
            function fechar() { modal.classList.remove('visivel'); }
            if (ok) { ok.addEventListener('click', fechar); ok.focus(); }
            document.addEventListener('keydown', function (evento) {
                if (evento.key === 'Escape') { fechar(); }
            });
        })();
        </script>
    <?php endif; ?>

    <?= $conteudo ?>
</div>
<script>
(function () {
    // Garante que submits/links internos preservem o modo modal.
    var forms = document.querySelectorAll('form');
    for (var i = 0; i < forms.length; i++) {
        if (!forms[i].querySelector('input[name="modal"]')) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'modal';
            inp.value = '1';
            forms[i].appendChild(inp);
        }
        var action = forms[i].getAttribute('action') || '';
        if (action && action.indexOf('modal=1') === -1) {
            forms[i].setAttribute('action', action + (action.indexOf('?') > -1 ? '&' : '?') + 'modal=1');
        }
    }

    var links = document.querySelectorAll('a[href]');
    for (var j = 0; j < links.length; j++) {
        var h = links[j].getAttribute('href') || '';
        if (!h || h.charAt(0) === '#' || h.indexOf('javascript:') === 0 || h.indexOf('mailto:') === 0) continue;
        if (h.indexOf('modal=1') !== -1) continue;
        links[j].setAttribute('href', h + (h.indexOf('?') > -1 ? '&' : '?') + 'modal=1');
    }
})();
</script>
<?php $this->load->view('layouts/confirmacao'); ?>
<script src="<?= base_url('assets/js/moeda.js') ?>"></script>
<script src="<?= base_url('assets/js/enter_navegacao.js') ?>"></script>
</body>
</html>
