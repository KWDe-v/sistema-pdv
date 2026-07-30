/**
 * PDV — utilidades globais: CSRF, requisições Fetch, toasts, modais,
 * dropdowns, menu lateral e confirmação de exclusão.
 */
(function () {
  'use strict';

  const PDV = window.PDV || {};

  // ---- Base URL / CSRF ----
  PDV.baseUrl = function () {
    const meta = document.querySelector('meta[name="base-url"]');
    return meta ? meta.getAttribute('content') : '';
  };

  PDV.csrf = function () {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  };

  PDV.url = function (path) {
    return PDV.baseUrl() + '/' + String(path).replace(/^\/+/, '');
  };

  // ---- Fetch helpers ----
  PDV.get = async function (path) {
    const res = await fetch(PDV.url(path), {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    });
    return res.json();
  };

  PDV.post = async function (path, data) {
    const res = await fetch(PDV.url(path), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': PDV.csrf(),
        'Accept': 'application/json',
      },
      body: JSON.stringify(data || {}),
    });
    let json;
    try { json = await res.json(); } catch (e) { json = { ok: false, message: 'Resposta inválida do servidor.' }; }
    return json;
  };

  // ---- Toasts ----
  PDV.toast = function (message, type) {
    type = type || 'info';
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(function () {
      el.style.transition = 'opacity .3s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 300);
    }, 3500);
  };

  // ---- Money format ----
  PDV.money = function (value) {
    return 'R$ ' + Number(value || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };

  PDV.parseMoney = function (str) {
    if (typeof str === 'number') return str;
    if (!str) return 0;
    return parseFloat(String(str).replace(/\./g, '').replace(',', '.')) || 0;
  };

  PDV.escapeHtml = function (str) {
    const div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  };

  document.addEventListener('DOMContentLoaded', function () {
    // Menu lateral (mobile)
    const menuBtn = document.querySelector('.menu-btn');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    if (menuBtn && sidebar) {
      menuBtn.addEventListener('click', function () {
        sidebar.classList.toggle('open');
        if (overlay) overlay.classList.toggle('show');
      });
    }
    if (overlay) {
      overlay.addEventListener('click', function () {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
      });
    }

    // Dropdowns
    document.querySelectorAll('[data-dropdown]').forEach(function (trigger) {
      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        const menu = document.getElementById(trigger.getAttribute('data-dropdown'));
        document.querySelectorAll('.dropdown-menu.show').forEach(function (m) { if (m !== menu) m.classList.remove('show'); });
        if (menu) menu.classList.toggle('show');
      });
    });
    document.addEventListener('click', function () {
      document.querySelectorAll('.dropdown-menu.show').forEach(function (m) { m.classList.remove('show'); });
    });

    // Confirmação de exclusão / ações destrutivas
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
      });
    });

    // Auto-hide flash alerts
    document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
      setTimeout(function () {
        el.style.transition = 'opacity .4s';
        el.style.opacity = '0';
        setTimeout(function () { el.remove(); }, 400);
      }, 4000);
    });
  });

  window.PDV = PDV;
})();
