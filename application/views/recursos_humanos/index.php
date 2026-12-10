<div class="painel">
    <div class="painel-cabecalho">
        <h3>Recursos Humanos - Visão Geral</h3>
    </div>
    <div class="painel-corpo">
        <div class="cartoes" style="margin-top:8px">
            <a class="cartao" href="<?= site_url('recursos_humanos/funcionarios') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">FUNCIONÁRIOS</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['funcionarios'] ?></strong>
                <small class="ajuda" style="display:block;text-align:center;"><?= (int)$resumo['ativos'] ?> ativo(s)</small>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/dependentes') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">DEPENDENTES</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['dependentes'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/ferias') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">FÉRIAS</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['ferias'] ?></strong>
            </a>
        </div>

        <div class="cartoes" style="margin-top:16px">
            <a class="cartao" href="<?= site_url('recursos_humanos/atestados') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">ATESTADOS</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['atestados'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/beneficios') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">BENEFÍCIOS</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['beneficios'] ?></strong>
            </a>
            <a class="cartao" href="<?= site_url('recursos_humanos/plano_saude') ?>" style="text-decoration:none;color:inherit;text-align:center;">
                <span class="rotulo" style="display:block;text-align:center;">PLANO DE SAÚDE</span>
                <strong style="display:block;text-align:center;margin-top:8px;font-size:28px;"><?= (int)$resumo['planos'] ?></strong>
            </a>
        </div>
    </div>
</div>
