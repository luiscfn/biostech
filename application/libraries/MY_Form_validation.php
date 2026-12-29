<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class MY_Form_validation extends CI_Form_validation {

    public function __construct($rules = array())
    {
        parent::__construct($rules);
        // Oculta a saída inline de form_error(); os erros são exibidos em diálogo pelo layout.
        $this->_error_prefix = '<span class="erro-validacao-inline" style="display:none">';
        $this->_error_suffix = '</span>';
    }
}