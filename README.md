# Leadry — Site Institucional (`leadry.com.br`)

Repositório exclusivo da Landing Page institucional, páginas institucionais/legais, captura de leads comerciais, otimizações de busca por IA (GEO/AEO) e servidor MCP público somente leitura do **Leadry**.

- **Site institucional (canônico):** https://leadry.com.br/
- **Aplicação SaaS (repositório separado `lfo-oliveira/Leadry`):** https://app.leadry.com.br/
- **Resumo para LLMs:** https://leadry.com.br/llms.txt
- **MCP Server Card (SEP-1649):** https://leadry.com.br/.well-known/mcp/server-card.json
- **Endpoint MCP Público (read-only):** https://leadry.com.br/mcp
- **Histórico de mudanças:** [`CHANGELOG.md`](CHANGELOG.md)
- **Acompanhamento de tarefas:** [GitHub Issues](https://github.com/lfo-oliveira/Leadry-site/issues)

---

## Estrutura do Projeto

- `index.html` — Landing page oficial do Leadry (JSON-LD `@graph` completo com `Organization`, `WebSite`, `SoftwareApplication` + `offers` e `FAQPage`, seção `#faq`, vitrine `#telas` acessível sem JS, WebMCP e `<picture>` WebP responsivo)
- `sobre.html` e `contato.html` — Páginas institucionais dedicadas (`AboutPage` e `ContactPage`), também acessíveis via `/sobre`, `/about`, `/contato` e `/contact`
- `termos.html` e `privacidade.html` — Termos de Uso e Política de Privacidade (LGPD)
- `assets/`
  - `css/landing.css` — Design System oficial (com `@font-face` fallbacks calibrados para evitar CLS)
  - `img/` — Imagens originais em PNG + versões responsivas otimizadas em WebP (`logo-leadry.webp`, `hero-kanban-real-{800,1200}.webp`, `demo-*-960.webp` e `.webp`)
  - `js/config-comercial.js` — Fonte centralizada de links comerciais, WhatsApp e Chrome Web Store
- `api/`
  - `contato_comercial.php` — Endpoint de captura de demonstrações (envio via SMTP + fallback WhatsApp)
  - `mcp.php` — Servidor MCP público somente leitura (Streamable HTTP / JSON-RPC 2.0), exposto em `/mcp`
- `.well-known/mcp/server-card.json` — Metadados de descoberta do servidor MCP (SEP-1649 / SEP-2127)
- `llms.txt` — Resumo estruturado em Markdown para agentes e motores de busca por IA
- `robots.txt` — Política de rastreamento com `Content-Signal`, permissões explícitas para crawlers de busca/IA e declaração de `Sitemap`
- `sitemap.xml` — Mapa de URLs canônicas com `<lastmod>`
- `.htaccess` — Compressão Gzip, cache HTTP (1 ano para ativos versionados e 5 min para HTML), redirecionamentos `301` (HTTPS, `www` → sem `www`, `/index.html` → `/`, `/login.html` e `/dashboard.html` → `app.leadry.com.br`), cabeçalhos RFC 8288 `Link`, negociação `Accept: text/markdown` e roteamento de `/mcp`, `/sobre`, `/about`, `/contato` e `/contact`

---

## Configuração de E-mail no Servidor (Hostinger)

Por segurança, nenhuma senha SMTP é versionada neste repositório. No servidor de produção, configure uma das opções:
1. Criar `config/env.local.php` (usando `config/env.local.example.php` como modelo); ou
2. Definir a variável de ambiente `LEADRY_SMTP_PASS` no painel da hospedagem.
