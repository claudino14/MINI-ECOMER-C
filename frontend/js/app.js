// ============================================================
//  frontend/js/app.js
//  NOTA: carregado SEM defer para funções inline funcionarem
//  O tema aplica-se imediatamente para evitar flash
// ============================================================

// ==================== TEMA (corre imediatamente) ====================
(function() {
  const t = localStorage.getItem('ts_theme') || 'light';
  document.documentElement.setAttribute('data-theme', t);
})();

// ==================== API ====================
const API = '/techshop/backend/endpoints/api.php';

async function apiGet(mod, action, extra) {
  extra = extra || '';
  try {
    const r = await fetch(API + '?mod=' + mod + '&action=' + action + extra, {
      credentials: 'include', cache: 'no-store'
    });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return await r.json();
  } catch(e) {
    console.error('[apiGet]', mod, action, e.message);
    return { success: false, error: e.message };
  }
}

async function apiPost(mod, action, body, extra) {
  body  = body  || {};
  extra = extra || '';
  try {
    const r = await fetch(API + '?mod=' + mod + '&action=' + action + extra, {
      method: 'POST', credentials: 'include', cache: 'no-store',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return await r.json();
  } catch(e) {
    console.error('[apiPost]', mod, action, e.message);
    return { success: false, error: 'Erro de ligação ao servidor.' };
  }
}

function showMsg(text, isError, id) {
  isError = isError || false;
  id      = id || 'message';
  var el  = document.getElementById(id);
  if (!el) return;
  el.textContent   = text;
  el.className     = 'msg ' + (isError ? 'msg--error' : 'msg--success');
  el.style.display = 'block';
  setTimeout(function() { el.style.display = 'none'; }, 5000);
}

function showToast(msg) {
  var el = document.getElementById('toast');
  if (!el) return;
  el.textContent   = msg;
  el.style.display = 'block';
  clearTimeout(el._t);
  el._t = setTimeout(function() { el.style.display = 'none'; }, 2500);
}

function fmt(p) {
  return parseFloat(p).toLocaleString('pt-PT', { style: 'currency', currency: 'EUR' });
}

// ==================== TEMA ====================
function toggleTheme() {
  var cur  = document.documentElement.getAttribute('data-theme') || 'light';
  var next = cur === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('ts_theme', next);
  updateThemeBtn();
}

function updateThemeBtn() {
  var btn = document.getElementById('theme-toggle');
  if (!btn) return;
  var dark = document.documentElement.getAttribute('data-theme') === 'dark';
  btn.textContent = dark ? '☀️' : '🌙';
}

// ==================== IDIOMA ====================
var LANGS = {
  pt: {
    nav_home:'Início', nav_products:'Produtos', nav_cart:'🛒 Carrinho',
    nav_orders:'Encomendas', nav_admin:'⚙️ Admin', nav_login:'Entrar',
    nav_register:'Registar', nav_logout:'Sair',
    login_title:'Iniciar sessão', register_title:'Criar conta',
    forgot_title:'Recuperar senha', email:'Email', password:'Senha',
    confirm_password:'Confirmar senha', full_name:'Nome completo',
    login_btn:'Entrar', register_btn:'Criar conta',
    forgot_link:'Esqueceu a senha?', reset_btn:'Enviar link',
    no_account:'Não tem conta?', has_account:'Já tem conta?',
    products_title:'Catálogo de produtos', add_to_cart:'Adicionar',
    out_of_stock:'Sem stock', all_categories:'Todas as categorias',
    search:'Pesquisar', cart_title:'O meu carrinho',
    cart_empty:'O carrinho está vazio', checkout:'Finalizar compra',
    orders_title:'As minhas encomendas', admin_title:'Painel de administração',
    tagline:'Os melhores eletrónicos ao melhor preço'
  },
  fr: {
    nav_home:'Accueil', nav_products:'Produits', nav_cart:'🛒 Panier',
    nav_orders:'Commandes', nav_admin:'⚙️ Admin', nav_login:'Connexion',
    nav_register:"S'inscrire", nav_logout:'Déconnexion',
    login_title:'Se connecter', register_title:'Créer un compte',
    forgot_title:'Récupérer le mot de passe', email:'Email', password:'Mot de passe',
    confirm_password:'Confirmer le mot de passe', full_name:'Nom complet',
    login_btn:'Connexion', register_btn:'Créer un compte',
    forgot_link:'Mot de passe oublié?', reset_btn:'Envoyer le lien',
    no_account:'Pas de compte?', has_account:'Déjà un compte?',
    products_title:'Catalogue de produits', add_to_cart:'Ajouter',
    out_of_stock:'Rupture de stock', all_categories:'Toutes les catégories',
    search:'Rechercher', cart_title:'Mon panier',
    cart_empty:'Votre panier est vide', checkout:"Finaliser l'achat",
    orders_title:'Mes commandes', admin_title:'Tableau de bord',
    tagline:'Les meilleurs électroniques au meilleur prix'
  }
};

function getLang() {
  return localStorage.getItem('ts_lang') || 'pt';
}

function t(key) {
  var lang = getLang();
  return (LANGS[lang] && LANGS[lang][key]) || (LANGS['pt'][key]) || key;
}

function applyLang() {
  var els = document.querySelectorAll('[data-i18n]');
  for (var i = 0; i < els.length; i++) {
    els[i].textContent = t(els[i].getAttribute('data-i18n'));
  }
  var phs = document.querySelectorAll('[data-i18n-ph]');
  for (var i = 0; i < phs.length; i++) {
    phs[i].placeholder = t(phs[i].getAttribute('data-i18n-ph'));
  }
  var sel = document.getElementById('lang-select');
  if (sel) sel.value = getLang();
}

function setLang(lang) {
  localStorage.setItem('ts_lang', lang);
  applyLang();
}

// ==================== CARRINHO ====================
function cartGet() {
  try { return JSON.parse(localStorage.getItem('ts_cart') || '[]'); }
  catch(e) { return []; }
}

function cartSave(items) {
  localStorage.setItem('ts_cart', JSON.stringify(items));
  cartBadge();
}

function cartAdd(p) {
  var items = cartGet();
  var idx   = -1;
  for (var i = 0; i < items.length; i++) {
    if (items[i].product_id === p.id) { idx = i; break; }
  }
  if (idx >= 0) {
    items[idx].quantity++;
  } else {
    items.push({ product_id: p.id, name: p.name, price: parseFloat(p.price), image_url: p.image_url || '', quantity: 1 });
  }
  cartSave(items);
}

function cartRemove(pid) {
  cartSave(cartGet().filter(function(i) { return i.product_id !== pid; }));
}

function cartSetQty(pid, qty) {
  if (qty <= 0) { cartRemove(pid); return; }
  var items = cartGet();
  for (var i = 0; i < items.length; i++) {
    if (items[i].product_id === pid) { items[i].quantity = qty; break; }
  }
  cartSave(items);
}

function cartClear() {
  localStorage.removeItem('ts_cart');
  cartBadge();
}

function cartTotal() {
  return cartGet().reduce(function(s, i) { return s + i.price * i.quantity; }, 0);
}

function cartCount() {
  return cartGet().reduce(function(s, i) { return s + i.quantity; }, 0);
}

function cartBadge() {
  var n  = cartCount();
  var bs = document.querySelectorAll('.cart-badge');
  for (var i = 0; i < bs.length; i++) {
    bs[i].textContent    = n || '';
    bs[i].style.display  = n > 0 ? 'inline' : 'none';
  }
}

// ==================== UTILIZADOR ====================
function saveUser(u) {
  if (u) localStorage.setItem('ts_user', JSON.stringify(u));
  else   localStorage.removeItem('ts_user');
}

function getUser() {
  try { return JSON.parse(localStorage.getItem('ts_user') || 'null'); }
  catch(e) { return null; }
}

// ==================== NAVBAR ====================
function applyUser(user) {
  var ids = ['nav-login','nav-register','nav-orders','nav-admin','nav-logout'];
  ids.forEach(function(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'none';
  });

  if (!user) {
    var l = document.getElementById('nav-login');
    var r = document.getElementById('nav-register');
    if (l) l.style.display = 'list-item';
    if (r) r.style.display = 'list-item';
  } else {
    var o  = document.getElementById('nav-orders');
    var lo = document.getElementById('nav-logout');
    if (o)  o.style.display  = 'list-item';
    if (lo) lo.style.display = 'list-item';

    if (user.role === 'admin') {
      var a = document.getElementById('nav-admin');
      if (a) a.style.display = 'list-item';
    }

    var bar  = document.getElementById('user-bar');
    var name = document.getElementById('user-name');
    if (bar)  bar.classList.add('show');
    if (name) name.textContent = user.name;

    var cta = document.getElementById('cta-login');
    if (cta) cta.style.display = 'none';
  }
}

async function initNavbar() {
  // Aplica imediatamente o utilizador local
  applyUser(getUser());

  // Confirma com o servidor
  var res = await apiGet('auth', 'session');
  if (res.success && res.data && res.data.authenticated) {
    saveUser(res.data.user);
    applyUser(res.data.user);
    return res.data.user;
  } else {
    saveUser(null);
    applyUser(null);
    return null;
  }
}

async function doLogout() {
  await apiPost('auth', 'logout');
  saveUser(null);
  cartClear();
  window.location.href = '/techshop/index.html';
}

// ==================== ARRANQUE ====================
document.addEventListener('DOMContentLoaded', function() {
  // Tema
  updateThemeBtn();
  var themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) themeBtn.addEventListener('click', toggleTheme);

  // Idioma
  applyLang();
  var langSel = document.getElementById('lang-select');
  if (langSel) {
    langSel.value = getLang();
    langSel.addEventListener('change', function(e) { setLang(e.target.value); });
  }

  // Badge carrinho
  cartBadge();

  // Menu mobile
  var toggle = document.getElementById('menu-toggle');
  if (toggle) {
    toggle.addEventListener('click', function() {
      var links = document.getElementById('nav-links');
      if (links) links.classList.toggle('open');
    });
  }

  // Botão logout na barra de boas-vindas (index)
  var logoutBtn = document.getElementById('logout-btn');
  if (logoutBtn) logoutBtn.addEventListener('click', doLogout);
});
