<?php $func=isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:''; ?>
<style>
    #form-rh-atest .campo label {
        color:#1f2a37;
        font-weight:700;
        font-size:12.5px;
    }
    #form-rh-atest .filtros select {
        height:44px;
        font-size:14px;
    }
    #form-rh-atest .botao { height:44px; }
    #form-rh-atest .atest-filtro-func {
        flex:1 1 480px;
        min-width:360px;
        max-width:760px;
    }
</style>

<div class="painel">
  <div class="painel-cabecalho"><h3>Pesquisa de Atestados</h3></div>
  <div class="painel-corpo">
    <form method="get" action="<?= site_url('recursos_humanos/atestados') ?>" id="form-rh-atest">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo atest-filtro-func"><label for="atest_func" style="display:block;margin-bottom:4px;">Funcionário</label>
          <select name="funcionario_codigo" id="atest_func" style="min-width:0;width:100%;"><option value="">Todos</option><?php foreach($funcionarios as $f): ?><option value="<?= (int)$f['codigo'] ?>" <?= ((string)$func===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;"><button type="submit" class="botao">Pesquisar</button><button type="button" class="botao secundario" id="btn-limpar-atest">Limpar</button></div>
      </div>
    </form>
    <script>(function(){var b=document.getElementById('btn-limpar-atest'); if(!b)return; b.onclick=function(){document.getElementById('atest_func').value=''; document.getElementById('form-rh-atest').submit();};})();</script>
  </div>
  <div class="tabela-wrap"><table class="tabela"><thead>
    <tr>
      <th rowspan="2">Funcionário</th>
      <th rowspan="2" class="centro">Data</th>
      <th colspan="2" class="centro">Período do Atestado</th>
      <th rowspan="2" class="centro">Dias</th>
    </tr>
    <tr>
      <th class="centro">Início</th>
      <th class="centro">Fim</th>
    </tr>
  </thead><tbody>
    <?php if(empty($registros)): ?><tr><td colspan="5" class="vazio">Nenhum atestado encontrado.</td></tr>
    <?php else: foreach($registros as $r): ?><tr>
      <td><?= html_escape($r['funcionario_nome']) ?></td>
      <td class="centro"><?= data_br($r['data_atestado']) ?></td>
      <td class="centro"><?= data_br($r['inicio']) ?></td>
      <td class="centro"><?= data_br($r['fim']) ?></td>
      <td class="centro"><?= html_escape($r['dias']) ?></td>
    </tr><?php endforeach; endif; ?>
  </tbody></table></div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/atestados'),'extra'=>array_filter(array('funcionario_codigo'=>$func)))); ?>
</div>
