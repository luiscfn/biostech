<?php
class Recursos_humanos extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('recursos_humanos_model', 'rh');
        $this->load->model('setor_model');
        $this->load->model('dominio_model');
        $this->titulo = 'Recursos Humanos';
        $this->menu_ativo = 'recursos_humanos';
    }

    private function _render_sub($sub, $view, $dados = array())
    {
        $this->menu_sub = $sub;
        $dados['menu_sub'] = $sub;
        $this->render($view, $dados);
    }

    public function index()
    {
        $this->_render_sub('', 'recursos_humanos/index', array(
            'resumo' => $this->rh->resumo(),
            'dependentes_por_parentesco' => $this->rh->dependentes_por_parentesco(),
        ));
    }

    public function funcionarios()
    {
        $filtros = array(
            'nome' => trim((string)$this->input->get('nome')),
            'situacao' => trim((string)$this->input->get('situacao')),
            'setor' => trim((string)$this->input->get('setor')),
        );
        $pagina = (int)$this->input->get('pagina');
        $total = $this->rh->total_funcionarios($filtros);
        $pag = $this->paginar($total, 10, $pagina);

        $this->_render_sub('funcionarios', 'recursos_humanos/funcionarios', array(
            'registros' => $this->rh->listar_funcionarios($filtros, $pag['por_pagina'], $pag['offset']),
            'filtros' => $filtros,
            'setores' => $this->setor_model->opcoes(),
            'pag' => $pag,
        ));
    }

    public function funcionario($codigo = null)
    {
        $codigo = (int)$codigo;
        $registro = $this->rh->obter_funcionario($codigo);
        if (empty($registro)) { show_404(); return; }

        if ($this->input->server('REQUEST_METHOD') === 'POST')
        {
            $ativo = $this->input->post('ativo') ? true : false;
            $funcao_codigo_raw = trim((string)$this->input->post('funcao_codigo'));
            $funcao_codigo = ($funcao_codigo_raw !== '' && (int)$funcao_codigo_raw > 0) ? (int)$funcao_codigo_raw : null;
            $funcao_nome = $funcao_codigo ? $this->dominio_model->nome('funcao', $funcao_codigo) : null;
            $setor_codigo_raw = trim((string)$this->input->post('setor_codigo'));
            $setor_codigo = ($setor_codigo_raw !== '' && (int)$setor_codigo_raw > 0) ? (int)$setor_codigo_raw : null;

            $dados = array(
                'nome' => strtoupper(trim((string)$this->input->post('nome'))),
                'nome_abreviado' => trim((string)$this->input->post('nome_abreviado')),
                'ativo' => $ativo ? 'true' : 'false',
                'funcao_codigo' => $funcao_codigo,
                'funcao_nome' => $funcao_nome,
                'setor_codigo' => $setor_codigo,
                'categoria' => trim((string)$this->input->post('categoria')),
                'admissao' => $this->_data_ou_null($this->input->post('admissao')),
                'demissao' => $this->_data_ou_null($this->input->post('demissao')),
                'data_assinatura_carteira' => $this->_data_ou_null($this->input->post('data_assinatura_carteira')),
                'salario_carteira' => $this->_num_ou_null($this->input->post('salario_carteira')),
                'gratificacao' => $this->_num_ou_null($this->input->post('gratificacao')),
                'salario_total' => $this->_num_ou_null($this->input->post('salario_total')),
                'qtde_passagem' => $this->_num_ou_null($this->input->post('qtde_passagem')),
                'passcard' => $this->_num_ou_null($this->input->post('passcard')),
                'cpf' => trim((string)$this->input->post('cpf')),
                'rg' => trim((string)$this->input->post('rg')),
                'pis' => trim((string)$this->input->post('pis')),
                'carteira_profissional' => trim((string)$this->input->post('carteira_profissional')),
                'serie_carteira' => trim((string)$this->input->post('serie_carteira')),
                'titulo_eleitor' => trim((string)$this->input->post('titulo_eleitor')),
                'reservista' => trim((string)$this->input->post('reservista')),
                'data_nascimento' => $this->_data_ou_null($this->input->post('data_nascimento')),
                'estado_civil' => trim((string)$this->input->post('estado_civil')),
                'conjuge' => trim((string)$this->input->post('conjuge')),
                'pai' => trim((string)$this->input->post('pai')),
                'mae' => trim((string)$this->input->post('mae')),
                'qtde_filhos' => trim((string)$this->input->post('qtde_filhos')) !== '' ? (int)$this->input->post('qtde_filhos') : null,
                'endereco' => trim((string)$this->input->post('endereco')),
                'numero' => trim((string)$this->input->post('numero')),
                'bairro' => trim((string)$this->input->post('bairro')),
                'cep' => trim((string)$this->input->post('cep')),
                'fone' => trim((string)$this->input->post('fone')),
                'celular' => trim((string)$this->input->post('celular')),
                'banco' => trim((string)$this->input->post('banco')),
                'agencia' => trim((string)$this->input->post('agencia')),
                'conta' => trim((string)$this->input->post('conta')),
                'observacao' => trim((string)$this->input->post('observacao')),
                'motivo_demissao' => trim((string)$this->input->post('motivo_demissao')),
            );

            if ($dados['nome'] === '')
            {
                $this->flash('Informe o nome do funcionário.', 'danger');
                redirect('recursos_humanos/funcionario/'.$codigo); return;
            }

            $this->rh->salvar_funcionario($codigo, $dados);
            $this->flash('Funcionário atualizado com sucesso.', 'success');
            redirect('recursos_humanos/funcionario/'.$codigo);
            return;
        }

        $this->_render_sub('funcionarios', 'recursos_humanos/funcionario_form', array(
            'registro' => $registro,
            'setores' => $this->setor_model->opcoes(),
            'funcoes' => $this->dominio_model->opcoes('funcao'),
            'planos_saude' => $this->rh->listar_planos_saude(),
            'parentescos' => $this->rh->listar_parentescos(),
            'dependentes' => $this->rh->listar_dependentes(array('funcionario_codigo'=>$codigo), 100, 0),
            'ferias' => $this->rh->listar_ferias(array('funcionario_codigo'=>$codigo), 100, 0),
            'atestados' => $this->rh->listar_atestados(array('funcionario_codigo'=>$codigo), 100, 0),
            'planos_funcionario' => $this->rh->listar_planos_funcionario($codigo),
        ));
    }

    public function ferias_salvar()
    {
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $id = (int)$this->input->post('id');
        $atual = $id > 0 ? $this->rh->obter_ferias($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-ferias'
            : 'recursos_humanos/ferias';

        if ($funcionario_codigo === 0)
        {
            $this->flash('Funcionário não informado.', 'danger');
            redirect($retorno); return;
        }

        $dias_raw = trim((string)$this->input->post('dias'));
        $dados = array(
            'funcionario_codigo' => $funcionario_codigo,
            'aquisitivo_inicio' => $this->_data_ou_null($this->input->post('aquisitivo_inicio')),
            'aquisitivo_fim' => $this->_data_ou_null($this->input->post('aquisitivo_fim')),
            'concessivo_inicio' => $this->_data_ou_null($this->input->post('concessivo_inicio')),
            'concessivo_fim' => $this->_data_ou_null($this->input->post('concessivo_fim')),
            'inicio' => $this->_data_ou_null($this->input->post('inicio')),
            'fim' => $this->_data_ou_null($this->input->post('fim')),
            'dias' => $dias_raw !== '' ? (int)$dias_raw : null,
        );

        if ($id > 0)
        {
            $this->rh->atualizar_ferias($id, $dados);
            $this->flash('Férias alteradas com sucesso.', 'success');
        }
        else
        {
            $this->rh->criar_ferias($dados);
            $this->flash('Férias incluídas com sucesso.', 'success');
        }

        redirect($retorno);
    }

    public function ferias_excluir($id = null)
    {
        $id = (int)($this->input->post('id') ? $this->input->post('id') : $id);
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $atual = $id > 0 ? $this->rh->obter_ferias($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        if ($id > 0)
        {
            $this->rh->excluir_ferias($id);
            $this->flash('Férias excluídas com sucesso.', 'success');
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-ferias'
            : 'recursos_humanos/ferias';
        redirect($retorno);
    }

    public function atestados_salvar()
    {
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $id = (int)$this->input->post('id');
        $atual = $id > 0 ? $this->rh->obter_atestado($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-atestados'
            : 'recursos_humanos/atestados';

        if ($funcionario_codigo === 0)
        {
            $this->flash('Funcionário não informado.', 'danger');
            redirect($retorno); return;
        }

        $dias_raw = trim((string)$this->input->post('dias'));
        $dados = array(
            'funcionario_codigo' => $funcionario_codigo,
            'data_atestado' => $this->_data_ou_null($this->input->post('data_atestado')),
            'inicio' => $this->_data_ou_null($this->input->post('inicio')),
            'fim' => $this->_data_ou_null($this->input->post('fim')),
            'dias' => $dias_raw !== '' ? (int)$dias_raw : null,
        );

        if ($id > 0)
        {
            $this->rh->atualizar_atestado($id, $dados);
            $this->flash('Atestado alterado com sucesso.', 'success');
        }
        else
        {
            $this->rh->criar_atestado($dados);
            $this->flash('Atestado incluído com sucesso.', 'success');
        }

        redirect($retorno);
    }

    public function atestados_excluir($id = null)
    {
        $id = (int)($this->input->post('id') ? $this->input->post('id') : $id);
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $atual = $id > 0 ? $this->rh->obter_atestado($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        if ($id > 0)
        {
            $this->rh->excluir_atestado($id);
            $this->flash('Atestado excluído com sucesso.', 'success');
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-atestados'
            : 'recursos_humanos/atestados';
        redirect($retorno);
    }

    public function dependente_salvar()
    {
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $id = (int)$this->input->post('id');
        $dep_atual = $id > 0 ? $this->rh->obter_dependente($id) : null;

        if ($funcionario_codigo === 0 && $dep_atual)
        {
            $funcionario_codigo = (int)$dep_atual['funcionario_codigo'];
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-dependentes'
            : 'recursos_humanos/dependentes';

        $nome = trim((string)$this->input->post('nome'));
        if ($nome === '')
        {
            $this->flash('Informe o nome do dependente.', 'danger');
            redirect($retorno); return;
        }

        if ($funcionario_codigo === 0)
        {
            $this->flash('Funcionário não informado.', 'danger');
            redirect($retorno); return;
        }

        $dados = array(
            'funcionario_codigo' => $funcionario_codigo,
            'nome' => $nome,
            'data_nascimento' => $this->_data_ou_null($this->input->post('data_nascimento')),
            'grau_parentesco' => trim((string)$this->input->post('grau_parentesco')),
        );

        if ($id > 0)
        {
            $this->rh->atualizar_dependente($id, $dados);
            $this->flash('Dependente alterado com sucesso.', 'success');
        }
        else
        {
            $this->rh->criar_dependente($dados);
            $this->flash('Dependente incluído com sucesso.', 'success');
        }

        redirect($retorno);
    }

    public function dependente_excluir($id = null)
    {
        $id = (int)($this->input->post('id') ? $this->input->post('id') : $id);
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $dep = $id > 0 ? $this->rh->obter_dependente($id) : null;

        if ($funcionario_codigo === 0 && $dep)
        {
            $funcionario_codigo = (int)$dep['funcionario_codigo'];
        }

        if ($id > 0)
        {
            $this->rh->excluir_dependente($id);
            $this->flash('Dependente excluído com sucesso.', 'success');
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-dependentes'
            : 'recursos_humanos/dependentes';
        redirect($retorno);
    }

    public function dependentes()
    {
        $filtros = array(
            'nome'=>trim((string)$this->input->get('nome')),
            'funcionario_codigo'=>trim((string)$this->input->get('funcionario_codigo')),
        );
        $pagina=(int)$this->input->get('pagina');
        $total=$this->rh->total_dependentes($filtros);
        $pag=$this->paginar($total,10,$pagina);

        $this->_render_sub('dependentes','recursos_humanos/dependentes',array(
            'registros'=>$this->rh->listar_dependentes($filtros,$pag['por_pagina'],$pag['offset']),
            'filtros'=>$filtros,
            'pag'=>$pag,
            'funcionarios'=>$this->rh->opcoes_funcionarios(false),
        ));
    }

    public function ferias()
    {
        $filtros=array('funcionario_codigo'=>trim((string)$this->input->get('funcionario_codigo')));
        $pagina=(int)$this->input->get('pagina');
        $total=$this->rh->total_ferias($filtros);
        $pag=$this->paginar($total,10,$pagina);

        $this->_render_sub('ferias','recursos_humanos/ferias',array(
            'registros'=>$this->rh->listar_ferias($filtros,$pag['por_pagina'],$pag['offset']),
            'filtros'=>$filtros,
            'pag'=>$pag,
            'funcionarios'=>$this->rh->opcoes_funcionarios(false),
        ));
    }

    public function atestados()
    {
        $filtros=array('funcionario_codigo'=>trim((string)$this->input->get('funcionario_codigo')));
        $pagina=(int)$this->input->get('pagina');
        $total=$this->rh->total_atestados($filtros);
        $pag=$this->paginar($total,10,$pagina);

        $this->_render_sub('atestados','recursos_humanos/atestados',array(
            'registros'=>$this->rh->listar_atestados($filtros,$pag['por_pagina'],$pag['offset']),
            'filtros'=>$filtros,
            'pag'=>$pag,
            'funcionarios'=>$this->rh->opcoes_funcionarios(false),
        ));
    }

    public function beneficios()
    {
        $filtros=array('funcionario_codigo'=>trim((string)$this->input->get('funcionario_codigo')));
        $pagina=(int)$this->input->get('pagina');
        $total=$this->rh->total_funcionario_beneficios($filtros);
        $pag=$this->paginar($total,10,$pagina);

        $this->_render_sub('beneficios','recursos_humanos/beneficios',array(
            'catalogo'=>$this->rh->listar_beneficios(),
            'registros'=>$this->rh->listar_funcionario_beneficios($filtros,$pag['por_pagina'],$pag['offset']),
            'filtros'=>$filtros,
            'pag'=>$pag,
            'funcionarios'=>$this->rh->opcoes_funcionarios(false),
        ));
    }

    public function plano_saude()
    {
        $this->_render_sub('plano_saude','recursos_humanos/plano_saude',array(
            'planos'=>$this->rh->listar_planos_saude(),
            'funcionarios_com_plano'=>$this->rh->listar_funcionarios_com_plano(),
        ));
    }

    public function plano_saude_salvar()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST')
        {
            show_error('Método não permitido.', 405);
        }

        $codigo = (int)$this->input->post('codigo');
        $dados = array(
            'empresa'          => trim((string)$this->input->post('empresa')),
            'nome'             => trim((string)$this->input->post('nome')),
            'valor'            => $this->_num_ou_null($this->input->post('valor')),
            'vencimento'       => $this->_data_ou_null($this->input->post('vencimento')),
            'cota_funcionario' => $this->_num_ou_null($this->input->post('cota_funcionario')),
            'cota_empresa'     => $this->_num_ou_null($this->input->post('cota_empresa')),
        );

        if ($dados['nome'] === '')
        {
            $this->flash('Informe o nome do plano de saúde.', 'danger');
            redirect('recursos_humanos/plano_saude'); return;
        }

        if ($codigo > 0)
        {
            if (empty($this->rh->obter_plano_saude($codigo)))
            {
                $this->flash('Plano de saúde não encontrado.', 'danger');
                redirect('recursos_humanos/plano_saude'); return;
            }

            $this->rh->atualizar_plano_saude($codigo, $dados);
            $this->flash('Plano de saúde alterado com sucesso.', 'success');
        }
        else
        {
            $this->rh->criar_plano_saude($dados);
            $this->flash('Plano de saúde gravado com sucesso.', 'success');
        }

        redirect('recursos_humanos/plano_saude');
    }

    public function plano_saude_excluir()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST')
        {
            show_error('Método não permitido.', 405);
        }

        $codigo = (int)$this->input->post('codigo');

        if ($codigo <= 0 || empty($this->rh->obter_plano_saude($codigo)))
        {
            $this->flash('Plano de saúde não encontrado.', 'danger');
            redirect('recursos_humanos/plano_saude'); return;
        }

        if ($this->rh->plano_saude_em_uso($codigo))
        {
            $this->flash('Não é possível excluir: existem funcionários vinculados a este plano de saúde.', 'danger');
            redirect('recursos_humanos/plano_saude'); return;
        }

        $this->rh->excluir_plano_saude($codigo);
        $this->flash('Plano de saúde excluído com sucesso.', 'success');
        redirect('recursos_humanos/plano_saude');
    }

    public function plano_funcionario_salvar()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST')
        {
            show_error('Método não permitido.', 405);
        }

        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $id = (int)$this->input->post('id');
        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-plano-saude'
            : 'recursos_humanos/funcionarios';

        if ($funcionario_codigo <= 0 || empty($this->rh->obter_funcionario($funcionario_codigo)))
        {
            $this->flash('Funcionário não encontrado.', 'danger');
            redirect('recursos_humanos/funcionarios'); return;
        }

        $plano_codigo = (int)$this->input->post('plano_saude_codigo');
        if ($plano_codigo <= 0 || empty($this->rh->obter_plano_saude($plano_codigo)))
        {
            $this->flash('Selecione um plano de saúde válido.', 'danger');
            redirect($retorno); return;
        }

        $dados = array(
            'funcionario_codigo' => $funcionario_codigo,
            'plano_saude_codigo' => $plano_codigo,
            'valor_plano'        => $this->_num_ou_null($this->input->post('valor_plano')),
            'cota_funcionario'   => $this->_num_ou_null($this->input->post('cota_funcionario')),
            'cota_empresa'       => $this->_num_ou_null($this->input->post('cota_empresa')),
            'data_adesao'        => $this->_data_ou_null($this->input->post('data_adesao')),
            'data_cancelamento'  => $this->_data_ou_null($this->input->post('data_cancelamento')),
        );

        if ($dados['data_adesao'] !== null && $dados['data_cancelamento'] !== null
            && $dados['data_cancelamento'] < $dados['data_adesao'])
        {
            $this->flash('A data de cancelamento não pode ser anterior à data de adesão.', 'danger');
            redirect($retorno); return;
        }

        if ($id > 0)
        {
            $atual = $this->rh->obter_plano_funcionario($id);
            if (empty($atual) || (int)$atual['funcionario_codigo'] !== $funcionario_codigo)
            {
                $this->flash('Plano de saúde do funcionário não encontrado.', 'danger');
                redirect($retorno); return;
            }

            if ($dados['data_cancelamento'] === null && $this->rh->plano_funcionario_ativo($funcionario_codigo, $id))
            {
                $this->flash('Já existe outro plano ativo para este funcionário. Cancele o plano atual antes de reativar este registro.', 'danger');
                redirect($retorno); return;
            }

            $this->rh->atualizar_plano_funcionario($id, $dados);
            $this->flash('Plano de saúde alterado com sucesso.', 'success');
        }
        else
        {
            if ($dados['data_cancelamento'] === null && $this->rh->plano_funcionario_ativo($funcionario_codigo))
            {
                $this->flash('É necessário cancelar o plano de saúde atual antes de aderir a um novo plano.', 'danger');
                redirect($retorno); return;
            }

            $this->rh->criar_plano_funcionario($dados);
            $this->flash('Plano de saúde aderido com sucesso.', 'success');
        }

        $this->rh->sincronizar_plano_legado($funcionario_codigo);
        redirect($retorno);
    }

    public function plano_funcionario_cancelar()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST')
        {
            show_error('Método não permitido.', 405);
        }

        $id = (int)$this->input->post('id');
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $atual = $id > 0 ? $this->rh->obter_plano_funcionario($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-plano-saude'
            : 'recursos_humanos/plano_saude';

        if (empty($atual))
        {
            $this->flash('Plano de saúde do funcionário não encontrado.', 'danger');
            redirect($retorno); return;
        }

        if (empty($atual['data_cancelamento']))
        {
            $data = $this->_data_ou_null($this->input->post('data_cancelamento'));
            $data_cancelamento = $data !== null ? $data : date('Y-m-d');

            if ( ! empty($atual['data_adesao']) && $data_cancelamento < substr((string)$atual['data_adesao'], 0, 10))
            {
                $this->flash('A data de cancelamento não pode ser anterior à data de adesão.', 'danger');
                redirect($retorno); return;
            }

            $this->rh->cancelar_plano_funcionario($id, $data_cancelamento);
            $this->rh->sincronizar_plano_legado($funcionario_codigo);
            $this->flash('Plano de saúde cancelado com sucesso.', 'success');
        }
        else
        {
            $this->flash('Este plano de saúde já está cancelado.', 'info');
        }

        redirect($retorno);
    }

    public function plano_funcionario_excluir()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST')
        {
            show_error('Método não permitido.', 405);
        }

        $id = (int)$this->input->post('id');
        $funcionario_codigo = (int)$this->input->post('funcionario_codigo');
        $atual = $id > 0 ? $this->rh->obter_plano_funcionario($id) : null;

        if ($funcionario_codigo === 0 && $atual)
        {
            $funcionario_codigo = (int)$atual['funcionario_codigo'];
        }

        $retorno = $funcionario_codigo > 0
            ? 'recursos_humanos/funcionario/'.$funcionario_codigo.'#aba-rh-plano-saude'
            : 'recursos_humanos/plano_saude';

        if (empty($atual))
        {
            $this->flash('Plano de saúde do funcionário não encontrado.', 'danger');
            redirect($retorno); return;
        }

        if (empty($atual['data_cancelamento']))
        {
            $this->flash('Cancele o plano de saúde antes de excluí-lo. Assim o histórico é preservado.', 'danger');
            redirect($retorno); return;
        }

        $this->rh->excluir_plano_funcionario($id);
        $this->rh->sincronizar_plano_legado($funcionario_codigo);
        $this->flash('Registro de plano de saúde excluído com sucesso.', 'success');
        redirect($retorno);
    }

    public function ficha_funcional($codigo = null)
    {
        $codigo = (int)$codigo;
        $registro = $this->rh->obter_funcionario($codigo);
        if (empty($registro)) { show_404(); return; }

        $this->load->view('recursos_humanos/ficha_funcional', array(
            'registro'            => $registro,
            'dependentes'         => $this->rh->listar_dependentes(array('funcionario_codigo' => $codigo), 500, 0),
            'ferias'              => $this->rh->listar_ferias(array('funcionario_codigo' => $codigo), 500, 0),
            'atestados'           => $this->rh->listar_atestados(array('funcionario_codigo' => $codigo), 500, 0),
            'planos_funcionario'  => $this->rh->listar_planos_funcionario($codigo),
        ));
    }

    public function relatorios()
    {
        $this->_render_sub('relatorios','recursos_humanos/relatorios',array(
            'resumo'=>$this->rh->resumo(),
        ));
    }

    private function _num_ou_null($v)
    {
        $v = preg_replace('/[^\d,.\-]/', '', trim((string)$v));
        if ($v === '') return null;

        // Formato brasileiro: pontos como milhar e virgula decimal.
        if (strpos($v, ',') !== false)
        {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        }

        return (float)$v;
    }

    private function _data_ou_null($v)
    {
        $v = trim((string)$v);
        if ($v === '') return null;
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $v, $m)) return $m[3].'-'.$m[2].'-'.$m[1];
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v)) return $v;
        return null;
    }
}
