<?php
require_once '../../includes/config.php';
require_once '../../includes/header.php';
include_layout_header('Settings', 'settings');

$theme   = get_setting('theme', 'light');
$accent  = get_setting('accent_color', '#2563eb');
$layout  = get_setting('layout', 'auto');
$profile = db()->query('SELECT * FROM company_profile WHERE id=1')->fetch();

// Dropdown values grouped
$ddTypes = ['product' => 'Product', 'mfg' => 'MFG', 'qty_uom' => 'Qty UoM', 'sources' => 'Sources'];
$ddRows  = db()->query('SELECT * FROM dropdown_values ORDER BY type, value')->fetchAll();

// Group products with product names
$groups = db()->query('
  SELECT g.*, p1.value AS product1_name, p2.value AS product2_name
  FROM group_products g
  JOIN dropdown_values p1 ON g.product1_id = p1.id
  JOIN dropdown_values p2 ON g.product2_id = p2.id
  ORDER BY g.name
')->fetchAll();

$products = get_dropdown('product');

// Companies
$companies = db()->query('SELECT * FROM companies ORDER BY name')->fetchAll();

$accentColors = ['#2563eb','#7c3aed','#db2777','#dc2626','#d97706','#16a34a','#0891b2','#64748b','#111418'];
?>

<div class="settings-grid">
<!-- ── Settings Nav ──────────────────────────────────────────── -->
<div class="settings-nav">
  <?php $navItems = [
    ['id'=>'sec-appearance','icon'=>'sun','label'=>'Appearance'],
    ['id'=>'sec-profile','icon'=>'user','label'=>'Company Profile'],
    ['id'=>'sec-dropdown','icon'=>'list','label'=>'Dropdown Values'],
    ['id'=>'sec-group','icon'=>'layers','label'=>'Group Products'],
    ['id'=>'sec-companies','icon'=>'briefcase','label'=>'Company Manager'],
  ];
  foreach ($navItems as $i => $n): ?>
    <div class="settings-nav-item <?= $i === 0 ? 'active' : '' ?>" data-target="<?= $n['id'] ?>">
      <?php
        $icons = [
          'sun'     => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>',
          'user'    => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>',
          'list'    => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
          'layers'  => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
          'briefcase'=>'<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>',
        ];
      ?>
      <svg viewBox="0 0 24 24"><?= $icons[$n['icon']] ?></svg>
      <?= $n['label'] ?>
    </div>
  <?php endforeach; ?>
</div>

<!-- ── Settings Content ─────────────────────────────────────── -->
<div>

<!-- 1. Appearance ─────────────────────────────────────────── -->
<div id="sec-appearance" class="settings-section">
  <div class="card">
    <div class="card-header"><span class="card-title">Appearance</span></div>

    <div class="grid-3 settings-appearance-row" style="margin-bottom:20px">
      <div class="form-group">
        <label class="form-label">Theme</label>
        <select class="form-control" id="themeSelect">
          <option value="light" <?= $theme==='light'?'selected':'' ?>>☀️ Light</option>
          <option value="dark"  <?= $theme==='dark'?'selected':'' ?>>🌙 Dark</option>
          <option value="auto"  <?= $theme==='auto'?'selected':'' ?>>🖥️ Auto (System)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Layout</label>
        <select class="form-control" id="layoutSelect">
          <option value="auto"    <?= $layout==='auto'?'selected':'' ?>>Auto</option>
          <option value="desktop" <?= $layout==='desktop'?'selected':'' ?>>Desktop</option>
          <option value="tablet"  <?= $layout==='tablet'?'selected':'' ?>>Tablet</option>
          <option value="mobile"  <?= $layout==='mobile'?'selected':'' ?>>Mobile</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Accent Color</label>
      <div class="color-swatches" id="swatches">
        <?php foreach ($accentColors as $c): ?>
          <div class="color-swatch <?= $accent===$c?'selected':'' ?>"
               style="background:<?= $c ?>"
               data-color="<?= $c ?>"
               title="<?= $c ?>"></div>
        <?php endforeach; ?>
        <input type="color" id="customColor" value="<?= $accent ?>"
               style="width:28px;height:28px;border-radius:50%;border:2px solid var(--border);cursor:pointer;padding:0"
               title="Custom color">
      </div>
    </div>
    <div style="margin-top:16px">
      <button class="btn btn-primary" id="saveAppearance">Save Appearance</button>
    </div>
  </div>
</div>

<!-- 2. Company Profile ────────────────────────────────────── -->
<div id="sec-profile" class="settings-section" style="display:none">
  <div class="card">
    <div class="card-header"><span class="card-title">Company Profile</span></div>
    <form id="profileForm" enctype="multipart/form-data">
      <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;margin-bottom:18px">
        <div>
          <?php if (!empty($profile['logo'])): ?>
            <img src="<?= UPLOAD_URL . $profile['logo'] ?>" class="logo-preview" alt="Logo" id="logoPreview">
          <?php else: ?>
            <div class="logo-preview" id="logoPreview" style="display:flex;align-items:center;justify-content:center;background:var(--surface-2);color:var(--text-3);font-size:11px">No Logo</div>
          <?php endif; ?>
          <label class="logo-upload-area" style="margin-top:8px;padding:8px 12px;font-size:12px;color:var(--text-2);cursor:pointer">
            <input type="file" name="logo" id="logoInput" accept="image/*" style="display:none">
            Upload Logo
          </label>
        </div>
        <div style="flex:1;min-width:240px">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Company Name</label>
              <input type="text" name="company_name" class="form-control" value="<?= sanitize($profile['company_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Mobile</label>
              <input type="text" name="mobile" class="form-control" value="<?= sanitize($profile['mobile'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group" style="margin-top:10px">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control"><?= sanitize($profile['address'] ?? '') ?></textarea>
          </div>
          <div class="form-group" style="margin-top:10px">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= sanitize($profile['email'] ?? '') ?>">
          </div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
  </div>
</div>

<!-- 3. Dropdown Values ────────────────────────────────────── -->
<div id="sec-dropdown" class="settings-section" style="display:none">
  <div class="card">
    <div class="card-header"><span class="card-title">Add Dropdown Value</span></div>
    <div class="grid-2" style="align-items:end;gap:10px">
      <div class="form-group">
        <label class="form-label">Dropdown Type</label>
        <select class="form-control" id="ddType">
          <?php foreach ($ddTypes as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Value</label>
        <input type="text" class="form-control" id="ddValue" placeholder="Enter value…">
      </div>
    </div>
    <div style="margin-top:12px">
      <button class="btn btn-primary" id="saveDdBtn">Add Value</button>
    </div>
  </div>

  <div class="card" style="margin-top:16px">
    <div class="card-header">
      <span class="card-title">Dropdown Manager</span>
      <div class="search-bar">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="ddSearch" placeholder="Search…">
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table" id="ddTable">
        <thead><tr>
          <th>Type</th><th>Value</th><th>Action</th>
        </tr></thead>
        <tbody>
          <?php foreach ($ddRows as $row): ?>
          <tr data-id="<?= $row['id'] ?>" data-type="<?= $row['type'] ?>" data-value="<?= sanitize($row['value']) ?>">
            <td><span class="badge badge-blue"><?= $ddTypes[$row['type']] ?? $row['type'] ?></span></td>
            <td><?= sanitize($row['value']) ?></td>
            <td>
              <button class="btn btn-xs btn-danger btn-delete-dd">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($ddRows)): ?>
          <tr><td colspan="3"><div class="empty-state"><p>No dropdown values yet.</p></div></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- 4. Group Products ─────────────────────────────────────── -->
<div id="sec-group" class="settings-section" style="display:none">
  <div class="card">
    <div class="card-header"><span class="card-title">Add Group Product</span></div>
    <div class="grid-3" style="align-items:end;gap:10px">
      <div class="form-group">
        <label class="form-label">Group Name</label>
        <input type="text" class="form-control" id="gpName" placeholder="e.g. Plastic Combo">
      </div>
      <div class="form-group">
        <label class="form-label">Product 1</label>
        <select class="form-control" id="gpP1">
          <option value="">— Select —</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>"><?= sanitize($p['value']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Product 2</label>
        <select class="form-control" id="gpP2">
          <option value="">— Select —</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>"><?= sanitize($p['value']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="margin-top:12px">
      <button class="btn btn-primary" id="saveGpBtn">Save Group</button>
    </div>
  </div>

  <div class="card" style="margin-top:16px">
    <div class="card-header"><span class="card-title">Group Product Manager</span></div>
    <div class="table-wrap">
      <table class="data-table" id="gpTable">
        <thead><tr>
          <th>Group Name</th><th>Product 1</th><th>Product 2</th><th>Action</th>
        </tr></thead>
        <tbody>
          <?php foreach ($groups as $g): ?>
          <tr data-id="<?= $g['id'] ?>">
            <td><?= sanitize($g['name']) ?></td>
            <td><?= sanitize($g['product1_name']) ?></td>
            <td><?= sanitize($g['product2_name']) ?></td>
            <td><button class="btn btn-xs btn-danger btn-delete-gp">Delete</button></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($groups)): ?>
          <tr><td colspan="4"><div class="empty-state"><p>No group products yet.</p></div></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- 5. Company Manager ────────────────────────────────────── -->
<div id="sec-companies" class="settings-section" style="display:none">
  <div class="card">
    <div class="card-header"><span class="card-title">Add Company</span></div>
    <div class="grid-2">
      <div class="form-group">
        <label class="form-label">Company Name</label>
        <input type="text" class="form-control" id="coName" placeholder="Company name">
      </div>
      <div class="form-group">
        <label class="form-label">Mobile</label>
        <input type="text" class="form-control" id="coMobile" placeholder="+1 …">
      </div>
    </div>
    <div class="form-group" style="margin-top:10px">
      <label class="form-label">Address</label>
      <textarea class="form-control" id="coAddress" rows="2" placeholder="Full address"></textarea>
    </div>
    <div class="form-group" style="margin-top:10px">
      <label class="form-label">Remarks</label>
      <textarea class="form-control" id="coRemarks" rows="2" placeholder="Optional notes"></textarea>
    </div>
    <div style="margin-top:12px">
      <input type="hidden" id="coEditId">
      <button class="btn btn-primary" id="saveCoBtn">Save Company</button>
      <button class="btn btn-ghost" id="clearCoBtn" style="margin-left:8px">Clear</button>
    </div>
  </div>

  <div class="card" style="margin-top:16px">
    <div class="card-header">
      <span class="card-title">Company List</span>
      <div class="search-bar">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="coSearch" placeholder="Search…">
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table" id="coTable">
        <thead><tr>
          <th>Company Name</th><th>Mobile</th><th>Address</th><th>Remarks</th><th>Action</th>
        </tr></thead>
        <tbody id="coTbody">
          <?php foreach ($companies as $co): ?>
          <tr data-id="<?= $co['id'] ?>">
            <td><?= sanitize($co['name']) ?></td>
            <td><?= sanitize($co['mobile'] ?? '') ?></td>
            <td><?= sanitize($co['address'] ?? '') ?></td>
            <td><?= sanitize($co['remarks'] ?? '') ?></td>
            <td class="table-actions">
              <button class="btn btn-xs btn-ghost btn-edit-co">Edit</button>
              <button class="btn btn-xs btn-danger btn-delete-co">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($companies)): ?>
          <tr><td colspan="5"><div class="empty-state"><p>No companies yet.</p></div></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div><!-- end settings content -->
</div><!-- end settings grid -->

<?php
require_once '../../includes/footer.php';
include_layout_footer_assets();
?>

<script>

// ── Appearance ────────────────────────────────────────────────
document.querySelectorAll('.color-swatch').forEach(s => {
  s.addEventListener('click', () => {
    document.querySelectorAll('.color-swatch').forEach(x => x.classList.remove('selected'));
    s.classList.add('selected');
    document.getElementById('customColor').value = s.dataset.color;
    document.documentElement.style.setProperty('--accent', s.dataset.color);
  });
});
document.getElementById('customColor').addEventListener('input', function () {
  document.querySelectorAll('.color-swatch').forEach(x => x.classList.remove('selected'));
  document.documentElement.style.setProperty('--accent', this.value);
});

document.getElementById('themeSelect').addEventListener('change', function () {
  const val = this.value;
  const t = val === 'auto'
    ? (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light')
    : val;
  document.documentElement.setAttribute('data-theme', t);
  // Don't persist to localStorage here — only on Save so it stays in sync with DB
});

document.getElementById('layoutSelect').addEventListener('change', function () {
  // Live preview: apply the layout immediately so user can see the effect
  document.documentElement.setAttribute('data-layout', this.value);
  if (typeof applyLayout === 'function') applyLayout();
});

document.getElementById('saveAppearance').addEventListener('click', async () => {
  const theme  = document.getElementById('themeSelect').value;
  const accent = document.getElementById('customColor').value;
  const layout = document.getElementById('layoutSelect').value;
  const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
    { action: 'save_appearance', theme, accent_color: accent, layout });
  if (r.success) {
    // Sync localStorage with the saved theme
    const resolved = theme === 'auto'
      ? (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light')
      : theme;
    localStorage.setItem('erp_theme', resolved);
    // Apply the new layout immediately without a page reload
    localStorage.setItem('erp_layout', layout);
    html.setAttribute('data-layout', layout);
    if (typeof applyLayout === 'function') applyLayout();
    showToast('Appearance saved!', 'success');
  } else showToast(r.error || 'Error', 'error');
});

// ── Company Profile ───────────────────────────────────────────
document.getElementById('logoInput').addEventListener('change', function () {
  const f = this.files[0]; if (!f) return;
  const r = new FileReader();
  r.onload = e => {
    const el = document.getElementById('logoPreview');
    el.outerHTML = `<img src="${e.target.result}" class="logo-preview" id="logoPreview" alt="Logo">`;
  };
  r.readAsDataURL(f);
});

document.getElementById('profileForm').addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'save_profile');
  const res = await fetch(`${BASE}/modules/settings/ajax_settings.php`, { method: 'POST', body: fd });
  const r   = await res.json();
  if (r.success) showToast('Profile saved!', 'success');
  else showToast(r.error || 'Error', 'error');
});

// ── Dropdown values ───────────────────────────────────────────
document.getElementById('saveDdBtn').addEventListener('click', async () => {
  const type  = document.getElementById('ddType').value;
  const value = document.getElementById('ddValue').value.trim();
  if (!value) { showToast('Please enter a value.', 'error'); return; }
  const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
    { action: 'add_dropdown', type, value });
  if (r.success) {
    showToast('Value added!', 'success');
    document.getElementById('ddValue').value = '';
    addDdRow(r.id, type, value);
  } else showToast(r.error || 'Error', 'error');
});

function addDdRow(id, type, value) {
  const typeLabels = <?= json_encode($ddTypes) ?>;
  const tbody = document.querySelector('#ddTable tbody');
  // Remove empty state row
  tbody.querySelector('tr td[colspan]')?.parentElement.remove();
  const tr = document.createElement('tr');
  tr.dataset.id = id; tr.dataset.type = type; tr.dataset.value = value;
  tr.innerHTML = `<td><span class="badge badge-blue">${typeLabels[type] || type}</span></td>
    <td>${value}</td>
    <td><button class="btn btn-xs btn-danger btn-delete-dd">Delete</button></td>`;
  tbody.appendChild(tr);
}

document.querySelector('#ddTable tbody').addEventListener('click', e => {
  if (!e.target.classList.contains('btn-delete-dd')) return;
  const tr = e.target.closest('tr');
  const id = tr.dataset.id;
  confirmAction('Delete Value', `Delete "${tr.dataset.value}"?`, async () => {
    const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`, { action: 'delete_dropdown', id });
    if (r.success) { tr.remove(); showToast('Deleted.', 'success'); }
    else showToast(r.error || 'Error', 'error');
  });
});

document.getElementById('ddSearch').addEventListener('input', debounce(function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#ddTable tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}));

// ── Group Products ────────────────────────────────────────────
document.getElementById('saveGpBtn').addEventListener('click', async () => {
  const name = document.getElementById('gpName').value.trim();
  const p1   = document.getElementById('gpP1').value;
  const p2   = document.getElementById('gpP2').value;
  if (!name || !p1 || !p2) { showToast('Fill all fields.', 'error'); return; }
  if (p1 === p2) { showToast('Products must be different.', 'error'); return; }
  const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
    { action: 'add_group', name, product1_id: p1, product2_id: p2 });
  if (r.success) {
    showToast('Group saved!', 'success');
    ['gpName','gpP1','gpP2'].forEach(id => {
      const el = document.getElementById(id);
      el.tagName === 'SELECT' ? el.selectedIndex = 0 : (el.value = '');
    });
    location.reload(); // reload to reflect names
  } else showToast(r.error || 'Error', 'error');
});

document.querySelector('#gpTable tbody').addEventListener('click', e => {
  if (!e.target.classList.contains('btn-delete-gp')) return;
  const tr = e.target.closest('tr');
  confirmAction('Delete Group', 'Delete this group product?', async () => {
    const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
      { action: 'delete_group', id: tr.dataset.id });
    if (r.success) { tr.remove(); showToast('Deleted.', 'success'); }
    else showToast(r.error || 'Error', 'error');
  });
});

// ── Companies ─────────────────────────────────────────────────
document.getElementById('saveCoBtn').addEventListener('click', async () => {
  const id      = document.getElementById('coEditId').value;
  const name    = document.getElementById('coName').value.trim();
  const mobile  = document.getElementById('coMobile').value.trim();
  const address = document.getElementById('coAddress').value.trim();
  const remarks = document.getElementById('coRemarks').value.trim();
  if (!name) { showToast('Company name is required.', 'error'); return; }
  const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
    { action: id ? 'edit_company' : 'add_company', id, name, mobile, address, remarks });
  if (r.success) {
    showToast(id ? 'Updated!' : 'Company added!', 'success');
    clearCoForm();
    refreshCoTable();
  } else showToast(r.error || 'Error', 'error');
});

document.getElementById('clearCoBtn').addEventListener('click', clearCoForm);

function clearCoForm() {
  ['coEditId','coName','coMobile'].forEach(id => document.getElementById(id).value = '');
  ['coAddress','coRemarks'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('saveCoBtn').textContent = 'Save Company';
}

async function refreshCoTable() {
  const r = await apiGet(`${BASE}/modules/settings/ajax_settings.php?action=list_companies`);
  const tbody = document.getElementById('coTbody');
  if (!r.rows?.length) {
    tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state"><p>No companies.</p></div></td></tr>`;
    return;
  }
  tbody.innerHTML = r.rows.map(co => {
    const esc = s => (s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
    return `<tr data-id="${esc(String(co.id))}" data-name="${esc(co.name)}" data-mobile="${esc(co.mobile||'')}"
        data-address="${esc(co.address||'')}" data-remarks="${esc(co.remarks||'')}">
      <td>${esc(co.name)}</td><td>${esc(co.mobile||'')}</td>
      <td>${esc(co.address||'')}</td><td>${esc(co.remarks||'')}</td>
      <td class="table-actions">
        <button class="btn btn-xs btn-ghost btn-edit-co">Edit</button>
        <button class="btn btn-xs btn-danger btn-delete-co">Delete</button>
      </td>
    </tr>`;
  }).join('');
}

document.getElementById('coTbody').addEventListener('click', async e => {
  const tr = e.target.closest('tr'); if (!tr) return;
  if (e.target.classList.contains('btn-edit-co')) {
    document.getElementById('coEditId').value   = tr.dataset.id;
    document.getElementById('coName').value     = tr.dataset.name;
    document.getElementById('coMobile').value   = tr.dataset.mobile;
    document.getElementById('coAddress').value  = tr.dataset.address;
    document.getElementById('coRemarks').value  = tr.dataset.remarks;
    document.getElementById('saveCoBtn').textContent = 'Update Company';
    document.getElementById('sec-companies').scrollIntoView({ behavior: 'smooth' });
  }
  if (e.target.classList.contains('btn-delete-co')) {
    confirmAction('Delete Company', `Delete "${tr.dataset.name}"?`, async () => {
      const r = await apiPost(`${BASE}/modules/settings/ajax_settings.php`,
        { action: 'delete_company', id: tr.dataset.id });
      if (r.success) { tr.remove(); showToast('Deleted.', 'success'); }
      else showToast(r.error || 'Error', 'error');
    });
  }
});

document.getElementById('coSearch').addEventListener('input', debounce(function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('#coTable tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}));
</script>
<?php include_layout_footer_close(); ?>
