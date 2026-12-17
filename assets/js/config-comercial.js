/**
 * LEADRY — Configuração Comercial Centralizada
 * Fonte única para links de WhatsApp comercial, domínio oficial e e-mail de contato.
 */
window.LEADRY_COMERCIAL = Object.freeze({
  marca: 'Leadry',
  dominio: 'https://www.leadry.com.br',
  emailComercial: 'contato@leadry.com.br',
  whatsappNumero: '5516996189596',
  whatsappFormatado: '(16) 99618-9596',
  extensaoVersao: '1.2.1',
  /**
   * URL pública da extensão na Chrome Web Store.
   * Link oficial para redirecionamento direto em todo o Dashboard.
   */
  chromeWebStoreUrl: 'https://chromewebstore.google.com/detail/leadry-crm-%E2%80%94-whatsapp-syn/falhnibananjeoiabijmegfjebcejckc',

  /**
   * Monta link oficial do WhatsApp com mensagem opcional codificada
   */
  linkWhatsapp(mensagem = '') {
    const base = `https://wa.me/${this.whatsappNumero}`;
    const texto = String(mensagem || '').trim();
    return texto ? `${base}?text=${encodeURIComponent(texto)}` : base;
  }
});
