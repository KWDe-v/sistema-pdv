/**
 * PDV — Frente de caixa.
 * Gerencia carrinho, busca, atalhos de teclado, pagamentos e finalização.
 * IMPORTANTE: todos os valores são reconferidos no servidor. Este código é
 * apenas a interface; o backend é a fonte final da verdade.
 */
(function () {
  'use strict';

  if (!document.getElementById('pdv-app')) return;

  const cfg = window.PDV_CONFIG || {};
  const state = {
    cart: [],          // {product_id,name,code,price,quantity,discount,note,control_stock,allow_discount,stock}
    customer: null,    // {id,name}
    discount: 0,
    addition: 0,
    payments: [],      // {method_id,name,amount,change_allowed}
  };

  // ---------- Elementos ----------
  const el = {
    search: document.getElementById('pdv-search'),
    results: document.getElementById('pdv-results'),
    cartItems: document.getElementById('cart-items'),
    subtotal: document.getElementById('cart-subtotal'),
    discountLbl: document.getElementById('cart-discount'),
    additionLbl: document.getElementById('cart-addition'),
    total: document.getElementById('cart-total'),
    count: document.getElementById('cart-count'),
    customerLabel: document.getElementById('customer-label'),
    finalizeBtn: document.getElementById('btn-finalize'),
  };

  // ---------- Carrinho ----------
  function addProduct(p, qty) {
    qty = qty || 1;
    const existing = state.cart.find((i) => i.product_id === p.id);
    if (existing) {
      existing.quantity += qty;
    } else {
      state.cart.push({
        product_id: p.id,
        name: p.name,
        code: p.code || '',
        price: Number(p.price),
        quantity: qty,
        discount: 0,
        note: '',
        control_stock: Number(p.control_stock) === 1,
        allow_discount: Number(p.allow_discount) === 1,
        stock: Number(p.stock),
      });
    }
    render();
    PDV.toast(p.name + ' adicionado', 'success');
  }

  function changeQty(index, delta) {
    const item = state.cart[index];
    if (!item) return;
    item.quantity = Math.max(1, item.quantity + delta);
    render();
  }

  function setQty(index, value) {
    const item = state.cart[index];
    if (!item) return;
    const q = parseFloat(String(value).replace(',', '.'));
    item.quantity = isNaN(q) || q <= 0 ? 1 : q;
    render();
  }

  function removeItem(index) {
    state.cart.splice(index, 1);
    render();
  }

  function setItemNote(index, note) {
    if (state.cart[index]) state.cart[index].note = note;
  }

  function computeTotals() {
    let subtotal = 0;
    state.cart.forEach((i) => {
      subtotal += i.price * i.quantity - (i.discount || 0);
    });
    subtotal = round(subtotal);
    const total = round(Math.max(0, subtotal - state.discount + state.addition));
    return { subtotal, total };
  }

  function round(v) { return Math.round((v + Number.EPSILON) * 100) / 100; }

  // ---------- Render ----------
  function render() {
    if (!el.cartItems) return;
    if (state.cart.length === 0) {
      el.cartItems.innerHTML = '<div class="pdv-empty">🛒<br>Carrinho vazio<br><span class="text-xs">Use ' +
        '<span class="kbd">F2</span> para buscar produtos</span></div>';
    } else {
      el.cartItems.innerHTML = state.cart.map((i, idx) => {
        const lineTotal = round(i.price * i.quantity - (i.discount || 0));
        return (
          '<div class="cart-item">' +
            '<div class="flex-1" style="min-width:0">' +
              '<div class="ci-name truncate">' + PDV.escapeHtml(i.name) + '</div>' +
              '<div class="ci-meta">' + PDV.money(i.price) + ' × ' + fmtQty(i.quantity) +
                (i.discount ? ' − ' + PDV.money(i.discount) : '') + ' = <strong>' + PDV.money(lineTotal) + '</strong></div>' +
              (i.note ? '<div class="ci-meta">📝 ' + PDV.escapeHtml(i.note) + '</div>' : '') +
            '</div>' +
            '<div class="qty-control">' +
              '<button class="qty-btn" data-act="dec" data-idx="' + idx + '">−</button>' +
              '<input class="qty-input" data-act="qty" data-idx="' + idx + '" value="' + fmtQty(i.quantity) + '">' +
              '<button class="qty-btn" data-act="inc" data-idx="' + idx + '">+</button>' +
            '</div>' +
            '<button class="qty-btn" data-act="note" data-idx="' + idx + '" title="Observação">📝</button>' +
            '<button class="qty-btn" data-act="del" data-idx="' + idx + '" title="Remover" style="color:var(--danger)">✕</button>' +
          '</div>'
        );
      }).join('');
    }

    const t = computeTotals();
    if (el.subtotal) el.subtotal.textContent = PDV.money(t.subtotal);
    if (el.discountLbl) el.discountLbl.textContent = '− ' + PDV.money(state.discount);
    if (el.additionLbl) el.additionLbl.textContent = '+ ' + PDV.money(state.addition);
    if (el.total) el.total.textContent = PDV.money(t.total);
    if (el.count) el.count.textContent = state.cart.length;
    if (el.customerLabel) el.customerLabel.textContent = state.customer ? state.customer.name : 'Consumidor Final';
    if (el.finalizeBtn) el.finalizeBtn.disabled = state.cart.length === 0;
  }

  function fmtQty(q) {
    return Number.isInteger(q) ? String(q) : String(q).replace('.', ',');
  }

  // ---------- Busca de produtos ----------
  let searchTimer = null;
  function onSearchInput() {
    const term = el.search.value.trim();
    clearTimeout(searchTimer);
    if (term.length < 1) { hideResults(); return; }
    searchTimer = setTimeout(async () => {
      const res = await PDV.get('ajax/produtos/buscar?q=' + encodeURIComponent(term));
      if (res.ok) showResults(res.products);
    }, 180);
  }

  function showResults(products) {
    if (!products.length) { hideResults(); return; }
    el.results.innerHTML = products.map((p, i) =>
      '<div class="autocomplete-item' + (i === 0 ? ' active' : '') + '" data-prod=\'' + JSON.stringify(p).replace(/'/g, '&#39;') + '\'>' +
        '<div class="flex justify-between">' +
          '<strong>' + PDV.escapeHtml(p.name) + '</strong>' +
          '<span class="text-primary font-bold">' + PDV.money(p.price) + '</span>' +
        '</div>' +
        '<div class="text-xs text-muted">' + PDV.escapeHtml(p.code || '') +
          (p.barcode ? ' · ' + PDV.escapeHtml(p.barcode) : '') +
          ' · Estoque: ' + fmtQty(Number(p.stock)) + '</div>' +
      '</div>'
    ).join('');
    el.results.classList.add('show');
  }

  function hideResults() {
    el.results.classList.remove('show');
    el.results.innerHTML = '';
  }

  function pickResult(elem) {
    try {
      const p = JSON.parse(elem.getAttribute('data-prod'));
      addProduct(p, 1);
      el.search.value = '';
      hideResults();
      el.search.focus();
    } catch (e) {}
  }

  // Enter: se for código de barras exato, adiciona direto.
  async function onSearchEnter() {
    const term = el.search.value.trim();
    if (!term) return;
    const active = el.results.querySelector('.autocomplete-item.active');
    if (active && el.results.classList.contains('show')) {
      pickResult(active);
      return;
    }
    const res = await PDV.get('ajax/produtos/buscar?q=' + encodeURIComponent(term));
    if (res.ok && res.products.length) {
      // Prioriza correspondência exata de código de barras.
      const exact = res.products.find((p) => p.barcode === term || p.code === term) || res.products[0];
      addProduct(exact, 1);
      el.search.value = '';
      hideResults();
    } else {
      PDV.toast('Produto não encontrado', 'warning');
    }
  }

  // ---------- Cliente ----------
  async function openCustomerModal() {
    const html =
      '<div class="form-group"><input id="cust-search" class="input" placeholder="Buscar cliente por nome ou documento..." autofocus></div>' +
      '<div id="cust-results" style="max-height:300px;overflow-y:auto"></div>' +
      '<button class="btn btn-outline btn-block mt-2" id="cust-final">Usar Consumidor Final</button>';
    const modal = Modal.open('Selecionar Cliente', html);
    const input = modal.querySelector('#cust-search');
    const results = modal.querySelector('#cust-results');
    modal.querySelector('#cust-final').onclick = () => { state.customer = null; render(); Modal.close(); };
    async function doSearch() {
      const res = await PDV.get('ajax/clientes/buscar?q=' + encodeURIComponent(input.value.trim()));
      if (res.ok) {
        results.innerHTML = res.customers.map((c) =>
          '<div class="autocomplete-item" data-id="' + c.id + '" data-name="' + PDV.escapeHtml(c.name) + '">' +
          '<strong>' + PDV.escapeHtml(c.name) + '</strong>' + (c.document ? ' <span class="text-xs text-muted">' + PDV.escapeHtml(c.document) + '</span>' : '') +
          '</div>').join('') || '<div class="text-muted text-sm p-2">Nenhum cliente encontrado.</div>';
        results.querySelectorAll('.autocomplete-item').forEach((r) => {
          r.onclick = () => {
            state.customer = { id: Number(r.getAttribute('data-id')), name: r.getAttribute('data-name') };
            render(); Modal.close();
          };
        });
      }
    }
    input.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(doSearch, 180); });
    doSearch();
    setTimeout(() => input.focus(), 50);
  }

  // ---------- Desconto / Acréscimo ----------
  function openDiscountModal() {
    const t = computeTotals();
    const html =
      '<div class="form-group"><label class="label">Desconto (R$)</label>' +
      '<input id="disc-value" class="input" type="number" step="0.01" min="0" value="' + state.discount.toFixed(2) + '"></div>' +
      '<div class="form-group"><label class="label">Desconto (%)</label>' +
      '<input id="disc-pct" class="input" type="number" step="0.01" min="0" max="' + (cfg.maxDiscount || 100) + '" placeholder="0"></div>' +
      '<div class="form-group"><label class="label">Acréscimo (R$)</label>' +
      '<input id="add-value" class="input" type="number" step="0.01" min="0" value="' + state.addition.toFixed(2) + '"></div>' +
      '<p class="text-xs text-muted">Desconto máximo permitido: ' + (cfg.maxDiscount || 100) + '%</p>';
    const modal = Modal.open('Desconto e Acréscimo', html, [
      { label: 'Aplicar', class: 'btn-primary', onClick: () => {
        const subtotal = computeTotals().subtotal;
        const pct = parseFloat(modal.querySelector('#disc-pct').value);
        let disc = PDV.parseMoney(modal.querySelector('#disc-value').value);
        if (!isNaN(pct) && pct > 0) disc = round(subtotal * pct / 100);
        const maxDisc = round(subtotal * (cfg.maxDiscount || 100) / 100);
        if (disc > maxDisc) { PDV.toast('Desconto acima do limite permitido.', 'danger'); return; }
        if (disc > subtotal) { PDV.toast('Desconto maior que o subtotal.', 'danger'); return; }
        state.discount = Math.max(0, disc);
        state.addition = Math.max(0, PDV.parseMoney(modal.querySelector('#add-value').value));
        render(); Modal.close();
      }},
    ]);
  }

  // ---------- Pagamento ----------
  function openPaymentModal() {
    if (state.cart.length === 0) { PDV.toast('Adicione produtos primeiro.', 'warning'); return; }
    if (cfg.hasSession === false) { PDV.toast('Abra o caixa antes de vender.', 'danger'); return; }
    state.payments = [];
    const total = computeTotals().total;

    const methodsButtons = (cfg.payments || []).map((m) =>
      '<button class="btn btn-outline" data-method="' + m.id + '" data-name="' + PDV.escapeHtml(m.name) +
      '" data-change="' + m.change_allowed + '">' + PDV.escapeHtml(m.name) + '</button>'
    ).join('');

    const html =
      '<div class="text-center mb-4"><div class="text-muted text-sm">Total a pagar</div>' +
      '<div class="text-3xl font-bold text-primary" id="pay-total">' + PDV.money(total) + '</div></div>' +
      '<div class="grid grid-cols-2 gap-2 mb-4" id="pay-methods">' + methodsButtons + '</div>' +
      '<div id="pay-list" class="mb-2"></div>' +
      '<div class="flex justify-between border-t py-2"><span>Pago</span><strong id="pay-paid">R$ 0,00</strong></div>' +
      '<div class="flex justify-between"><span>Falta</span><strong id="pay-remaining" class="text-danger">' + PDV.money(total) + '</strong></div>' +
      '<div class="flex justify-between"><span>Troco</span><strong id="pay-change" class="text-success">R$ 0,00</strong></div>';

    const modal = Modal.open('Pagamento', html, [
      { label: 'Confirmar Venda (F10)', class: 'btn-success', id: 'pay-confirm', onClick: finalize },
    ], 'max-w-lg');

    function refresh() {
      const paid = round(state.payments.reduce((s, p) => s + p.amount, 0));
      const remaining = round(Math.max(0, total - paid));
      const change = round(Math.max(0, paid - total));
      modal.querySelector('#pay-paid').textContent = PDV.money(paid);
      modal.querySelector('#pay-remaining').textContent = PDV.money(remaining);
      modal.querySelector('#pay-change').textContent = PDV.money(change);
      modal.querySelector('#pay-list').innerHTML = state.payments.map((p, i) =>
        '<div class="flex justify-between items-center py-1"><span>' + PDV.escapeHtml(p.name) + '</span>' +
        '<span>' + PDV.money(p.amount) + ' <button class="qty-btn" data-rm="' + i + '" style="color:var(--danger)">✕</button></span></div>'
      ).join('');
      modal.querySelectorAll('[data-rm]').forEach((b) => {
        b.onclick = () => { state.payments.splice(Number(b.getAttribute('data-rm')), 1); refresh(); };
      });
      const confirmBtn = modal.querySelector('#pay-confirm');
      if (confirmBtn) confirmBtn.disabled = paid + 0.001 < total;
    }

    modal.querySelectorAll('[data-method]').forEach((btn) => {
      btn.onclick = () => {
        const paid = round(state.payments.reduce((s, p) => s + p.amount, 0));
        const remaining = round(Math.max(0, total - paid));
        const val = prompt('Valor para ' + btn.getAttribute('data-name') + ':', remaining.toFixed(2));
        if (val === null) return;
        const amount = round(PDV.parseMoney(val));
        if (amount <= 0) return;
        state.payments.push({
          method_id: Number(btn.getAttribute('data-method')),
          name: btn.getAttribute('data-name'),
          amount: amount,
          change_allowed: btn.getAttribute('data-change') === '1',
        });
        refresh();
      };
    });
    refresh();
  }

  // ---------- Finalização ----------
  let finalizing = false;
  async function finalize() {
    if (finalizing) return;
    finalizing = true;
    const payload = {
      items: state.cart.map((i) => ({ product_id: i.product_id, quantity: i.quantity, discount: i.discount, note: i.note })),
      customer_id: state.customer ? state.customer.id : null,
      discount: state.discount,
      addition: state.addition,
      payments: state.payments.map((p) => ({ method_id: p.method_id, amount: p.amount })),
    };
    const res = await PDV.post('ajax/venda/finalizar', payload);
    finalizing = false;
    if (res.ok) {
      Modal.close();
      const saleId = res.sale_id;
      const change = res.change || 0;
      showSuccess(saleId, change);
      resetSale();
    } else {
      PDV.toast(res.message || 'Erro ao finalizar.', 'danger');
    }
  }

  function showSuccess(saleId, change) {
    const html =
      '<div class="text-center">' +
      '<div style="font-size:3rem">✅</div>' +
      '<h3 class="text-xl font-bold mb-2">Venda #' + String(saleId).padStart(6, '0') + ' concluída!</h3>' +
      (change > 0 ? '<div class="text-lg mb-3">Troco: <strong class="text-success">' + PDV.money(change) + '</strong></div>' : '') +
      '</div>';
    Modal.open('Venda Concluída', html, [
      { label: '🖨️ Imprimir Comprovante', class: 'btn-primary', onClick: () => { window.open(PDV.url('vendas/' + saleId + '/comprovante'), '_blank'); } },
      { label: 'Nova Venda (Enter)', class: 'btn-outline', onClick: () => { Modal.close(); el.search.focus(); } },
    ]);
  }

  function resetSale() {
    state.cart = [];
    state.customer = null;
    state.discount = 0;
    state.addition = 0;
    state.payments = [];
    render();
  }

  // ---------- Suspender / Recuperar ----------
  async function suspendSale() {
    if (state.cart.length === 0) { PDV.toast('Carrinho vazio.', 'warning'); return; }
    const note = prompt('Identificação da venda suspensa (opcional):', '');
    const payload = {
      items: state.cart.map((i) => ({ product_id: i.product_id, quantity: i.quantity, discount: i.discount, note: i.note })),
      customer_id: state.customer ? state.customer.id : null,
      discount: state.discount, addition: state.addition, note: note || '',
    };
    const res = await PDV.post('ajax/venda/suspender', payload);
    if (res.ok) { PDV.toast(res.message, 'success'); resetSale(); }
    else PDV.toast(res.message, 'danger');
  }

  async function openSuspendedList() {
    const res = await PDV.get('ajax/venda/suspensas');
    const list = (res.sales || []);
    const html = list.length
      ? list.map((s) =>
          '<div class="autocomplete-item" data-id="' + s.id + '">' +
          '<div class="flex justify-between"><strong>#' + String(s.id).padStart(6, '0') + '</strong>' +
          '<span>' + PDV.money(s.total) + '</span></div>' +
          '<div class="text-xs text-muted">' + PDV.escapeHtml(s.note || '') + ' · ' + s.created_at + '</div></div>'
        ).join('')
      : '<div class="text-muted text-center p-4">Nenhuma venda suspensa.</div>';
    const modal = Modal.open('Vendas Suspensas', html);
    modal.querySelectorAll('.autocomplete-item').forEach((r) => {
      r.onclick = async () => {
        const res2 = await PDV.get('ajax/venda/' + r.getAttribute('data-id') + '/recuperar');
        if (res2.ok) { loadSuspended(res2.sale); Modal.close(); }
        else PDV.toast(res2.message, 'danger');
      };
    });
  }

  function loadSuspended(sale) {
    resetSale();
    (sale.items || []).forEach((it) => {
      state.cart.push({
        product_id: Number(it.product_id), name: it.description, code: '',
        price: Number(it.unit_price), quantity: Number(it.quantity),
        discount: Number(it.discount), note: it.note || '', control_stock: true, allow_discount: true, stock: 0,
      });
    });
    state.discount = Number(sale.discount) || 0;
    state.addition = Number(sale.addition) || 0;
    if (sale.customer_id) state.customer = { id: Number(sale.customer_id), name: sale.customer_name || 'Cliente' };
    render();
    PDV.toast('Venda recuperada.', 'success');
  }

  // ---------- Eventos ----------
  el.search.addEventListener('input', onSearchInput);
  el.search.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); onSearchEnter(); }
    else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      const items = Array.from(el.results.querySelectorAll('.autocomplete-item'));
      if (!items.length) return;
      let idx = items.findIndex((i) => i.classList.contains('active'));
      items.forEach((i) => i.classList.remove('active'));
      idx = e.key === 'ArrowDown' ? Math.min(items.length - 1, idx + 1) : Math.max(0, idx - 1);
      items[idx].classList.add('active');
      items[idx].scrollIntoView({ block: 'nearest' });
    }
  });
  el.results.addEventListener('click', (e) => {
    const item = e.target.closest('.autocomplete-item');
    if (item) pickResult(item);
  });
  document.addEventListener('click', (e) => { if (!el.search.contains(e.target) && !el.results.contains(e.target)) hideResults(); });

  // Delegação de cliques no carrinho
  el.cartItems.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const idx = Number(btn.getAttribute('data-idx'));
    const act = btn.getAttribute('data-act');
    if (act === 'inc') changeQty(idx, 1);
    else if (act === 'dec') changeQty(idx, -1);
    else if (act === 'del') removeItem(idx);
    else if (act === 'note') {
      const note = prompt('Observação do item:', state.cart[idx].note || '');
      if (note !== null) { setItemNote(idx, note); render(); }
    }
  });
  el.cartItems.addEventListener('change', (e) => {
    const inp = e.target.closest('[data-act="qty"]');
    if (inp) setQty(Number(inp.getAttribute('data-idx')), inp.value);
  });

  // Grade de favoritos
  document.querySelectorAll('.product-tile[data-fav]').forEach((tile) => {
    tile.addEventListener('click', () => {
      try { addProduct(JSON.parse(tile.getAttribute('data-fav')), 1); } catch (e) {}
    });
  });

  // Botões da interface
  bind('btn-customer', openCustomerModal);
  bind('btn-discount', openDiscountModal);
  bind('btn-payment', openPaymentModal);
  bind('btn-suspend', suspendSale);
  bind('btn-suspended-list', openSuspendedList);
  bind('btn-finalize', openPaymentModal);
  bind('btn-cancel-sale', () => { if (confirm('Cancelar a venda atual? O carrinho será limpo.')) resetSale(); });

  function bind(id, fn) { const b = document.getElementById(id); if (b) b.addEventListener('click', fn); }

  // Atalhos de teclado
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { Modal.close(); return; }
    const map = { F2: () => el.search.focus(), F4: openCustomerModal, F7: openDiscountModal,
      F8: openPaymentModal, F9: suspendSale, F10: () => { if (state.cart.length) openPaymentModal(); } };
    if (map[e.key]) { e.preventDefault(); map[e.key](); }
  });

  render();
  el.search.focus();
})();

/* ---------- Modal genérico ---------- */
window.Modal = (function () {
  function open(title, bodyHtml, buttons, sizeClass) {
    close();
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop';
    backdrop.id = 'pdv-modal';
    const footer = (buttons || []).map((b, i) =>
      '<button class="btn ' + (b.class || 'btn-outline') + '"' + (b.id ? ' id="' + b.id + '"' : '') + ' data-btn="' + i + '">' + b.label + '</button>'
    ).join('');
    backdrop.innerHTML =
      '<div class="modal ' + (sizeClass || '') + '">' +
        '<div class="modal-header"><span>' + title + '</span>' +
          '<button class="qty-btn" data-close style="border:none;background:none;font-size:1.2rem">✕</button></div>' +
        '<div class="modal-body">' + bodyHtml + '</div>' +
        (footer ? '<div class="modal-footer">' + footer + '</div>' : '') +
      '</div>';
    document.body.appendChild(backdrop);
    backdrop.querySelector('[data-close]').onclick = close;
    backdrop.addEventListener('mousedown', (e) => { if (e.target === backdrop) close(); });
    (buttons || []).forEach((b, i) => {
      const btn = backdrop.querySelector('[data-btn="' + i + '"]');
      if (btn && b.onClick) btn.onclick = b.onClick;
    });
    return backdrop.querySelector('.modal');
  }
  function close() {
    const m = document.getElementById('pdv-modal');
    if (m) m.remove();
  }
  return { open, close };
})();
