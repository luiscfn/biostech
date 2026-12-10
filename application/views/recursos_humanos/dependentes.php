<?php $nome=isset($filtros['nome'])?$filtros['nome']:''; $func=isset($filtros['funcionario_codigo'])?$filtros['funcionario_codigo']:''; ?>
<div class="painel">
  <div class="painel-cabecalho"><h3>Dependentes</h3></div>
  <div class="painel-corpo">
    <form method="get" action="<?= site_url('recursos_humanos/dependentes') ?>" id="form-rh-dep">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo" style="min-width:240px;flex:0 1 320px;"><label style="display:block;margin-bottom:4px;">Nome do dependente</label><input type="text" name="nome" id="dep_nome" value="<?= html_escape($nome) ?>"></div>
        <div class="campo" style="min-width:260px;flex:0 1 360px;"><label style="display:block;margin-bottom:4px;">Funcionário</label>
          <select name="funcionario_codigo" id="dep_func" style="min-width:0;width:100%;"><option value="">Todos</option><?php foreach($funcionarios as $f): ?><option value="<?= (int)$f['codigo'] ?>" <?= ((string)$func===(string)$f['codigo'])?'selected':'' ?>><?= html_escape($f['nome']) ?></option><?php endforeach; ?></select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;"><button type="submit" class="botao">Pesquisar</button><button type="button" class="botao secundario" id="btn-limpar-dep">Limpar</button></div>
      </div>
    </form>
    <script>(function(){var b=document.getElementById('btn-limpar-dep'); if(!b)return; b.onclick=function(){var f=document.getElementById('form-rh-dep'); document.getElementById('dep_nome').value=''; document.getElementById('dep_func').value=''; f.submit();};})();</script>
  </div>
  <div class="tabela-wrap"><table class="tabela"><thead><tr><th>Funcionário</th><th>Dependente</th><th>Nascimento</th><th>Grau</th></tr></thead><tbody>
    <?php if(empty($registros)): ?><tr><td colspan="4" class="vazio">Nenhum dependente encontrado.</td></tr>
    <?php else: foreach($registros as $r): ?><tr><td><?= html_escape($r['funcionario_nome']) ?></td><td><?= html_escape($r['nome']) ?></td><td><?= data_br($r['data_nascimento']) ?></td><td><?= html_escape($r['grau_parentesco']) ?></td></tr><?php endforeach; endif; ?>
  </tbody></table></div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/dependentes'),'extra'=>array_filter(array('nome'=>$nome,'funcionario_codigo'=>$func)))); ?>
</div>
