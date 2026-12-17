<?php
/**
 * LEADRY SITE — Carregador de Ambiente (Site Institucional)
 * Carrega configurações locais opcionais (SMTP) fora do versionamento Git.
 */

if (!function_exists('leadryCarregarEnvConfig')) {
    function leadryCarregarEnvConfig(): array {
        static $cfg = null;
        if ($cfg !== null) {
            return $cfg;
        }

        $hostHttp = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
        $envDetectado = 'producao';
        if (preg_match('/^(homolog|teste|staging)\./i', $hostHttp)) {
            $envDetectado = 'homologacao';
        } elseif ($hostHttp === 'localhost' || strpos($hostHttp, '127.0.0.1') === 0 || strpos($hostHttp, 'localhost:') === 0) {
            $envDetectado = 'local';
        }

        $local = [];
        $candidatos = [
            __DIR__ . '/env.producao.local.php',
            __DIR__ . '/env.local.php',
            dirname(__DIR__, 1) . '/leadry-env.local.php',
        ];
        foreach ($candidatos as $candidato) {
            if (@file_exists($candidato) && @is_readable($candidato)) {
                $loaded = include $candidato;
                if (is_array($loaded)) {
                    $local = $loaded;
                    break;
                }
            }
        }

        $cfg = array_merge([
            'app_env'          => $envDetectado,
            'http_host'        => $hostHttp,
            'smtp_redirect_to' => ($envDetectado === 'producao') ? '' : (getenv('LEADRY_SMTP_REDIRECT') ?: ''),
            'smtp_desativar'   => false,
        ], $local);

        return $cfg;
    }
}

if (!function_exists('leadryEnv')) {
    function leadryEnv(string $chave, $padrao = null) {
        $cfg = leadryCarregarEnvConfig();
        return array_key_exists($chave, $cfg) && $cfg[$chave] !== '' ? $cfg[$chave] : $padrao;
    }
}

if (!function_exists('leadryAppEnv')) {
    function leadryAppEnv(): string {
        return (string)leadryEnv('app_env', 'producao');
    }
}

if (!function_exists('leadryEhHomologacao')) {
    function leadryEhHomologacao(): bool {
        return leadryAppEnv() === 'homologacao';
    }
}
