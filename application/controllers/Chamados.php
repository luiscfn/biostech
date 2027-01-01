<?php
/**
 * Chamados - Chamados e Ordens de Servico.
 *
 * Telas: pesquisa, ficha com abas, status, encerramento, reabertura,
 * geracao cruzada Chamado <-> OS, impressao e autocomplete.
 */
class Chamados extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('chamado_model');
        $this->load->model('dominio_model');
        $this->load->model('cliente_model');
        $this->load->library('form_validation');

        $this->titulo     = 'Chamados / OS';
        $this->menu_ativo = 'chamados';
    }

    // ==================================================================
    // Pesquisa
    // ==================================================================

    public function index()
    {
        $filtros = array(
            'cliente'     => trim((string) $this->input->get('cliente')),
            'equipamento' => trim((string) $this->input->get('equipamento')),
            'numero'      => trim((string) $this->input->get('numero')),
            'help_desk'   => trim((string) $this->input->get('help_desk')),
            'categoria'   => (string) $this->input->get('categoria'),
            'orcamento'   => trim((string) $this->input->get('orcamento')),
            'status'      => (string) $this->input->get('status'),
            'situacao'    => (string) $this->input->get('situacao'),
            'nota_fiscal' => trim((string) $this->input->get('nota_fiscal')),
            'de'          => (string) $this->input->get('de'),
            'ate'         => (string) $this->input->get('ate'),
        );

        $pagina = (int) $this->input->get('pagina');
        $total  = $this->chamado_model->total($filtros);
        $pag    = $this->paginar($total, 6, $pagina);

        $dados = array(
            'registros'  => $this->chamado_model->listar($filtros, $pag['por_pagina'], $pag['offset']),
            'filtros'    => $filtros,
            'pag'        => $pag,
            'status'     => $this->dominio_model->opcoes('status_os'),
            'situacoes'  => $this->dominio_model->opcoes('situacao_os'),
        );

        $this->render('chamados/index', $dados);
    }

    // ==================================================================
    // Ficha
    // ==================================================================

    public function ver($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        $aba = (string) $this->input->get('aba');
        $abas = array('dados', 'cliente', 'equipamento', 'atendimento', 'defeitos', 'intervencoes',
                      'pecas', 'servicos', 'contatos', 'financeiro', 'encerramento', 'historico');

        if ( ! in_array($aba, $abas, TRUE))
        {
            $aba = 'dados';
        }

        $dados = $this->dados_ficha($registro);
        $dados['aba'] = $aba;
        $dados['cliente_impedimento'] = $aba === 'cliente'
            ? $this->chamado_model->pode_alterar_cliente($numero)
            : NULL;

        $this->render('chamados/ver', $dados);
    }

    // ------------------------------------------------------------------

    /**
     * Dados comuns da ficha (todas as abas carregadas de uma vez).
     */
    private function dados_ficha($registro)
    {
        $numero = $registro['numero'];
        $equipamento = $this->chamado_model->equipamento($numero);

        return array(
            'registro'      => $registro,
            'equipamento'   => $equipamento,
            'equipamento_cadastro' => $this->chamado_model->equipamento_cadastro(
                isset($equipamento['equipamento_serie']) ? $equipamento['equipamento_serie'] : NULL
            ),
            'atendimento'   => $this->chamado_model->atendimento($numero),
            'intervencoes'  => $this->chamado_model->intervencoes($numero),
            'pecas'         => $this->chamado_model->pecas($numero),
            'servicos'      => $this->chamado_model->servicos($numero),
            'contatos'      => $this->chamado_model->contatos($numero),
            'plano'         => $this->chamado_model->plano($numero),
            'parcelas'      => $this->chamado_model->parcelas($numero),
            'contas'        => $this->chamado_model->contas_receber($numero),
            'eventos'       => $this->chamado_model->eventos($numero),
            'log'           => $this->chamado_model->log($numero),
            'tecnicos'      => $this->tecnicos(),
            'dominios'      => $this->mosaico_dominios(),
            'status_opcoes' => $this->chamado_model->status_mudanca(),
            'situacoes'     => $this->dominio_model->opcoes('situacao_os'),
            'total_previsto'=> $this->chamado_model->total_encerramento($numero),
        );
    }

    // ==================================================================
    // Inclusao / alteracao
    // ==================================================================

    public function novo()
    {
        if ($this->eh_post())
        {
            $dados = $this->_post_chamado();

            $this->form_validation->set_rules('categoria', 'Categoria', 'trim|required|in_list[Chamado,Ordem Serviço]');
            $this->form_validation->set_rules('cliente_id', 'Cliente', 'trim|required|integer');
            $this->form_validation->set_rules('data_abertura', 'Data de Abertura', 'trim|required');
            $this->form_validation->set_rules('status_codigo', 'Status', 'trim|required|integer');
            $this->form_validation->set_rules('situacao_codigo', 'Situação Atual', 'trim|required|integer');

            if ($this->form_validation->run())
            {
                $numero = $this->chamado_model->criar($dados, $this->usuario);

                if ($numero)
                {
                    $this->flash('Registro ' . $numero . ' criado com sucesso.');
                    redirect('chamados/ver/' . $numero);
                }

                $this->flash('Não foi possível criar o registro. Verifique os dados.', 'danger');
            }
        }

        $dados = array(
            'registro'  => array(),
            'dominios'  => $this->mosaico_dominios(),
            'tecnicos'  => $this->tecnicos(),
            'categorias'=> array('Chamado', 'Ordem Serviço'),
        );

        $this->render('chamados/form', $dados);
    }

    // ------------------------------------------------------------------

    public function editar($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        $modal = $this->input->get_post('modal') === '1';

        if ($this->eh_post())
        {
            $dados = $this->_post_chamado();

            $this->form_validation->set_rules('categoria', 'Categoria', 'trim|required|in_list[Chamado,Ordem Serviço]');
            $this->form_validation->set_rules('cliente_id', 'Cliente', 'trim|required|integer');
            $this->form_validation->set_rules('data_abertura', 'Data de Abertura', 'trim|required');
            $this->form_validation->set_rules('status_codigo', 'Status', 'trim|required|integer');
            $this->form_validation->set_rules('situacao_codigo', 'Situação Atual', 'trim|required|integer');

            if ($this->form_validation->run())
            {
                $ok = $this->chamado_model->alterar($numero, $dados, $this->usuario);

                if ($ok)
                {
                    // O formulario tambem edita equipamento e atendimento.
                    $this->chamado_model->salvar_equipamento($numero, array(
                        'equipamento_serie'    => $this->input->post('equipamento_serie'),
                        'solicitante'          => $this->input->post('solicitante'),
                        'contato'              => $this->input->post('contato'),
                        'local_atendimento'    => $this->input->post('local_atendimento'),
                    ), $this->usuario);

                    $this->chamado_model->salvar_atendimento($numero, array(
                        'prioridade_codigo' => $this->chamado_model->inteiro_ou_nulo($this->input->post('prioridade_codigo')),
                        'solicitante'       => $this->input->post('solicitante'),
                        'contato'           => $this->input->post('contato'),
                        'local_atendimento' => $this->input->post('local_atendimento'),
                    ), $this->usuario);

                    $this->flash('Dados atualizados.');
                    redirect($modal ? 'chamados/editar/' . $numero . '?modal=1' : 'chamados/ver/' . $numero);
                }

                $this->flash('Registro encerrado não pode ser alterado.', 'danger');
            }
        }

        // Completa a ficha com equipamento e atendimento para o formulario.
        $registro = array_merge(
            $registro,
            $this->chamado_model->equipamento($numero),
            $this->chamado_model->atendimento($numero)
        );

        $this->render('chamados/form', array(
            'registro'  => $registro,
            'dominios'  => $this->mosaico_dominios(),
            'tecnicos'  => $this->tecnicos(),
            'categorias'=> array('Chamado', 'Ordem Serviço'),
            'modal'     => $modal,
        ));
    }

    // ==================================================================
    // Aba Equipamento / Atendimento
    // ==================================================================

    public function equipamento($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=equipamento');
        }

        $dados = array();

        foreach (array(
            'equipamento_serie', 'tipo_garantia_codigo', 'acessorios',
            'lista_equipamento', 'patrimonio', 'nota_fiscal_chegada',
        ) as $campo)
        {
            $dados[$campo] = $this->input->post($campo);
        }

        $dados['equipamento_serie'] = $this->chamado_model->nullify($dados['equipamento_serie']);
        $dados['tipo_garantia_codigo'] = $this->chamado_model->inteiro_ou_nulo($dados['tipo_garantia_codigo']);

        $ok = $this->chamado_model->salvar_equipamento($numero, $dados, $this->usuario);

        $this->flash($ok ? 'Equipamento atualizado.' : 'Não foi possível salvar o equipamento.', $ok ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=equipamento');
    }

    // ------------------------------------------------------------------

    public function excluir_equipamento($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=equipamento');
        }

        $r = $this->chamado_model->excluir_equipamento($numero, $this->usuario);

        $this->flash($r['ok'] ? 'Equipamento excluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=equipamento');
    }

    // ------------------------------------------------------------------

    public function atendimento($numero)
    {
        $registro = $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=atendimento');
        }

        $dados = array();

        foreach (array(
            'atendimento_data', 'atendimento_hora',
            'solucao_data', 'solucao_hora', 'devolucao_data',
            'devolucao_hora', 'tecnico_atendimento_id', 'tecnico_abertura_id',
            'tecnico_conclusao_id',
            'responsavel_entrega', 'responsavel_recebimento', 'quem_devolveu',
            'quem_recebeu', 'prioridade_codigo',
            'contato', 'fone_contato', 'solicitante', 'fone_solicitante',
            'local_atendimento',
        ) as $campo)
        {
            $dados[$campo] = $this->input->post($campo);
        }

        foreach (array('tecnico_atendimento_id', 'tecnico_abertura_id', 'tecnico_conclusao_id',
                       'responsavel_recebimento', 'quem_devolveu',
                       'prioridade_codigo') as $campo)
        {
            $dados[$campo] = $this->chamado_model->inteiro_ou_nulo($dados[$campo]);
        }

        $ok = $this->chamado_model->salvar_atendimento($numero, $dados, $this->usuario);

        // Data/hora de abertura editadas na aba Atendimento (tabela principal).
        $data_abertura = trim((string) $this->input->post('data_abertura'));
        $hora_abertura = trim((string) $this->input->post('hora_abertura'));

        if ($data_abertura !== ''
            && ($data_abertura !== (string) $registro['data_abertura']
                || substr($hora_abertura, 0, 5) !== substr((string) $registro['hora_abertura'], 0, 5)))
        {
            $this->chamado_model->alterar($numero, array(
                'data_abertura' => $data_abertura,
                'hora_abertura' => $hora_abertura !== '' ? $hora_abertura : NULL,
            ), $this->usuario);
        }

        $this->flash($ok ? 'Atendimento atualizado.' : 'Não foi possível salvar o atendimento.', $ok ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=atendimento');
    }

    // ------------------------------------------------------------------

    public function excluir_atendimento($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=atendimento');
        }

        $r = $this->chamado_model->excluir_atendimento($numero, $this->usuario);

        $this->flash($r['ok'] ? 'Atendimento excluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=atendimento');
    }

    // ==================================================================
    // Defeitos
    // ==================================================================

    public function defeitos($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=defeitos');
        }

        $ok = $this->chamado_model->alterar($numero, array(
            'defeito_relatado'   => $this->input->post('defeito_relatado'),
            'defeito_constatado' => $this->input->post('defeito_constatado'),
            'servico_executado'  => $this->input->post('servico_executado'),
            'observacao'         => $this->input->post('observacao'),
        ), $this->usuario);

        $this->flash(
            $ok ? 'Defeitos atualizados.' : 'Não foi possível salvar. Registro encerrado não pode ser alterado.',
            $ok ? 'success' : 'danger'
        );

        redirect('chamados/ver/' . $numero . '?aba=defeitos');
    }

    // ------------------------------------------------------------------

    public function excluir_defeitos($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=defeitos');
        }

        $r = $this->chamado_model->excluir_defeitos($numero, $this->usuario);

        $this->flash($r['ok'] ? 'Defeitos excluídos.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=defeitos');
    }

    // ==================================================================
    // Cliente
    // ==================================================================

    public function alterar_cliente($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=cliente');
        }

        $check = $this->chamado_model->pode_alterar_cliente($numero);

        if ( ! $check['ok'])
        {
            $this->flash($check['motivo'], 'danger');
            redirect('chamados/ver/' . $numero . '?aba=cliente');
        }

        $cliente_id = (int) $this->input->post('cliente_id');

        if ($cliente_id <= 0 || ! $this->cliente_model->por_id($cliente_id))
        {
            $this->flash('Selecione um cliente válido.', 'danger');
            redirect('chamados/ver/' . $numero . '?aba=cliente');
        }

        $ok = $this->chamado_model->alterar($numero, array('cliente_id' => $cliente_id), $this->usuario);

        $this->flash($ok ? 'Cliente alterado.' : 'Não foi possível alterar o cliente.', $ok ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=cliente');
    }

    // ==================================================================
    // Status
    // ==================================================================

    public function status($numero)
    {
        $registro = $this->_exigir_registro($numero);

        if ($this->eh_post())
        {
            $r = $this->chamado_model->mudar_status(
                $numero,
                $this->input->post('status_codigo'),
                $this->input->post('situacao_codigo'),
                array(
                    'tecnico_atendimento_id' => $this->input->post('tecnico_atendimento_id'),
                    'atendimento_hora_fim'   => $this->input->post('atendimento_hora_fim'),
                ),
                $this->usuario
            );

            $this->flash($r['ok'] ? 'Status alterado.' : $r['erro'], $r['ok'] ? 'success' : 'danger');

            if ($r['ok'])
            {
                redirect('chamados/ver/' . $numero);
            }
        }

        $this->render('chamados/status', array(
            'registro'      => $registro,
            'status_opcoes' => $this->chamado_model->status_mudanca(),
            'situacoes'     => $this->dominio_model->opcoes('situacao_os'),
            'tecnicos'      => $this->tecnicos(),
            'atendimento'   => $this->chamado_model->atendimento($numero),
            'dominios'      => $this->mosaico_dominios(),
        ));
    }

    // ==================================================================
    // Encerramento / reabertura
    // ==================================================================

    public function encerrar($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=encerramento');
        }

        $r = $this->chamado_model->encerrar($numero, $this->_dados_encerramento($numero), $this->usuario);

        if ($r['ok'])
        {
            $msg = 'Encerramento efetuado. Total ' . moeda_br($r['total']) . '.';

            if ( ! empty($r['foi_cr']))
            {
                $msg .= ' Enviado para o Contas a Receber.';
            }

            if ( ! empty($r['baixa']['ignoradas']))
            {
                $msg .= ' ' . $r['baixa']['ignoradas'] . ' peça(s) sem saldo não baixada(s).';
            }

            $this->flash($msg);
            redirect('chamados/ver/' . $numero);
        }

        $this->flash($r['erro'], 'danger');
        redirect('chamados/ver/' . $numero . '?aba=encerramento');
    }

    // ------------------------------------------------------------------

    public function gerar_recibo($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=encerramento');
        }

        $r = $this->chamado_model->gerar_recibo($numero, $this->_dados_encerramento($numero), $this->usuario);

        if ($r['ok'])
        {
            $this->flash('Recibo nº ' . $r['numero_recibo'] . ' gerado.');
        }
        else
        {
            $this->flash($r['erro'], 'danger');
        }

        redirect('chamados/ver/' . $numero . '?aba=encerramento');
    }

    // ------------------------------------------------------------------

    public function recibo($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        $plano = $this->chamado_model->plano($numero);

        if (empty($plano['numero_recibo']))
        {
            $this->flash('Gere o recibo antes de abri-lo.', 'danger');
            redirect('chamados/ver/' . $numero . '?aba=encerramento');
        }

        $this->load->view('chamados/recibo', array(
            'registro'  => $registro,
            'plano'     => $plano,
            'parcelas'  => $this->chamado_model->parcelas($numero),
            'pecas'     => $this->chamado_model->pecas($numero),
            'servicos'  => $this->chamado_model->servicos($numero),
            'total'     => $this->chamado_model->total_encerramento($numero),
            'dominios'  => $this->mosaico_dominios(),
        ));
    }

    // ------------------------------------------------------------------

    public function reabrir($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero);
        }

        $r = $this->chamado_model->reabrir($numero, $this->input->post('motivo'), $this->usuario);

        $this->flash($r['ok'] ? 'Registro reaberto.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero);
    }

    // ------------------------------------------------------------------

    public function cancelar_encerramento($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero);
        }

        $r = $this->chamado_model->cancelar_encerramento($numero, $this->usuario);

        $this->flash($r['ok'] ? 'Encerramento cancelado. Contas a Receber canceladas.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero);
    }

    // ==================================================================
    // Geracao cruzada
    // ==================================================================

    public function gerar($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero);
        }

        $r = $this->chamado_model->gerar_par($numero, $this->usuario);

        if ($r['ok'])
        {
            $this->flash($r['categoria'] . ' ' . $r['numero'] . ' gerado(a).');
            redirect('chamados/ver/' . $r['numero']);
        }

        $this->flash($r['erro'], 'danger');
        redirect('chamados/ver/' . $numero);
    }

    // ==================================================================
    // Intervencoes
    // ==================================================================

    public function intervencoes($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=intervencoes');
        }

        $r = $this->chamado_model->adicionar_intervencao($numero, array(
            'data_movimento' => $this->input->post('data_movimento'),
            'hora_movimento' => $this->input->post('hora_movimento'),
            'hora_inicio'    => $this->input->post('hora_inicio'),
            'hora_fim'       => $this->input->post('hora_fim'),
            'tecnico_executou_id' => $this->input->post('tecnico_executou_id'),
            'descricao'      => $this->input->post('descricao'),
            'resolveu'       => $this->input->post('resolveu'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Intervenção registrada.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=intervencoes');
    }

    // ------------------------------------------------------------------

    public function alterar_intervencao($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=intervencoes');
        }

        $r = $this->chamado_model->atualizar_intervencao($numero, (int) $id, array(
            'data_movimento' => $this->input->post('data_movimento'),
            'hora_movimento' => $this->input->post('hora_movimento'),
            'hora_inicio'    => $this->input->post('hora_inicio'),
            'hora_fim'       => $this->input->post('hora_fim'),
            'tecnico_executou_id' => $this->input->post('tecnico_executou_id'),
            'descricao'      => $this->input->post('descricao'),
            'resolveu'       => $this->input->post('resolveu'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Intervenção alterada.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=intervencoes');
    }

    // ------------------------------------------------------------------

    public function excluir_intervencao($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=intervencoes');
        }

        $r = $this->chamado_model->excluir_intervencao($numero, (int) $id, $this->usuario);

        $this->flash($r['ok'] ? 'Intervenção excluída.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=intervencoes');
    }

    // ==================================================================
    // Pecas
    // ==================================================================

    public function pecas($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=pecas');
        }

        $r = $this->chamado_model->adicionar_peca($numero, array(
            'produto_id'     => $this->input->post('produto_id'),
            'quantidade'     => $this->input->post('quantidade'),
            'valor_unitario' => $this->input->post('valor_unitario'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Peça incluída.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=pecas');
    }

    // ------------------------------------------------------------------

    public function alterar_peca($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=pecas');
        }

        $r = $this->chamado_model->atualizar_peca($numero, (int) $id, array(
            'produto_id'     => $this->input->post('produto_id'),
            'quantidade'     => $this->input->post('quantidade'),
            'valor_unitario' => $this->input->post('valor_unitario'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Peça alterada.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=pecas');
    }

    // ------------------------------------------------------------------

    public function excluir_peca($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=pecas');
        }

        $r = $this->chamado_model->excluir_peca($numero, (int) $id, $this->usuario);

        $this->flash($r['ok'] ? 'Peça excluída.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=pecas');
    }

    // ------------------------------------------------------------------

    public function baixar_estoque($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=pecas');
        }

        $r = $this->chamado_model->baixar_estoque($numero, $this->usuario, TRUE);

        $msg = $r['baixadas'] . ' peça(s) baixada(s) do estoque.';

        if ( ! empty($r['ignoradas']))
        {
            $msg .= ' ' . $r['ignoradas'] . ' ignorada(s): ' . implode(' | ', $r['avisos']);
        }

        $this->flash($msg, empty($r['ignoradas']) ? 'success' : 'warning');
        redirect('chamados/ver/' . $numero . '?aba=pecas');
    }

    // ==================================================================
    // Servicos
    // ==================================================================

    public function servicos($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=servicos');
        }

        $r = $this->chamado_model->adicionar_servico($numero, array(
            'tipo'           => $this->input->post('tipo'),
            'descricao'      => $this->input->post('descricao'),
            'quantidade'     => $this->input->post('quantidade'),
            'valor_unitario' => $this->input->post('valor_unitario'),
            'concluido'      => $this->input->post('concluido'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Serviço incluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=servicos');
    }

    // ------------------------------------------------------------------

    public function alterar_servico($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=servicos');
        }

        $r = $this->chamado_model->atualizar_servico($numero, (int) $id, array(
            'descricao' => $this->input->post('descricao'),
            'concluido' => $this->input->post('concluido'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Serviço alterado.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=servicos');
    }

    // ------------------------------------------------------------------

    public function excluir_servico($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=servicos');
        }

        $r = $this->chamado_model->excluir_servico($numero, (int) $id, $this->usuario);

        $this->flash($r['ok'] ? 'Serviço excluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=servicos');
    }

    // ------------------------------------------------------------------

    public function concluir_servico($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=servicos');
        }

        $r = $this->chamado_model->concluir_servico($numero, (int) $id, $this->usuario);

        $this->flash($r['ok'] ? 'Serviço concluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=servicos');
    }

    // ==================================================================
    // Contatos
    // ==================================================================

    public function contatos($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=contatos');
        }

        $r = $this->chamado_model->adicionar_contato($numero, array(
            'data_movimento'       => $this->input->post('data_movimento'),
            'hora_movimento'       => $this->input->post('hora_movimento'),
            'descricao'            => $this->input->post('descricao'),
            'contato'              => $this->input->post('contato'),
            'proximo_contato_data' => $this->input->post('proximo_contato_data'),
            'proximo_contato_hora' => $this->input->post('proximo_contato_hora'),
            'concluido'            => $this->input->post('concluido'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Contato registrado.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=contatos');
    }

    // ------------------------------------------------------------------

    public function alterar_contato($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=contatos');
        }

        $r = $this->chamado_model->atualizar_contato($numero, (int) $id, array(
            'data_movimento'       => $this->input->post('data_movimento'),
            'hora_movimento'       => $this->input->post('hora_movimento'),
            'descricao'            => $this->input->post('descricao'),
            'contato'              => $this->input->post('contato'),
            'proximo_contato_data' => $this->input->post('proximo_contato_data'),
            'proximo_contato_hora' => $this->input->post('proximo_contato_hora'),
            'concluido'            => $this->input->post('concluido'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Contato alterado.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=contatos');
    }

    // ------------------------------------------------------------------

    public function excluir_contato($numero, $id)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=contatos');
        }

        $r = $this->chamado_model->excluir_contato($numero, (int) $id, $this->usuario);

        $this->flash($r['ok'] ? 'Contato excluído.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=contatos');
    }

    // ==================================================================
    // Financeiro
    // ==================================================================

    public function financeiro($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=financeiro');
        }

        $r = $this->chamado_model->emite_parcelas($numero, array(
            'valor_total'                => $this->input->post('valor_total'),
            'quantidade_parcelas'        => $this->input->post('quantidade_parcelas'),
            'data_emissao'               => $this->input->post('data_emissao'),
            'primeiro_vencimento'        => $this->input->post('primeiro_vencimento'),
            'intervalo_dias'             => $this->input->post('intervalo_dias'),
            'condicao_pagamento_codigo'  => $this->input->post('condicao_pagamento_codigo'),
            'forma_recebimento_codigo'   => $this->input->post('forma_recebimento_codigo'),
            'documento_codigo'           => $this->input->post('documento_codigo'),
            'cliente_nota_id'            => $this->input->post('cliente_nota_id'),
        ), $this->usuario);

        $this->flash($r['ok'] ? 'Plano de parcelas atualizado.' : $r['erro'], $r['ok'] ? 'success' : 'danger');
        redirect('chamados/ver/' . $numero . '?aba=financeiro');
    }

    // ------------------------------------------------------------------

    /**
     * Custo final do servico (valores da aba Financeiro, exceto material).
     */
    public function custos($numero)
    {
        $this->_exigir_registro($numero);

        if ( ! $this->eh_post())
        {
            redirect('chamados/ver/' . $numero . '?aba=financeiro');
        }

        $dados = array();

        foreach (array('valor_servico', 'valor_mao_obra', 'material_fixacao',
                       'acrescimo_custo', 'valor_imposto', 'valor_desconto') as $campo)
        {
            $dados[$campo] = $this->chamado_model->dinheiro(
                moeda_para_float((string) $this->input->post($campo))
            );
        }

        $ok = $this->chamado_model->alterar($numero, $dados, $this->usuario);

        if ($ok)
        {
            $post = $this->input->post();
            $plano = array();

            foreach (array(
                'condicao_pagamento_codigo',
                'forma_recebimento_codigo',
                'documento_codigo',
                'valor_total',
                'quantidade_parcelas',
                'data_emissao',
                'primeiro_vencimento',
                'intervalo_dias',
            ) as $campo)
            {
                if (array_key_exists($campo, $post))
                {
                    $plano[$campo] = $post[$campo];
                }
            }

            if ( ! empty($plano))
            {
                $ok = $this->chamado_model->salvar_condicoes_pagamento($numero, $plano);
            }
        }

        $this->flash(
            $ok ? 'Custos atualizados.' : 'Não foi possível salvar. Registro encerrado não pode ser alterado.',
            $ok ? 'success' : 'danger'
        );

        redirect('chamados/ver/' . $numero . '?aba=financeiro');
    }

    // ==================================================================
    // Impressao
    // ==================================================================

    public function imprimir($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        $dados = $this->dados_ficha($registro);
        $dados['titulo'] = 'OS ' . $numero;

        $this->load->view('chamados/imprimir', $dados);
    }

    // ------------------------------------------------------------------

    public function dados_modal($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        $this->load->view('chamados/_dados', array('registro' => $registro));
    }

    // ==================================================================
    // Autocomplete (JSON)
    // ==================================================================

    public function buscar_clientes()
    {
        $termo = trim((string) $this->input->get('termo'));
        $lista = $termo === '' ? array() : $this->chamado_model->buscar_clientes($termo);

        $this->_json($lista);
    }

    // ------------------------------------------------------------------

    public function buscar_equipamentos()
    {
        $termo = trim((string) $this->input->get('termo'));
        $lista = $termo === '' ? array() : $this->chamado_model->buscar_equipamentos($termo);

        $this->_json($lista);
    }

    // ------------------------------------------------------------------

    public function buscar_produtos()
    {
        $termo   = trim((string) $this->input->get('termo'));
        $cliente = (int) $this->input->get('cliente');
        $lista   = $termo === '' ? array() : $this->chamado_model->buscar_produtos($termo, 20, $cliente);

        $this->_json($lista);
    }

    // ==================================================================
    // Helpers
    // ==================================================================

    private function _dados_encerramento($numero)
    {
        $post = $this->input->post();
        $registro = $this->chamado_model->por_numero($numero);
        $plano = $this->chamado_model->plano($numero);
        $at = $this->chamado_model->atendimento($numero);

        $valor = function ($campo, $atual) use ($post) {
            if (array_key_exists($campo, $post))
            {
                return $post[$campo];
            }

            return ($atual === NULL) ? '' : $atual;
        };

        $data_vencimento = ! empty($plano['data_vencimento_base']) ? $plano['data_vencimento_base'] : '';

        $solucao_data = (array_key_exists('solucao_data', $post) && trim((string) $post['solucao_data']) !== '')
            ? $post['solucao_data']
            : ( ! empty($at['solucao_data']) ? $at['solucao_data'] : $data_vencimento);

        $solucao_hora = (array_key_exists('solucao_hora', $post) && trim((string) $post['solucao_hora']) !== '')
            ? $post['solucao_hora']
            : ( ! empty($at['solucao_hora']) ? $at['solucao_hora'] : date('H:i'));

        $tem_material = array_key_exists('tem_material_trabalho', $post)
            ? strtoupper(trim((string) $post['tem_material_trabalho'])) === 'S'
            : ( ! empty($plano['tem_material_trabalho']) && bd_bool($plano['tem_material_trabalho']));

        $material_devolvido = array_key_exists('material_devolvido', $post)
            ? strtoupper(trim((string) $post['material_devolvido'])) === 'S'
            : ( ! empty($plano['material_devolvido']) && bd_bool($plano['material_devolvido']));

        if ( ! $tem_material)
        {
            $material_devolvido = FALSE;
        }

        return array(
            'valor_mao_obra'             => $valor('valor_mao_obra', $registro['valor_mao_obra']),
            'material_fixacao'           => $valor('material_fixacao', $registro['material_fixacao']),
            'acrescimo_custo'            => $valor('acrescimo_custo', $registro['acrescimo_custo']),
            'valor_imposto'              => $valor('valor_imposto', $registro['valor_imposto']),
            'valor_desconto'             => $valor('valor_desconto', $registro['valor_desconto']),
            'data_emissao'               => ! empty($plano['data_emissao']) ? $plano['data_emissao'] : '',
            'data_vencimento'            => $data_vencimento,
            'forma_recebimento_codigo'   => ! empty($plano['forma_recebimento_codigo']) ? $plano['forma_recebimento_codigo'] : '',
            'documento_codigo'           => ! empty($plano['documento_codigo']) ? $plano['documento_codigo'] : '',
            'condicao_pagamento_codigo'  => ! empty($plano['condicao_pagamento_codigo']) ? $plano['condicao_pagamento_codigo'] : '',
            'tem_material_trabalho'      => $tem_material,
            'material_devolvido'         => $material_devolvido,
            'solucao_data'               => $solucao_data,
            'solucao_hora'               => $solucao_hora,
        );
    }

    // ------------------------------------------------------------------

    private function _post_chamado()
    {
        return array(
            'categoria'            => $this->input->post('categoria'),
            'cliente_id'           => (int) $this->input->post('cliente_id'),
            'data_abertura'        => $this->input->post('data_abertura'),
            'hora_abertura'        => $this->input->post('hora_abertura'),
            'status_codigo'        => (int) $this->input->post('status_codigo'),
            'situacao_codigo'      => (int) $this->input->post('situacao_codigo'),
            'equipamento_serie'    => $this->input->post('equipamento_serie'),
            'solicitante'          => $this->input->post('solicitante'),
            'local_atendimento'    => $this->input->post('local_atendimento'),
            'contato'              => $this->input->post('contato'),
            'prioridade_codigo'    => $this->input->post('prioridade_codigo'),
            'defeito_relatado'     => $this->input->post('defeito_relatado'),
            'observacao'           => $this->input->post('observacao'),
        );
    }

    // ------------------------------------------------------------------

    private function _exigir_registro($numero)
    {
        $registro = $this->chamado_model->por_numero($numero);

        if (empty($registro))
        {
            show_404();
        }

        return $registro;
    }

    // ------------------------------------------------------------------

    private function tecnicos()
    {
        $sql = "SELECT DISTINCT funcionario_id AS id, nome
                  FROM " . T_USUARIOS . "
                 WHERE ativo AND funcionario_id IS NOT NULL
                 ORDER BY nome";

        return $this->db->query($sql)->result_array();
    }

    // ------------------------------------------------------------------

    private function mosaico_dominios()
    {
        return array(
            'status_os'          => $this->dominio_model->mapa('status_os'),
            'situacao_os'        => $this->dominio_model->mapa('situacao_os'),
            'tipo_garantia'      => $this->dominio_model->mapa('tipo_garantia'),
            'prioridade'         => $this->dominio_model->mapa('prioridade'),
            'segmento'           => $this->dominio_model->mapa('segmento'),
            'forma_recebimento'  => $this->dominio_model->mapa('forma_recebimento'),
            'condicao_pagamento' => $this->dominio_model->mapa('condicao_pagamento'),
            'documento'          => $this->dominio_model->mapa('documento'),
            'tipo_pagamento'     => $this->dominio_model->mapa('tipo_pagamento'),
        );
    }

    // ------------------------------------------------------------------

    private function _json($dados)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($dados));
    }
}
