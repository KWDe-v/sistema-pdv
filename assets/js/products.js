/**
 * PDV — auxiliares da tela de produtos (cálculo de margem e preview de imagem).
 */
(function () {
  'use strict';

  const cost = document.getElementById('cost_price');
  const price = document.getElementById('price');
  const margin = document.getElementById('margin-display');

  function updateMargin() {
    if (!cost || !price || !margin) return;
    const c = parseFloat(String(cost.value).replace(',', '.')) || 0;
    const p = parseFloat(String(price.value).replace(',', '.')) || 0;
    if (c > 0 && p > 0) {
      const m = ((p - c) / c) * 100;
      margin.textContent = m.toFixed(1) + '%';
      margin.style.color = m >= 0 ? 'var(--success)' : 'var(--danger)';
    } else {
      margin.textContent = '—';
      margin.style.color = 'var(--text-muted)';
    }
  }

  if (cost) cost.addEventListener('input', updateMargin);
  if (price) price.addEventListener('input', updateMargin);
  updateMargin();

  // Preview de imagem
  const imageInput = document.getElementById('image');
  const preview = document.getElementById('image-preview');
  if (imageInput && preview) {
    imageInput.addEventListener('change', function () {
      const file = this.files && this.files[0];
      if (file) {
        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
      }
    });
  }
})();
