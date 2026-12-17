<?php
/**
 * LEADRY — Configuração e Serviço de Envio de E-mails via SMTP Socket (SSL/TLS)
 * Funciona nativamente em PHP 7.4+ e 8.x sem necessidade de Composer ou bibliotecas pesadas.
 */

require_once __DIR__ . '/env.php';

// Defina as credenciais do seu e-mail Hostinger (podem ser sobrescritas em config/env.local.php):
define('SMTP_HOST', (string)leadryEnv('smtp_host', 'smtp.hostinger.com'));
define('SMTP_PORT', (int)leadryEnv('smtp_port', 465)); // SSL
define('SMTP_SECURE', (string)leadryEnv('smtp_secure', 'ssl')); // 'ssl' para porta 465, ou 'tls' para porta 587
define('SMTP_USER', (string)leadryEnv('smtp_user', 'contato@leadry.com.br'));

// IMPORTANTE: Insira a senha da sua caixa postal contato@leadry.com.br (ou defina smtp_pass em config/env.local.php):
define('SMTP_PASS', (string)leadryEnv('smtp_pass', getenv('LEADRY_SMTP_PASS') ?: ''));

define('SMTP_FROM_EMAIL', (string)leadryEnv('smtp_from_email', 'contato@leadry.com.br'));
define('SMTP_FROM_NAME', (string)leadryEnv('smtp_from_name', 'Leadry SaaS'));

/**
 * Envia a resposta JSON imediatamente ao navegador, libera o lock da sessão PHP
 * e executa uma tarefa em segundo plano (ex.: envio de e-mail SMTP) sem travar a UI.
 * Compatível com LiteSpeed (Hostinger), PHP-FPM e Apache mod_php.
 */
function responderEExecutarEmSegundoPlano(array $payload, callable $tarefaSegundoPlano, int $httpStatus = 200) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        $json = '{"sucesso":true}';
    }

    @ignore_user_abort(true);
    http_response_code($httpStatus);

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Connection: close');
        header('Content-Length: ' . strlen($json));
    }

    echo $json;

    while (ob_get_level() > 0) {
        @ob_end_flush();
    }
    @flush();

    if (function_exists('litespeed_finish_request')) {
        @litespeed_finish_request();
    } elseif (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    }

    try {
        $tarefaSegundoPlano();
    } catch (\Throwable $e) {
        @error_log('[Leadry BG Mail] ' . $e->getMessage());
    }
    exit;
}

/**
 * Envia um e-mail em formato HTML usando SMTP puro via fsockopen
 * 
 * @param string $destinatarioEmail E-mail do destinatário
 * @param string $destinatarioNome  Nome do destinatário
 * @param string $assunto           Assunto do e-mail
 * @param string $corpoHtml         Conteúdo do e-mail em HTML
 * @return array ['sucesso' => bool, 'mensagem' => string]
 */
function enviarEmailSmtp($destinatarioEmail, $destinatarioNome, $assunto, $corpoHtml) {
    // Nunca mantém a sessão PHP travada durante conexão de rede SMTP
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    // Em ambiente de homologação, protege clientes reais contra disparos acidentais
    if (leadryEhHomologacao()) {
        if (leadryEnv('smtp_desativar', false)) {
            return [
                'sucesso'  => true,
                'simulado' => true,
                'mensagem' => 'Envio de e-mail simulado em ambiente de homologação (smtp_desativar = true).'
            ];
        }
        $redirect = trim((string)leadryEnv('smtp_redirect_to', ''));
        if ($redirect !== '' && filter_var($redirect, FILTER_VALIDATE_EMAIL)) {
            $assunto = "[HOMOLOG | Dest: {$destinatarioEmail}] {$assunto}";
            $destinatarioEmail = $redirect;
        }
    }

    if (SMTP_PASS === 'SUA_SENHA_AQUI' || empty(SMTP_PASS)) {
        return [
            'sucesso' => false,
            'erro' => 'Senha SMTP não configurada em config/email.php. Preencha a constante SMTP_PASS.'
        ];
    }

    $connectTimeout = 6;
    $streamTimeout  = 8;
    $host = (SMTP_SECURE === 'ssl' ? 'ssl://' : '') . SMTP_HOST;

    $socket = @fsockopen($host, SMTP_PORT, $errno, $errstr, $connectTimeout);
    if (!$socket) {
        return [
            'sucesso' => false,
            'erro' => "Não foi possível conectar ao servidor SMTP: $errstr ($errno)"
        ];
    }

    stream_set_timeout($socket, $streamTimeout);

    $lerResposta = function($socket) {
        $resposta = '';
        while (($linha = fgets($socket, 515)) !== false) {
            $resposta .= $linha;
            if (strlen($linha) < 4 || substr($linha, 3, 1) === ' ') break;
        }
        $meta = stream_get_meta_data($socket);
        if (!empty($meta['timed_out'])) {
            throw new Exception('Tempo limite excedido aguardando resposta do servidor SMTP.');
        }
        return $resposta;
    };

    $enviarComando = function($socket, $comando, $codigoEsperado) use ($lerResposta) {
        fputs($socket, $comando . "\r\n");
        $resposta = $lerResposta($socket);
        $codigo = substr($resposta, 0, 3);
        if ($codigo != $codigoEsperado) {
            throw new Exception("Falha no comando SMTP [$comando]: $resposta");
        }
        return $resposta;
    };

    try {
        $lerResposta($socket); // Mensagem inicial de saudação

        $enviarComando($socket, 'EHLO ' . (gethostname() ?: 'localhost'), '250');
        $enviarComando($socket, 'AUTH LOGIN', '334');
        $enviarComando($socket, base64_encode(SMTP_USER), '334');
        $enviarComando($socket, base64_encode(SMTP_PASS), '235');

        $enviarComando($socket, 'MAIL FROM: <' . SMTP_FROM_EMAIL . '>', '250');
        $enviarComando($socket, 'RCPT TO: <' . $destinatarioEmail . '>', '250');
        $enviarComando($socket, 'DATA', '354');

        $assuntoCodificado = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
        $fromNameCodificado = '=?UTF-8?B?' . base64_encode(SMTP_FROM_NAME) . '?=';
        $destNameCodificado = '=?UTF-8?B?' . base64_encode($destinatarioNome) . '?=';

        $cabecalhos  = "MIME-Version: 1.0\r\n";
        $cabecalhos .= "Content-Type: text/html; charset=UTF-8\r\n";
        $cabecalhos .= "Content-Transfer-Encoding: 8bit\r\n";
        $cabecalhos .= "Date: " . date('r') . "\r\n";
        $cabecalhos .= "From: $fromNameCodificado <" . SMTP_FROM_EMAIL . ">\r\n";
        $cabecalhos .= "To: $destNameCodificado <$destinatarioEmail>\r\n";
        $cabecalhos .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
        $cabecalhos .= "Subject: $assuntoCodificado\r\n";
        $cabecalhos .= "X-Mailer: Leadry-PHP-Mailer\r\n\r\n";

        $mensagemCompleta = $cabecalhos . $corpoHtml . "\r\n.";
        $enviarComando($socket, $mensagemCompleta, '250');

        // Após o aceite '250', envia QUIT sem bloquear esperando o fechamento do servidor
        @fputs($socket, "QUIT\r\n");
        @fclose($socket);
        return ['sucesso' => true, 'mensagem' => 'E-mail enviado com sucesso!'];

    } catch (Exception $e) {
        @fclose($socket);
        return ['sucesso' => false, 'erro' => $e->getMessage()];
    }
}

/**
 * Gera um template de e-mail bonito e responsivo de boas-vindas com dados de acesso
 */
function gerarTemplateBoasVindas($nomeUsuario, $nomeEmpresa, $email, $senha, $cargo) {
    $cargoFormatado = [
        'admin' => 'Administrador da Conta',
        'estoque' => 'Gestor de Estoque / Compras',
        'vendedor' => 'Vendedor / Comercial'
    ][$cargo] ?? ucfirst($cargo);

    $hostBoasVindas = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'app.leadry.com.br'));
    if ($hostBoasVindas === '' || $hostBoasVindas === 'leadry.com.br' || $hostBoasVindas === 'www.leadry.com.br') {
        $hostBoasVindas = 'app.leadry.com.br';
    }
    $urlLogin = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'https') . '://' . $hostBoasVindas . '/login.html';

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
      <meta charset='UTF-8'>
      <title>Bem-vindo ao Leadry</title>
      <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; color: #1e293b; }
        .card { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .header { background: #0f172a; padding: 28px 24px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.5px; }
        .header span { color: #38bdf8; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .content { padding: 32px 28px; line-height: 1.6; }
        .welcome-title { font-size: 18px; font-weight: 700; margin-bottom: 12px; color: #0f172a; }
        .info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px; margin: 20px 0; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #64748b; font-weight: 600; }
        .info-val { color: #0f172a; font-weight: 700; font-family: monospace; font-size: 15px; }
        .btn { display: block; width: 100%; box-sizing: border-box; text-align: center; background: #2563eb; color: #ffffff !important; padding: 14px 20px; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 15px; margin-top: 24px; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #94a3b8; background: #f8fafc; border-top: 1px solid #f1f5f9; }
      </style>
    </head>
    <body>
      <div class='card'>
        <div class='header'>
          <span>Sistema de Gestão & CRM</span>
          <h1>Leadry</h1>
        </div>
        <div class='content'>
          <div class='welcome-title'>Olá, {$nomeUsuario}! 👋</div>
          <p style='color: #475569; font-size: 15px; margin-top: 0;'>
            Você acaba de ser cadastrado(a) na equipe da empresa <strong>{$nomeEmpresa}</strong> no Leadry.
          </p>

          <div class='info-box'>
            <div class='info-row'>
              <span class='info-label'>Seu Cargo / Perfil:</span>
              <span style='color: #0f172a; font-weight: 600;'>{$cargoFormatado}</span>
            </div>
            <div class='info-row'>
              <span class='info-label'>Login / E-mail:</span>
              <span class='info-val'>{$email}</span>
            </div>
            <div class='info-row'>
              <span class='info-label'>Senha Provisória:</span>
              <span class='info-val'>{$senha}</span>
            </div>
          </div>

          <p style='font-size: 13px; color: #64748b; margin-bottom: 0;'>
            🔒 <em>Recomendamos que você altere sua senha no primeiro acesso para sua total segurança.</em>
          </p>

          <a href='{$urlLogin}' class='btn' target='_blank'>Acessar o Painel Leadry</a>
        </div>
        <div class='footer'>
          Este é um e-mail automático gerado pela plataforma Leadry em nome de {$nomeEmpresa}.<br>
          Se você não reconhece este cadastro, favor desconsiderar.
        </div>
      </div>
    </body>
    </html>
    ";
}

/**
 * Gera template HTML de recuperação de senha com código de verificação de 6 dígitos
 */
function gerarTemplateRecuperacaoSenha($nomeUsuario, $nomeEmpresa, $codigo, $minutosExpiracao = 30) {
    $nomeEsc = htmlspecialchars((string)$nomeUsuario, ENT_QUOTES, 'UTF-8');
    $empEsc  = htmlspecialchars((string)$nomeEmpresa, ENT_QUOTES, 'UTF-8');
    $codEsc  = htmlspecialchars((string)$codigo, ENT_QUOTES, 'UTF-8');
    $dataHora = date('d/m/Y H:i');

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
      <meta charset='UTF-8'>
      <title>Recuperação de Senha — Leadry</title>
      <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; color: #1e293b; }
        .card { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .header { background: #0f172a; padding: 26px 24px; text-align: center; }
        .header h1 { color: #ffffff; margin: 4px 0 0 0; font-size: 22px; font-weight: 700; }
        .header span { color: #34d399; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .content { padding: 30px 28px; line-height: 1.6; }
        .code-box { background: #f0fdf4; border: 2px dashed #10b981; border-radius: 10px; padding: 20px; text-align: center; margin: 22px 0; }
        .code-label { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #047857; font-weight: 700; margin-bottom: 8px; }
        .code-value { font-size: 34px; font-weight: 800; letter-spacing: 8px; color: #064e3b; font-family: monospace; }
        .footer { padding: 18px 24px; text-align: center; font-size: 12px; color: #94a3b8; background: #f8fafc; border-top: 1px solid #f1f5f9; }
      </style>
    </head>
    <body>
      <div class='card'>
        <div class='header'>
          <span>Segurança da Conta</span>
          <h1>Leadry</h1>
        </div>
        <div class='content'>
          <h2 style='margin-top: 0; font-size: 18px; color: #0f172a;'>Olá, {$nomeEsc}!</h2>
          <p style='color: #475569; font-size: 15px;'>
            Recebemos uma solicitação para redefinir a sua senha de acesso ao <strong>Leadry</strong> ({$empEsc}).
          </p>

          <div class='code-box'>
            <div class='code-label'>Seu Código de Verificação</div>
            <div class='code-value'>{$codEsc}</div>
          </div>

          <p style='color: #475569; font-size: 14px;'>
            Digite este código na tela de recuperação de senha para criar uma nova senha. Por segurança, ele é válido por <strong>{$minutosExpiracao} minutos</strong> e pode ser usado apenas uma vez.
          </p>
          <p style='color: #64748b; font-size: 13px; margin-bottom: 0;'>
            Se você não solicitou esta alteração, pode ignorar este e-mail com tranquilidade — sua senha atual continuará funcionando normalmente.
          </p>
        </div>
        <div class='footer'>
          Solicitação registrada em {$dataHora} • Leadry CRM & Gestão
        </div>
      </div>
    </body>
    </html>
    ";
}

/**
 * Gera template HTML de confirmação de alteração de senha
 */
function gerarTemplateConfirmacaoAlteracaoSenha($nomeUsuario, $nomeEmpresa) {
    $nomeEsc = htmlspecialchars((string)$nomeUsuario, ENT_QUOTES, 'UTF-8');
    $empEsc  = htmlspecialchars((string)$nomeEmpresa, ENT_QUOTES, 'UTF-8');
    $dataHora = date('d/m/Y H:i');

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
      <meta charset='UTF-8'>
      <title>Senha Alterada — Leadry</title>
    </head>
    <body style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f4f6f8; padding:20px; color:#1e293b;\">
      <div style='max-width:520px; margin:0 auto; background:#ffffff; border-radius:12px; border:1px solid #e2e8f0; overflow:hidden;'>
        <div style='background:#0f172a; padding:22px; text-align:center;'>
          <div style='color:#34d399; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px;'>Aviso de Segurança</div>
          <h1 style='color:#ffffff; margin:4px 0 0 0; font-size:20px;'>Leadry</h1>
        </div>
        <div style='padding:26px; line-height:1.6;'>
          <h2 style='margin-top:0; font-size:17px; color:#0f172a;'>Sua senha foi alterada com sucesso</h2>
          <p style='color:#475569; font-size:14px;'>
            Olá, <strong>{$nomeEsc}</strong>! Confirmamos que a senha da sua conta na empresa <strong>{$empEsc}</strong> foi atualizada em <strong>{$dataHora}</strong>.
          </p>
          <p style='color:#64748b; font-size:13px; margin-bottom:0;'>
            Caso você não reconheça esta alteração, procure imediatamente o administrador da sua empresa.
          </p>
        </div>
      </div>
    </body>
    </html>
    ";
}

/**
 * Gera template HTML de novo lead comercial vindo da Landing Page (www.leadry.com.br)
 */
function gerarTemplateLeadComercial(array $lead) {
    $nome     = htmlspecialchars((string)($lead['nome'] ?? ''), ENT_QUOTES, 'UTF-8');
    $empresa  = htmlspecialchars((string)($lead['empresa'] ?? 'Não informada'), ENT_QUOTES, 'UTF-8');
    $whatsapp = htmlspecialchars((string)($lead['whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email    = htmlspecialchars((string)($lead['email'] ?? 'Não informado'), ENT_QUOTES, 'UTF-8');
    $segmento = htmlspecialchars((string)($lead['segmento'] ?? 'Não informado'), ENT_QUOTES, 'UTF-8');
    $plano    = htmlspecialchars((string)($lead['plano_interesse'] ?? 'Não especificado'), ENT_QUOTES, 'UTF-8');
    $mensagem = nl2br(htmlspecialchars((string)($lead['mensagem'] ?? 'Sem observações adicionais.'), ENT_QUOTES, 'UTF-8'));
    $dataHora = date('d/m/Y H:i');

    $telLimpo = preg_replace('/[^0-9]/', '', (string)($lead['whatsapp'] ?? ''));
    if (strlen($telLimpo) >= 10 && strpos($telLimpo, '55') !== 0) {
        $telLimpo = '55' . $telLimpo;
    }
    $msgResposta = rawurlencode("Olá {$lead['nome']}! Aqui é da equipe Leadry. Recebemos seu pedido de demonstração pelo site — qual o melhor horário para conversarmos?");
    $linkWppLead = $telLimpo ? "https://wa.me/{$telLimpo}?text={$msgResposta}" : '';

    $btnWppHtml = $linkWppLead
        ? "<a href='{$linkWppLead}' target='_blank' style='display:inline-block; background:#059669; color:#ffffff !important; padding:12px 22px; border-radius:8px; text-decoration:none; font-weight:700; font-size:14px; margin-top:16px;'>💬 Chamar {$nome} no WhatsApp</a>"
        : "";

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
      <meta charset='UTF-8'>
      <title>Novo Lead Comercial — Leadry</title>
    </head>
    <body style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f4f7f6; padding:20px; color:#1e293b;\">
      <div style='max-width:560px; margin:0 auto; background:#ffffff; border-radius:14px; border:1px solid #e2e8f0; overflow:hidden;'>
        <div style='background:#064e3b; padding:24px; text-align:center;'>
          <div style='color:#6ee7b7; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px;'>Novo Lead pelo Site</div>
          <h1 style='color:#ffffff; margin:6px 0 0 0; font-size:21px;'>Solicitação de Demonstração</h1>
        </div>
        <div style='padding:26px; line-height:1.6;'>
          <table style='width:100%; border-collapse:collapse; font-size:14px;'>
            <tr><td style='padding:8px 0; color:#64748b; width:140px; font-weight:600;'>Nome:</td><td style='padding:8px 0; color:#0f172a; font-weight:700;'>{$nome}</td></tr>
            <tr><td style='padding:8px 0; color:#64748b; font-weight:600;'>Empresa:</td><td style='padding:8px 0; color:#0f172a;'>{$empresa}</td></tr>
            <tr><td style='padding:8px 0; color:#64748b; font-weight:600;'>WhatsApp:</td><td style='padding:8px 0; color:#059669; font-weight:700;'>{$whatsapp}</td></tr>
            <tr><td style='padding:8px 0; color:#64748b; font-weight:600;'>E-mail:</td><td style='padding:8px 0; color:#0f172a;'>{$email}</td></tr>
            <tr><td style='padding:8px 0; color:#64748b; font-weight:600;'>Segmento:</td><td style='padding:8px 0; color:#0f172a;'>{$segmento}</td></tr>
            <tr><td style='padding:8px 0; color:#64748b; font-weight:600;'>Interesse:</td><td style='padding:8px 0; color:#0f172a; font-weight:600;'>{$plano}</td></tr>
          </table>
          <div style='margin-top:16px; background:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid #059669; border-radius:8px; padding:12px 14px; font-size:14px; color:#334155;'>
            <div style='font-size:11px; text-transform:uppercase; font-weight:700; color:#047857; margin-bottom:4px;'>Mensagem / Necessidade</div>
            {$mensagem}
          </div>
          <div style='text-align:center;'>{$btnWppHtml}</div>
        </div>
        <div style='padding:16px 24px; text-align:center; font-size:12px; color:#94a3b8; background:#f8fafc; border-top:1px solid #f1f5f9;'>
          Recebido em {$dataHora} via www.leadry.com.br
        </div>
      </div>
    </body>
    </html>
    ";
}

/**
 * Gera template HTML de boas-vindas para nova empresa cadastrada no Teste Grátis (Free Trial — Issue #13)
 */
function gerarTemplateBoasVindasTrial($nomeUsuario, $nomeEmpresa, $emailUsuario, $dataFimTrial, $diasTrial = 14) {
    $nomeEsc  = htmlspecialchars((string)$nomeUsuario, ENT_QUOTES, 'UTF-8');
    $empEsc   = htmlspecialchars((string)$nomeEmpresa, ENT_QUOTES, 'UTF-8');
    $emailEsc = htmlspecialchars((string)$emailUsuario, ENT_QUOTES, 'UTF-8');
    $diasInt  = (int)$diasTrial;
    $fimFmt   = $dataFimTrial ? date('d/m/Y', strtotime((string)$dataFimTrial)) : '';
    $hostTrial = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'app.leadry.com.br'));
    if ($hostTrial === '' || $hostTrial === 'leadry.com.br' || $hostTrial === 'www.leadry.com.br') {
        $hostTrial = 'app.leadry.com.br';
    }
    $urlLoginTrial = 'https://' . $hostTrial . '/login.html';

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
      <meta charset='UTF-8'>
      <title>Bem-vindo ao Leadry — Seu Teste Grátis Começou!</title>
    </head>
    <body style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f4f7f6; padding:20px; color:#1e293b;\">
      <div style='max-width:560px; margin:0 auto; background:#ffffff; border-radius:14px; border:1px solid #e2e8f0; overflow:hidden; box-shadow:0 6px 24px rgba(6,78,59,0.08);'>
        <div style='background:linear-gradient(135deg, #064e3b 0%, #059669 100%); padding:28px 24px; text-align:center;'>
          <div style='color:#a7f3d0; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px;'>Teste Grátis Ativado • {$diasInt} Dias</div>
          <h1 style='color:#ffffff; margin:8px 0 0 0; font-size:23px;'>Bem-vindo(a) ao Leadry! 🎉</h1>
        </div>
        <div style='padding:28px 26px; line-height:1.65;'>
          <h2 style='margin-top:0; font-size:18px; color:#0f172a;'>Olá, {$nomeEsc}!</h2>
          <p style='color:#475569; font-size:15px;'>
            A conta da empresa <strong>{$empEsc}</strong> já está pronta para uso com todos os recursos do <strong>Plano Profissional</strong> liberados gratuitamente até <strong>{$fimFmt}</strong>.
          </p>

          <div style='background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:16px 18px; margin:18px 0;'>
            <div style='font-size:12px; font-weight:800; color:#065f46; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:8px;'>Seus primeiros 4 passos no Leadry</div>
            <ol style='margin:0; padding-left:18px; color:#1e293b; font-size:14px;'>
              <li style='margin-bottom:5px;'>Suba o <strong>logotipo da sua empresa</strong> em Configurações</li>
              <li style='margin-bottom:5px;'>Cadastre seu <strong>1º cliente ou lead</strong> no Funil CRM</li>
              <li style='margin-bottom:5px;'>Adicione seu <strong>1º produto</strong> no Estoque</li>
              <li>Emita seu <strong>1º orçamento em PDF</strong> pronto para enviar no WhatsApp</li>
            </ol>
          </div>

          <p style='color:#475569; font-size:13.5px;'>
            <strong>Seu login de acesso:</strong> {$emailEsc}
          </p>

          <div style='text-align:center; margin:22px 0 10px;'>
            <a href='{$urlLoginTrial}' target='_blank' style='display:inline-block; background:#059669; color:#ffffff !important; padding:13px 26px; border-radius:9px; text-decoration:none; font-weight:700; font-size:15px;'>Acessar Minha Conta Leadry →</a>
          </div>

          <p style='color:#64748b; font-size:12.5px; margin-bottom:0; text-align:center;'>
            Precisa de ajuda para configurar sua operação? Responda este e-mail ou fale conosco no WhatsApp.
          </p>
        </div>
        <div style='padding:15px 24px; text-align:center; font-size:12px; color:#94a3b8; background:#f8fafc; border-top:1px solid #f1f5f9;'>
          Leadry CRM &amp; Gestão • Seus clientes, pedidos e estoque em total sintonia.
        </div>
      </div>
    </body>
    </html>
    ";
}

/**
 * Notifica a equipe comercial do Leadry quando uma nova empresa inicia um Teste Grátis
 */
function gerarTemplateNotificacaoNovoTrial(array $dados) {
    $nome     = htmlspecialchars((string)($dados['nome'] ?? ''), ENT_QUOTES, 'UTF-8');
    $empresa  = htmlspecialchars((string)($dados['empresa'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email    = htmlspecialchars((string)($dados['email'] ?? ''), ENT_QUOTES, 'UTF-8');
    $whatsapp = htmlspecialchars((string)($dados['whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8');
    $segmento = htmlspecialchars((string)($dados['segmento'] ?? ''), ENT_QUOTES, 'UTF-8');
    $fimFmt   = !empty($dados['data_fim_trial']) ? date('d/m/Y', strtotime((string)$dados['data_fim_trial'])) : '';
    $agora    = date('d/m/Y H:i');

    $telLimpo = preg_replace('/[^0-9]/', '', (string)($dados['whatsapp'] ?? ''));
    if (strlen($telLimpo) >= 10 && strpos($telLimpo, '55') !== 0) {
        $telLimpo = '55' . $telLimpo;
    }
    $msgBoasVindas = rawurlencode("Olá {$dados['nome']}! Vi que você acabou de criar sua conta de teste grátis da {$dados['empresa']} no Leadry. Se precisar de qualquer ajuda para dar os primeiros passos, pode contar comigo!");
    $btnWpp = $telLimpo
        ? "<a href='https://wa.me/{$telLimpo}?text={$msgBoasVindas}' target='_blank' style='display:inline-block; background:#059669; color:#ffffff !important; padding:11px 20px; border-radius:8px; text-decoration:none; font-weight:700; font-size:14px; margin-top:14px;'>💬 Dar Boas-Vindas no WhatsApp</a>"
        : '';

    return "
    <!DOCTYPE html>
    <html lang='pt-BR'>
    <head><meta charset='UTF-8'><title>Nova Conta Free Trial — Leadry</title></head>
    <body style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background:#f4f7f6; padding:20px; color:#1e293b;\">
      <div style='max-width:540px; margin:0 auto; background:#ffffff; border-radius:12px; border:1px solid #e2e8f0; overflow:hidden;'>
        <div style='background:#064e3b; padding:20px; text-align:center;'>
          <div style='color:#6ee7b7; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px;'>Auto-Cadastro SaaS</div>
          <h1 style='color:#ffffff; margin:4px 0 0 0; font-size:19px;'>🚀 Nova Empresa em Teste Grátis!</h1>
        </div>
        <div style='padding:22px; font-size:14px; line-height:1.6;'>
          <p style='margin:0 0 8px;'><strong>Empresa:</strong> {$empresa}</p>
          <p style='margin:0 0 8px;'><strong>Responsável:</strong> {$nome}</p>
          <p style='margin:0 0 8px;'><strong>E-mail:</strong> {$email}</p>
          <p style='margin:0 0 8px;'><strong>WhatsApp:</strong> {$whatsapp}</p>
          <p style='margin:0 0 8px;'><strong>Segmento:</strong> {$segmento}</p>
          <p style='margin:0 0 8px;'><strong>Trial válido até:</strong> {$fimFmt}</p>
          <div style='text-align:center;'>{$btnWpp}</div>
        </div>
        <div style='padding:12px 20px; text-align:center; font-size:11px; color:#94a3b8; background:#f8fafc;'>
          Registrado automaticamente em {$agora}
        </div>
      </div>
    </body>
    </html>
    ";
}
