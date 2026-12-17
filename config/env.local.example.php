<?php
/**
 * Copie este arquivo para config/env.local.php no servidor da Hostinger (fora do Git)
 * para habilitar o envio de e-mails do formulário "Agendar Demonstração".
 * Alternativamente, configure a variável de ambiente LEADRY_SMTP_PASS no hPanel.
 */
return [
    'app_env'         => 'producao',
    'smtp_host'       => 'smtp.hostinger.com',
    'smtp_port'       => 465,
    'smtp_secure'     => 'ssl',
    'smtp_user'       => 'contato@leadry.com.br',
    'smtp_pass'       => 'SUA_SENHA_SMTP_AQUI',
    'smtp_from_email' => 'contato@leadry.com.br',
    'smtp_from_name'  => 'Leadry Site',
];
