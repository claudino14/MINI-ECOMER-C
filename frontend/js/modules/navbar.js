// ============================================================
//  frontend/js/modules/navbar.js
//  Injeta a navbar em qualquer página automaticamente
//  Basta incluir este script — não precisas de HTML repetido
// ============================================================

(function () {

  // Detecta se estamos na raiz ou numa subpasta (pages/)
  const isRoot   = !window.location.pathname.includes('/pages/');
  const base     = isRoot ? 'frontend/pages/' : '';
  const rootBase = isRoot ? ''                : '/techshop/';

  // Gera o HTML completo da navbar
  function buildNavbar() {
    return `
    <nav class="navbar" id="main-navbar">
      <div class="navbar__inner">
        <a href="${rootBase}index.html" class="navbar__brand">⚡ TechShop</a>

        <button class="navbar__toggle" id="menu-toggle">☰</button>

        <ul class="navbar__links" id="nav-links">
          <li><a href="${rootBase}index.html"              data-i18n="nav_home">Início</a></li>
          <li><a href="${base}products.html"               data-i18n="nav_products">Produtos</a></li>
          <li>
            <a href="${base}cart.html" data-i18n="nav_cart">🛒 Carrinho
              <span class="cart-badge" style="background:var(--primary);color:#fff;border-radius:10px;padding:0 6px;font-size:.75rem;margin-left:2px;display:none"></span>
            </a>
          </li>
          <li id="nav-orders" style="display:none">
            <a href="${base}orders.html" data-i18n="nav_orders">Encomendas</a>
          </li>
          <li id="nav-admin" style="display:none">
            <a href="${base}admin.html" style="color:var(--warning);font-weight:700">⚙️ Admin</a>
          </li>
          <li id="nav-login">
            <a href="${base}login.html" data-i18n="nav_login">Entrar</a>
          </li>
          <li id="nav-register">
            <a href="${base}register.html" data-i18n="nav_register">Registar</a>
          </li>
          <li id="nav-logout" style="display:none">
            <button onclick="navbarLogout()" class="btn btn--outline btn--sm" data-i18n="nav_logout">Sair</button>
          </li>
        </ul>

        <div class="navbar__controls">
          <select id="lang-select" class="lang-select">
            <option value="pt">🇵🇹 PT</option>
            <option value="fr">🇫🇷 FR</option>
          </select>
          <button id="theme-toggle" class="theme-toggle" title="Mudar tema">🌙</button>
        </div>
      </div>
    </nav>`;
  }

  // Injeta a navbar no topo do body
  document.addEventListener('DOMContentLoaded', function () {
    // Só injeta se não houver já uma navbar estática
    if (!document.getElementById('main-navbar')) {
      document.body.insertAdjacentHTML('afterbegin', buildNavbar());
    }

    // Liga o botão hambúrguer
    const toggle = document.getElementById('menu-toggle');
    if (toggle) {
      toggle.addEventListener('click', () => {
        document.getElementById('nav-links').classList.toggle('open');
      });
    }

    // Marca o link activo conforme a página actual
    const path = window.location.pathname;
    document.querySelectorAll('.navbar__links a').forEach(a => {
      if (a.href && path.endsWith(a.getAttribute('href'))) {
        a.classList.add('active');
      }
    });
  });

  // Logout acessível globalmente
  window.navbarLogout = async function () {
    await apiPost('auth', 'logout');
    saveUserLocally(null);
    window.location.href = (isRoot ? '' : '/techshop/') + 'index.html';
  };

})();
