<div class="painel-corpo">
    <h4 class="secao-titulo destaque">Usuários e Datas (Cadastro, Alteração e Fechamento do Orçamento)</h4>
    <div class="ficha-grade" style="margin-bottom: 18px;">
        <div class="dado">
            <div class="rotulo">Cadastro (Usuário)</div>
            <?= html_escape(isset($registro['usuario_cadastro']) && $registro['usuario_cadastro'] ? $registro['usuario_cadastro'] : '-') ?>
            <div class="ajuda">Data/Hora: <?= data_hora_br(isset($registro['data_cadastro']) ? $registro['data_cadastro'] : null) ?></div>
        </div>
        <div class="dado">
            <div class="rotulo">Última Alteração (Usuário)</div>
            <?= html_escape(isset($registro['usuario_alteracao']) && $registro['usuario_alteracao'] ? $registro['usuario_alteracao'] : '-') ?>
            <?php if (! empty($registro['data_alteracao'])): ?>
                <div class="ajuda">Data/Hora: <?= data_hora_br($registro['data_alteracao']) ?></div>
            <?php else: ?>
                <div class="ajuda">Data/Hora: -</div>
            <?php endif; ?>
        </div>
        <div class="dado">
            <div class="rotulo">Fechamento (Usuário)</div>
            <?= html_escape(isset($registro['usuario_fechamento']) && $registro['usuario_fechamento'] ? $registro['usuario_fechamento'] : '-') ?>
            <?php if (! empty($registro['data_fechamento'])): ?>
                <div class="ajuda">Data/Hora: <?= data_hora_br($registro['data_fechamento']) ?></div>
            <?php else: ?>
                <div class="ajuda">Data/Hora: -</div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    // A segunda tabela mostra apenas eventos de alteracao (nao a criacao).
    $log_alteracoes = array();
    foreach ($log as $evento) {
        if ($evento['tipo_mov'] !== 'C') {
            $log_alteracoes[] = $evento;
        }
    }

    // Monta o texto de detalhes de cada alteracao.
    $detalhes_log = function ($evento) {
        $partes = array();

        if (! empty($evento['dados'])) {
            $dados = json_decode($evento['dados'], true);

            if (is_array($dados)) {
                foreach ($dados as $chave => $valor) {
                    if ($chave === 'registro' && is_array($valor)) {
                        continue;
                    }

                    if (is_array($valor)) {
                        $valor = json_encode($valor, JSON_UNESCAPED_UNICODE);
                    }

                    if ($valor === null || $valor === '') {
                        continue;
                    }

                    $partes[] = $chave . ': ' . $valor;
                }
            }
        }

        if (empty($partes) && ! empty($evento['campo'])) {
            $anterior = $evento['valor_anterior'];
            $novo     = $evento['valor_novo'];

            if (($anterior !== null && $anterior !== '')
                || ($novo !== null && $novo !== '')) {
                $partes[] = $evento['campo'] . ': '
                    . ($anterior !== null && $anterior !== '' ? $anterior : '(vazio)')
                    . ' -> '
                    . ($novo !== null && $novo !== '' ? $novo : '(vazio)');
            } else {
                $partes[] = $evento['campo'];
            }
        }

        return empty($partes) ? '-' : implode(' | ', $partes);
    };
    ?>

    <div class="log-bloco">
        <h4 class="secao-titulo destaque">HISTÓRICO DE MANIPULAÇÃO E ALTERAÇÃO DE DADOS</h4>
        <?php if (empty($log)): ?>
            <div class="vazio-estado">Nenhum evento registrado.</div>
        <?php else: ?>
            <div class="tabela-wrap tabela-rolagem log-rolagem" id="tabela-log-eventos">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:170px">Data/Hora</th>
                        <th style="width:220px">Usuário</th>
                        <th style="width:160px">Ação</th>
                        <th>Campo</th>
                        <th>Valor Anterior</th>
                        <th>Valor Novo</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($log as $evento): ?>
                    <?php
                        $usuario_evt = ! empty($evento['usuario_nome']) ? $evento['usuario_nome'] : (! empty($evento['usuario']) ? $evento['usuario'] : '-');
                        if ($evento['tipo_mov'] === 'C') {
                            $acao_evt = 'Criação';
                            $campo_evt = '-';
                            $anterior_evt = '-';
                            $novo_evt = '-';
                        } elseif (! empty($evento['campo'])) {
                            $acao_evt = 'Alteração';
                            $campo_evt = $evento['campo'];
                            $anterior_evt = $evento['valor_anterior'] !== null && $evento['valor_anterior'] !== '' ? $evento['valor_anterior'] : '(vazio)';
                            $novo_evt = $evento['valor_novo'] !== null && $evento['valor_novo'] !== '' ? $evento['valor_novo'] : '(vazio)';
                        } else {
                            $acao_evt = 'Alteração';
                            $campo_evt = '-';
                            $anterior_evt = '-';
                            $novo_evt = '-';
                        }
                    ?>
                    <tr>
                        <td><?= data_hora_br($evento['data_mov']) ?></td>
                        <td><?= html_escape($usuario_evt) ?></td>
                        <td><?= html_escape($acao_evt) ?></td>
                        <td><?= html_escape($campo_evt) ?></td>
                        <td><?= html_escape($anterior_evt) ?></td>
                        <td><?= html_escape($novo_evt) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="log-bloco">
        <h4 class="secao-titulo destaque">HISTÓRICO DE ALTERAÇÕES</h4>
        <?php if (empty($log_alteracoes)): ?>
            <div class="vazio-estado">Nenhuma alteração registrada.</div>
        <?php else: ?>
            <div class="tabela-wrap tabela-rolagem log-rolagem" id="tabela-log-alteracoes">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:170px">Data/Hora</th>
                        <th style="width:220px">Usuário</th>
                        <th style="width:130px">Ação</th>
                        <th>Detalhes da alteração</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($log_alteracoes as $evento): ?>
                    <?php
                        $usuario_evt = ! empty($evento['usuario_nome']) ? $evento['usuario_nome'] : (! empty($evento['usuario']) ? $evento['usuario'] : '-');
                        $acao_evt = $evento['tipo_mov'] === 'C' ? 'Criação' : 'Alteração';
                        $detalhe_evt = $detalhes_log($evento);
                    ?>
                    <tr>
                        <td><?= data_hora_br($evento['data_mov']) ?></td>
                        <td><?= html_escape($usuario_evt) ?></td>
                        <td><?= html_escape($acao_evt) ?></td>
                        <td><?= nl2br(html_escape($detalhe_evt)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    // Cada tabela mostra 4 registros; o restante fica na rolagem vertical.
    function ajustarTabela(id, visiveis) {
        var wrap = document.getElementById(id);
        if ( ! wrap) { return; }

        var linhas = wrap.querySelectorAll('tbody tr');
        if ( ! linhas.length || linhas.length <= visiveis) { return; }

        function ajustar() {
            wrap.style.maxHeight = '';

            var topo = wrap.getBoundingClientRect().top;
            var fim  = linhas[visiveis - 1].getBoundingClientRect().bottom;

            var alvo = Math.ceil(fim - topo + 1);
            wrap.style.maxHeight = alvo + 'px';

            // Compensa a barra de rolagem horizontal, se aparecer.
            var sobra = linhas[visiveis - 1].getBoundingClientRect().bottom
                      - (wrap.getBoundingClientRect().top + wrap.clientHeight);

            if (sobra > 0) {
                wrap.style.maxHeight = (alvo + Math.ceil(sobra) + 1) + 'px';
            }
        }

        ajustar();
        window.addEventListener('load', ajustar);
        window.addEventListener('resize', ajustar);
    }

    ajustarTabela('tabela-log-eventos', 4);
    ajustarTabela('tabela-log-alteracoes', 4);
})();
</script>
