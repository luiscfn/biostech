<?php
/**
 * Estoque - saldos, movimentos, entradas, saidas, ajustes, catalogos
 * e fornecedores.
 *
 * Regras principais:
 *  - saldo nunca negativo (D-04);
 *  - correcao de movimento somente por estorno;
 *  - movimento gerado por Chamado/OS so pode ser estornado pelo
 *    cancelamento do encerramento.
 */
class Estoque extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('estoque_model');
        $this->load->library('auditoria');
        $this->load->library('form_validation');

        $this->titulo     = 'Estoque';
        $this->menu_ativo = 'estoque';
    }

    // ==================================================================
    // Saldos
    // ==================================================================

    public function index()
    {
        $filtros = array(
            'busca'     => trim((string) $this->input->get('busca')),
            'grupo'     => trim((string) $this->input->get('grupo')),
            'subgrupo'  => trim((string) $this->input->get('subgrupo')),
            'estante'   => trim((string) $this->input->get('estante')),
            'prateleira'=> trim((string) $this->input->get('prateleira')),
            'situacao'  => trim((string) $this->input->get('situacao')),
        );

        $pagina = (int) $this->input->get('pagina');

        $total = $this->estoque_model->total_saldos($filtros);
        $pag   = $this->paginar($total, 6, $pagina);

        $subgrupos = !empty($filtros['grupo'])
            ? $this->estoque_model->subgrupos($filtros['grupo'])
            : array();

        $prateleiras = !empty($filtros['estante'])
            ? $this->estoque_model->prateleiras_por_estante((int) $filtros['estante'])
            : array();

        $dados = array(
            'registros'   => $this->estoque_model->listar_saldos($filtros, $pag['por_pagina'], $pag['offset'], 'produto'),
            'filtros'     => $filtros,
            'ordem'       => 'produto',
            'pag'         => $pag,
            'stats'       => $this->estoque_model->stats(),
            'grupos'      => $this->estoque_model->grupos(),
            'subgrupos'   => $subgrupos,
            'estantes'    => $this->estoque_model->estantes(),
            'prateleiras' => $prateleiras,
        );

        $this->render('estoque/index', $dados);
    }

    // ==================================================================
    // Relatorios
    // ==================================================================

    public function relatorio_grupo_subgrupo()
    {
        $this->_relatorio_saldos('grupo');
    }

    public function relatorio_alfabetico()
    {
        $this->_relatorio_saldos('alfabetico');
    }

    private function _relatorio_saldos($modo)
    {
        $filtros = array(
            'busca'      => trim((string) $this->input->get('busca')),
            'grupo'      => trim((string) $this->input->get('grupo')),
            'subgrupo'   => trim((string) $this->input->get('subgrupo')),
            'estante'    => trim((string) $this->input->get('estante')),
            'prateleira' => trim((string) $this->input->get('prateleira')),
            'situacao'   => trim((string) $this->input->get('situacao')),
        );

        if ( ! in_array($filtros['situacao'], array('ativos', 'inativos', 'abaixo', 'zerado', 'saldo'), TRUE))
        {
            $filtros['situacao'] = '';
        }

        $registros = $this->estoque_model->listar_saldos($filtros, NULL, NULL, 'produto');

        if ($modo === 'alfabetico')
        {
            $normaliza = function ($txt) {
                $txt = mb_strtolower((string) $txt, 'UTF-8');
                $mapa = array(
                    'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a',
                    'é'=>'e','ê'=>'e','è'=>'e','ë'=>'e',
                    'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
                    'ó'=>'o','ô'=>'o','õ'=>'o','ò'=>'o','ö'=>'o',
                    'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
                    'ç'=>'c','ñ'=>'n',
                );
                return strtr($txt, $mapa);
            };
            usort($registros, function ($a, $b) use ($normaliza) {
                return strcmp($normaliza($a['descricao']), $normaliza($b['descricao']));
            });
        }

        $grupo_nome = '';
        foreach ($this->estoque_model->grupos() as $g)
        {
            if ((string) $g['codigo'] === $filtros['grupo']) { $grupo_nome = $g['nome']; break; }
        }

        $subgrupo_nome = '';
        if ($filtros['grupo'] !== '')
        {
            foreach ($this->estoque_model->subgrupos($filtros['grupo']) as $sg)
            {
                if ((string) $sg['codigo'] === $filtros['subgrupo']) { $subgrupo_nome = $sg['nome']; break; }
            }
        }

        $estante_nome = '';
        foreach ($this->estoque_model->estantes() as $e)
        {
            if ((string) $e['codigo'] === $filtros['estante']) { $estante_nome = $e['nome']; break; }
        }

        $prateleira_nome = '';
        if ($filtros['estante'] !== '')
        {
            foreach ($this->estoque_model->prateleiras_por_estante((int) $filtros['estante']) as $pr)
            {
                if ((string) $pr['codigo'] === $filtros['prateleira']) { $prateleira_nome = $pr['nome']; break; }
            }
        }

        $situacoes = array(
            'ativos'   => 'Somente ativos',
            'inativos' => 'Inativos',
            'abaixo'   => 'Abaixo do mínimo',
            'zerado'   => 'Saldo zero',
            'saldo'    => 'Com saldo',
        );

        $dados = array(
            'registros'       => $registros,
            'busca'           => $filtros['busca'],
            'grupo'           => $filtros['grupo'],
            'subgrupo'        => $filtros['subgrupo'],
            'estante'         => $filtros['estante'],
            'prateleira'      => $filtros['prateleira'],
            'situacao'        => $filtros['situacao'],
            'grupo_nome'      => $grupo_nome,
            'subgrupo_nome'   => $subgrupo_nome,
            'estante_nome'    => $estante_nome,
            'prateleira_nome' => $prateleira_nome,
            'situacao_nome'   => isset($situacoes[$filtros['situacao']]) ? $situacoes[$filtros['situacao']] : '',
            'titulo'          => $modo === 'alfabetico'
                ? 'Relatório de Estoque - Ordem Alfabética'
                : 'Relatório de Estoque - Grupo/Subgrupo',
        );

        $this->load->view('estoque/relatorio_estoque_' . $modo, $dados);
    }

    // ------------------------------------------------------------------

    public function ver($produto_id)
    {
        $produto = $this->estoque_model->por_produto((int) $produto_id);

        if (empty($produto))
        {
            show_404();
        }

        $dados = array(
            'produto'      => $produto,
            'movimentos'   => $this->estoque_model->movimentos_produto((int) $produto_id, 100),
            'fornecedores' => $this->estoque_model->fornecedores_do_produto((int) $produto_id),
            'inventarios'  => $this->estoque_model->inventarios_produto((int) $produto_id, 20),
        );

        $this->render('estoque/ver', $dados);
    }

    // ==================================================================
    // Movimentos
    // ==================================================================

    public function movimentos()
    {
        $filtros = array(
            'busca'     => trim((string) $this->input->get('busca')),
            'tipo'      => trim((string) $this->input->get('tipo')),
            'origem'    => trim((string) $this->input->get('origem')),
            'produto_id'=> (int) $this->input->get('produto_id'),
            'chamado'   => trim((string) $this->input->get('chamado')),
            'data_ini'  => trim((string) $this->input->get('data_ini')),
            'data_fim'  => trim((string) $this->input->get('data_fim')),
        );

        $pagina = (int) $this->input->get('pagina');
        $total  = $this->estoque_model->total_movimentos($filtros);
        $pag    = $this->paginar($total, 40, $pagina);

        $dados = array(
            'registros' => $this->estoque_model->listar_movimentos($filtros, $pag['por_pagina'], $pag['offset']),
            'filtros'   => $filtros,
            'pag'       => $pag,
        );

        $this->render('estoque/movimentos', $dados);
    }

    // ==================================================================
    // Entrada
    // ==================================================================

    public function entradas()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        $filtros = array(
            'fornecedor_id' => (int) $this->input->get('fornecedor_id'),
            'fornecedor_nome' => trim((string) $this->input->get('fornecedor_nome')),
            'documento'     => trim((string) $this->input->get('documento')),
            'data_inicio'   => trim((string) $this->input->get('data_inicio')),
            'data_fim'      => trim((string) $this->input->get('data_fim')),
        );

        $pagina = (int) $this->input->get('pagina');
        $total  = $this->estoque_model->total_lotes_movimento('entrada', $filtros);
        $pag    = $this->paginar($total, 10, $pagina);

        $this->render('estoque/entradas', array(
            'registros' => $this->estoque_model->listar_lotes_movimento('entrada', $filtros, $pag['por_pagina'], $pag['offset']),
            'filtros'   => $filtros,
            'pag'       => $pag,
        ));
    }

    public function entrada()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $modal = $this->input->get_post('modal') === '1';
        $lote  = (int) $this->input->get_post('lote');
        $suf   = $modal ? '?modal=1' : '';

        $registro = $lote > 0 ? $this->estoque_model->obter_lote_movimento($lote) : NULL;
        $itens_lote = $lote > 0 ? $this->estoque_model->itens_lote_movimento($lote) : array();

        if ($this->eh_post())
        {
            $cabecalho = array(
                'fornecedor_id'  => (int) $this->input->post('fornecedor_id'),
                'documento'      => $this->input->post('documento'),
                'observacao'     => $this->input->post('observacao'),
                'motivo'         => $this->input->post('motivo'),
                'data_movimento' => $this->input->post('data_movimento'),
            );

            // Edição de lote existente: atualiza apenas dados do cabeçalho (sem mexer no estoque).
            if ($lote > 0 && ! empty($registro))
            {
                $this->estoque_model->atualizar_cabecalho_lote($lote, $cabecalho);
                $this->auditoria->registrar('alterar', 'estoque_entrada', $lote, array(
                    'documento'  => $cabecalho['documento'],
                    'fornecedor' => $cabecalho['fornecedor_id'] ? $cabecalho['fornecedor_id'] : NULL,
                ));
                $this->flash('Entrada atualizada (lote ' . $lote . ').');
                redirect($modal ? ('estoque/entrada?modal=1&lote=' . $lote) : 'estoque/entradas');
            }

            $itens = $this->_post_itens(TRUE);

            if (empty($itens))
            {
                $this->flash('Informe pelo menos um produto com quantidade.', 'erro');
                redirect('estoque/entrada' . $suf);
            }

            $resultado = $this->estoque_model->entrada($itens, $cabecalho, $this->usuario);

            if ( ! $resultado['ok'])
            {
                $this->flash($resultado['erro'], 'erro');
                redirect('estoque/entrada' . $suf);
            }

            $this->auditoria->registrar('criar', 'estoque_entrada', $resultado['lote'], array(
                'itens'      => $resultado['itens'],
                'documento'  => $cabecalho['documento'],
                'fornecedor' => $cabecalho['fornecedor_id'] ? $cabecalho['fornecedor_id'] : NULL,
            ));

            $this->flash('Entrada registrada (lote ' . $resultado['lote'] . ', ' . $resultado['itens'] . ' item(ns)).');
            redirect($modal ? ('estoque/entrada' . $suf) : 'estoque/entradas');
        }

        $dados = array(
            'modal'    => $modal,
            'registro' => $registro,
            'itens_lote' => $itens_lote,
            'lote'     => $lote,
        );

        $this->render('estoque/entrada', $dados);
    }

    // ==================================================================
    // Saida
    // ==================================================================

    public function saidas()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        $filtros = array(
            'setor_id'        => (int) $this->input->get('setor_id'),
            'funcionario_id'  => (int) $this->input->get('funcionario_id'),
            'data_inicio'     => trim((string) $this->input->get('data_inicio')),
            'data_fim'        => trim((string) $this->input->get('data_fim')),
        );

        $pagina = (int) $this->input->get('pagina');
        $total  = $this->estoque_model->total_lotes_movimento('saida', $filtros);
        $pag    = $this->paginar($total, 10, $pagina);

        $this->render('estoque/saidas', array(
            'registros'    => $this->estoque_model->listar_lotes_movimento('saida', $filtros, $pag['por_pagina'], $pag['offset']),
            'filtros'      => $filtros,
            'setores'      => $this->estoque_model->setores(),
            'funcionarios' => $this->estoque_model->funcionarios(),
            'pag'          => $pag,
        ));
    }

    public function saida()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $modal = $this->input->get_post('modal') === '1';
        $lote  = (int) $this->input->get_post('lote');
        $suf   = $modal ? '?modal=1' : '';

        $registro = $lote > 0 ? $this->estoque_model->obter_lote_movimento($lote) : NULL;
        $itens_lote = $lote > 0 ? $this->estoque_model->itens_lote_movimento($lote) : array();

        if ($this->eh_post())
        {
            $cabecalho = array(
                'setor_id'       => (int) $this->input->post('setor_id'),
                'funcionario_id' => (int) $this->input->post('funcionario_id'),
                'documento'      => $this->input->post('documento'),
                'observacao'     => $this->input->post('observacao'),
                'motivo'         => $this->input->post('motivo'),
                'data_movimento' => $this->input->post('data_movimento'),
            );

            // Edição de lote existente: atualiza apenas dados do cabeçalho (sem mexer no estoque).
            if ($lote > 0 && ! empty($registro))
            {
                $this->estoque_model->atualizar_cabecalho_lote($lote, $cabecalho);
                $this->auditoria->registrar('alterar', 'estoque_saida', $lote, array(
                    'documento' => $cabecalho['documento'],
                    'setor'     => $cabecalho['setor_id'] ? $cabecalho['setor_id'] : NULL,
                ));
                $this->flash('Saída atualizada (lote ' . $lote . ').');
                redirect($modal ? ('estoque/saida?modal=1&lote=' . $lote) : 'estoque/saidas');
            }

            $itens = $this->_post_itens(TRUE);

            if (empty($itens))
            {
                $this->flash('Informe pelo menos um produto com quantidade.', 'erro');
                redirect('estoque/saida' . $suf);
            }

            $resultado = $this->estoque_model->saida($itens, $cabecalho, $this->usuario);

            if ( ! $resultado['ok'])
            {
                $this->flash($resultado['erro'], 'erro');
                redirect('estoque/saida' . $suf);
            }

            $this->auditoria->registrar('criar', 'estoque_saida', $resultado['lote'], array(
                'itens'     => $resultado['itens'],
                'documento' => $cabecalho['documento'],
                'setor'     => $cabecalho['setor_id'] ? $cabecalho['setor_id'] : NULL,
            ));

            $this->flash('Saída registrada (lote ' . $resultado['lote'] . ', ' . $resultado['itens'] . ' item(ns)).');
            redirect($modal ? ('estoque/saida' . $suf) : 'estoque/saidas');
        }

        $dados = array(
            'setores'      => $this->estoque_model->setores(),
            'funcionarios' => $this->estoque_model->funcionarios(),
            'modal'        => $modal,
            'registro'     => $registro,
            'itens_lote'   => $itens_lote,
            'lote'         => $lote,
        );

        $this->render('estoque/saida', $dados);
    }

    // ==================================================================
    // Ajuste / inventario
    // ==================================================================
    // ==================================================================
    // Inventário (multi-itens)
    // ==================================================================

    public function inventarios()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        $filtros = array(
            'data_inicio' => trim((string) $this->input->get('data_inicio')),
            'data_fim'    => trim((string) $this->input->get('data_fim')),
            'status'      => trim((string) $this->input->get('status')),
            'funcionario_contagem_id' => (int) $this->input->get('funcionario_contagem_id'),
            'funcionario_lancamento_id' => (int) $this->input->get('funcionario_lancamento_id'),
        );
        $pagina = (int) $this->input->get('pagina');
        $total  = $this->estoque_model->total_inventarios($filtros);
        $pag    = $this->paginar($total, 10, $pagina);

        $this->render('estoque/inventarios', array(
            'registros'    => $this->estoque_model->listar_inventarios($filtros, $pag['por_pagina'], $pag['offset']),
            'filtros'      => $filtros,
            'funcionarios' => $this->estoque_model->funcionarios(),
            'pag'          => $pag,
        ));
    }

    public function inventario($id = NULL)
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $id = (int) $id;
        if ($id <= 0) $id = (int) $this->input->get_post('id');

        if ($this->eh_post())
        {
            $dados = array(
                'data' => $this->input->post('data'),
                'observacao' => $this->input->post('observacao'),
                'funcionario_contagem_id' => $this->input->post('funcionario_contagem_id'),
                'funcionario_lancamento_id' => $this->input->post('funcionario_lancamento_id'),
            );
            $id = $this->estoque_model->salvar_inventario($id, $dados, $this->usuario);
            $this->flash('Inventário salvo.');
            redirect('estoque/inventario/' . $id);
        }

        $registro = $id > 0 ? $this->estoque_model->obter_inventario($id) : NULL;
        $itens = $id > 0 ? $this->estoque_model->itens_inventario($id) : array();

        $this->render('estoque/inventario', array(
            'registro'     => $registro,
            'itens'        => $itens,
            'funcionarios' => $this->estoque_model->funcionarios(),
            'id'           => $id,
        ));
    }

    public function inventario_item_add()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $id = (int) $this->input->post('inventario_id');
        $produto_id = (int) $this->input->post('produto_id');
        $qtd = (int) $this->input->post('quantidade_contada');

        $res = $this->estoque_model->adicionar_item_inventario($id, $produto_id, $qtd);
        if ( ! $res['ok'])
        {
            $this->flash($res['erro'], 'erro');
        }
        else
        {
            $this->flash('Produto adicionado ao inventário.');
        }
        redirect('estoque/inventario/' . $id);
    }

    public function inventario_item_remover()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $id = (int) $this->input->post('inventario_id');
        $produto_id = (int) $this->input->post('produto_id');
        $this->estoque_model->remover_item_inventario($id, $produto_id);
        $this->flash('Item removido do inventário.');
        redirect('estoque/inventario/' . $id);
    }

    public function inventario_confirmar()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $id = (int) $this->input->post('inventario_id');

        $inventario = $this->estoque_model->obter_inventario($id);
        if (empty($inventario))
        {
            $this->flash('Inventário não encontrado.', 'erro');
            redirect('estoque/inventarios');
            return;
        }

        $erros = array();
        if (empty($inventario['data']))
        {
            $erros[] = 'Data da contagem';
        }
        if (empty($inventario['funcionario_contagem_id']))
        {
            $erros[] = 'Funcionário que realizou a contagem';
        }
        if (empty($inventario['funcionario_lancamento_id']))
        {
            $erros[] = 'Funcionário que lançou o inventário';
        }

        $itens = $this->estoque_model->itens_inventario($id);
        if (empty($itens))
        {
            $erros[] = 'Pelo menos um produto lançado no inventário';
        }

        if ( ! empty($erros))
        {
            $this->flash('Para fechar o inventário é obrigatório informar: ' . implode(', ', $erros) . '.', 'erro');
            redirect('estoque/inventario/' . $id);
            return;
        }

        $res = $this->estoque_model->confirmar_inventario($id, $this->usuario);
        if ( ! $res['ok'])
        {
            $this->flash($res['erro'], 'erro');
        }
        else
        {
            $this->auditoria->registrar('criar', 'estoque_inventario', $id, array('status' => 'fechado'));
            $this->flash('Invent?rio confirmado e estoque ajustado.');
        }
        redirect('estoque/inventario/' . $id);
    }

    public function ajuste()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $modal = $this->input->get_post('modal') === '1';
        $suf   = $modal ? '&modal=1' : '';

        if ($this->eh_post())
        {
            $produto_id = (int) $this->input->post('produto_id');
            $contada    = $this->input->post('quantidade_contada');
            $motivo     = $this->input->post('motivo');
            $data       = $this->input->post('data');

            if ($produto_id <= 0)
            {
                $this->flash('Selecione o produto para ajustar.', 'erro');
                redirect('estoque/ajuste' . ($modal ? '?modal=1' : ''));
            }

            $resultado = $this->estoque_model->ajustar($produto_id, $contada, $motivo, $this->usuario, $data);

            if ( ! $resultado['ok'])
            {
                $this->flash($resultado['erro'], 'erro');
                redirect('estoque/ajuste?produto_id=' . $produto_id . $suf);
            }

            $this->auditoria->registrar('alterar', 'estoque_inventario', $resultado['inventario_id'], array(
                'produto_id' => $produto_id,
                'diferenca'  => $resultado['diferenca'],
                'saldo'      => $resultado['saldo'],
                'motivo'     => $motivo,
            ));

            if ($resultado['diferenca'] === 0)
            {
                $this->flash('Contagem registrada sem diferença de saldo.');
            }
            else
            {
                $sinal = $resultado['diferenca'] > 0 ? '+' : '';
                $this->flash('Ajuste registrado: ' . $sinal . $resultado['diferenca'] . ' unidade(s). Novo saldo: ' . $resultado['saldo'] . '.');
            }

            redirect($modal ? 'estoque/ajuste?produto_id=' . $produto_id . $suf : 'estoque/ver/' . $produto_id);
        }

        $produto_id = (int) $this->input->get('produto_id');
        $produto    = $produto_id > 0 ? $this->estoque_model->por_produto($produto_id) : NULL;

        $dados = array(
            'produto'    => $produto,
            'inventarios'=> $this->estoque_model->listar_inventarios(30, 0),
            'modal'      => $modal,
        );

        $this->render('estoque/ajuste', $dados);
    }

    // ==================================================================
    // Troca de produtos (legado F_TROCA_PRODUTO_01)
    // ==================================================================

    public function troca_produtos()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ($this->eh_post())
        {
            $id_fica = (int) $this->input->post('cod_prod_fica');
            $id_sai  = (int) $this->input->post('cod_prod_sai');
            $apagar  = ($this->input->post('apagar_base') || $this->input->post('apagar_destino')) ? TRUE : FALSE;

            $resultado = $this->estoque_model->trocar_produtos($id_fica, $id_sai, $apagar, $this->usuario);

            if ( ! $resultado['ok'])
            {
                $this->flash($resultado['erro'], 'erro');
                redirect('estoque/troca_produtos?cod_prod_fica=' . $id_fica . '&cod_prod_sai=' . $id_sai);
            }

            $this->auditoria->registrar('alterar', 'produto_troca', $id_fica, array(
                'produto_base_id'    => $id_fica,
                'produto_destino_id' => $id_sai,
                'apagado_destino'    => $resultado['apagado'] ? 1 : 0,
                'saldo_final'        => $resultado['saldo_final'],
            ));

            $msg = 'Troca efetuada com sucesso. Todas as referências do produto Base ' . $id_sai
                 . ' foram transferidas para o produto Destino ' . $id_fica . '.';
            if ($resultado['apagado'])
            {
                $msg .= ' O produto Base ' . $id_sai . ' foi apagado do cadastro.';
            }
            $msg .= ' Saldo final do produto Destino é: ' . numero_br($resultado['saldo_final']) . '.';

            $this->flash($msg);
            redirect('estoque/troca_produtos?cod_prod_fica=' . $id_fica);
        }

        $id_fica = (int) $this->input->get('cod_prod_fica');
        $id_sai  = (int) $this->input->get('cod_prod_sai');

        $dados = array(
            'produto_fica' => $id_fica > 0 ? $this->estoque_model->por_produto($id_fica) : NULL,
            'produto_sai'  => $id_sai  > 0 ? $this->estoque_model->por_produto($id_sai)  : NULL,
        );

        $this->render('estoque/troca_produtos', $dados);
    }

    // ==================================================================
    // Movimentos do produto (modal)
    // ==================================================================

    public function movimentos_produto($produto_id)
    {
        $produto = $this->estoque_model->por_produto((int) $produto_id);

        if ( ! $produto)
        {
            show_404();
        }

        $dados = array(
            'produto'    => $produto,
            'movimentos' => $this->estoque_model->listar_movimentos(array('produto_id' => (int) $produto_id), 200, 0),
            'modal'      => $this->input->get_post('modal') === '1',
        );

        $this->titulo = 'Movimentos do Produto';
        $this->render('estoque/movimentos_produto', $dados);
    }

    // ==================================================================
    // Estorno
    // ==================================================================

    public function estornar($movimento_id)
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));
        $modal = $this->input->get_post('modal') === '1';

        if ( ! $this->eh_post())
        {
            redirect('estoque/movimentos' . ($modal ? '?modal=1' : ''));
        }

        $motivo = trim((string) $this->input->post('motivo'));
        $voltar = (string) $this->input->post('voltar');

        $resultado = $this->estoque_model->estornar((int) $movimento_id, $motivo, $this->usuario);

        if ( ! $resultado['ok'])
        {
            $this->flash($resultado['erro'], 'erro');
        }
        else
        {
            $this->auditoria->registrar('alterar', 'estoque_movimento', $movimento_id, array(
                'estorno' => $resultado['movimento'],
                'motivo'  => $motivo,
            ));

            $this->flash('Movimento estornado pelo lancamento #' . $resultado['movimento'] . '.');
        }

        if ($voltar !== '' && strpos($voltar, 'estoque/') === 0)
        {
            redirect($voltar);
        }

        redirect('estoque/movimentos' . ($modal ? '?modal=1' : ''));
    }

    // ==================================================================
    // Catalogos
    // ==================================================================

    public function catalogos()
    {
        $tipo = (string) $this->input->get('tipo');

        $tipos = array('grupos', 'subgrupos', 'estantes', 'prateleiras');

        if ( ! in_array($tipo, $tipos, TRUE))
        {
            $tipo = 'grupos';
        }

        $grupo = trim((string) $this->input->get('grupo'));
        $estante = trim((string) $this->input->get('estante'));

        $dados = array(
            'tipo'                  => $tipo,
            'tipos'                 => $tipos,
            'grupo'                 => $grupo,
            'estante'               => $estante,
            'registros'             => $this->_registros_catalogo($tipo, $grupo, $estante),
            'grupos'                => $this->estoque_model->grupos(),
            'estantes'              => $this->estoque_model->estantes(),
            'proximo_codigo_grupo'  => $this->estoque_model->proximo_codigo_grupo(),
            'proximos_codigos_subgrupos' => $this->estoque_model->proximos_codigos_subgrupos(),
        );

        $this->render('estoque/catalogos', $dados);
    }

    // ------------------------------------------------------------------

    public function catalogo_salvar()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ( ! $this->eh_post())
        {
            redirect('estoque/catalogos');
        }

        $tipo   = (string) $this->input->post('tipo');
        $dados  = $this->_post_catalogo($tipo);
        $resultado = $this->estoque_model->salvar_catalogo($tipo, $dados);

        if ( ! $resultado['ok'])
        {
            $this->flash($resultado['erro'], 'erro');
        }
        else
        {
            $this->auditoria->registrar('alterar', 'estoque_catalogo', $tipo, $dados);
            $this->flash('Cadastro salvo com sucesso.');
        }

        redirect('estoque/catalogos?tipo=' . urlencode($this->_tipo_plural($tipo)) . $this->_query_grupo($dados));
    }

    // ------------------------------------------------------------------

    public function catalogo_excluir()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ( ! $this->eh_post())
        {
            redirect('estoque/catalogos');
        }

        $tipo  = (string) $this->input->post('tipo');
        $chaves = $this->_post_catalogo($tipo);

        $resultado = $this->estoque_model->excluir_catalogo($tipo, $chaves, $this->usuario);

        if ( ! $resultado['ok'])
        {
            $this->flash($resultado['erro'], 'erro');
        }
        else
        {
            $this->auditoria->registrar('excluir', 'estoque_catalogo', $tipo, $chaves);
            $this->flash('Cadastro excluído.');
        }

        redirect('estoque/catalogos?tipo=' . urlencode($this->_tipo_plural($tipo)) . $this->_query_grupo($chaves));
    }

    // ==================================================================
    // Fornecedores
    // ==================================================================

    public function fornecedores()
    {
        $busca  = trim((string) $this->input->get('busca'));
        $pagina = (int) $this->input->get('pagina');

        $total = $this->estoque_model->total_fornecedores($busca);
        $pag   = $this->paginar($total, 25, $pagina);

        $dados = array(
            'registros' => $this->estoque_model->listar_fornecedores($busca, $pag['por_pagina'], $pag['offset']),
            'busca'     => $busca,
            'pag'       => $pag,
        );

        $this->render('estoque/fornecedores', $dados);
    }

    // ------------------------------------------------------------------

    public function fornecedor($codigo = NULL)
    {
        $codigo = (int) $codigo;
        $registro = $codigo > 0 ? $this->estoque_model->fornecedor($codigo) : NULL;

        if ($codigo > 0 && empty($registro))
        {
            show_404();
        }

        $dados = array(
            'registro' => $registro,
            'produtos' => $registro ? $this->estoque_model->produtos_do_fornecedor($codigo) : array(),
        );

        $this->render('estoque/fornecedor', $dados);
    }

    // ------------------------------------------------------------------

    public function fornecedor_salvar()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ( ! $this->eh_post())
        {
            redirect('estoque/fornecedores');
        }

        $dados = array(
            'codigo'             => $this->input->post('codigo'),
            'razao_social'       => $this->input->post('razao_social'),
            'nome_fantasia'      => $this->input->post('nome_fantasia'),
            'inscricao_estadual' => $this->input->post('inscricao_estadual'),
            'cnpj'               => $this->input->post('cnpj'),
            'endereco'           => $this->input->post('endereco'),
            'numero'             => $this->input->post('numero'),
            'complemento'        => $this->input->post('complemento'),
            'bairro'             => $this->input->post('bairro'),
            'cidade'             => $this->input->post('cidade'),
            'cep'                => $this->input->post('cep'),
            'uf'                 => $this->input->post('uf'),
            'fone'               => $this->input->post('fone'),
            'fax'                => $this->input->post('fax'),
            'email'              => $this->input->post('email'),
            'contato'            => $this->input->post('contato'),
            'ponto_referencia'   => $this->input->post('ponto_referencia'),
            'ativo'              => $this->input->post('ativo'),
        );

        $resultado = $this->estoque_model->salvar_fornecedor($dados);

        if ( ! $resultado['ok'])
        {
            $this->flash($resultado['erro'], 'erro');
            redirect('estoque/fornecedor/' . (int) $dados['codigo']);
        }

        $this->auditoria->registrar($dados['codigo'] ? 'alterar' : 'criar', 'fornecedor', $resultado['codigo'], array(
            'razao_social' => $dados['razao_social'],
        ));

        $this->flash('Fornecedor salvo com sucesso.');
        redirect('estoque/fornecedor/' . $resultado['codigo']);
    }

    // ------------------------------------------------------------------

    public function fornecedor_vincular()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ( ! $this->eh_post())
        {
            redirect('estoque/fornecedores');
        }

        $fornecedor = (int) $this->input->post('fornecedor_codigo');
        $resultado  = $this->estoque_model->vincular_produto_fornecedor(
            $fornecedor,
            (int) $this->input->post('produto_id'),
            $this->input->post('codigo_fornecedor'),
            $this->input->post('nome_fornecedor'),
            $this->input->post('preco_venda')
        );

        if ( ! $resultado['ok'])
        {
            $this->flash($resultado['erro'], 'erro');
        }
        else
        {
            $this->auditoria->registrar('criar', 'produto_fornecedor', $fornecedor, array(
                'produto_id' => (int) $this->input->post('produto_id'),
            ));
            $this->flash('Produto vinculado ao fornecedor.');
        }

        redirect('estoque/fornecedor/' . $fornecedor);
    }

    // ------------------------------------------------------------------

    public function fornecedor_desvincular()
    {
        $this->exigir_perfil(array(PERFIL_ADMIN, PERFIL_GESTOR));

        if ( ! $this->eh_post())
        {
            redirect('estoque/fornecedores');
        }

        $fornecedor = (int) $this->input->post('fornecedor_codigo');
        $produto_id = (int) $this->input->post('produto_id');

        $this->estoque_model->desvincular_produto_fornecedor($fornecedor, $produto_id);
        $this->auditoria->registrar('excluir', 'produto_fornecedor', $fornecedor, array('produto_id' => $produto_id));

        $this->flash('Vinculo removido.');
        redirect('estoque/fornecedor/' . $fornecedor);
    }

    // ==================================================================
    // Autocomplete (JSON)
    // ==================================================================

    public function buscar_produtos()
    {
        $termo = trim((string) $this->input->get('termo'));
        $excluir_id = (int) $this->input->get('excluir_id');
        $lista = $termo === '' ? array() : $this->estoque_model->buscar_produtos($termo, 25, $excluir_id);

        $this->_json($lista);
    }

    // ------------------------------------------------------------------

    public function buscar_fornecedores()
    {
        $termo = trim((string) $this->input->get('termo'));
        $lista = $termo === '' ? array() : $this->estoque_model->buscar_fornecedores($termo, 25);

        $this->_json($lista);
    }

    // ==================================================================
    // Helpers
    // ==================================================================

    /**
     * Itens de entrada/saida vindos de arrays paralelos.
     */
    private function _post_itens($com_custo = FALSE)
    {
        $ids    = $this->input->post('produto_id');
        $qtds   = $this->input->post('quantidade');
        $custos = $this->input->post('custo');

        $ids    = is_array($ids) ? $ids : array();
        $qtds   = is_array($qtds) ? $qtds : array();
        $custos = is_array($custos) ? $custos : array();

        $itens = array();

        foreach ($ids as $i => $produto_id)
        {
            $produto_id = (int) $produto_id;
            $qtd        = isset($qtds[$i]) ? (int) $qtds[$i] : 0;

            if ($produto_id <= 0 || $qtd <= 0)
            {
                continue;
            }

            $itens[] = array(
                'produto_id'     => $produto_id,
                'quantidade'     => $qtd,
                'custo_unitario' => $com_custo && isset($custos[$i]) ? $custos[$i] : NULL,
            );
        }

        return $itens;
    }

    // ------------------------------------------------------------------

    private function _post_catalogo($tipo)
    {
        return array(
            'codigo'          => $this->input->post('codigo'),
            'nome'            => $this->input->post('nome'),
            'percentual_venda'=> $this->input->post('percentual_venda'),
            'grupo_codigo'    => $this->input->post('grupo_codigo'),
            'estante_codigo'  => $this->input->post('estante_codigo'),
        );
    }

    // ------------------------------------------------------------------

    private function _registros_catalogo($tipo, $grupo, $estante = NULL)
    {
        switch ($tipo)
        {
            case 'subgrupos':
                return $this->estoque_model->subgrupos($grupo);
            case 'posicoes':
                return $this->estoque_model->posicoes();
            case 'estantes':
                return $this->estoque_model->estantes();
            case 'prateleiras':
                return $this->estoque_model->prateleiras($estante);
            case 'finalidades':
                return $this->estoque_model->finalidades();
            case 'grupos':
            default:
                return $this->estoque_model->grupos();
        }
    }

    // ------------------------------------------------------------------

    private function _tipo_plural($tipo)
    {
        $mapa = array(
            'grupo'      => 'grupos',
            'subgrupo'   => 'subgrupos',
            'posicao'    => 'posicoes',
            'estante'    => 'estantes',
            'prateleira' => 'prateleiras',
            'finalidade' => 'finalidades',
        );

        return isset($mapa[$tipo]) ? $mapa[$tipo] : 'grupos';
    }

    // ------------------------------------------------------------------

    private function _query_grupo($dados)
    {
        $grupo = isset($dados['grupo_codigo']) ? trim((string) $dados['grupo_codigo']) : '';

        return $grupo !== '' ? '&grupo=' . urlencode($grupo) : '';
    }

    // ------------------------------------------------------------------

    private function _json($dados)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($dados));
    }
}
