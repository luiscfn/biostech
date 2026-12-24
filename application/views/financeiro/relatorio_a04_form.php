<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<div class="content-page">



    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body filtro-bloco">
                    <form method="get" action="<?= site_url('financeiro/relatorio_a04') ?>" class="filtros">
                        <input type="hidden" name="filtrar" value="1">
                        <div class="filtros-linha">
                            <label class="campo">Mês/Ano<select name="mesano">
                                    <option value="">Mês/Ano</option>
                                    <?php
                                    // Gerar opções de Mês/Ano dos últimos 12 meses
                                    $now = new DateTime();
                                    for ($i = 0; $i < 12; $i++) {
                                        $data = clone $now;
                                        $data->modify('-' . $i . ' months');
                                        $mes_ano = $data->format('m/Y');
                                        $selected = ($mesano === $mes_ano) ? 'selected' : '';
                                        echo '<option value="' . $mes_ano . '" ' . $selected . '>' . $data->format('m/Y') . '</option>';
                                    }
                                    ?>
                                </select></label>
                            <label class="campo-radio"><input type="radio" name="analitico" value="1" <?= ($analitico == 1) ? 'checked' : '' ?>> Analítico</label><label class="campo-radio"><input type="radio" name="analitico" value="0" <?= ($analitico == 0) ? 'checked' : '' ?>> Sintético</label>
                        </div>
                        <div class="barra-botoes">
                            <button type="submit" class="botao secundario">Filtrar</button>
                            <a class="botao secundario" href="<?= site_url('financeiro/relatorio_a04') ?>">Limpar</a>
                            <span class="espaco-botoes" aria-hidden="true"></span>
                            <button type="button" class="botao" onclick="window.print()">Imprimir Relatório</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>