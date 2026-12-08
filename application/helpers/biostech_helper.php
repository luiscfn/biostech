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
