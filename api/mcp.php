<?php
/**
 * LEADRY — Servidor MCP Público (Streamable HTTP / JSON-RPC 2.0)
 * Exposto em https://www.leadry.com.br/mcp via .htaccess.
 * Fornece ferramentas e recursos públicos somente leitura sobre o Leadry CRM.
 */

declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, MCP-Protocol-Version, Mcp-Session-Id');
header('Cache-Control: no-cache, must-revalidate');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method === 'GET') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'name' => 'br.com.leadry/public-info',
        'version' => '1.0.0',
        'title' => 'Leadry CRM — Public MCP Server',
        'transport' => 'streamable-http',
        'endpoint' => 'https://www.leadry.com.br/mcp',
        'serverCard' => 'https://www.leadry.com.br/.well-known/mcp/server-card.json',
        'documentation' => 'https://www.leadry.com.br/llms.txt',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST, OPTIONS');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input');
$request = json_decode($rawBody ?: '', true);

if (!is_array($request) || !isset($request['method']) || !is_string($request['method'])) {
    http_response_code(400);
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => null,
        'error' => [
            'code' => -32600,
            'message' => 'Invalid Request: expected JSON-RPC 2.0 object with method.',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$id = $request['id'] ?? null;
$rpcMethod = $request['method'];
$params = is_array($request['params'] ?? null) ? $request['params'] : [];

// Notificações JSON-RPC (sem id) retornam 202 Accepted sem corpo
if ($id === null && strpos($rpcMethod, 'notifications/') === 0) {
    http_response_code(202);
    exit;
}

function mcpSuccess($id, array $result): void {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mcpError($id, int $code, string $message): void {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'error' => [
            'code' => $code,
            'message' => $message,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$leadryData = [
    'overview' => [
        'produto' => 'Leadry',
        'site' => 'https://www.leadry.com.br/',
        'app' => 'https://app.leadry.com.br/login.html',
        'resumo' => 'Plataforma SaaS brasileira que integra CRM Kanban, orçamentos e pedidos em PDF, controle de estoque transacional (ACID), financeiro com fluxo de caixa e DRE simplificada, extensão para WhatsApp Web com Timeline 360°, agenda de visitas, comissões e pós-venda NPS.',
        'segmentos' => [
            'Móveis Planejados & Marcenarias',
            'Revestimentos, Portas & Acabamentos',
            'Vidraçarias, Esquadrias & Marmorarias',
            'Comércio, Lojas & Distribuidoras',
            'Prestadores de Serviço & Instalações',
            'Oficinas, Estúdios & Assistências Técnicas',
        ],
        'diferenciais' => [
            '100% online no computador e celular',
            'Sem taxa por mensagem no WhatsApp (extensão oficial Leadry CRM — WhatsApp Sync)',
            'Baixa automática de estoque (ACID), lançamento financeiro e comissão em 1 clique ao aprovar orçamento',
            'Importação rápida de clientes e produtos via Excel/CSV',
            'Arquitetura SaaS Multi-Tenant com isolamento por empresa e ferramentas nativas LGPD',
        ],
    ],
    'plans' => [
        'moeda' => 'BRL',
        'periodicidade' => 'mensal',
        'planos' => [
            [
                'nome' => 'Plano Básico',
                'preco_mensal' => 89.90,
                'limites' => 'Até 2 usuários ativos e 300 produtos ativos',
                'destaque' => false,
                'inclui' => [
                    'Funil CRM (Kanban) com termômetro de leads',
                    'Cadastro de clientes e fornecedores (PF/PJ)',
                    'Catálogo de produtos com controle de estoque ACID',
                    'Emissão de orçamentos e pedidos em PDF com logotipo',
                    'Envio rápido de proposta pelo WhatsApp',
                    'Alertas de estoque mínimo e follow-up de orçamentos',
                    'Importação de clientes e produtos via CSV/Excel',
                ],
            ],
            [
                'nome' => 'Plano Profissional',
                'preco_mensal' => 179.90,
                'limites' => 'Até 6 usuários ativos e 2.000 produtos ativos',
                'destaque' => true,
                'inclui' => [
                    'Tudo do Plano Básico',
                    'Financeiro completo (Contas a Receber, Pagar e Fluxo de Caixa)',
                    'Extensão WhatsApp Web + Timeline 360° do cliente',
                    'Tabelas de preço personalizadas e trava de desconto',
                    'Apuração e liquidação mensal de comissões',
                    'Agenda de visitas/medições + Google Agenda e .ics',
                    'Romaneio de entrega/montagem (sem valores) + Pós-Venda NPS',
                    'Central de reposição com cotação no WhatsApp do fornecedor',
                ],
            ],
            [
                'nome' => 'Plano Enterprise',
                'preco_mensal' => 315.99,
                'limites' => 'Usuários e produtos ilimitados',
                'destaque' => false,
                'inclui' => [
                    'Tudo do Plano Profissional',
                    'Perfis Admin, Gerente, Estoque e Vendedor',
                    'Implantação assistida e migração guiada de planilhas',
                    'Treinamento ao vivo para vendedores e gestores',
                    'Suporte prioritário direto via WhatsApp',
                    'Prioridade no roadmap de novas integrações e módulos',
                ],
            ],
        ],
    ],
    'contact' => [
        'razao_social' => 'LEADRY DESENVOLVIMENTO DE SOFTWARE SOB ENCOMENDA LTDA',
        'cnpj' => '70.564.478/0001-20',
        'cidade' => 'Araraquara — SP, Brasil',
        'whatsapp' => '+55-16-99618-9596',
        'whatsapp_url' => 'https://wa.me/5516996189596',
        'email' => 'contato@leadry.com.br',
        'instagram' => 'https://www.instagram.com/leadry_crm/',
        'chrome_web_store' => 'https://chromewebstore.google.com/detail/leadry-crm-%E2%80%94-whatsapp-syn/falhnibananjeoiabijmegfjebcejckc',
        'paginas' => [
            'home' => 'https://www.leadry.com.br/',
            'sobre' => 'https://www.leadry.com.br/sobre.html',
            'contato' => 'https://www.leadry.com.br/contato.html',
            'termos' => 'https://www.leadry.com.br/termos.html',
            'privacidade' => 'https://www.leadry.com.br/privacidade.html',
            'llms' => 'https://www.leadry.com.br/llms.txt',
        ],
    ],
];

switch ($rpcMethod) {
    case 'initialize':
        $clientVersion = is_string($params['protocolVersion'] ?? null) ? $params['protocolVersion'] : '2025-03-26';
        $supported = ['2025-03-26', '2024-11-05'];
        $negotiated = in_array($clientVersion, $supported, true) ? $clientVersion : '2025-03-26';
        mcpSuccess($id, [
            'protocolVersion' => $negotiated,
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
            ],
            'serverInfo' => [
                'name' => 'br.com.leadry/public-info',
                'version' => '1.0.0',
            ],
        ]);
        break;

    case 'ping':
        mcpSuccess($id, []);
        break;

    case 'tools/list':
        mcpSuccess($id, [
            'tools' => [
                [
                    'name' => 'get_leadry_overview',
                    'description' => 'Retorna a visão geral oficial do Leadry CRM, segmentos atendidos e principais diferenciais.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => new stdClass(),
                    ],
                ],
                [
                    'name' => 'get_leadry_plans',
                    'description' => 'Retorna os planos comerciais do Leadry (Básico, Profissional e Enterprise), preços mensais em BRL, limites e módulos incluídos.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => new stdClass(),
                    ],
                ],
                [
                    'name' => 'get_leadry_contact',
                    'description' => 'Retorna os dados institucionais da empresa e os canais oficiais de contato, demonstração e páginas legais do Leadry.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => new stdClass(),
                    ],
                ],
            ],
        ]);
        break;

    case 'tools/call':
        $toolName = is_string($params['name'] ?? null) ? $params['name'] : '';
        $map = [
            'get_leadry_overview' => $leadryData['overview'],
            'get_leadry_plans' => $leadryData['plans'],
            'get_leadry_contact' => $leadryData['contact'],
        ];
        if (!isset($map[$toolName])) {
            mcpError($id, -32602, "Unknown tool: {$toolName}");
        }
        $payload = $map[$toolName];
        mcpSuccess($id, [
            'content' => [
                [
                    'type' => 'text',
                    'text' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
                ],
            ],
            'structuredContent' => $payload,
        ]);
        break;

    case 'resources/list':
        mcpSuccess($id, [
            'resources' => [
                [
                    'uri' => 'leadry://llms.txt',
                    'name' => 'Leadry LLMs Summary',
                    'description' => 'Resumo completo em Markdown do Leadry CRM, funcionalidades, planos e links oficiais.',
                    'mimeType' => 'text/markdown',
                ],
            ],
        ]);
        break;

    case 'resources/read':
        $uri = is_string($params['uri'] ?? null) ? $params['uri'] : '';
        if ($uri !== 'leadry://llms.txt') {
            mcpError($id, -32602, "Unknown resource URI: {$uri}");
        }
        $llmsPath = dirname(__DIR__) . '/llms.txt';
        $text = is_readable($llmsPath) ? (file_get_contents($llmsPath) ?: '') : '# Leadry\nhttps://www.leadry.com.br/';
        mcpSuccess($id, [
            'contents' => [
                [
                    'uri' => 'leadry://llms.txt',
                    'mimeType' => 'text/markdown',
                    'text' => $text,
                ],
            ],
        ]);
        break;

    default:
        mcpError($id, -32601, "Method not found: {$rpcMethod}");
}
