// ============================================================
//  frontend/js/services/api.js
// ============================================================

const API_BASE = '/techshop/backend/endpoints';

async function apiGet(endpoint, action) {
  try {
    const res = await fetch(`${API_BASE}/${endpoint}.php?action=${action}`, {
      credentials: 'include',
      cache: 'no-store',
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return await res.json();
  } catch (err) {
    console.error('[apiGet]', endpoint, action, err.message);
    return { success: false, error: err.message };
  }
}

async function apiPost(endpoint, action, body = {}) {
  try {
    const res = await fetch(`${API_BASE}/${endpoint}.php?action=${action}`, {
      method: 'POST',
      credentials: 'include',
      cache: 'no-store',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return await res.json();
  } catch (err) {
    console.error('[apiPost]', endpoint, action, err.message);
    return { success: false, error: 'Erro de ligação ao servidor.' };
  }
}

function showMessage(text, isError = false) {
  const el = document.getElementById('message');
  if (!el) return;
  el.textContent   = text;
  el.className     = isError ? 'msg msg--error' : 'msg msg--success';
  el.style.display = 'block';
  setTimeout(() => { el.style.display = 'none'; }, 5000);
}

// ----------------------------------------------------------
// Utilizador em localStorage (para navbar instantânea)
// ----------------------------------------------------------
function saveUserLocally(user) {
  if (user) {
    localStorage.setItem('ts_user', JSON.stringify(user));
  } else {
    localStorage.removeItem('ts_user');
  }
}

function getLocalUser() {
  try {
    const s = localStorage.getItem('ts_user');
    return s ? JSON.parse(s) : null;
  } catch { return null; }
}

// ----------------------------------------------------------
// Aplica utilizador à navbar
// ----------------------------------------------------------
function applyUserToNavbar(user) {
  if (!user) return;

  // Esconde login/register
  const navLogin    = document.getElementById('nav-login');
  const navRegister = document.getElementById('nav-register');
  if (navLogin)    navLogin.style.display    = 'none';
  if (navRegister) navRegister.style.display = 'none';

  // Mostra logout
  const navLogout = document.getElementById('nav-logout');
  if (navLogout) navLogout.style.display = 'list-item';

  // Mostra encomendas
  const navOrders = document.getElementById('nav-orders');
  if (navOrders) navOrders.style.display = 'list-item';

  // Mostra Admin — destaque amarelo para não perder
  if (user.role === 'admin') {
    const navAdmin = document.getElementById('nav-admin');
    if (navAdmin) {
      navAdmin.style.display = 'list-item';
      console.log('%c[TechShop] ⚙️ Admin activado', 'color:orange;font-weight:bold');
    }
  }

  // Barra de boas-vindas (index)
  const userBar  = document.getElementById('user-bar');
  const userName = document.getElementById('user-name');
  if (userBar)  userBar.classList.add('visible');
  if (userName) userName.textContent = user.name;

  // Esconde CTA login na hero
  const ctaLogin = document.getElementById('cta-login');
  if (ctaLogin) ctaLogin.style.display = 'none';
}

// ----------------------------------------------------------
// initNavbar — chama em TODAS as páginas
// ----------------------------------------------------------
async function initNavbar() {
  // 1. Aplica imediatamente o utilizador local (sem esperar rede)
  const localUser = getLocalUser();
  if (localUser) applyUserToNavbar(localUser);

  // 2. Confirma sessão com o servidor
  const res = await apiGet('auth', 'session');

  if (res.success && res.data?.authenticated) {
    const user = res.data.user;
    saveUserLocally(user);
    applyUserToNavbar(user);
    return user;
  } else {
    // Sessão expirou — limpa tudo
    saveUserLocally(null);
    // Garante que login/register aparecem
    const navLogin    = document.getElementById('nav-login');
    const navRegister = document.getElementById('nav-register');
    const navLogout   = document.getElementById('nav-logout');
    if (navLogin)    navLogin.style.display    = 'list-item';
    if (navRegister) navRegister.style.display = 'list-item';
    if (navLogout)   navLogout.style.display   = 'none';
    return null;
  }
}
