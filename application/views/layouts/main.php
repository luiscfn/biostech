<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($titulo ? $titulo . ' · ' . APP_NOME : APP_NOME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
<div class="app">

    <aside class="sidebar">
        <div class="marca">
            <div class="logo">BS</div>
            <div>
                <strong><?= APP_NOME ?></strong>
                <span>SISTEMA DE GESTÃO</span>
            </div>
        </div>

        <nav>
            <div class="grupo">Principal</div>
            <a class="item <?= $menu_ativo === 'dashboard' ? 'ativo' : '' ?>" href="<?= site_url('dashboard') ?>">Painel</a>

            <?php
                $tb_aberto = ($menu_ativo === 'tabelas_basicas' || $menu_ativo === 'usuarios');
                $rh_aberto = ($menu_ativo === 'recursos_humanos');
                $almox_aberto = in_array($menu_ativo, array('produtos', 'compras', 'estoque'), TRUE)
                    || ($menu_ativo === 'compras');
                $catalogo_tipo = (string) $this->input->get('tipo');
            ?>

            <div class="grupo">Cadastros</div>

            <button type="button" class="item submenu-toggle <?= $tb_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $tb_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-tabelas-basicas">
                <span>Tabelas Básicas</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $tb_aberto ? 'aberto' : '' ?>" id="submenu-tabelas-basicas">
                <a class="item sub <?= ($tb_aberto && $menu_sub === '') ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas') ?>">Visão Geral</a>
                <a class="item sub <?= $menu_sub === 'setores' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/setores') ?>">Setores e Filiais</a>
                <a class="item sub <?= $menu_sub === 'tipos_equipamento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/tipos_equipamento') ?>">Tipos de Equipamentos</a>
                <a class="item sub <?= $menu_sub === 'status_os' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/status_os') ?>">Status da OS</a>
                <a class="item sub <?= $menu_sub === 'status_equipamento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/status_equipamento') ?>">Status do Equipamento</a>
                <a class="item sub <?= $menu_sub === 'condicoes_pagamento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/condicoes_pagamento') ?>">Condições de Pagamento</a>
                <a class="item sub <?= $menu_sub === 'tipos_pagamento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/tipos_pagamento') ?>">Tipos de Pagamentos</a>
                <a class="item sub <?= $menu_sub === 'situacoes_orcamento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/situacoes_orcamento') ?>">Status do Orçamento</a>
                <a class="item sub <?= $menu_sub === 'locais_atendimento' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/locais_atendimento') ?>">Locais de Atendimento</a>
                <a class="item sub <?= $menu_sub === 'valor_orcamento_nao_aprovado' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/parametros') ?>">Valor Orç. Não Aprovado</a>
                <a class="item sub <?= $menu_sub === 'finalidades' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/finalidades') ?>">Finalidade do Orçamento</a>
                <a class="item sub <?= $menu_sub === 'naturezas_nota' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/naturezas_nota') ?>">Natureza das Notas Fiscais</a>
                <a class="item sub <?= $menu_sub === 'funcoes' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/categoria/funcoes') ?>">Cargos e Funções</a>
                <a class="item sub <?= $menu_ativo === 'usuarios' ? 'ativo' : '' ?>" href="<?= site_url('usuarios') ?>">Usuários</a>
                <a class="item sub <?= $menu_sub === 'permissoes' ? 'ativo' : '' ?>" href="<?= site_url('tabelas_basicas/permissoes') ?>">Permissões de Acesso</a>
            </div>

            <?php $cli_aberto = ($menu_ativo === 'clientes'); ?>

            <button type="button" class="item submenu-toggle <?= $cli_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $cli_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-clientes">
                <span>Clientes</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $cli_aberto ? 'aberto' : '' ?>" id="submenu-clientes">
                <a class="item sub <?= ($cli_aberto && $menu_sub === '') ? 'ativo' : '' ?>" href="<?= site_url('clientes') ?>">Pesquisa</a>
                <a class="item sub <?= $menu_sub === 'painel' ? 'ativo' : '' ?>" href="<?= site_url('clientes/painel') ?>">Painel</a>
            </div>

            <?php $forn_aberto = ($menu_ativo === 'fornecedores'); ?>

            <button type="button" class="item submenu-toggle <?= $forn_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $forn_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-fornecedores">
                <span>Fornecedores</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $forn_aberto ? 'aberto' : '' ?>" id="submenu-fornecedores">
                <a class="item sub <?= ($forn_aberto && $menu_sub === '') ? 'ativo' : '' ?>" href="<?= site_url('fornecedores') ?>">Pesquisa</a>
                <a class="item sub <?= $menu_sub === 'painel' ? 'ativo' : '' ?>" href="<?= site_url('fornecedores/painel') ?>">Painel</a>
            </div>

            <button type="button" class="item submenu-toggle <?= $rh_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $rh_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-recursos-humanos">
                <span>Recursos Humanos</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $rh_aberto ? 'aberto' : '' ?>" id="submenu-recursos-humanos">
                <a class="item sub <?= ($rh_aberto && $menu_sub === '') ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos') ?>">Visão Geral</a>
                <a class="item sub <?= $menu_sub === 'funcionarios' ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos/funcionarios') ?>">Funcionários</a>
                <a class="item sub <?= $menu_sub === 'dependentes' ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos/dependentes') ?>">Dependentes</a>
                <a class="item sub <?= $menu_sub === 'ferias' ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos/ferias') ?>">Férias</a>
                <a class="item sub <?= $menu_sub === 'atestados' ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos/atestados') ?>">Atestados</a>
                <a class="item sub <?= $menu_sub === 'plano_saude' ? 'ativo' : '' ?>" href="<?= site_url('recursos_humanos/plano_saude') ?>">Plano de Saúde</a>
            </div>


            <button type="button" class="item submenu-toggle <?= $almox_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $almox_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-almoxarifado">
                <span>Almoxarifado</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $almox_aberto ? 'aberto' : '' ?>" id="submenu-almoxarifado">
                <a class="item sub <?= $menu_ativo === 'estoque' && $this->uri->segment(2) === 'catalogos' && $catalogo_tipo === 'grupos' ? 'ativo' : '' ?>" href="<?= site_url('estoque/catalogos?tipo=grupos') ?>">Grupos</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && $this->uri->segment(2) === 'catalogos' && $catalogo_tipo === 'subgrupos' ? 'ativo' : '' ?>" href="<?= site_url('estoque/catalogos?tipo=subgrupos') ?>">Subgrupos</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && $this->uri->segment(2) === 'catalogos' && $catalogo_tipo === 'estantes' ? 'ativo' : '' ?>" href="<?= site_url('estoque/catalogos?tipo=estantes') ?>">Estantes</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && $this->uri->segment(2) === 'catalogos' && $catalogo_tipo === 'prateleiras' ? 'ativo' : '' ?>" href="<?= site_url('estoque/catalogos?tipo=prateleiras') ?>">Prateleiras</a>
                <a class="item sub <?= $menu_ativo === 'produtos' ? 'ativo' : '' ?>" href="<?= site_url('produtos') ?>">Produtos</a>
                <a class="item sub <?= $menu_ativo === 'compras' && $this->uri->segment(2) === 'solicitacoes' ? 'ativo' : '' ?>" href="<?= site_url('compras/solicitacoes') ?>">Solicita&ccedil;&atilde;o de Compra</a>
                <a class="item sub <?= $menu_ativo === 'compras' && in_array($this->uri->segment(2), array('cotacoes', 'cotacao'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('compras/cotacoes') ?>">Cota&ccedil;&atilde;o de Pre&ccedil;os</a>
                <a class="item sub <?= $menu_ativo === 'compras' && ! in_array($this->uri->segment(2), array('solicitacoes', 'solicitacao', 'cotacoes', 'cotacao'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('compras') ?>">Compras de Produtos</a>
                <?php $estoque_seg = $this->uri->segment(2); ?>
                <a class="item sub <?= $menu_ativo === 'estoque' && ! in_array($estoque_seg, array('catalogos', 'ajuste', 'entrada', 'saida', 'troca_produtos'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('estoque') ?>">Estoque de Produtos</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && in_array($estoque_seg, array('entrada', 'entradas'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('estoque/entradas') ?>">Entrada no Estoque</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && in_array($estoque_seg, array('saida', 'saidas'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('estoque/saidas') ?>">Sa&iacute;da do Estoque</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && in_array($estoque_seg, array('ajuste', 'inventarios', 'inventario'), TRUE) ? 'ativo' : '' ?>" href="<?= site_url('estoque/inventarios') ?>">Invent&aacute;rio de Estoque</a>
                <a class="item sub <?= $menu_ativo === 'estoque' && $estoque_seg === 'troca_produtos' ? 'ativo' : '' ?>" href="<?= site_url('estoque/troca_produtos') ?>">Troca de Produtos</a>
            </div>


            <div class="grupo">Operação</div>

            <?php
                $dimensionamento_ativo = $menu_ativo === 'orcamentos'
                    && strpos((string) $this->uri->segment(2), 'dimensionamento') === 0;
                $administrativo_aberto = in_array($menu_ativo, array('orcamentos', 'chamados'), TRUE);
            ?>

            <button type="button" class="item submenu-toggle <?= $administrativo_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $administrativo_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-administrativo">
                <span>Administrativo</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $administrativo_aberto ? 'aberto' : '' ?>" id="submenu-administrativo">
                <a class="item sub <?= $dimensionamento_ativo ? 'ativo' : '' ?>" href="<?= site_url('orcamentos/dimensionamentos') ?>">Dimensionamento</a>
                <a class="item sub <?= ($menu_ativo === 'orcamentos' && ! $dimensionamento_ativo) ? 'ativo' : '' ?>" href="<?= site_url('orcamentos') ?>">Orçamentos</a>
                <a class="item sub <?= $menu_ativo === 'chamados' ? 'ativo' : '' ?>" href="<?= site_url('chamados') ?>">Chamados e O.S</a>
            </div>

            <?php
                $financeiro_aberto = ($menu_ativo === 'financeiro');
                $fin_seg  = (string) $this->uri->segment(2);
                $fin_item = '';

                foreach (array(
                    'contas_pagar'   => array('contas_pagar', 'conta_pagar'),
                    'contas_receber' => array('contas_receber', 'conta_receber'),
                    'movimentos'     => array('movimentos', 'movimento'),
                    'caixa'          => array('caixa'),
                    'balanco'        => array('balanco'),
                    'relatorios'     => array('relatorios', 'relatorio'),
                ) as $fin_chave => $fin_prefixos)
                {
                    foreach ($fin_prefixos as $fin_prefixo)
                    {
                        if ($fin_seg === $fin_prefixo || strpos($fin_seg, $fin_prefixo) === 0)
                        {
                            $fin_item = $fin_chave;
                            break 2;
                        }
                    }
                }
            ?>

            <button type="button" class="item submenu-toggle <?= $financeiro_aberto ? 'ativo aberto' : '' ?>"
                    aria-expanded="<?= $financeiro_aberto ? 'true' : 'false' ?>"
                    aria-controls="submenu-financeiro">
                <span>Financeiro</span>
                <span class="seta" aria-hidden="true"></span>
            </button>

            <div class="submenu <?= $financeiro_aberto ? 'aberto' : '' ?>" id="submenu-financeiro">
                <a class="item sub <?= ($financeiro_aberto && $fin_item === '') ? 'ativo' : '' ?>" href="<?= site_url('financeiro') ?>">Visão Geral</a>
                <a class="item sub <?= ($fin_item === 'contas_pagar' && $fin_seg !== 'conta_pagar_novo') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/contas_pagar') ?>">Contas A Pagar</a>
                <a class="item sub <?= ($fin_item === 'contas_receber' && $fin_seg !== 'conta_receber_novo') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/contas_receber') ?>">Contas A Receber</a>
                <a class="item sub <?= $fin_item === 'movimentos' ? 'ativo' : '' ?>" href="<?= site_url('financeiro/movimentos') ?>">Movimentos</a>
                <a class="item sub <?= $fin_item === 'caixa' ? 'ativo' : '' ?>" href="<?= site_url('financeiro/caixa') ?>">Caixa</a>
                <a class="item sub <?= $fin_item === 'balanco' ? 'ativo' : '' ?>" href="<?= site_url('financeiro/balanco') ?>">Balanço</a>
                <?php $relatorios_aberto = ($fin_item === 'relatorios'); ?>
                <button type="button" class="item sub submenu-toggle <?= $relatorios_aberto ? 'ativo aberto' : '' ?>"
                        aria-expanded="<?= $relatorios_aberto ? 'true' : 'false' ?>"
                        aria-controls="submenu-relatorios-financeiro">
                    <span>Relatórios</span>
                    <span class="seta" aria-hidden="true"></span>
                </button>

                <div class="submenu <?= $relatorios_aberto ? 'aberto' : '' ?>" id="submenu-relatorios-financeiro">

                <!-- Relatórios financeiros (aba Anexo - F_REL_ANALISE_FINANCEIRA_01 do Access) -->
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-a02') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-a02') ?>">Faturamento Por Data e Tipo de Pagamento</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-a03') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-a03') ?>">Faturamento Por Tipo de Pagamento e Data</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-b02') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-b02') ?>">Faturamento Data e Tipo Pagto com Peças</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-b03') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-b03') ?>">Faturamento Tipo Pagto e Data com Peças</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-a04') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-a04') ?>">Faturamento por Tipo de Equipamento</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-a04-02') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-a04-02') ?>">Faturamento por Tipo de Equipamento (Sintético)</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-mov-caixa-02a') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-mov-caixa-02a') ?>">Transferidos para o Caixa Diário por Data</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-mov-caixa-02b') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-mov-caixa-02b') ?>">Transferidos para o Caixa Diário por Setor</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-balanco-mensal') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-balanco-mensal') ?>">Balanço Mensal</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-ped-compra-f-01') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-ped-compra-f-01') ?>">Pedidos de Compra - Analítico</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-ped-compra-f-02') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-ped-compra-f-02') ?>">Pedidos de Compra - por Fornecedor/Produto</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cr-01a') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cr-01a') ?>">Contas Recebidas - Sintético</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cr-01aa') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cr-01aa') ?>">Contas Recebidas - por NF</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cr-01b') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cr-01b') ?>">Contas a Receber - Sintético</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cr-01c') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cr-01c') ?>">Notas Fiscais Emitidas - RECEBIDAS</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cr-01r') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cr-01r') ?>">Notas Fiscais Emitidas - A RECEBER</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-02a') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-02a') ?>">Contas Pagas - por Centro de Custos</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-01a') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-01a') ?>">Contas Pagas - por Fornecedor</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-02b') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-02b') ?>">Contas a Pagar - por Centro de Custos</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-01b') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-01b') ?>">Contas a Pagar - por Fornecedor</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-02c') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-02c') ?>">Contas Pagas por Centro de Custos</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-02c-ano') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-02c-ano') ?>">Contas Pagas por Centro de Custos (Anual)</a>
                <a class="item sub <?= ($financeiro_aberto && $fin_item === 'relatorios' && $fin_seg === 'relatorio-bf-cp-02d') ? 'ativo' : '' ?>" href="<?= site_url('financeiro/relatorio-bf-cp-02d') ?>">Contas a Pagar por Centro de Custos</a>
                </div>

            </div>

            <div class="grupo">Consultas</div>
            <a class="item <?= $menu_ativo === 'consulta_os' ? 'ativo' : '' ?>" href="<?= site_url('clientes/ordens') ?>">OS do Cliente</a>
            <a class="item <?= $menu_ativo === 'consulta_orcamentos' ? 'ativo' : '' ?>" href="<?= site_url('clientes/orcamentos') ?>">Orçamentos do Cliente</a>
            <a class="item <?= $menu_ativo === 'consulta_notas' ? 'ativo' : '' ?>" href="<?= site_url('clientes/notas') ?>">Notas Fiscais do Cliente</a>
        </nav>

        <div class="rodape">
            <span class="nome"><?= html_escape($usuario['nome']) ?></span>
            <span class="perfil"><?= html_escape($usuario['perfil']) ?><?= $usuario['setor'] ? ' · ' . html_escape($usuario['setor']) : '' ?></span>
        </div>
    </aside>

    <div class="conteudo">
        <header class="topbar">
            <h2><?= html_escape($titulo) ?></h2>

            <div class="acoes">
                <div class="usuario-badge">
                    <div class="avatar"><?= html_escape(mb_substr($usuario['nome'], 0, 1)) ?></div>
                    <div>
                        <strong><?= html_escape($usuario['login']) ?></strong><br>
                        <?= html_escape($usuario['perfil']) ?>
                    </div>
                </div>
                <a class="botao secundario pequeno" href="<?= site_url('logout') ?>">Sair</a>
            </div>
        </header>

        <main class="pagina">
            <?= $conteudo ?>
        </main>
    </div>

</div>

<?php if ( ! empty($flash)): ?>
    <div class="modal-confirmacao visivel" id="modal-mensagem" role="dialog" aria-modal="true" aria-labelledby="modal-mensagem-titulo">
        <div class="modal-confirmacao-caixa">
            <h4 id="modal-mensagem-titulo">Mensagem</h4>
            <div class="alert alert-<?= html_escape($flash['tipo']) ?>"><?= html_escape($flash['mensagem']) ?></div>
            <div class="modal-confirmacao-acoes">
                <button type="button" class="botao pequeno" id="modal-mensagem-ok">Ok</button>
            </div>
        </div>
    </div>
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
<?php endif; ?>

<div class="modal-confirmacao" id="modal-confirmar-exclusao" role="dialog" aria-modal="true" aria-labelledby="modal-confirmar-exclusao-titulo">
    <div class="modal-confirmacao-caixa">
        <h4 id="modal-confirmar-exclusao-titulo">Confirma&ccedil;&atilde;o</h4>
        <p id="modal-confirmar-exclusao-msg" style="margin:10px 0 24px; font-size:14px; color:#2a3a55;"></p>
        <div id="modal-confirmar-exclusao-detalhe" class="alert alert-warning" style="display:none; margin:-10px 0 20px; text-align:left; font-size:13px; line-height:1.45;"></div>
        <div class="modal-confirmacao-acoes" style="justify-content:center;">
            <button type="button" class="botao perigo pequeno" id="modal-confirmar-exclusao-sim">Sim</button>
            <button type="button" class="botao secundario pequeno" id="modal-confirmar-exclusao-nao">N&atilde;o</button>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('modal-mensagem');

    if ( ! modal) { return; }

    var ok = document.getElementById('modal-mensagem-ok');

    function fechar() { modal.classList.remove('visivel'); }

    if (ok) {
        ok.addEventListener('click', fechar);
        if ( ! document.getElementById('modal-validacao')) { ok.focus(); }
    }

    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') { fechar(); }
    });
})();

(function () {
    var modal = document.getElementById('modal-validacao');

    if ( ! modal) { return; }

    var ok = document.getElementById('modal-validacao-ok');

    function fechar() { modal.classList.remove('visivel'); }

    if (ok) {
        ok.addEventListener('click', fechar);
        ok.focus();
    }

    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') { fechar(); }
    });
})();

(function () {
    var botoes = document.querySelectorAll('.sidebar .submenu-toggle');

    if ( ! botoes || ! botoes.length) {
        return;
    }

    for (var i = 0; i < botoes.length; i++) {
        (function (botao) {
            var submenu = document.getElementById(botao.getAttribute('aria-controls'));
            if ( ! submenu) { return; }

            botao.addEventListener('click', function () {
                var aberto = botao.classList.toggle('aberto');
                submenu.classList.toggle('aberto', aberto);
                botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
            });
        })(botoes[i]);
    }
})();

(function () {
    var modal = document.getElementById('modal-confirmar-exclusao');
    var msgEl = document.getElementById('modal-confirmar-exclusao-msg');
    var detalheEl = document.getElementById('modal-confirmar-exclusao-detalhe');
    var btnSim = document.getElementById('modal-confirmar-exclusao-sim');
    var btnNao = document.getElementById('modal-confirmar-exclusao-nao');
    if (!modal || !msgEl || !btnSim || !btnNao) { return; }

    var pendente = null; // { tipo: 'form'|'link'|'button', el: element }
    var aoConfirmar = null;

    function fechar() {
        modal.classList.remove('visivel');
        pendente = null;
        aoConfirmar = null;
    }

    function abrir(mensagem, acao, callback, detalhe) {
        msgEl.textContent = mensagem || 'Confirma Exclusão do Registro?';
        if (detalheEl) {
            detalheEl.textContent = detalhe || '';
            detalheEl.style.display = detalhe ? 'block' : 'none';
        }
        pendente = acao || null;
        aoConfirmar = typeof callback === 'function' ? callback : null;
        modal.classList.add('visivel');
        btnNao.focus();
    }

    // API global: confirmacao personalizada com callback (Sim/Nao).
    window.confirmarSistema = function (mensagem, callback, detalhe) {
        abrir(mensagem, null, callback, detalhe);
    };

    // API global: aviso simples com botao Ok.
    window.avisoSistema = function (mensagem) {
        var antigo = document.getElementById('modal-aviso-sistema');
        if (antigo && antigo.parentNode) { antigo.parentNode.removeChild(antigo); }

        var aviso = document.createElement('div');
        aviso.className = 'modal-confirmacao visivel';
        aviso.id = 'modal-aviso-sistema';
        aviso.setAttribute('role', 'dialog');
        aviso.setAttribute('aria-modal', 'true');
        aviso.innerHTML = '<div class="modal-confirmacao-caixa">'
            + '<h4>Atenção</h4>'
            + '<div class="alert alert-warning"></div>'
            + '<div class="modal-confirmacao-acoes"><button type="button" class="botao pequeno">Ok</button></div>'
            + '</div>';
        var alertaAviso = aviso.querySelector('.alert');
        alertaAviso.textContent = mensagem || '';
        alertaAviso.style.whiteSpace = 'pre-line';
        document.body.appendChild(aviso);

        var ok = aviso.querySelector('button');

        function fecharAviso() {
            document.removeEventListener('keydown', esc);
            if (aviso.parentNode) { aviso.parentNode.removeChild(aviso); }
        }

        function esc(ev) {
            if (ev.key === 'Escape') { fecharAviso(); }
        }

        ok.addEventListener('click', fecharAviso);
document.addEventListener('keydown', esc);
        ok.focus();
    };

    btnNao.addEventListener('click', fechar);
document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && modal.classList.contains('visivel')) { fechar(); }
    });

    btnSim.addEventListener('click', function () {
        var callback = aoConfirmar;
        var acao = pendente;

        if (callback) {
            fechar();
            callback();
            return;
        }

        if (!acao) { fechar(); return; }
        fechar();
        if (acao.tipo === 'form') {
            var form = acao.el;
            var submitter = acao.submitter;
            if (submitter && typeof form.requestSubmit === 'function') {
                form.__confirmadoExclusao = true;
                try {
                    form.requestSubmit(submitter);
                    return;
                } catch (e) {
                    form.__confirmadoExclusao = false;
                }
            }
            form.submit();
        } else if (acao.tipo === 'link') {
            window.location.href = acao.href;
        } else if (acao.tipo === 'button-form') {
            // submit the form, preserving formaction if any
            var btn = acao.btn;
            var form = acao.form;
            if (btn.getAttribute('formaction')) {
                form.setAttribute('action', btn.getAttribute('formaction'));
            }
            // mantém name/value do botão submit quando possível
            if (typeof form.requestSubmit === 'function') {
                try {
                    form.requestSubmit(btn);
                    return;
                } catch (e) {
                    // fallback abaixo
                }
            }
            form.submit();
        }
    });

    // Intercepta cliques em elementos com data-confirmar-exclusao
    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('[data-confirmar-exclusao]');
        if (!el) { return; }

        var mensagem = el.getAttribute('data-confirmar-exclusao');
        if (!mensagem) { return; }
        var detalhe = el.getAttribute('data-confirmar-detalhe') || '';

        // Link
        if (el.tagName === 'A' && el.href) {
            ev.preventDefault();
            abrir(mensagem, { tipo: 'link', href: el.href }, null, detalhe);
            return;
        }

        // Botão submit
        if ((el.tagName === 'BUTTON' || el.tagName === 'INPUT') && el.form) {
            // Valida antes de confirmar (não confirma formulário inválido)
            if (el.type !== 'button' && typeof el.form.checkValidity === 'function' && !el.form.checkValidity()) {
                if (typeof el.form.reportValidity === 'function') { el.form.reportValidity(); }
                return;
            }
            ev.preventDefault();
            // Guarda referência para submit manual
            // Evita loop: marca form como confirmado
            abrir(mensagem, { tipo: 'button-form', btn: el, form: el.form }, null, detalhe);
            return;
        }
    });

    // Intercepta submit de forms com data-confirmar-exclusao (fallback)
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form || !form.getAttribute) { return; }
        var mensagem = form.getAttribute('data-confirmar-exclusao');
        if (!mensagem) { return; }
        if (ev.submitter && ev.submitter.hasAttribute && ev.submitter.hasAttribute('data-sem-confirmar')) { return; }
        var detalhe = form.getAttribute('data-confirmar-detalhe') || '';
        if (form.__confirmadoExclusao) { form.__confirmadoExclusao = false; return; }
        if (typeof form.validarObrigatorios === 'function' && form.validarObrigatorios(ev) === false) {
            ev.preventDefault();
            return;
        }
        ev.preventDefault();
        abrir(mensagem, { tipo: 'form', el: form, submitter: ev.submitter || null }, null, detalhe);
    });
})();
</script>
<script src="<?= base_url('assets/js/moeda.js') ?>"></script>
<script src="<?= base_url('assets/js/enter_navegacao.js') ?>"></script>
<script>
(function () {
    // Repete o cabeçalho do relatório em todas as páginas impressas:
    // move o cabeçalho para dentro do <thead> da tabela de resultados
    // (o <thead> é repetido automaticamente a cada página na impressão).
    var cabecalho = document.querySelector('.rel-cabecalho');
    if (!cabecalho) { return; }

    var tabela = document.querySelector('.resultado-bloco table');
    if (!tabela || !tabela.tHead || !tabela.tHead.rows.length) { return; }

    var colunas = 0;
    var primeira = tabela.tHead.rows[0];
    for (var i = 0; i < primeira.cells.length; i++) {
        colunas += primeira.cells[i].colSpan || 1;
    }

    var linha = document.createElement('tr');
    linha.className = 'rel-cabecalho-linha';
    var celula = document.createElement('th');
    celula.colSpan = colunas;
    celula.appendChild(cabecalho);
    linha.appendChild(celula);
    tabela.tHead.insertBefore(linha, tabela.tHead.firstChild);
})();
</script>
</body>
</html>
