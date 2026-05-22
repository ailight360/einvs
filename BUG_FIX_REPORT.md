# Bug Fix Report — einv-v1

**4 bugs identified & fixed across 3 modules**

| # | Severity | Module | Status |
|---|----------|--------|--------|
| BUG-01 | 🔴 HIGH | `modules/quotation/index.php` | ✅ Fixed |
| BUG-02 | 🔴 HIGH | `modules/billing/index.php` | ✅ Fixed (downstream of BUG-03) |
| BUG-03 | 🔴 HIGH | `modules/billing/index.php` | ✅ Fixed |
| BUG-04 | 🟡 MED  | `modules/billing/statement.php` | ✅ Fixed |

---

## BUG-01 · HIGH — Quotation View & Edit buttons throw `openEdit/openView is not defined`

**File:** `modules/quotation/index.php`

**Console error:**
```
Uncaught ReferenceError: openEdit is not defined
    at HTMLButtonElement.onclick (index.php:1:1)
```

**Root cause:**
`openNew()`, `openEdit()`, `openView()`, and related functions were declared *inside* a `document.addEventListener('DOMContentLoaded', () => { … })` arrow-function closure. Functions declared inside an arrow function are scoped to that closure and are **not** properties of `window`. However, the table rows use inline `onclick="openEdit(id)"`, which the browser resolves against the global `window` scope — where these functions don't exist.

**Fix applied:**
Closed the large `DOMContentLoaded` block *before* the function declarations, making `openNew`, `openEdit`, `openView`, `saveQuote`, `convertToInvoice`, `duplicateQuote`, and `deleteQuote` all global-scope functions. A new `DOMContentLoaded` block was added at the bottom to wire the button event listeners and call `loadTable(1)` on page load.

```diff
-document.addEventListener('DOMContentLoaded', () => { /* wraps everything */
-  // ... event listeners ...
-  async function openEdit(id) { … }   // ← trapped in closure
-  async function openView(id) { … }
-  async function openNew()    { … }
-  // ... modal wiring, loadTable ...
-});
+document.addEventListener('DOMContentLoaded', () => {
+  // ... event listeners only ...
+}); /* closed before function declarations */
+
+async function openNew()    { … }  // ← global scope ✓
+async function openEdit(id) { … }  // ← global scope ✓
+async function openView(id) { … }  // ← global scope ✓
+
+document.addEventListener('DOMContentLoaded', () => {
+  // modal close wiring + loadTable(1)
+});
```

---

## BUG-02 · HIGH — Stock Out "🧾 Bill" button opens blank invoice (no pre-filled data)

**File:** `modules/billing/index.php` (downstream of BUG-03)

**Root cause:**
The Stock Out "🧾 Bill" button navigates to `billing/index.php?so_id=N`. The billing page already has correct logic at the bottom of its script to read `?so_id` from the URL and call `openNewInvoice()` to auto-select the delivery and pre-fill the form. However, **BUG-03's `SyntaxError` crashes the entire script block** before any code runs — so the `openNewInvoice()` auto-open logic at the bottom never executes, and the page appears blank.

**Fix applied:**
Fixing BUG-03 (see below) restores the entire script. The auto-open logic was already correct:

```javascript
// Already correct — just needed BUG-03 fixed so this code can run
const _urlSoId = new URLSearchParams(window.location.search).get('so_id');
if (_urlSoId) {
  openNewInvoice().then(() => {
    // polls soSelect until option appears, then fires 'change' to prefill form
  });
}
```

---

## BUG-03 · HIGH — Invoice page: "New Invoice" button does nothing (SyntaxError crashes entire script)

**File:** `modules/billing/index.php`

**Console error:**
```
Uncaught SyntaxError: Identifier 'BASE' has already been declared (at index.php:407:9)
```

**Root cause:**
`app.js` (loaded first via `include_layout_footer_assets()`) declares `const BASE = window.APP_BASE || ''` at the top level. Then `billing/index.php` re-declares `const BASE` in its inline `<script>` block. In the browser, both scripts share the same global scope. `const` cannot be re-declared in the same scope — the browser throws a `SyntaxError`, which **aborts the entire script block**. Every button on the billing page stops working as no event listeners are ever registered.

**Fix applied:**
Removed the `const BASE` re-declaration from `billing/index.php`. Changed `AJAX` and all `${BASE}/` template literals to use `window.APP_BASE` directly (which `app.js` sets).

```diff
-const BASE = window.APP_BASE || '';
-const AJAX = `${BASE}/modules/billing/ajax_billing.php`;
+// BASE is already declared in app.js — do not redeclare here (causes SyntaxError)
+const AJAX = `${window.APP_BASE || ''}/modules/billing/ajax_billing.php`;
```

All remaining `${BASE}/` template literals in the file were also updated to `${window.APP_BASE || ''}/`.

---

## BUG-04 · MED — Party Statement shows nothing when "Load Statement" is clicked

**File:** `modules/billing/statement.php`

**Root cause:**
Identical to BUG-03. `statement.php` also re-declares `const BASE` after `app.js` has already declared it, causing a `SyntaxError` that crashes the script block. The `btnLoadStmt` click listener never registers, so clicking "Load Statement" silently does nothing. The backend PHP handler (`ajax_billing.php` `action=statement`) is correct and returns proper data — the JS never calls it.

**Fix applied:**
Same fix as BUG-03 — removed the `const BASE` re-declaration, updated `AJAX` to use `window.APP_BASE` directly.

```diff
-const BASE = window.APP_BASE || '';
-const AJAX = `${BASE}/modules/billing/ajax_billing.php`;
+// BASE is already declared in app.js — do not redeclare here (causes SyntaxError)
+const AJAX = `${window.APP_BASE || ''}/modules/billing/ajax_billing.php`;
```

---

## Summary

| File modified | Change |
|---|---|
| `modules/quotation/index.php` | Moved `openNew`, `openEdit`, `openView` and all action functions out of `DOMContentLoaded` closure into global scope |
| `modules/billing/index.php` | Removed `const BASE` re-declaration; replaced `${BASE}/` with `${window.APP_BASE \|\| ''}/` |
| `modules/billing/statement.php` | Removed `const BASE` re-declaration; replaced `${BASE}/` with `${window.APP_BASE \|\| ''}/` |

**No database changes. No changes to PHP backend handlers** (`ajax_billing.php`, `ajax_quotation.php` were examined and are correct).
