<?php
require_once '../../includes/config.php';
header('Content-Type: application/json');

// Auth guard for AJAX endpoints
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
  switch ($action) {

    // ── Appearance ──────────────────────────────────────────
    case 'save_appearance':
      $allowed_themes  = ['light', 'dark', 'auto'];
      $allowed_layouts = ['auto', 'desktop', 'tablet', 'mobile'];
      $theme   = in_array($_POST['theme'],  $allowed_themes)  ? $_POST['theme']  : 'light';
      $accent  = preg_match('/^#[0-9a-fA-F]{3,8}$/', $_POST['accent_color'] ?? '') ? $_POST['accent_color'] : '#2563eb';
      $layout  = in_array($_POST['layout'], $allowed_layouts) ? $_POST['layout'] : 'auto';
      set_setting('theme',        $theme);
      set_setting('accent_color', $accent);
      set_setting('layout',       $layout);
      json_response(['success' => true]);
      break;

    case 'set':
      $key   = preg_replace('/[^a-z_]/', '', $_POST['key'] ?? '');
      $value = trim($_POST['value'] ?? '');
      if ($key) set_setting($key, $value);
      json_response(['success' => true]);
      break;

    // ── Company Profile ──────────────────────────────────────
    case 'save_profile':
      $name    = trim($_POST['company_name'] ?? '');
      $address = trim($_POST['address'] ?? '');
      $mobile  = trim($_POST['mobile'] ?? '');
      $email   = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
      $logo    = null;

      if (!empty($_FILES['logo']['tmp_name'])) {
        $ext   = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg','jpeg','png','gif','webp','svg'];
        if (!in_array($ext, $allowed_ext)) json_response(['success'=>false,'error'=>'Invalid image type'], 422);
        if ($_FILES['logo']['size'] > 2 * 1024 * 1024) json_response(['success'=>false,'error'=>'Image too large (max 2MB)'], 422);
        $filename = 'logo_' . time() . '.' . $ext;
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_DIR . $filename);
        $logo = $filename;
      }

      $sql = 'UPDATE company_profile SET company_name=?, address=?, mobile=?, email=?' .
             ($logo ? ', logo=?' : '') . ' WHERE id=1';
      $params = [$name, $address, $mobile, $email];
      if ($logo) $params[] = $logo;
      db()->prepare($sql)->execute($params);
      json_response(['success' => true]);
      break;

    // ── Dropdown ─────────────────────────────────────────────
    case 'add_dropdown':
      $valid_types = ['product','mfg','qty_uom','sources'];
      $type  = in_array($_POST['type'], $valid_types) ? $_POST['type'] : null;
      $value = trim($_POST['value'] ?? '');
      if (!$type || !$value) json_response(['success'=>false,'error'=>'Missing fields'], 422);
      $stmt = db()->prepare('INSERT INTO dropdown_values (type, value) VALUES (?,?)');
      $stmt->execute([$type, $value]);
      json_response(['success' => true, 'id' => db()->lastInsertId()]);
      break;

    case 'delete_dropdown':
      $id = (int)($_POST['id'] ?? 0);
      if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'], 422);
      // Check if used
      $used = db()->prepare('SELECT COUNT(*) FROM stock_in_items WHERE product_id=? OR qty_uom_id=?');
      $used->execute([$id,$id]);
      if ($used->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Value is in use by Stock In records'], 422);
      $used2 = db()->prepare('SELECT COUNT(*) FROM stock_out_items WHERE product_id=? OR qty_uom_id=?');
      $used2->execute([$id,$id]);
      if ($used2->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Value is in use by Stock Out records'], 422);
      $used3 = db()->prepare('SELECT COUNT(*) FROM stock_in WHERE mfg_id=?');
      $used3->execute([$id]);
      if ($used3->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Value is in use as a Manufacturer in Stock In records'], 422);
      $used4 = db()->prepare('SELECT COUNT(*) FROM resin_records WHERE source_id=?');
      $used4->execute([$id]);
      if ($used4->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Value is in use as a Source in Resin records'], 422);
      db()->prepare('DELETE FROM dropdown_values WHERE id=?')->execute([$id]);
      json_response(['success' => true]);
      break;

    // ── Group Products ────────────────────────────────────────
    case 'add_group':
      $name = trim($_POST['name'] ?? '');
      $p1   = (int)($_POST['product1_id'] ?? 0);
      $p2   = (int)($_POST['product2_id'] ?? 0);
      if (!$name || !$p1 || !$p2 || $p1 === $p2)
        json_response(['success'=>false,'error'=>'Invalid data'], 422);
      $stmt = db()->prepare('INSERT INTO group_products (name, product1_id, product2_id) VALUES (?,?,?)');
      $stmt->execute([$name, $p1, $p2]);
      json_response(['success' => true, 'id' => db()->lastInsertId()]);
      break;

    case 'delete_group':
      $id = (int)($_POST['id'] ?? 0);
      if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'], 422);
      // Check usage in both stock_in and stock_out
      $used = db()->prepare('SELECT COUNT(*) FROM stock_in_items WHERE group_id=?');
      $used->execute([$id]);
      if ($used->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Group is in use by Stock In records'], 422);
      $used2 = db()->prepare('SELECT COUNT(*) FROM stock_out_items WHERE group_id=?');
      $used2->execute([$id]);
      if ($used2->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Group is in use by Stock Out records'], 422);
      db()->prepare('DELETE FROM group_products WHERE id=?')->execute([$id]);
      json_response(['success' => true]);
      break;

    // ── Companies ─────────────────────────────────────────────
    case 'add_company':
      $name    = trim($_POST['name'] ?? '');
      $mobile  = trim($_POST['mobile'] ?? '');
      $address = trim($_POST['address'] ?? '');
      $remarks = trim($_POST['remarks'] ?? '');
      if (!$name) json_response(['success'=>false,'error'=>'Name required'], 422);
      $stmt = db()->prepare('INSERT INTO companies (name, mobile, address, remarks) VALUES (?,?,?,?)');
      $stmt->execute([$name, $mobile, $address, $remarks]);
      json_response(['success' => true, 'id' => db()->lastInsertId()]);
      break;

    case 'edit_company':
      $id      = (int)($_POST['id'] ?? 0);
      $name    = trim($_POST['name'] ?? '');
      $mobile  = trim($_POST['mobile'] ?? '');
      $address = trim($_POST['address'] ?? '');
      $remarks = trim($_POST['remarks'] ?? '');
      if (!$id || !$name) json_response(['success'=>false,'error'=>'Invalid data'], 422);
      db()->prepare('UPDATE companies SET name=?,mobile=?,address=?,remarks=? WHERE id=?')
          ->execute([$name, $mobile, $address, $remarks, $id]);
      json_response(['success' => true]);
      break;

    case 'delete_company':
      $id = (int)($_POST['id'] ?? 0);
      if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'], 422);
      $used = db()->prepare('SELECT COUNT(*) FROM stock_out WHERE company_id=?');
      $used->execute([$id]);
      if ($used->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Company has Stock Out records'], 422);
      $used2 = db()->prepare('SELECT COUNT(*) FROM quotations WHERE company_id=?');
      $used2->execute([$id]);
      if ($used2->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Company has Quotation records'], 422);
      $used3 = db()->prepare('SELECT COUNT(*) FROM invoices WHERE company_id=?');
      $used3->execute([$id]);
      if ($used3->fetchColumn() > 0) json_response(['success'=>false,'error'=>'Company has Invoice records'], 422);
      db()->prepare('DELETE FROM companies WHERE id=?')->execute([$id]);
      json_response(['success' => true]);
      break;

    case 'list_companies':
      $rows = db()->query('SELECT * FROM companies ORDER BY name')->fetchAll();
      json_response(['success' => true, 'rows' => $rows]);
      break;

    default:
      json_response(['success' => false, 'error' => 'Unknown action'], 400);
  }
} catch (PDOException $e) {
  json_response(['success' => false, 'error' => 'DB Error: ' . $e->getMessage()], 500);
}
