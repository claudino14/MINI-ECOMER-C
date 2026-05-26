// ============================================================
//  frontend/js/modules/lang.js
//  Módulo de internacionalização (i18n) — pt / fr
// ============================================================

const translations = {
  pt: {
    app_name:        'TechShop',
    tagline:         'Os melhores eletrónicos ao melhor preço',
    nav_home:        'Início',
    nav_products:    'Produtos',
    nav_cart:        'Carrinho',
    nav_orders:      'Encomendas',
    nav_admin:       'Administração',
    nav_login:       'Entrar',
    nav_register:    'Registar',
    nav_logout:      'Sair',
    login_title:     'Iniciar sessão',
    register_title:  'Criar conta',
    forgot_title:    'Recuperar senha',
    email:           'Email',
    password:        'Senha',
    confirm_password:'Confirmar senha',
    full_name:       'Nome completo',
    login_btn:       'Entrar',
    register_btn:    'Criar conta',
    forgot_link:     'Esqueceu a senha?',
    reset_btn:       'Enviar link de recuperação',
    no_account:      'Não tem conta?',
    has_account:     'Já tem conta?',
    add_to_cart:     'Adicionar ao carrinho',
    out_of_stock:    'Sem stock',
    cart_title:      'O meu carrinho',
    cart_empty:      'O seu carrinho está vazio',
    checkout:        'Finalizar compra',
    orders_title:    'As minhas encomendas',
    export_csv:      'Exportar CSV',
    all_categories:  'Todas as categorias',
    search:          'Pesquisar',
    products_title:  'Catálogo de produtos',
  },
  fr: {
    app_name:        'TechShop',
    tagline:         'Les meilleurs électroniques au meilleur prix',
    nav_home:        'Accueil',
    nav_products:    'Produits',
    nav_cart:        'Panier',
    nav_orders:      'Commandes',
    nav_admin:       'Administration',
    nav_login:       'Connexion',
    nav_register:    "S'inscrire",
    nav_logout:      'Déconnexion',
    login_title:     'Se connecter',
    register_title:  'Créer un compte',
    forgot_title:    'Récupérer le mot de passe',
    email:           'Email',
    password:        'Mot de passe',
    confirm_password:'Confirmer le mot de passe',
    full_name:       'Nom complet',
    login_btn:       'Connexion',
    register_btn:    'Créer un compte',
    forgot_link:     'Mot de passe oublié?',
    reset_btn:       'Envoyer le lien de récupération',
    no_account:      'Pas de compte?',
    has_account:     'Déjà un compte?',
    add_to_cart:     'Ajouter au panier',
    out_of_stock:    'Rupture de stock',
    cart_title:      'Mon panier',
    cart_empty:      'Votre panier est vide',
    checkout:        "Finaliser l'achat",
    orders_title:    'Mes commandes',
    export_csv:      'Exporter CSV',
    all_categories:  'Toutes les catégories',
    search:          'Rechercher',
    products_title:  'Catalogue de produits',
  }
};

/**
 * Retorna o idioma atual.
 * Na PRIMEIRA visita, define 'pt' explicitamente no localStorage.
 * Assim o selector começa sempre em português.
 */
function getCurrentLang() {
  let lang = localStorage.getItem('lang');
  if (!lang || !translations[lang]) {
    lang = 'pt';
    localStorage.setItem('lang', lang);
  }
  return lang;
}

/** Retorna a tradução de uma chave no idioma atual */
function t(key) {
  const lang = getCurrentLang();
  return translations[lang]?.[key] ?? key;
}

/** Aplica todas as traduções à página via data-i18n */
function applyTranslations() {
  document.querySelectorAll('[data-i18n]').forEach(el => {
    el.textContent = t(el.getAttribute('data-i18n'));
  });
  document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
    el.placeholder = t(el.getAttribute('data-i18n-placeholder'));
  });
}

/** Muda o idioma, guarda e aplica */
function setLang(lang) {
  if (!translations[lang]) return;
  localStorage.setItem('lang', lang);
  applyTranslations();
  const sel = document.getElementById('lang-select');
  if (sel) sel.value = lang;
}

// Aplica assim que o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
  const lang = getCurrentLang();    // garante que 'pt' é gravado na 1.ª visita
  applyTranslations();

  const sel = document.getElementById('lang-select');
  if (sel) {
    sel.value = lang;               // sincroniza o selector com o idioma real
    sel.addEventListener('change', e => setLang(e.target.value));
  }
});
