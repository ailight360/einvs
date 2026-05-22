<?php
require_once '../../includes/config.php';
header('Content-Type: application/json');

// Auth guard for AJAX endpoints
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
    exit;
}

$action  = $_POST['action'] ?? $_GET['action'] ?? '';
$BAG_KG  = 25;
$resinCols = ['pp','lldpe','hdpe','fg_pp','tpt','cc'];

try {
    switch ($action) {

        /* ── Save new record ─────────────────────────────────── */
        case 'save':
        case 'update':
            $id          = (int)($_POST['id'] ?? 0);
            $date        = trim($_POST['date'] ?? '');
            $shift       = in_array($_POST['shift'] ?? '', ['day','night']) ? $_POST['shift'] : 'day';
            $transaction = in_array($_POST['transaction'] ?? '', ['in','out']) ? $_POST['transaction'] : 'in';
            $source_id   = !empty($_POST['source_id']) ? (int)$_POST['source_id'] : null;

            if (!$date) json_response(['success'=>false,'error'=>'Date is required'], 422);

            $vals = [];
            $bags = 0;
            foreach ($resinCols as $col) {
                $v = max(0, (float)($_POST[$col] ?? 0));
                $vals[$col] = $v;
                $bags += $v;
            }
            $kgs = $bags * $BAG_KG;

            if ($action === 'save' || !$id) {
                $sql = 'INSERT INTO resin_records
                    (date, shift, transaction, source_id, pp, lldpe, hdpe, fg_pp, tpt, cc, bags, kgs)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
                db()->prepare($sql)->execute([
                    $date, $shift, $transaction, $source_id,
                    $vals['pp'], $vals['lldpe'], $vals['hdpe'], $vals['fg_pp'], $vals['tpt'], $vals['cc'],
                    $bags, $kgs
                ]);
                $newId = db()->lastInsertId();
            } else {
                $sql = 'UPDATE resin_records SET
                    date=?, shift=?, transaction=?, source_id=?,
                    pp=?, lldpe=?, hdpe=?, fg_pp=?, tpt=?, cc=?, bags=?, kgs=?,
                    updated_at=NOW()
                    WHERE id=?';
                db()->prepare($sql)->execute([
                    $date, $shift, $transaction, $source_id,
                    $vals['pp'], $vals['lldpe'], $vals['hdpe'], $vals['fg_pp'], $vals['tpt'], $vals['cc'],
                    $bags, $kgs, $id
                ]);
                $newId = $id;
            }
            json_response(['success'=>true, 'id'=>$newId, 'bags'=>$bags, 'kgs'=>$kgs]);
            break;

        /* ── Delete ──────────────────────────────────────────── */
        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'], 422);
            db()->prepare('DELETE FROM resin_records WHERE id=?')->execute([$id]);
            json_response(['success'=>true]);
            break;

        /* ── View single ─────────────────────────────────────── */
        case 'view':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'ID required'], 422);
            $stmt = db()->prepare('
                SELECT r.*, d.value AS source_name
                FROM resin_records r
                LEFT JOIN dropdown_values d ON r.source_id=d.id
                WHERE r.id=?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) json_response(['success'=>false,'error'=>'Not found'], 404);
            json_response(['success'=>true, 'row'=>$row]);
            break;

        /* ── List ────────────────────────────────────────────── */
        case 'list':
            $page    = max(1, (int)($_GET['page']   ?? 1));
            $perPage = 20;
            $search  = trim($_GET['search'] ?? '');
            $txn     = trim($_GET['txn']    ?? '');
            $offset  = ($page - 1) * $perPage;

            $where  = '1=1';
            $params = [];

            if ($search) {
                $where  .= ' AND (r.date LIKE ? OR d.value LIKE ?)';
                $like    = "%$search%";
                $params  = [$like, $like];
            }
            if (in_array($txn, ['in','out'])) {
                $where   .= ' AND r.transaction=?';
                $params[] = $txn;
            }

            $total = db()->prepare(
                "SELECT COUNT(*) FROM resin_records r LEFT JOIN dropdown_values d ON r.source_id=d.id WHERE $where");
            $total->execute($params);
            $total = (int)$total->fetchColumn();

            $stmt = db()->prepare("
                SELECT r.*, d.value AS source_name
                FROM resin_records r
                LEFT JOIN dropdown_values d ON r.source_id=d.id
                WHERE $where ORDER BY r.date DESC, r.id DESC
                LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            json_response(['success'=>true,'rows'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage]);
            break;

        /* ── Summary (balance sheet) ─────────────────────────── */
        case 'summary':
            $data = ['in' => [], 'out' => [], 'total_in_bags'=>0, 'total_out_bags'=>0, 'net_bags'=>0, 'net_kgs'=>0];

            foreach (['in','out'] as $txn) {
                $stmt = db()->prepare("SELECT SUM(pp) pp, SUM(lldpe) lldpe, SUM(hdpe) hdpe,
                    SUM(fg_pp) fg_pp, SUM(tpt) tpt, SUM(cc) cc, SUM(bags) bags, SUM(kgs) kgs
                    FROM resin_records WHERE transaction=?");
                $stmt->execute([$txn]);
                $row = $stmt->fetch();
                $data[$txn] = $row;
                if ($txn === 'in')  $data['total_in_bags']  = (float)($row['bags'] ?? 0);
                if ($txn === 'out') $data['total_out_bags'] = (float)($row['bags'] ?? 0);
            }
            $data['net_bags'] = $data['total_in_bags']  - $data['total_out_bags'];
            $data['net_kgs']  = $data['net_bags'] * $BAG_KG;

            json_response(['success'=>true, 'data'=>$data]);
            break;

        default:
            json_response(['success'=>false,'error'=>'Unknown action'], 400);
    }
} catch (PDOException $e) {
    json_response(['success'=>false,'error'=>'DB Error: '.$e->getMessage()], 500);
}
