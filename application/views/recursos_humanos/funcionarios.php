<?php
$filtros = isset($filtros) ? $filtros : array();
$nome = isset($filtros['nome']) ? $filtros['nome'] : '';
$situacao = isset($filtros['situacao']) ? $filtros['situacao'] : '';
$setor = isset($filtros['setor']) ? $filtros['setor'] : '';
?>
<div class="painel">
  <div class="painel-cabecalho"><h3>Funcionários</h3></div>
  <div class="painel-corpo">
    <form method="get" action="<?= site_url('recursos_humanos/funcionarios') ?>" id="form-filtro-rh-func">
      <div class="filtros" style="flex-wrap:wrap; gap:10px 22px; align-items:flex-end;">
        <div class="campo" style="min-width:260px; flex:0 1 360px;">
          <label style="display:block;margin-bottom:4px;">Nome</label>
          <input type="text" name="nome" id="rh_nome" value="<?= html_escape($nome) ?>" placeholder="Nome do funcionário...">
        </div>
        <div class="campo" style="min-width:180px; flex:0 1 220px;">
          <label style="display:block;margin-bottom:4px;">Situação</label>
          <select name="situacao" id="rh_situacao" style="min-width:0;width:100%;">
            <option value="">Todos</option>
            <option value="ativo" <?= $situacao==='ativo'?'selected':'' ?>>Ativo</option>
            <option value="inativo" <?= $situacao==='inativo'?'selected':'' ?>>Inativo</option>
          </select>
        </div>
        <div class="campo" style="min-width:220px; flex:0 1 320px;">
          <label style="display:block;margin-bottom:4px;">Setor</label>
          <select name="setor" id="rh_setor" style="min-width:0;width:100%;">
            <option value="">Todos</option>
            <?php foreach ($setores as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= ((string)$setor===(string)$s['id'])?'selected':'' ?>><?= html_escape($s['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;">
          <button type="submit" class="botao">Pesquisar</button>
          <button type="button" class="botao secundario" id="btn-limpar-rh-func">Limpar</button>
        </div>
      </div>
    </form>
    <script>
    (function(){ var b=document.getElementById('btn-limpar-rh-func'); if(!b) return; b.addEventListener('click',function(){ var f=document.getElementById('form-filtro-rh-func'); if(!f) return; ['rh_nome','rh_situacao','rh_setor'].forEach(function(id){ var el=document.getElementById(id); if(el) el.value=''; }); f.submit(); }); })();
    </script>
  </div>
  <div class="tabela-wrap">
    <table class="tabela">
      <thead><tr><th>Cód.</th><th>Nome</th><th>Função</th><th>Setor</th><th>Admissão</th><th>Situação</th><th class="centro" style="width:120px">Ações</th></tr></thead>
      <tbody>
      <?php if (empty($registros)): ?>
        <tr><td colspan="7" class="vazio">Nenhum funcionário encontrado.</td></tr>
      <?php else: foreach($registros as $r): ?>
        <tr>
          <td><?= (int)$r['codigo'] ?></td>
          <td><strong><?= html_escape($r['nome']) ?></strong></td>
          <td><?= html_escape($r['funcao_nome'] ? $r['funcao_nome'] : '-') ?></td>
          <td><?= html_escape($r['setor_nome'] ? $r['setor_nome'] : '-') ?></td>
          <td><?= data_br($r['admissao']) ?></td>
          <td><?= !empty($r['ativo']) && $r['ativo']!=='f' ? '<span class="badge ok">Ativo</span>' : '<span class="badge erro">Inativo</span>' ?></td>
          <td class="centro"><a class="botao secundario pequeno" href="<?= site_url('recursos_humanos/funcionario/'.$r['codigo']) ?>">Editar</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php $this->load->view('layouts/paginacao', array('pag'=>$pag,'base'=>site_url('recursos_humanos/funcionarios'),'extra'=>array_filter(array('nome'=>$nome,'situacao'=>$situacao,'setor'=>$setor)))); ?>
</div>
