<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<div class="content-page">


    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio-b03') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Cliente<select name="cli">
                                    <option value="">Cliente</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?= $c['codigo'] ?>" <?= (string) $cli === (string) $c['codigo'] ? 'selected' : '' ?>>
                                            <?= html_escape($c['nome']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select></label>
                            <label class="campo">Nome do Cliente<input type="text" name="nom" value="<?= html_escape($nom ?? '') ?>"></label>
                            <label class="campo">Data Início<input type="date" name="de" value="<?= html_escape($de) ?>"></label>
                            <label class="campo">Data Fim<input type="date" name="ate" value="<?= html_escape($ate) ?>"></label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio-b03') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
                <div class="panel-body resultado-bloco">
                    <?php
                    $colunas = array(
                        array('campo' => 'NOM_RECEB',  'label' => 'Forma Receb.',      'tipo' => 'texto'),
                        array('campo' => 'NOM_DOC_REC','label' => 'Tipo de Documento', 'tipo' => 'texto', 'nivel' => 0),
                        array('campo' => 'DATAVENC',   'label' => 'Data',              'tipo' => 'data',  'nivel' => 1, 'largura' => '95px'),
                        array('campo' => 'NUM_OS',     'label' => 'Nº da O.S',         'tipo' => 'texto', 'nivel' => 2, 'largura' => '110px'),
                        array('campo' => 'VALMOBRA1',  'label' => 'Mão Obra',          'tipo' => 'moeda'),
                        array('campo' => 'VALMAT',     'label' => 'Peças',             'tipo' => 'moeda'),
                        array('campo' => 'VALGAR',     'label' => 'Garantia',          'tipo' => 'moeda'),
                        array('campo' => 'VALDESC1',   'label' => 'Desconto',          'tipo' => 'moeda'),
                        array('campo' => 'V_TOTAL',    'label' => 'Total',             'tipo' => 'moeda'),
                        array('campo' => 'NUM_OS',     'label' => 'Peças Aplicadas - Descrição e Valor', 'tipo' => 'pecas', 'classe' => 'pecas-aplicadas'),
                    );
                    $niveis_total = array(
                        1 => 'Data de Vencimento',
                        0 => 'Tipo de Documento',
                    );
                    ?>
                    <?= $this->load->view('financeiro/_tabela_faturamento', array(
                        'registros' => $registros,
                        'filtrado' => ! empty($filtrado),
                        'colunas' => $colunas,
                        'niveis_total' => $niveis_total,
                        'pecas_os' => isset($pecas_os) ? $pecas_os : array(),
                        'de' => $de,
                        'ate' => $ate,
                        'rel_subtitulo' => $titulo,
                    ), TRUE) ?>
                </div>
            </div>
        </div>
    </div>
</div>
