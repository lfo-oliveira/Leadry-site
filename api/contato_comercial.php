<?php
/**
 * LEADRY — API Pública de Captura de Leads Comerciais (Landing Page)
 * Recebe solicitações de demonstração / contato da página inicial e envia para contato@leadry.com.br via SMTP.
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido.']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$raw = file_get_contents('php://input');
$b = json_decode($raw, true);
if (!is_array($b)) {
    $b = $_POST;
}

// Honeypot anti-spam: se preenchido por robô, responde sucesso silenciosamente
if (!empty($b['website'])) {
    echo json_encode(['sucesso' => true, 'mensagem' => 'Solicitação recebida com sucesso!']);
    exit;
}

// Rate limit simples por sessão (evita disparo repetitivo)
$ultimoEnvio = (int)($_SESSION['ultimo_lead_comercial_ts'] ?? 0);
if ($ultimoEnvio > 0 && (time() - $ultimoEnvio) < 20) {
    http_response_code(429);
    echo json_encode(['sucesso' => false, 'erro' => 'Aguarde alguns segundos antes de enviar uma nova solicitação.']);
    exit;
}

$nome           = trim((string)($b['nome'] ?? ''));
$empresa        = trim((string)($b['empresa'] ?? ''));
$whatsapp       = trim((string)($b['whatsapp'] ?? ''));
$email          = trim((string)($b['email'] ?? ''));
$segmento       = trim((string)($b['segmento'] ?? ''));
$planoInteresse = trim((string)($b['plano_interesse'] ?? 'Demonstração Geral'));
$mensagem       = trim((string)($b['mensagem'] ?? ''));

$whatsappDigitos = preg_replace('/[^0-9]/', '', $whatsapp);

if (mb_strlen($nome) < 2) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Por favor, informe seu nome completo.']);
    exit;
}

if (strlen($whatsappDigitos) < 10) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Informe um número de WhatsApp válido com DDD.']);
    exit;
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'O e-mail informado não parece válido.']);
    exit;
}

$emailDestino = 'contato@leadry.com.br';
$whatsappComercial = '5516996189596';

$textoWppCliente = "Olá! Me chamo {$nome}" . ($empresa !== '' ? " ({$empresa})" : '') .
    ". Acabei de solicitar uma demonstração no site do Leadry" .
    ($planoInteresse !== '' ? " — interesse: {$planoInteresse}" : '') .
    ($segmento !== '' ? " | segmento: {$segmento}" : '') . ".";

$whatsappUrl = "https://wa.me/{$whatsappComercial}?text=" . rawurlencode($textoWppCliente);

require_once __DIR__ . '/../config/email.php';

$assunto = "Novo Lead Leadry: {$nome}" . ($empresa !== '' ? " — {$empresa}" : '');
$corpoHtml = gerarTemplateLeadComercial([
    'nome'            => $nome,
    'empresa'         => $empresa !== '' ? $empresa : 'Não informada',
    'whatsapp'        => $whatsapp,
    'email'           => $email !== '' ? $email : 'Não informado',
    'segmento'        => $segmento !== '' ? $segmento : 'Não informado',
    'plano_interesse' => $planoInteresse !== '' ? $planoInteresse : 'Demonstração Geral',
    'mensagem'        => $mensagem !== '' ? $mensagem : 'Solicitou contato para demonstração do sistema.'
]);

$emailEnviado = false;
$erroEmail = '';
try {
    $res = enviarEmailSmtp($emailDestino, 'Comercial Leadry', $assunto, $corpoHtml);
    $emailEnviado = !empty($res['sucesso']);
    if (!$emailEnviado) {
        $erroEmail = $res['erro'] ?? 'Falha ao enviar via SMTP.';
    }
} catch (\Throwable $e) {
    $emailEnviado = false;
    $erroEmail = $e->getMessage();
}

$_SESSION['ultimo_lead_comercial_ts'] = time();

if ($emailEnviado) {
    echo json_encode([
        'sucesso'       => true,
        'email_enviado' => true,
        'mensagem'      => 'Solicitação enviada com sucesso! Nossa equipe entrará em contato em breve — ou, se preferir, agilize agora mesmo pelo WhatsApp.',
        'whatsapp_url'  => $whatsappUrl
    ]);
    exit;
}

// Fallback amigável: nunca deixa um lead interessado na mão mesmo se o SMTP oscilar
echo json_encode([
    'sucesso'       => true,
    'email_enviado' => false,
    'aviso_tecnico' => $erroEmail,
    'mensagem'      => 'Recebemos seus dados! Para atendimento imediato, clique no botão abaixo para abrir o WhatsApp com sua solicitação preenchida.',
    'whatsapp_url'  => $whatsappUrl
]);
exit;
