<?php
$total     = (int) $resumo['total'];
$ativos    = (int) $resumo['ativos'];
$inativos  = (int) $resumo['inativos'];
$especiais = (int) $resumo['especiais'];
$cidades   = (int) $resumo['cidades'];

$pctAtivos   = $total > 0 ? round($ativos * 100 / $total, 1) : 0;
$pctInativos = $total > 0 ? round($inativos * 100 / $total, 1) : 0;

$maxCidade = 0;
foreach ($por_cidade as $cidade)
{
    $maxCidade = max($maxCidade, (int) $cidade['total']);
}

$por_tipo = isset($por_tipo) ? $por_tipo : array();
$fisica       = isset($por_tipo['fisica']) ? (int) $por_tipo['fisica'] : 0;
$juridica     = isset($por_tipo['juridica']) ? (int) $por_tipo['juridica'] : 0;
$naoInformado = isset($por_tipo['nao_informado']) ? (int) $por_tipo['nao_informado'] : 0;

$pctFisica       = $total > 0 ? round($fisica * 100 / $total, 1) : 0;
$pctJuridica     = $total > 0 ? round($juridica * 100 / $total, 1) : 0;
$pctNaoInformado = $total > 0 ? round($naoInformado * 100 / $total, 1) : 0;

$por_uf = isset($por_uf) ? $por_uf : array();
$maxUf = 0;
foreach ($por_uf as $uf)
{
    $maxUf = max($maxUf, (int) $uf['total']);
}
?>
<style>
    .cli-visao-geral {
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:12px;
        margin-top:8px;
        margin-bottom:0;
    }
    .cli-visao-geral .cartao {
        padding:14px 10px;
        text-align:center;
        text-decoration:none;
        color:inherit;
        min-width:0;
    }
    .cli-visao-geral .rotulo {
        display:block;
        text-align:center;
        font-size:10.5px;
        letter-spacing:.4px;
        white-space:nowrap;
    }
    .cli-visao-geral .valor {
        display:block;
        text-align:center;
        margin-top:8px;
        font-size:24px;
    }
    .cli-visao-geral .ajuda {
        display:block;
        text-align:center;
        font-size:11px;
    }

    .cli-graficos {
        display:grid;
        grid-template-columns:0.9fr 1.3fr;
        gap:16px;
        margin-top:16px;
    }
    .cli-grafico {
        background:#fff;
        border:1px solid var(--borda);
        border-radius:var(--raio);
        padding:14px 16px;
        box-shadow:var(--sombra);
    }
    .cli-grafico h4 {
        margin:0 0 10px;
        font-size:14px;
        color:#1f2a37;
    }
    .cli-barras {
        display:flex;
        flex-direction:column;
        gap:8px;
    }
    .cli-barras.rolavel {
        max-height:240px;
        overflow-y:auto;
        padding-right:6px;
    }
    .cli-barra-linha {
        display:grid;
        grid-template-columns:110px minmax(0,1fr) 64px;
        align-items:center;
        gap:10px;
    }
    .cli-barras.rolavel .cli-barra-linha {
        grid-template-columns:150px minmax(0,1fr) 64px;
    }
    .cli-barra-rotulo {
        font-size:11.5px;
        font-weight:600;
        color:#44546a;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .cli-barra-trilho {
        height:22px;
        background:#eef2f6;
        border-radius:6px;
        overflow:hidden;
    }
    .cli-barra-preenchida {
        height:100%;
        min-width:2px;
        border-radius:6px;
        background:linear-gradient(90deg,#14558f,#3d8ac9);
        transition:width .35s ease;
    }
    .cli-barra-preenchida.ativa,
    .cli-barra-preenchida.fisica { background:linear-gradient(90deg,#157347,#35a06b); }
    .cli-barra-preenchida.inativa { background:linear-gradient(90deg,#8b98a8,#b9c3ce); }
    .cli-barra-valor {
        font-size:12.5px;
        font-weight:700;
        color:#1f2a37;
        text-align:right;
        line-height:1.15;
    }
    .cli-barra-valor small {
        display:block;
        font-size:10px;
        font-weight:600;
        color:#6b7a90;
    }

    @media (max-width: 900px) {
        .cli-visao-geral { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .cli-graficos { grid-template-columns:1fr; }
    }
</style>

<div class="painel">
    <div class="painel-cabecalho">
        <h3>Clientes - Painel</h3>
    </div>
    <div class="painel-corpo">
        <div class="cartoes cli-visao-geral">
            <a class="cartao" href="<?= site_url('clientes') ?>">
                <span class="rotulo">CLIENTES</span>
                <strong class="valor"><?= numero_br($total) ?></strong>
                <small class="ajuda"><?= numero_br($cidades) ?> cidade(s)</small>
            </a>
            <a class="cartao verde" href="<?= site_url('clientes?situacao=ativos') ?>">
                <span class="rotulo">ATIVOS</span>
                <strong class="valor"><?= numero_br($ativos) ?></strong>
                <small class="ajuda"><?= number_format($pctAtivos, 1, ',', '.') ?>%</small>
            </a>
            <a class="cartao vermelho" href="<?= site_url('clientes?situacao=inativos') ?>">
                <span class="rotulo">INATIVOS</span>
                <strong class="valor"><?= numero_br($inativos) ?></strong>
                <small class="ajuda"><?= number_format($pctInativos, 1, ',', '.') ?>%</small>
            </a>
            <a class="cartao amarelo" href="<?= site_url('clientes?especial=sim') ?>">
                <span class="rotulo">CLIENTES ESPECIAIS</span>
                <strong class="valor"><?= numero_br($especiais) ?></strong>
                <small class="ajuda">com preço especial</small>
            </a>
        </div>

        <div class="cli-graficos">
            <div class="cli-grafico">
                <h4>Clientes ativos x inativos</h4>
                <?php if ($total > 0): ?>
                <div class="cli-barras">
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo">Ativos</span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida ativa" style="width:<?= $pctAtivos ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($ativos) ?><small><?= number_format($pctAtivos, 1, ',', '.') ?>%</small></span>
                    </div>
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo">Inativos</span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida inativa" style="width:<?= $pctInativos ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($inativos) ?><small><?= number_format($pctInativos, 1, ',', '.') ?>%</small></span>
                    </div>
                </div>
                <?php else: ?>
                <p class="ajuda">Nenhum cliente cadastrado.</p>
                <?php endif; ?>
            </div>

            <div class="cli-grafico">
                <h4>Pessoa física x pessoa jurídica</h4>
                <?php if ($total > 0): ?>
                <div class="cli-barras">
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo">Pessoa Física</span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida fisica" style="width:<?= $pctFisica ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($fisica) ?><small><?= number_format($pctFisica, 1, ',', '.') ?>%</small></span>
                    </div>
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo">Pessoa Jurídica</span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida" style="width:<?= $pctJuridica ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($juridica) ?><small><?= number_format($pctJuridica, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php if ($naoInformado > 0): ?>
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo">Não informado</span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida inativa" style="width:<?= $pctNaoInformado ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($naoInformado) ?><small><?= number_format($pctNaoInformado, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <p class="ajuda">Nenhum cliente cadastrado.</p>
                <?php endif; ?>
            </div>

            <div class="cli-grafico">
                <h4>Clientes por cidade</h4>
                <?php if (empty($por_cidade)): ?>
                <p class="ajuda">Nenhum cliente cadastrado.</p>
                <?php else: ?>
                <div class="cli-barras rolavel">
                    <?php foreach ($por_cidade as $cidade): ?>
                    <?php
                        $qtde = (int) $cidade['total'];
                        $pct  = $total > 0 ? round($qtde * 100 / $total, 1) : 0;
                        $larg = $maxCidade > 0 ? round($qtde * 100 / $maxCidade, 1) : 0;
                    ?>
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo" title="<?= html_escape($cidade['rotulo']) ?>"><?= html_escape($cidade['rotulo']) ?></span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida" style="width:<?= $larg ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($qtde) ?><small><?= number_format($pct, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="cli-grafico">
                <h4>Clientes por UF</h4>
                <?php if (empty($por_uf)): ?>
                <p class="ajuda">Nenhum cliente cadastrado.</p>
                <?php else: ?>
                <div class="cli-barras rolavel">
                    <?php foreach ($por_uf as $uf): ?>
                    <?php
                        $qtde = (int) $uf['total'];
                        $pct  = $total > 0 ? round($qtde * 100 / $total, 1) : 0;
                        $larg = $maxUf > 0 ? round($qtde * 100 / $maxUf, 1) : 0;
                    ?>
                    <div class="cli-barra-linha">
                        <span class="cli-barra-rotulo" title="<?= html_escape($uf['rotulo']) ?>"><?= html_escape($uf['rotulo']) ?></span>
                        <div class="cli-barra-trilho"><div class="cli-barra-preenchida" style="width:<?= $larg ?>%"></div></div>
                        <span class="cli-barra-valor"><?= numero_br($qtde) ?><small><?= number_format($pct, 1, ',', '.') ?>%</small></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
