// ============================================================
//  frontend/js/modules/theme.js
//  Módulo de tema — alterna entre modo claro e escuro
// ============================================================

/**
 * Aplica o tema ao elemento <html>.
 * O CSS usa o atributo data-theme="dark" para as variáveis escuras.
 */
function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('theme', theme);

  // Atualiza o ícone do botão
  const btn = document.getElementById('theme-toggle');
  if (btn) btn.textContent = theme === 'dark' ? '☀️' : '🌙';
}

/**
 * Alterna entre claro e escuro.
 */
function toggleTheme() {
  const current = localStorage.getItem('theme') || 'light';
  applyTheme(current === 'dark' ? 'light' : 'dark');
}

// Aplica o tema guardado assim que possível (antes do DOMContentLoaded
// para evitar o "flash" de tema errado)
(function () {
  const saved = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

document.addEventListener('DOMContentLoaded', () => {
  // Liga o botão de toggle
  const btn = document.getElementById('theme-toggle');
  if (btn) {
    const current = localStorage.getItem('theme') || 'light';
    btn.textContent = current === 'dark' ? '☀️' : '🌙';
    btn.addEventListener('click', toggleTheme);
  }
});
