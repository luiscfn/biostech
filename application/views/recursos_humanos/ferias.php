<?php $func=isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:''; ?>
<style>
    #form-rh-ferias .campo label {
        color:#1f2a37;
        font-weight:700;
        font-size:12.5px;
    }
    #form-rh-ferias .filtros select {
        height:44px;
        font-size:14px;
    }
    #form-rh-ferias .botao { height:44px; }
    #form-rh-ferias .ferias-filtro-func {
        flex:1 1 480px;
        min-width:360px;
        max-width:760px;
    }
</style>

<div class="painel">
  <div class="painel-cabecalho"><h3>Pesquisa de Férias</h3></div>
  <div class="painel-corpo">
    <form method="get" action="<?= site_url('recursos_humanos/ferias') ?>" id="form-rh-ferias">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo ferias-filtro-func"><label for="ferias_func" style="display:block;margin-bottom:4px;">Funcionário</label>
          <select name="funcionario_codigo" id="ferias_func" style="min-width:0;width:100%;"><option value="">Todos</option><?php foreach($funcionarios as $f): ?><option value="<?= (int)$f['codigo'] ?>" <?= ((string)$func===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;"><button type="submit" class="botao">Pesquisar</button><button type="button" class="botao secundario" id="btn-limpar-ferias">Limpar</button></div>
      </div>
    </form>
    <script>(function(){var b=document.getElementById('btn-limpar-ferias'); if(!b)return; b.onclick=function(){document.getElementById('ferias_func').value=''; document.getElementById('form-rh-ferias').submit();};})();</script>
  </div>
  <div class="tabela-wrap"><table class="tabela"><thead>
    <tr>
      <th rowspan="2">Funcionário</th>
      <th colspan="2" class="centro">Período Aquisitivo</th>
      <th colspan="2" class="centro">Período Concessivo</th>
      <th colspan="2" class="centro">Período de Gozo</th>
      <th rowspan="2" class="centro">Dias<br>Gozados</th>
    </tr>
    <tr>
      <th class="centro">Início</th>
      <th class="centro">Fim</th>
      <th class="centro">Início</th>
      <th class="centro">Fim</th>
      <th class="centro">Início</th>
      <th class="centro">Fim</th>
    </tr>
  </thead><tbody>
    <?php if(empty($registros)): ?><tr><td colspan="8" class="vazio">Nenhum registro de férias encontrado.</td></tr>
    <?php else: foreach($registros as $r): ?><tr>
      <td><?= html_escape($r['funcionario_nome']) ?></td>
      <td class="centro"><?= data_br($r['aquisitivo_inicio']) ?></td>
      <td class="centro"><?= data_br($r['aquisitivo_fim']) ?></td>
      <td class="centro"><?= data_br($r['concessivo_inicio']) ?></td>
      <td class="centro"><?= data_br($r['concessivo_fim']) ?></td>
      <td class="centro"><?= data_br($r['inicio']) ?></td>
      <td class="centro"><?= data_br($r['fim']) ?></td>
      <td class="centro"><?= html_escape($r['dias']) ?></td>
    </tr><?php endforeach; endif; ?>
  </tbody></table></div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/ferias'),'extra'=>array_filter(array('funcionario_codigo'=>$func)))); ?>
</div>
