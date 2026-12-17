# Leadry — Site Institucional (`www.leadry.com.br`)

Repositório exclusivo da Landing Page institucional, páginas legais (Termos de Uso e Privacidade LGPD) e captura de leads comerciais do **Leadry**.

- **Site institucional:** https://www.leadry.com.br/
- **Aplicação SaaS (repositório separado `lfo-oliveira/Leadry`):** https://app.leadry.com.br/

## Estrutura
- `index.html` — Landing page oficial do Leadry
- `termos.html` e `privacidade.html` — Termos de Uso e Política de Privacidade (LGPD)
- `assets/` — CSS (`landing.css`), logomarcas e configuração comercial (`config-comercial.js`)
- `api/contato_comercial.php` — Endpoint de captura de demonstrações (envio via SMTP + fallback WhatsApp)
- `.htaccess` — Compressão Gzip, cache HTTP e redirecionamento `301` de `/login.html` e `/dashboard.html` para `https://app.leadry.com.br/`
- `robots.txt` e `sitemap.xml` — Indexação SEO

## Configuração de E-mail no Servidor (Hostinger)
Por segurança, nenhuma senha SMTP é versionada neste repositório. No servidor de produção, configure uma das opções:
1. Criar `config/env.local.php` (usando `config/env.local.example.php` como modelo); ou
2. Definir a variável de ambiente `LEADRY_SMTP_PASS` no painel da hospedagem.
