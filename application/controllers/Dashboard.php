<?php
class Dashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('cliente_model');
        $this->load->model('produto_model');

        $this->titulo     = 'Painel';
        $this->menu_ativo = 'dashboard';
    }

    public function index()
    {
        $mes_raw = $this->input->get('mes');
        $ano_raw = $this->input->get('ano');
        $situacao = trim((string) $this->input->get('situacao'));

        $mes = ($mes_raw === NULL || $mes_raw === '' || $mes_raw === '0' || $mes_raw === 'todos') ? 0 : (int) $mes_raw;
        $ano = ($ano_raw === NULL || $ano_raw === '' || $ano_raw === '0' || $ano_raw === 'todos') ? 0 : (int) $ano_raw;
        if ($mes < 0 || $mes > 12) { $mes = 0; }
        if ($ano < 0 || $ano > 2100) { $ano = 0; }

        $situacoes_validas = array('', 'todos', 'aberta', 'quitada', 'emitida', 'cancelada');
        if (!in_array($situacao, $situacoes_validas, true)) { $situacao = ''; }
        if ($situacao === 'todos') { $situacao = ''; }

        $clientes = $this->cliente_model->stats();
        $produtos = $this->produto_model->stats();

        // fornecedores ativos
        $rowF = $this->db->query("SELECT count(*) AS total, count(*) FILTER (WHERE ativo) AS ativos FROM " . T_FORNECEDORES)->row_array();
        $fornecedores_ativos = isset($rowF['ativos']) ? (int) $rowF['ativos'] : 0;
        $fornecedores_total  = isset($rowF['total']) ? (int) $rowF['total'] : 0;

        $wherePeriodoPagar = '';
        $wherePeriodoReceber = '';
        $wherePeriodoOrc = '';
        $wherePeriodoCompra = '';
        $paramsPeriodoPagar = array();
        $paramsPeriodoReceber = array();
        $paramsPeriodoOrc = array();
        $paramsPeriodoCompra = array();

        if ($mes > 0 && $ano > 0) {
            $inicio = sprintf('%04d-%02d-01', $ano, $mes);
            $fim    = date('Y-m-t', strtotime($inicio));
            $wherePeriodoPagar = " AND p.vencimento BETWEEN ? AND ?"; $paramsPeriodoPagar[]=$inicio; $paramsPeriodoPagar[]=$fim;
            $wherePeriodoReceber = " AND r.data_vencimento BETWEEN ? AND ?"; $paramsPeriodoReceber[]=$inicio; $paramsPeriodoReceber[]=$fim;
            $wherePeriodoOrc = " AND o.data BETWEEN ? AND ?"; $paramsPeriodoOrc[]=$inicio; $paramsPeriodoOrc[]=$fim;
            $wherePeriodoCompra = " AND p.data BETWEEN ? AND ?"; $paramsPeriodoCompra[]=$inicio; $paramsPeriodoCompra[]=$fim;
        } elseif ($ano > 0 && $mes === 0) {
            $inicio = sprintf('%04d-01-01', $ano);
            $fim    = sprintf('%04d-12-31', $ano);
            $wherePeriodoPagar = " AND p.vencimento BETWEEN ? AND ?"; $paramsPeriodoPagar[]=$inicio; $paramsPeriodoPagar[]=$fim;
            $wherePeriodoReceber = " AND r.data_vencimento BETWEEN ? AND ?"; $paramsPeriodoReceber[]=$inicio; $paramsPeriodoReceber[]=$fim;
            $wherePeriodoOrc = " AND o.data BETWEEN ? AND ?"; $paramsPeriodoOrc[]=$inicio; $paramsPeriodoOrc[]=$fim;
            $wherePeriodoCompra = " AND p.data BETWEEN ? AND ?"; $paramsPeriodoCompra[]=$inicio; $paramsPeriodoCompra[]=$fim;
        } elseif ($mes > 0 && $ano === 0) {
            $wherePeriodoPagar = " AND EXTRACT(MONTH FROM p.vencimento) = ?"; $paramsPeriodoPagar[]=$mes;
            $wherePeriodoReceber = " AND EXTRACT(MONTH FROM r.data_vencimento) = ?"; $paramsPeriodoReceber[]=$mes;
            $wherePeriodoOrc = " AND EXTRACT(MONTH FROM o.data) = ?"; $paramsPeriodoOrc[]=$mes;
            $wherePeriodoCompra = " AND EXTRACT(MONTH FROM p.data) = ?"; $paramsPeriodoCompra[]=$mes;
        }

        $whereSitPagar = '';
        $whereSitReceber = '';
        if ($situacao === 'aberta' || $situacao === 'emitida') {
            $whereSitPagar = " AND p.situacao = 1 AND COALESCE(p.cancelado,false)=false";
            $whereSitReceber = " AND COALESCE(r.cancelado,false)=false AND NOT EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = r.codigo)";
        } elseif ($situacao === 'quitada') {
            $whereSitPagar = " AND p.situacao = 2 AND COALESCE(p.cancelado,false)=false";
            $whereSitReceber = " AND COALESCE(r.cancelado,false)=false AND EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = r.codigo)";
        } elseif ($situacao === 'cancelada') {
            $whereSitPagar = " AND (p.situacao = 3 OR COALESCE(p.cancelado,false)=true)";
            $whereSitReceber = " AND COALESCE(r.cancelado,false)=true";
        }

        // 1) Contas a pagar e receber (ordenado por data)
        $contas_pagar = $this->db->query(
            "SELECT p.id, p.numero, p.parcela, p.vencimento AS data_vencimento, p.valor, p.situacao, p.cancelado,
                    f.razao_social AS fornecedor_nome
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
              WHERE 1=1 {$wherePeriodoPagar}{$whereSitPagar}
              ORDER BY p.vencimento, p.numero, p.parcela",
            array_merge($paramsPeriodoPagar, array())
        )->result_array();

        $contas_receber = $this->db->query(
            "SELECT r.codigo, r.numero_documento, r.data_vencimento, r.valor, r.cancelado,
                    CASE WHEN r.cancelado THEN 'Cancelado'
                         WHEN EXISTS (SELECT 1 FROM " . T_CONTAS_RECEBER_BAIXAS . " b WHERE b.conta_codigo = r.codigo) THEN 'Recebido'
                         ELSE 'Aberto' END AS situacao,
                    cl.nome AS cliente_nome
               FROM " . T_CONTAS_RECEBER . " r
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = r.cliente_id
              WHERE 1=1 {$wherePeriodoReceber}{$whereSitReceber}
              ORDER BY r.data_vencimento, r.codigo",
            array_merge($paramsPeriodoReceber, array())
        )->result_array();

        // 2) Contas a pagar e receber por fornecedor/cliente e data (agrupado)
        $pagar_por_fornecedor = $this->db->query(
            "SELECT COALESCE(f.razao_social, 'SEM FORNECEDOR') AS nome,
                    p.vencimento AS data_vencimento,
                    COUNT(*) AS qtd,
                    COALESCE(SUM(p.valor),0) AS valor
               FROM " . T_CONTAS_PAGAR . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
              WHERE 1=1 {$wherePeriodoPagar}{$whereSitPagar}
              GROUP BY COALESCE(f.razao_social, 'SEM FORNECEDOR'), p.vencimento
              ORDER BY nome, p.vencimento",
            array_merge($paramsPeriodoPagar, array())
        )->result_array();

        $receber_por_cliente = $this->db->query(
            "SELECT COALESCE(cl.nome, 'SEM CLIENTE') AS nome,
                    r.data_vencimento,
                    COUNT(*) AS qtd,
                    COALESCE(SUM(r.valor),0) AS valor
               FROM " . T_CONTAS_RECEBER . " r
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = r.cliente_id
              WHERE 1=1 {$wherePeriodoReceber}{$whereSitReceber}
              GROUP BY COALESCE(cl.nome, 'SEM CLIENTE'), r.data_vencimento
              ORDER BY nome, r.data_vencimento",
            array_merge($paramsPeriodoReceber, array())
        )->result_array();

        // 3) Orçamentos do mês/ano com posição e valor (filtra por período; situação filtro não se aplica diretamente)
        $orcamentos = $this->db->query(
            "SELECT o.numero, o.data, o.valor_total, o.situacao,
                    COALESCE(dom.nome, CAST(o.situacao AS TEXT)) AS situacao_nome,
                    cl.nome AS cliente_nome
               FROM " . T_ORCAMENTOS . " o
               LEFT JOIN " . T_CLIENTES . " cl ON cl.id = o.cliente_id
               LEFT JOIN " . T_DOMINIOS . " dom ON dom.tipo = 'situacao_orcamento' AND dom.codigo::text = o.situacao::text
              WHERE 1=1 {$wherePeriodoOrc}
              ORDER BY o.data, o.numero",
            $paramsPeriodoOrc
        )->result_array();

        $orcamentos_resumo = $this->db->query(
            "SELECT COALESCE(dom.nome, CAST(o.situacao AS TEXT)) AS situacao_nome,
                    o.situacao,
                    COUNT(*) AS qtd,
                    COALESCE(SUM(o.valor_total),0) AS valor
               FROM " . T_ORCAMENTOS . " o
               LEFT JOIN " . T_DOMINIOS . " dom ON dom.tipo = 'situacao_orcamento' AND dom.codigo::text = o.situacao::text
              WHERE 1=1 {$wherePeriodoOrc}
              GROUP BY o.situacao, COALESCE(dom.nome, CAST(o.situacao AS TEXT))
              ORDER BY situacao_nome",
            $paramsPeriodoOrc
        )->result_array();

        // 4) Compras do mês/ano com posição e valor
        $compras = $this->db->query(
            "SELECT p.numero, p.data, p.total, p.situacao,
                    f.razao_social AS fornecedor_nome
               FROM " . T_COMPRAS_PEDIDOS . " p
               LEFT JOIN " . T_FORNECEDORES . " f ON f.codigo = p.fornecedor_codigo
              WHERE 1=1 {$wherePeriodoCompra}
              ORDER BY p.data, p.numero",
            $paramsPeriodoCompra
        )->result_array();

        $compras_resumo = $this->db->query(
            "SELECT p.situacao,
                    COUNT(*) AS qtd,
                    COALESCE(SUM(p.total),0) AS valor
               FROM " . T_COMPRAS_PEDIDOS . " p
              WHERE 1=1 {$wherePeriodoCompra}
              GROUP BY p.situacao
              ORDER BY p.situacao",
            $paramsPeriodoCompra
        )->result_array();

        $dados = array(
            'mes' => $mes,
            'ano' => $ano,
            'situacao_filtro' => $situacao,
            'clientes_total'   => (int) $clientes['total'],
            'clientes_ativos'  => (int) $clientes['ativos'],
            'fornecedores_total' => $fornecedores_total,
            'fornecedores_ativos' => $fornecedores_ativos,
            'produtos_total'   => (int) $produtos['total'],
            'produtos_ativos'  => (int) $produtos['ativos'],
            'produtos_valor'   => (float) $produtos['valor_total'],
            'contas_pagar' => $contas_pagar,
            'contas_receber' => $contas_receber,
            'pagar_por_fornecedor' => $pagar_por_fornecedor,
            'receber_por_cliente' => $receber_por_cliente,
            'orcamentos' => $orcamentos,
            'orcamentos_resumo' => $orcamentos_resumo,
            'compras' => $compras,
            'compras_resumo' => $compras_resumo,
        );

        $this->render('dashboard/index', $dados);
    }
}
