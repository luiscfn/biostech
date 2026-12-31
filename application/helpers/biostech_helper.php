<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Helpers do BIOSTECH
 */

if ( ! function_exists('bd_bool'))
{
    /**
     * Converte valores booleanos vindos do PostgreSQL ('t'/'f') ou do Access.
     */
    function bd_bool($valor)
    {
        if (is_bool($valor))
        {
            return $valor;
        }

        return in_array(strtolower((string) $valor), array('t', 'true', '1', 's', 'sim'), TRUE);
    }
}

if ( ! function_exists('data_br'))
{
    function data_br($data, $vazio = '-')
    {
        if (empty($data) || $data === '0000-00-00')
        {
            return $vazio;
        }

        $ts = strtotime($data);
        return $ts ? date('d/m/Y', $ts) : $vazio;
    }
}

if ( ! function_exists('data_hora_br'))
{
    function data_hora_br($data, $vazio = '-')
    {
        if (empty($data))
        {
            return $vazio;
        }

        $ts = strtotime($data);
        return $ts ? date('d/m/Y H:i', $ts) : $vazio;
    }
}

if ( ! function_exists('moeda_br'))
{
    function moeda_br($valor)
    {
        return number_format((float) $valor, 2, ',', '.');
    }
}

if ( ! function_exists('moeda_para_float'))
{
    /**
     * Converte um valor monetario para float.
     *
     * Aceita o formato brasileiro (1.234,56), o numerico (1234.56), valores
     * ja numericos e textos com "R$". Retorna NULL quando o valor e vazio.
     */
    function moeda_para_float($valor)
    {
        if ($valor === NULL)
        {
            return NULL;
        }

        if (is_int($valor) || is_float($valor))
        {
            return (float) $valor;
        }

        if (is_bool($valor))
        {
            return $valor ? 1.0 : 0.0;
        }

        $texto = trim((string) $valor);

        if ($texto === '')
        {
            return NULL;
        }

        $negativo = (strpos($texto, '-') !== FALSE);
        $texto    = preg_replace('/[^\d,.]/', '', $texto);

        if ($texto === '')
        {
            return NULL;
        }

        if (strpos($texto, ',') !== FALSE)
        {
            // Virgula decimal: pontos sao separadores de milhar.
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        else
        {
            $pontos = substr_count($texto, '.');

            if ($pontos > 1)
            {
                // Varios pontos sem virgula: separadores de milhar.
                $texto = str_replace('.', '', $texto);
            }
            elseif ($pontos === 1 && preg_match('/^\d{1,3}\.\d{3}$/', $texto))
            {
                // Um ponto entre grupos de milhar (1.234).
                $texto = str_replace('.', '', $texto);
            }
        }

        if ( ! is_numeric($texto))
        {
            return NULL;
        }

        $numero = (float) $texto;

        return $negativo ? -$numero : $numero;
    }
}

if ( ! function_exists('numero_br'))
{
    function numero_br($valor, $decimais = 0)
    {
        return number_format((float) $valor, $decimais, ',', '.');
    }
}

if ( ! function_exists('idade_anos'))
{
    function idade_anos($data)
    {
        if (empty($data))
        {
            return NULL;
        }

        $ts = strtotime($data);
        return $ts ? (int) floor((time() - $ts) / (365.25 * 24 * 3600)) : NULL;
    }
}

if ( ! function_exists('valor_por_extenso'))
{
    /**
     * Valor monetario por extenso em portugues (BRL).
     */
    function valor_por_extenso($valor)
    {
        $valor = round((float) $valor, 2);
        $sinal = $valor < 0 ? 'menos ' : '';
        $valor = abs($valor);

        $inteiro  = (int) floor($valor + 0.00001);
        $centavos = (int) round(($valor - $inteiro) * 100);

        if ($centavos === 100)
        {
            $inteiro++;
            $centavos = 0;
        }

        $partes = array();

        if ($inteiro === 0)
        {
            $partes[] = 'zero real';
        }
        else
        {
            $partes[] = _extenso_grupos($inteiro) . ($inteiro === 1 ? ' real' : ' reais');
        }

        if ($centavos > 0)
        {
            // "zero real e ..." soa estranho; usar so os centavos quando inteiro = 0
            if ($inteiro === 0)
            {
                return $sinal . _extenso_ate_999($centavos) . ($centavos === 1 ? ' centavo' : ' centavos');
            }

            $partes[] = _extenso_ate_999($centavos) . ($centavos === 1 ? ' centavo' : ' centavos');
        }

        return $sinal . implode(' e ', $partes);
    }
}

if ( ! function_exists('_extenso_grupos'))
{
    function _extenso_grupos($n)
    {
        $n = (int) $n;
        $milhoes  = (int) floor($n / 1000000);
        $milhares = (int) floor(($n % 1000000) / 1000);
        $resto    = (int) ($n % 1000);

        $partes = array();

        if ($milhoes > 0)
        {
            $partes[] = _extenso_ate_999($milhoes) . ($milhoes === 1 ? ' milhão' : ' milhões');
        }

        if ($milhares > 0)
        {
            if ($milhares === 1)
            {
                $partes[] = 'mil';
            }
            else
            {
                $partes[] = _extenso_ate_999($milhares) . ' mil';
            }
        }

        if ($resto > 0)
        {
            $partes[] = _extenso_ate_999($resto);
        }

        if (count($partes) === 0)
        {
            return 'zero';
        }

        // Conjuncao "e" antes do resto quando o resto e menor que 100 ou multiplo de 100
        // e ja existe parte maior (mil/milhao).
        if (count($partes) > 1)
        {
            $ultimo = array_pop($partes);
            $prefixo = implode(' ', $partes);

            $liga_e = ($resto > 0 && ($resto < 100 || $resto % 100 === 0));
            // Tambem liga quando nao ha resto mas ha milhares "redondos"? nao, resto==0 ja tratado.
            if ($liga_e)
            {
                return $prefixo . ' e ' . $ultimo;
            }

            // Quando nao ha resto (ex.: 2000) nao entra aqui. Quando ha resto >= 100 nao multiplo de 100.
            return $prefixo . ' ' . $ultimo;
        }

        return $partes[0];
    }
}

if ( ! function_exists('_extenso_ate_999'))
{
    function _extenso_ate_999($n)
    {
        $n = (int) $n;

        $unidades = array(
            0 => 'zero', 1 => 'um', 2 => 'dois', 3 => 'três', 4 => 'quatro',
            5 => 'cinco', 6 => 'seis', 7 => 'sete', 8 => 'oito', 9 => 'nove',
            10 => 'dez', 11 => 'onze', 12 => 'doze', 13 => 'treze', 14 => 'quatorze',
            15 => 'quinze', 16 => 'dezesseis', 17 => 'dezessete', 18 => 'dezoito', 19 => 'dezenove',
        );
        $dezenas = array(
            2 => 'vinte', 3 => 'trinta', 4 => 'quarenta', 5 => 'cinquenta',
            6 => 'sessenta', 7 => 'setenta', 8 => 'oitenta', 9 => 'noventa',
        );
        $centenas = array(
            1 => 'cento', 2 => 'duzentos', 3 => 'trezentos', 4 => 'quatrocentos',
            5 => 'quinhentos', 6 => 'seiscentos', 7 => 'setecentos', 8 => 'oitocentos', 9 => 'novecentos',
        );

        if ($n === 0) { return 'zero'; }
        if ($n === 100) { return 'cem'; }

        $c = (int) floor($n / 100);
        $d = (int) floor(($n % 100) / 10);
        $u = (int) ($n % 10);
        $du = $n % 100;

        $partes = array();

        if ($c > 0)
        {
            $partes[] = $centenas[$c];
        }

        if ($du > 0)
        {
            if ($du < 20)
            {
                $partes[] = $unidades[$du];
            }
            else
            {
                $partes[] = $dezenas[$d];
                if ($u > 0)
                {
                    $partes[] = $unidades[$u];
                }
            }
        }

        return implode(' e ', $partes);
    }
}

if ( ! function_exists('voltar_validar'))
{
    /**
     * Valida uma URI relativa de retorno (ex.: "clientes?pagina=2&busca=foo").
     * Aceita apenas caminhos internos da aplicacao, sem esquema/host.
     */
    function voltar_validar($voltar)
    {
        $voltar = trim((string) $voltar);

        if ($voltar === '' || strlen($voltar) > 2000)
        {
            return '';
        }

        if (strpbrk($voltar, "\r\n\t") !== FALSE || strpos($voltar, '\\') !== FALSE)
        {
            return '';
        }

        if ( ! preg_match('#^[a-z0-9_\-]+(?:/[a-z0-9_\-]+)*(?:\?[\x21-\x7E]*)?$#i', $voltar))
        {
            return '';
        }

        return $voltar;
    }
}

if ( ! function_exists('retorno_atual'))
{
    /**
     * URI relativa da tela atual (caminho + query string), usada como
     * contexto de retorno para as telas de edicao abertas a partir de listagens.
     */
    function retorno_atual()
    {
        $CI =& get_instance();
        $uri = trim((string) $CI->uri->uri_string(), '/');
        $qs  = (string) $CI->input->server('QUERY_STRING');

        if ($uri === '')
        {
            return '';
        }

        // Em POST (ex.: erro de validacao), preserva o contexto de retorno
        // que veio no campo oculto "voltar" do formulario.
        if ($qs === '')
        {
            $voltar = voltar_validar($CI->input->post('voltar'));

            if ($voltar !== '')
            {
                $qs = 'voltar=' . rawurlencode($voltar);
            }
        }

        return voltar_validar($uri . ($qs !== '' ? '?' . $qs : ''));
    }
}

if ( ! function_exists('url_retorno'))
{
    /**
     * Acrescenta o parametro "voltar" a uma URL.
     */
    function url_retorno($url, $voltar = NULL)
    {
        if ($voltar === NULL)
        {
            $voltar = retorno_atual();
        }

        $voltar = voltar_validar($voltar);

        if ($voltar === '')
        {
            return $url;
        }

        $separador = (strpos($url, '?') === FALSE) ? '?' : '&';
        return $url . $separador . 'voltar=' . rawurlencode($voltar);
    }
}

if ( ! function_exists('voltar_destino'))
{
    /**
     * URL de destino para botoes Voltar/Fechar: usa o contexto recebido ou
     * a listagem padrao informada.
     */
    function voltar_destino($voltar, $padrao)
    {
        $voltar = voltar_validar($voltar);
        return site_url($voltar !== '' ? $voltar : ltrim((string) $padrao, '/'));
    }
}

