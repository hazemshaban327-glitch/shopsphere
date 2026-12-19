// ShopSphere front-end (vanilla JS): theme, AJAX cart & wishlist, steppers, validation, previews, charts.
document.addEventListener('DOMContentLoaded', () => {
  const csrf = document.querySelector('meta[name=csrf]').content;

  // ---- Dark / light theme (remembered in localStorage) ----
  document.getElementById('themeToggle').addEventListener('click', () => {
    const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('theme', next); } catch (e) {}
  });

  // ---- Toast notification ----
  function toast(msg, ok = true) {
    let t = document.getElementById('toast');
    if (!t) { t = document.createElement('div'); t.id = 'toast'; document.body.appendChild(t); }
    t.textContent = msg;
    t.className = 'show ' + (ok ? 'ok' : 'bad');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2600);
  }
  function setBadge(id, n) {
    const el = document.getElementById(id);
    el.textContent = n;
    el.classList.toggle('zero', n === 0);
  }

  // ---- Generic helper: POST to an API endpoint and return JSON ----
  async function post(url, data) {
    const fd = new FormData();
    fd.append('csrf', csrf);
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch(BASE + url, { method: 'POST', body: fd });
    return res.json();
  }

  // ---- Add to cart (AJAX, no page reload) ----
  document.querySelectorAll('.add-to-cart').forEach(btn => btn.addEventListener('click', async () => {
    const qty = document.getElementById('qty');
    btn.disabled = true;
    try {
      const d = await post('/api/cart_add.php', { product_id: btn.dataset.id, quantity: qty ? qty.value : 1 });
      if (d.login) { window.location.href = BASE + '/login.php'; return; }
      toast(d.msg, d.ok);
      if (d.ok) setBadge('cartCount', d.count);
    } catch (err) { toast('Network error, please try again.', false); }
    btn.disabled = false;
  }));

  // ---- Wishlist heart (AJAX toggle) ----
  document.querySelectorAll('.wish-btn').forEach(btn => btn.addEventListener('click', async () => {
    try {
      const d = await post('/api/wishlist_toggle.php', { product_id: btn.dataset.id });
      if (d.login) { window.location.href = BASE + '/login.php'; return; }
      btn.classList.toggle('on', d.state);
      setBadge('wishCount', d.count);
      toast(d.msg, true);
      if (btn.closest('[data-remove-on-unwish]') && !d.state) btn.closest('.card').remove();
    } catch (err) { toast('Network error.', false); }
  }));

  // ---- Quantity stepper (+ / -) ----
  document.querySelectorAll('.stepper').forEach(box => {
    const input = box.querySelector('input');
    box.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
      const min = +input.min || 1, max = +input.max || 999;
      input.value = Math.min(max, Math.max(min, (+input.value || 1) + (+b.dataset.step)));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }));
  });
  // Cart page: update automatically when a quantity changes
  document.querySelectorAll('form[data-autosubmit]').forEach(form => {
    let timer;
    form.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(() => form.submit(), 500); });
  });

  // ---- Client-side validation: rules come from data-rule="required|min:6|email|match:id|phone|number" ----
  function validate(input, form) {
    const v = input.value.trim();
    for (const rule of input.dataset.rule.split('|')) {
      const [name, arg] = rule.split(':');
      if (name === 'required' && v === '') return 'This field is required.';
      if (v === '') continue;
      if (name === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Enter a valid email address.';
      if (name === 'min' && v.length < +arg) return 'Use at least ' + arg + ' characters.';
      if (name === 'phone' && !/^[0-9+\-\s]{8,15}$/.test(v)) return 'Enter a valid phone number.';
      if (name === 'number' && (isNaN(v) || +v < 0)) return 'Enter a positive number.';
      if (name === 'match' && v !== form.querySelector('#' + arg).value) return 'Passwords do not match.';
    }
    return '';
  }
  document.querySelectorAll('form[data-validate]').forEach(form => {
    const showError = (input, msg) => {
      const old = input.parentElement.querySelector('.error-msg'); if (old) old.remove();
      if (!msg) return;
      const s = document.createElement('small'); s.className = 'error-msg'; s.textContent = msg; input.after(s);
    };
    form.querySelectorAll('[data-rule]').forEach(input => input.addEventListener('blur', () => showError(input, validate(input, form))));
    form.addEventListener('submit', e => {
      let ok = true;
      form.querySelectorAll('[data-rule]').forEach(input => { const m = validate(input, form); showError(input, m); if (m) ok = false; });
      const stars = form.querySelector('.star-input');
      if (stars && !stars.querySelector('input:checked')) { toast('Please choose a star rating.', false); ok = false; }
      if (!ok) e.preventDefault();
    });
  });

  // ---- Confirm dialogs for dangerous actions ----
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  }));

  // ---- Image preview before upload ----
  document.querySelectorAll('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const img = document.getElementById(inp.dataset.preview);
    if (inp.files[0]) { img.src = URL.createObjectURL(inp.files[0]); img.style.display = 'block'; }
  }));

  // ---- Simple bar chart (admin dashboard) built from JSON in data-chart ----
  document.querySelectorAll('.chart[data-chart]').forEach(el => {
    const data = JSON.parse(el.dataset.chart), max = Math.max(...data.map(d => d.value), 1);
    data.forEach(d => {
      const bar = document.createElement('div'); bar.className = 'bar';
      bar.innerHTML = '<em>' + (d.value ? '$' + d.value.toFixed(0) : '') + '</em><div style="height:0"></div><span>' + d.label + '</span>';
      el.appendChild(bar);
      requestAnimationFrame(() => requestAnimationFrame(() => { bar.querySelector('div').style.height = (d.value / max * 80) + '%'; }));
    });
  });
});
