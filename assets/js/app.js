/* ============================================================
   Inventory ERP  –  Main JavaScript
   All AJAX calls use window.APP_BASE for subdirectory support.
   ============================================================ */

const BASE = window.APP_BASE || '';

// ── Theme Toggle ──────────────────────────────────────────────
const html = document.documentElement;

function applyTheme(t) {
  html.setAttribute('data-theme', t);
  localStorage.setItem('erp_theme', t);
}

document.getElementById('themeToggle')?.addEventListener('click', () => {
  const cur  = html.getAttribute('data-theme');
  // If currently dark (or auto resolved to dark), switch to light; otherwise dark.
  const next = cur === 'dark' ? 'light' : 'dark';
  applyTheme(next);
  fetch(`${BASE}/modules/settings/ajax_settings.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=set&key=theme&value=${next}`
  });
});

// Sync localStorage to the server-rendered value (DB is the source of truth).
// Only re-apply if localStorage and the server-rendered data-theme agree; otherwise
// Server-rendered data-theme is the source of truth (from DB).
// If localStorage disagrees, clear it so server wins. Never re-apply.
const storedTheme = localStorage.getItem('erp_theme');
const serverTheme = html.getAttribute('data-theme');
if (storedTheme && storedTheme !== serverTheme) {
  localStorage.removeItem('erp_theme');
}
// No re-apply needed — server already wrote the correct data-theme attribute.

// Restore saved layout preference into data-layout before applyLayout() runs.
// The server already sets data-layout from the DB, but if localStorage has a
// newer value (saved without reload) use it; otherwise trust the server value.
const storedLayout = localStorage.getItem('erp_layout');
const serverLayout = html.getAttribute('data-layout') || 'auto';
if (storedLayout && storedLayout !== serverLayout) {
  html.setAttribute('data-layout', storedLayout);
}

// ── Sidebar Toggle ────────────────────────────────────────────
const sidebar    = document.getElementById('sidebar');
const menuBtn    = document.getElementById('menuBtn');
const sideToggle = document.getElementById('sidebarToggle');

// ── Layout ────────────────────────────────────────────────────
// Resolves the effective layout: honours the saved preference,
// falls back to screen width only when set to 'auto'.
function getEffectiveLayout() {
  const pref = html.getAttribute('data-layout') || 'auto';
  if (pref !== 'auto') return pref;
  const w = window.innerWidth;
  if (w >= 1024) return 'desktop';
  if (w >= 600)  return 'tablet';
  return 'mobile';
}

function applyLayout() {
  const layout = getEffectiveLayout();
  // Write the resolved layout back so CSS [data-layout] selectors always
  // have a concrete value (never 'auto').
  html.setAttribute('data-layout', layout);

  const isMob = layout === 'mobile' || layout === 'tablet';

  // Sidebar state
  if (!isMob) {
    // Desktop: remove mobile-open class, restore collapsed state from pref
    sidebar?.classList.remove('open');
    const collapsed = localStorage.getItem('erp_sidebar') === '1';
    if (collapsed) sidebar?.classList.add('collapsed');
  } else {
    // Mobile/tablet: always drawer mode — clear collapsed so width is right when open
    sidebar?.classList.remove('collapsed');
  }
}

function isMobile() {
  const layout = getEffectiveLayout();
  return layout === 'mobile' || layout === 'tablet';
}

// Apply on load
applyLayout();

// Re-apply on resize only when layout is 'auto'
window.addEventListener('resize', () => {
  const savedPref = localStorage.getItem('erp_layout') || 'auto';
  if (savedPref === 'auto') applyLayout();
});

// Expose so settings page can call after saving
window.applyLayout = applyLayout;

sideToggle?.addEventListener('click', () => {
  if (isMobile()) {
    sidebar.classList.toggle('open');
    document.body.classList.toggle('sidebar-open', sidebar.classList.contains('open'));
  } else {
    sidebar.classList.toggle('collapsed');
    localStorage.setItem('erp_sidebar', sidebar.classList.contains('collapsed') ? '1' : '0');
  }
});

menuBtn?.addEventListener('click', () => {
  sidebar.classList.toggle('open');
  document.body.classList.toggle('sidebar-open', sidebar.classList.contains('open'));
});

document.addEventListener('click', e => {
  if (isMobile() && sidebar?.classList.contains('open') &&
      !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
    sidebar.classList.remove('open');
    document.body.classList.remove('sidebar-open');
  }
});

if (!isMobile() && localStorage.getItem('erp_sidebar') === '1') {
  sidebar?.classList.add('collapsed');
}

// ── Toast ─────────────────────────────────────────────────────
function showToast(msg, type = 'info', duration = 3500) {
  const c = document.getElementById('toastContainer');
  if (!c) return;
  const t = document.createElement('div');
  t.className = `toast toast-${type}`;
  t.innerHTML = `<span style="flex:1">${msg}</span>
    <button onclick="this.parentElement.remove()"
      style="background:none;border:none;color:var(--text-3);cursor:pointer;font-size:18px;line-height:1;padding:0 0 0 8px">×</button>`;
  c.appendChild(t);
  setTimeout(() => { if (t.parentNode) t.remove(); }, duration);
}
window.showToast = showToast;

// ── Confirm Modal ─────────────────────────────────────────────
let confirmCallback = null;

function confirmAction(title, message, callback, btnLabel = 'Delete') {
  document.getElementById('confirmTitle').textContent   = title;
  document.getElementById('confirmMessage').textContent = message;
  document.getElementById('confirmOk').textContent      = btnLabel;
  confirmCallback = callback;
  document.getElementById('confirmModal').style.display = 'flex';
}
window.confirmAction = confirmAction;

document.getElementById('confirmCancel')?.addEventListener('click', () => {
  document.getElementById('confirmModal').style.display = 'none';
  confirmCallback = null;
});
document.getElementById('confirmOk')?.addEventListener('click', () => {
  document.getElementById('confirmModal').style.display = 'none';
  if (typeof confirmCallback === 'function') confirmCallback();
  confirmCallback = null;
});
document.getElementById('confirmModal')?.addEventListener('click', e => {
  if (e.target === document.getElementById('confirmModal')) {
    document.getElementById('confirmModal').style.display = 'none';
    confirmCallback = null;
  }
});

// ── Settings Sidebar Nav ──────────────────────────────────────
if (document.querySelector('.settings-nav')) {
  document.querySelectorAll('.settings-nav-item').forEach(item => {
    item.addEventListener('click', () => {
      const target = item.dataset.target;
      document.querySelectorAll('.settings-nav-item').forEach(i => i.classList.remove('active'));
      document.querySelectorAll('.settings-section').forEach(s => {
        s.style.display = 'none';
        s.classList.add('hidden');
      });
      item.classList.add('active');
      const el = document.getElementById(target);
      if (el) {
        el.style.display = 'block';
        el.classList.remove('hidden');
      }
    });
  });
}

// Init: show first settings section, hide others (only on settings page)
if (document.querySelector('.settings-nav')) {
  document.querySelectorAll('.settings-section').forEach((s, i) => {
    if (i === 0) {
      s.style.display = 'block';
      s.classList.remove('hidden');
    } else {
      s.style.display = 'none';
      s.classList.add('hidden');
    }
  });
}

// ── AJAX helpers ──────────────────────────────────────────────
async function apiPost(url, data) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data).toString()
    });
    return await res.json();
  } catch (err) {
    console.error('apiPost error:', err);
    return { success: false, error: 'Network error' };
  }
}
window.apiPost = apiPost;

async function apiGet(url) {
  try {
    const res = await fetch(url);
    return await res.json();
  } catch (err) {
    console.error('apiGet error:', err);
    return { success: false, error: 'Network error' };
  }
}
window.apiGet = apiGet;

// ── Table loading helper ──────────────────────────────────────
function showTableLoading(tbodyId, colspan = 7) {
  const el = document.getElementById(tbodyId);
  if (el) el.innerHTML = `<tr><td colspan="${colspan}">
    <div class="table-loading"><div class="spinner"></div><span>Loading…</span></div>
  </td></tr>`;
}
window.showTableLoading = showTableLoading;

// ── Pagination ────────────────────────────────────────────────
function buildPagination(containerId, total, perPage, currentPage, onPageChange) {
  const c = document.getElementById(containerId);
  if (!c) return;
  const pages = Math.ceil(total / perPage);
  if (pages <= 1) { c.innerHTML = ''; return; }

  let h = '';
  h += `<button ${currentPage === 1 ? 'disabled' : ''} data-p="${currentPage - 1}">‹</button>`;

  let start = Math.max(1, currentPage - 2);
  let end   = Math.min(pages, start + 4);
  if (end - start < 4) start = Math.max(1, end - 4);

  if (start > 1) {
    h += `<button data-p="1">1</button>`;
    if (start > 2) h += `<span style="padding:0 4px;color:var(--text-3)">…</span>`;
  }
  for (let i = start; i <= end; i++) {
    h += `<button data-p="${i}" class="${i === currentPage ? 'active' : ''}">${i}</button>`;
  }
  if (end < pages) {
    if (end < pages - 1) h += `<span style="padding:0 4px;color:var(--text-3)">…</span>`;
    h += `<button data-p="${pages}">${pages}</button>`;
  }
  h += `<button ${currentPage === pages ? 'disabled' : ''} data-p="${currentPage + 1}">›</button>`;
  h += `<span class="pagination-info">Page ${currentPage} of ${pages} · ${total} records</span>`;

  c.innerHTML = h;
  c.querySelectorAll('button[data-p]').forEach(btn => {
    btn.addEventListener('click', () => onPageChange(parseInt(btn.dataset.p)));
  });
}
window.buildPagination = buildPagination;

// ── Product Row: Clone ────────────────────────────────────────
document.addEventListener('click', e => {
  const btn = e.target.closest('.btn-clone-row');
  if (!btn) return;
  const row   = btn.closest('.product-row');
  const clone = row.cloneNode(true);
  clone.querySelectorAll('input[type="number"], input[type="text"]').forEach(i => i.value = '');
  clone.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
  row.after(clone);
  updateTotals();
});

// ── Product Row: Delete ───────────────────────────────────────
document.addEventListener('click', e => {
  const btn = e.target.closest('.btn-delete-row');
  if (!btn) return;
  const allRows = document.querySelectorAll('.product-row');
  if (allRows.length <= 1) {
    showToast('At least one product row is required.', 'error');
    return;
  }
  btn.closest('.product-row').remove();
  updateTotals();
});

// ── Totals auto-calc ──────────────────────────────────────────
document.addEventListener('input',  e => { if (e.target.matches('.qty-input'))       updateTotals(); });
document.addEventListener('change', e => { if (e.target.matches('.qty-uom-select')) updateTotals(); });

function updateTotals() {
  const qtyMap = {};
  document.querySelectorAll('.product-row').forEach(row => {
    const qty    = parseFloat(row.querySelector('.qty-input')?.value) || 0;
    const qtyUom = row.querySelector('.qty-uom-select')?.selectedOptions[0]?.text?.trim() || '';
    if (qty > 0 && qtyUom && qtyUom !== '—') qtyMap[qtyUom] = (qtyMap[qtyUom] || 0) + qty;
  });

  const qtyEl = document.getElementById('totalQty');
  if (qtyEl) qtyEl.innerHTML = Object.keys(qtyMap).length
    ? Object.entries(qtyMap).map(([u, v]) =>
        `<span class="total-item"><span class="total-value">${formatNum(v)}</span><span class="total-label">&nbsp;${u}</span></span>`
      ).join('')
    : '<span class="total-label">—</span>';
}
function formatNum(n) {
  return n % 1 === 0 ? n.toString() : parseFloat(n.toFixed(3)).toString();
}
window.updateTotals = updateTotals;
window.formatNum    = formatNum;

// ── Auto Invoice handled in stock_out/add.php directly ──────

// ── Group select: update per-product section titles dynamically ──
document.addEventListener('change', e => {
  const sel = e.target.closest('.group-select');
  if (!sel) return;
  const row = sel.closest('.product-row');
  if (!row) return;
  const opt = sel.options[sel.selectedIndex];
  const p1  = opt?.dataset?.p1 || 'Product 1';
  const p2  = opt?.dataset?.p2 || 'Product 2';
  const t1  = row.querySelector('.group-p1-title');
  const t2  = row.querySelector('.group-p2-title');
  if (t1) t1.textContent = p1;
  if (t2) t2.textContent = p2;
});

// ── Debounce ──────────────────────────────────────────────────
function debounce(fn, ms = 300) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}
window.debounce = debounce;

// ── PWA: Service Worker Registration ─────────────────────────
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    // Determine SW path relative to APP_BASE
    const swPath = (window.APP_BASE || '') + '/sw.js';
    const swScope = (window.APP_BASE || '') + '/';
    navigator.serviceWorker.register(swPath, { scope: swScope })
      .then(reg => {
        console.log('[SW] Registered, scope:', reg.scope);
        // Check for updates every time page loads
        reg.update();
      })
      .catch(err => console.warn('[SW] Registration failed:', err));
  });
}

// ── PWA: Install Prompt ───────────────────────────────────────
let _deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', e => {
  e.preventDefault();
  _deferredInstallPrompt = e;

  // Show install banner if not already installed
  if (!window.matchMedia('(display-mode: standalone)').matches) {
    showInstallBanner();
  }
});

function showInstallBanner() {
  // Don't show if user dismissed in this session
  if (sessionStorage.getItem('erp_install_dismissed')) return;

  const banner = document.createElement('div');
  banner.id = 'pwaInstallBanner';
  banner.innerHTML = `
    <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0">
      <img src="${(window.APP_BASE||'')}/assets/icons/icon-72.png"
           style="width:36px;height:36px;border-radius:8px;flex-shrink:0" alt="">
      <div style="min-width:0">
        <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Install Inventory ERP</div>
        <div style="font-size:11px;color:var(--text-2)">Add to home screen for quick access</div>
      </div>
    </div>
    <button id="pwaInstallBtn" style="flex-shrink:0;background:var(--accent);color:#fff;border:none;border-radius:6px;padding:7px 14px;font-size:12px;font-weight:500;cursor:pointer">Install</button>
    <button id="pwaInstallClose" style="flex-shrink:0;background:none;border:none;color:var(--text-3);cursor:pointer;font-size:18px;line-height:1;padding:0 0 0 4px">×</button>`;
  banner.style.cssText = `
    position:fixed;bottom:16px;left:50%;transform:translateX(-50%);
    display:flex;align-items:center;gap:12px;
    background:var(--surface);border:1px solid var(--border);
    border-radius:12px;padding:12px 16px;
    box-shadow:0 8px 32px rgba(0,0,0,0.18);
    z-index:9999;max-width:400px;width:calc(100% - 32px);
    animation:slideUp .25s ease;`;

  // Inject keyframe once
  if (!document.getElementById('pwaKf')) {
    const s = document.createElement('style');
    s.id = 'pwaKf';
    s.textContent = '@keyframes slideUp{from{opacity:0;transform:translateX(-50%) translateY(16px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}';
    document.head.appendChild(s);
  }

  document.body.appendChild(banner);

  document.getElementById('pwaInstallBtn').addEventListener('click', async () => {
    if (!_deferredInstallPrompt) return;
    _deferredInstallPrompt.prompt();
    const { outcome } = await _deferredInstallPrompt.userChoice;
    _deferredInstallPrompt = null;
    banner.remove();
    if (outcome === 'accepted') showToast('App installed!', 'success');
  });

  document.getElementById('pwaInstallClose').addEventListener('click', () => {
    sessionStorage.setItem('erp_install_dismissed', '1');
    banner.remove();
  });
}

// Hide banner once installed
window.addEventListener('appinstalled', () => {
  const b = document.getElementById('pwaInstallBanner');
  if (b) b.remove();
  showToast('Inventory ERP installed!', 'success');
});
