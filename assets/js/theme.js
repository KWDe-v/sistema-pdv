/**
 * Alternância de tema claro/escuro.
 * A preferência é salva em localStorage e respeita a preferência do sistema.
 */
(function () {
  'use strict';

  const STORAGE_KEY = 'pdv-theme';

  function systemPrefersDark() {
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  }

  function currentTheme() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved === 'dark' || saved === 'light') return saved;
    return systemPrefersDark() ? 'dark' : 'light';
  }

  function apply(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const icon = document.querySelector('[data-theme-icon]');
    if (icon) icon.textContent = theme === 'dark' ? '☀️' : '🌙';
  }

  // Aplica imediatamente (o layout já aplica inline para evitar flash).
  apply(currentTheme());

  window.PDVTheme = {
    toggle() {
      const next = currentTheme() === 'dark' ? 'light' : 'dark';
      localStorage.setItem(STORAGE_KEY, next);
      apply(next);
    },
  };

  // Segue o sistema quando o usuário não escolheu manualmente.
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
      if (!localStorage.getItem(STORAGE_KEY)) apply(currentTheme());
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const btn = document.querySelector('[data-theme-toggle]');
    if (btn) btn.addEventListener('click', window.PDVTheme.toggle);
    apply(currentTheme());
  });
})();
