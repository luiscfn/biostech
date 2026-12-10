<?php $func=isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:''; ?>
<div class="painel">
  <div class="painel-cabecalho"><h3>Férias</h3></div>
  <div class="painel-corpo">
    <form method="get" action="<?= site_url('recursos_humanos/ferias') ?>" id="form-rh-ferias">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo" style="min-width:260px;flex:0 1 360px;"><label style="display:block;margin-bottom:4px;">Funcionário</label>
          <select name="funcionario_codigo" id="ferias_func" style="min-width:0;width:100%;"><option value="">Todos</option><?php foreach($funcionarios as $f): ?><option value="<?= (int)$f['codigo'] ?>" <?= ((string)$func===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;"><button type="submit" class="botao">Pesquisar</button><button type="button" class="botao secundario" id="btn-limpar-ferias">Limpar</button></div>
      </div>
    </form>
    <script>(function(){var b=document.getElementById('btn-limpar-ferias'); if(!b)return; b.onclick=function(){document.getElementById('ferias_func').value=''; document.getElementById('form-rh-ferias').submit();};})();</script>
  </div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Funcionário</th><th>Início</th><th>Fim</th><th>Dias</th><th>Aquisitivo</th><th>Concessivo</th></tr></thead><tbody>
    <?php if(empty($registros)): ?><tr><td colspan="6" class="vazio">Nenhum registro de férias encontrado.</td></tr>
    <?php else: foreach($registros as $r): ?><tr>
      <td><?= html_escape($r['funcionario_nome']) ?></td>
      <td><?= data_br($r['inicio']) ?></td><td><?= data_br($r['fim']) ?></td><td><?= html_escape($r['dias']) ?></td>
      <td><?= data_br($r['aquisitivo_inicio']) ?> a <?= data_br($r['aquisitivo_fim']) ?></td>
      <td><?= data_br($r['concessivo_inicio']) ?> a <?= data_br($r['concessivo_fim']) ?></td>
    </tr><?php endforeach; endif; ?>
  </tbody></table></div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/ferias'),'extra'=>array_filter(array('funcionario_codigo'=>$func)))); ?>
</div>
