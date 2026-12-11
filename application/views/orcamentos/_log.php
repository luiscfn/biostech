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

    <h4 class="secao-titulo destaque">HISTÓRICO DE MANIPULAÇÃO E ALTERAÇÃO DE DADOS</h4>
    <?php if (empty($log)): ?>
        <div class="vazio-estado">Nenhum evento registrado.</div>
    <?php else: ?>
        <div class="tabela-wrap">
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
                <?php if (! empty($evento['dados'])): ?>
                    <?php $dados = json_decode($evento['dados'], true); ?>
                    <?php if (is_array($dados)): ?>
                        <?php
                            $partes = array();
                            foreach ($dados as $chave => $valor) {
                                if ($chave === 'registro' && is_array($valor)) { continue; }
                                if (is_array($valor)) { $valor = json_encode($valor, JSON_UNESCAPED_UNICODE); }
                                $partes[] = $chave . ': ' . $valor;
                            }
                        ?>
                        <?php if (! empty($partes)): ?>
                        <tr>
                            <td colspan="6" class="ajuda" style="padding-left:12px;">Detalhes: <?= html_escape(implode(' | ', $partes)) ?></td>
                        </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
