<div class="painel">
  <div class="painel-cabecalho"><h3>Relatórios - Recursos Humanos</h3></div>
  <div class="painel-corpo">
    <p class="ajuda" style="margin-top:0">Resumo do módulo de RH importado do Access. Relatórios detalhados podem ser expandidos conforme necessidade.</p>
    <div class="cartoes" style="margin-top:16px">
      <div class="cartao"><span class="rotulo">Funcionários cadastrados</span><strong><?= (int)$resumo['funcionarios'] ?></strong></div>
      <div class="cartao"><span class="rotulo">Funcionários ativos</span><strong><?= (int)$resumo['ativos'] ?></strong></div>
      <div class="cartao"><span class="rotulo">Dependentes</span><strong><?= (int)$resumo['dependentes'] ?></strong></div>
      <div class="cartao"><span class="rotulo">Registros de férias</span><strong><?= (int)$resumo['ferias'] ?></strong></div>
      <div class="cartao"><span class="rotulo">Atestados</span><strong><?= (int)$resumo['atestados'] ?></strong></div>
    </div>
    <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
      <a class="botao secundario" href="<?= site_url('recursos_humanos/funcionarios') ?>">Listar Funcionários</a>
      <a class="botao secundario" href="<?= site_url('recursos_humanos/dependentes') ?>">Listar Dependentes</a>
      <a class="botao secundario" href="<?= site_url('recursos_humanos/ferias') ?>">Listar Férias</a>
      <a class="botao secundario" href="<?= site_url('recursos_humanos/atestados') ?>">Listar Atestados</a>
    </div>
  </div>
</div>
