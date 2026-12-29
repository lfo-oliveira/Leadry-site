# Changelog — Site Institucional Leadry (`leadry.com.br`)

Registro histórico de atualizações, otimizações de busca por IA (GEO/AEO), protocolo MCP e performance do site institucional do **Leadry**.

---

## [2026-12-29] — Busca por IA (Agent-Ready), MCP Público, Domínio Canônico e Performance

### Domínio Canônico & Imagens WebP — Issue #4 (`918660f`)
- Padronizado o domínio canônico para **`https://leadry.com.br/`** (sem `www`), eliminando o segundo redirecionamento (`301`) no teste de velocidade e alinhando `canonical`, `sitemap.xml`, `robots.txt`, `llms.txt`, JSON-LD, MCP Server Card e `api/mcp.php` ao domínio já indexado no Google.
- Configurado redirecionamento permanente `301` de `www.leadry.com.br` → `https://leadry.com.br/` e `/index.html` → `/` no `.htaccess`.
- Geradas 10 versões **WebP responsivas** em `assets/img/` com redução de **80% a 90%** no peso das imagens:
  - `logo-leadry.webp` (8,1 KB vs 40,6 KB PNG)
  - `hero-kanban-real-{800,1200}.webp` e `hero-kanban-real.webp` (25,1 KB / 45,2 KB vs 243,2 KB PNG)
  - `demo-timeline-whatsapp`, `demo-bi-dre` e `demo-financeiro-caixa` (`-960.webp` e `.webp`)
- Aplicado `<picture>` com `srcset`/`sizes` (mantendo PNG como fallback) e `<link rel="preload" as="image" type="image/webp" fetchpriority="high">` para a imagem LCP do Hero.

### Otimização de Performance / PageSpeed — Issue #3 (`25b498c`)
- Removido `@import` bloqueante de Google Fonts de `assets/css/landing.css`.
- Carregamento de fontes (`Outfit` e `DM Sans`) migrado para `<head>` com `preconnect`, stylesheet não-bloqueante (`media="print" onload="this.media='all'"`) e `@font-face` fallbacks calibrados (`size-adjust`) para eliminar CLS na troca de fontes.
- Adicionados atributos `width="420" height="122"` e `decoding="async"` em todas as ocorrências do logo (100% das imagens com dimensões explícitas).
- Cache HTTP de ativos estáticos versionados no `.htaccess` ampliado de 30 dias para **1 ano (`max-age=31536000`)**.

### MCP Server Card, Servidor MCP Público e Páginas Institucionais — Issue #2 (`2a6026a`)
- Publicado MCP Server Card (SEP-1649 / SEP-2127) em `/.well-known/mcp/server-card.json`.
- Criado servidor MCP público somente leitura (`api/mcp.php`, roteado em `https://leadry.com.br/mcp`) compatível com Streamable HTTP / JSON-RPC 2.0, expondo 3 ferramentas (`get_leadry_overview`, `get_leadry_plans`, `get_leadry_contact`) e o recurso `leadry://llms.txt`.
- Criadas páginas dedicadas [`sobre.html`](sobre.html) (`AboutPage`) e [`contato.html`](contato.html) (`ContactPage`) com aliases `/sobre`, `/about`, `/contato` e `/contact`, linkadas na homepage, `sitemap.xml` e `llms.txt`.

### SEO para Busca por IA (GEO / AEO) — Issue #1 (`e3005b8`, `bdcba34`)
- Criado [`llms.txt`](llms.txt) na raiz com resumo estruturado do Leadry, segmentos, funcionalidades, planos/preços em BRL, links oficiais e dados da empresa.
- Atualizado [`robots.txt`](robots.txt) com diretiva `Content-Signal: search=yes, ai-input=yes, ai-train=yes` e regras explícitas (`Allow: /`) para os principais bots de busca e IA.
- Enriquecido o JSON-LD da `index.html` para `@graph` com 4 tipos: `Organization` (incluindo `sameAs` para `@leadry_crm` e extensão Chrome Web Store), `WebSite`, `SoftwareApplication` (com `featureList`, screenshots e `offers` dos 3 planos/preços) e `FAQPage`.
- Adicionada seção visível de **Perguntas Frequentes (`#faq`)** sincronizada com o `FAQPage`.
- Refatorada a vitrine de telas (`#telas`) para manter todas as 3 imagens e legendas legíveis no HTML inicial sem depender de cliques via JavaScript.
- Adicionado suporte a **WebMCP** (`toolname`/`tooldescription` no formulário `#formLeadComercial` e registro via `navigator.modelContext.registerTool()`).
- Configurados no `.htaccess` cabeçalho RFC 8288 `Link`, `Vary: Accept`, cache curto para `.html` (`max-age=300`) e negociação `Accept: text/markdown` entregando `llms.txt` com `Content-Type: text/markdown`.

### Pendências Externas Acompanhadas — Issue #5 (Aberta)
- Liberação explícita de crawlers de IA (`GPTBot`, `Meta-ExternalAgent`) no hPanel da Hostinger (`Desempenho → CDN → AI Audit`).
- Reenvio do `sitemap.xml` no Google Search Console e Bing Webmaster Tools.
- Construção de citações externas (Google Perfil da Empresa, diretórios B2B e LinkedIn) vinculadas via `sameAs`.

---

## [2026-12-18] — Telas Reais, Valores dos Planos e Dados da Empresa (`9144d9c`)
- Adicionadas capturas reais do sistema (`hero-kanban-real.png`, `demo-timeline-whatsapp.png`, `demo-bi-dre.png`, `demo-financeiro-caixa.png`).
- Publicados valores transparentes dos planos (Básico, Profissional e Enterprise), dados empresariais e padronização dos CTAs para agendamento de demonstração.

## [2026-12-17] — Inicialização do Repositório (`81bd02c`)
- Estrutura inicial do site institucional, páginas legais (`termos.html`, `privacidade.html`), formulário comercial (`api/contato_comercial.php`), `.htaccess`, `robots.txt` e `sitemap.xml`.
