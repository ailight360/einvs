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

        /* ── Auto Invoice number ─────────────────────────────── */
        case 'auto_invoice':
            json_response(['success' => true, 'invoice' => auto_invoice()]);
            break;

        /* ── Save / Update ───────────────────────────────────── */
        case 'save':
            $id           = (int)($_POST['id']           ?? 0);
            $date         = trim($_POST['date']          ?? '');
            $invoice      = trim($_POST['invoice']       ?? '');
            $invoice_auto = (int)($_POST['invoice_auto'] ?? 0);
            $company_id   = (int)($_POST['company_id']   ?? 0);
            $note         = trim($_POST['note']          ?? '');
            $rows         = json_decode($_POST['rows']   ?? '[]', true);

            if (!$date)       json_response(['success'=>false,'error'=>'Date is required'],          422);
            if (!$company_id) json_response(['success'=>false,'error'=>'Company is required'],       422);
            if (empty($rows)) json_response(['success'=>false,'error'=>'At least one product row required'], 422);

            /* Validate company exists */
            $chk = db()->prepare('SELECT id FROM companies WHERE id=?');
            $chk->execute([$company_id]);
            if (!$chk->fetch()) json_response(['success'=>false,'error'=>'Company not found'], 422);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($id) {
                    $pdo->prepare('UPDATE stock_out
                        SET date=?, invoice=?, invoice_auto=?, company_id=?, note=?, updated_at=NOW()
                        WHERE id=?')->execute([$date, $invoice, $invoice_auto, $company_id, $note, $id]);
                    $pdo->prepare('DELETE FROM stock_out_items WHERE stock_out_id=?')->execute([$id]);
                } else {
                    $pdo->prepare('INSERT INTO stock_out (date, invoice, invoice_auto, company_id, note)
                        VALUES (?,?,?,?,?)')->execute([$date, $invoice, $invoice_auto, $company_id, $note]);
                    $id = (int)$pdo->lastInsertId();
                }

                $stmt = $pdo->prepare('INSERT INTO stock_out_items
                    (stock_out_id, row_type, product_id, group_id, qty, qty_uom_id, sort_order)
                    VALUES (?,?,?,?,?,?,?)');

                foreach ($rows as $i => $row) {
                    $type          = in_array($row['row_type'] ?? '', ['single','group']) ? $row['row_type'] : 'single';
                    $product_id    = ($type==='single' && !empty($row['product_id'])) ? (int)$row['product_id'] : null;
                    $group_id      = ($type==='group'  && !empty($row['group_id']))   ? (int)$row['group_id']   : null;
                    $qty           = max(0, (float)($row['qty'] ?? 0));
                    $qty_uom_id    = !empty($row['qty_uom_id']) ? (int)$row['qty_uom_id'] : null;
                    $stmt->execute([$id, $type, $product_id, $group_id, $qty, $qty_uom_id, $i]);
                }

                $pdo->commit();
                json_response(['success'=>true, 'id'=>$id]);
            } catch (Exception $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            break;

        /* ── Delete ──────────────────────────────────────────── */
        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'], 422);
            $linked = db()->prepare('SELECT COUNT(*) FROM invoices WHERE stock_out_id=?');
            $linked->execute([$id]);
            if ($linked->fetchColumn() > 0)
                json_response(['success'=>false,'error'=>'Cannot delete: this stock-out has linked invoices. Remove the invoices first.'], 422);
            db()->prepare('DELETE FROM stock_out WHERE id=?')->execute([$id]);
            json_response(['success'=>true]);
            break;

        /* ── List (Manager table) ────────────────────────────── */
        case 'list':
            $page     = max(1, (int)($_GET['page']     ?? 1));
            $perPage  = min(200, max(1, (int)($_GET['per_page'] ?? 20)));
            $search   = trim($_GET['search'] ?? '');
            $unbilled = isset($_GET['unbilled']) && $_GET['unbilled'] == '1';
            $offset   = ($page - 1) * $perPage;

            $where  = '1=1';
            $params = [];
            if ($search) {
                $where  .= ' AND (so.date LIKE ? OR so.invoice LIKE ? OR c.name LIKE ? OR so.id=?)';
                $like    = "%$search%";
                $params  = [$like, $like, $like, is_numeric($search) ? (int)$search : 0];
            }
            if ($unbilled) {
                $where .= ' AND so.id NOT IN (SELECT stock_out_id FROM invoices WHERE stock_out_id IS NOT NULL)';
            }

            $total = db()->prepare(
                "SELECT COUNT(*) FROM stock_out so JOIN companies c ON so.company_id=c.id WHERE $where");
            $total->execute($params);
            $total = (int)$total->fetchColumn();

            $stmt = db()->prepare("
                SELECT so.id, so.date, so.invoice, so.invoice_auto, c.name AS company
                FROM stock_out so JOIN companies c ON so.company_id=c.id
                WHERE $where ORDER BY so.id DESC LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            /* Aggregate totals per header row — single query instead of N+1 */
            if ($rows) {
                $ids = implode(',', array_map('intval', array_column($rows, 'id')));
                $aggStmt = db()->query("
                    SELECT i.stock_out_id, qu.value AS qty_uom, SUM(i.qty) AS total_qty
                    FROM stock_out_items i
                    LEFT JOIN dropdown_values qu ON i.qty_uom_id = qu.id
                    WHERE i.stock_out_id IN ($ids) AND i.qty > 0 AND qu.value IS NOT NULL
                    GROUP BY i.stock_out_id, qu.value");
                $aggMap = [];
                foreach ($aggStmt->fetchAll() as $a) {
                    $aggMap[$a['stock_out_id']][$a['qty_uom']] = ($aggMap[$a['stock_out_id']][$a['qty_uom']] ?? 0) + (float)$a['total_qty'];
                }
                foreach ($rows as &$row) {
                    $row['total_qty'] = $aggMap[$row['id']] ?? [];
                }
                unset($row);
            }

            json_response(['success'=>true,'rows'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage]);
            break;

        /* ── View single record ──────────────────────────────── */
        case 'view':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'ID required'], 422);

            $header = db()->prepare('
                SELECT so.*, c.name AS company, c.address AS company_address, c.mobile AS company_mobile
                FROM stock_out so JOIN companies c ON so.company_id=c.id WHERE so.id=?');
            $header->execute([$id]);
            $header = $header->fetch();
            if (!$header) json_response(['success'=>false,'error'=>'Not found'], 404);

            $items = db()->prepare('
                SELECT i.*,
                    p.value   AS product_name,
                    qu.value  AS qty_uom_name,
                    g.name    AS group_name,
                    gp1.value AS group_p1_name,
                    gp2.value AS group_p2_name
                FROM stock_out_items i
                LEFT JOIN dropdown_values p   ON i.product_id  = p.id
                LEFT JOIN dropdown_values qu  ON i.qty_uom_id  = qu.id
                LEFT JOIN group_products  g   ON i.group_id    = g.id
                LEFT JOIN dropdown_values gp1 ON g.product1_id = gp1.id
                LEFT JOIN dropdown_values gp2 ON g.product2_id = gp2.id
                WHERE i.stock_out_id=? ORDER BY i.sort_order, i.id');
            $items->execute([$id]);

            json_response(['success'=>true, 'header'=>$header, 'items'=>$items->fetchAll()]);
            break;

        default:
            json_response(['success'=>false,'error'=>'Unknown action'], 400);
    }
} catch (PDOException $e) {
    json_response(['success'=>false,'error'=>'DB Error: '.$e->getMessage()], 500);
}
