<?php
require_once '../../includes/config.php';
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* ── helpers ─────────────────────────────────────────────────── */
function next_quote_no(): string {
    // Use AUTO_INCREMENT to avoid race conditions under concurrent requests
    $stmt = db()->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'quotations'");
    $n = (int)$stmt->fetchColumn();
    if ($n < 1) {
        $fb = db()->query("SELECT COALESCE(MAX(id),0)+1 FROM quotations");
        $n  = (int)$fb->fetchColumn();
    }
    return 'QT-' . str_pad($n, 5, '0', STR_PAD_LEFT);
}

function calc_totals(float $subtotal, float $discount, float $tax_pct): array {
    $after_disc = max(0, $subtotal - $discount);
    $tax_amount = round($after_disc * $tax_pct / 100, 2);
    $total      = round($after_disc + $tax_amount, 2);
    return compact('subtotal', 'discount', 'tax_pct', 'tax_amount', 'total');
}

try {
    switch ($action) {

        /* ── Next quote number ───────────────────────────────── */
        case 'next_no':
            json_response(['success' => true, 'no' => next_quote_no()]);
            break;

        /* ── List ────────────────────────────────────────────── */
        case 'list': {
            $page    = max(1, (int)($_GET['page']       ?? 1));
            $perPage = 20;
            $search  = trim($_GET['search']             ?? '');
            $company = (int)($_GET['company_id']        ?? 0);
            $status  = trim($_GET['status']             ?? '');
            $offset  = ($page - 1) * $perPage;

            $where = ['1=1']; $params = [];
            if ($search) {
                $where[]  = '(q.quote_no LIKE ? OR c.name LIKE ?)';
                $params[] = "%$search%"; $params[] = "%$search%";
            }
            if ($company) { $where[] = 'q.company_id=?'; $params[] = $company; }
            if ($status)  { $where[] = 'q.status=?';     $params[] = $status;  }
            $w = implode(' AND ', $where);

            $cnt = db()->prepare("SELECT COUNT(*) FROM quotations q JOIN companies c ON q.company_id=c.id WHERE $w");
            $cnt->execute($params);
            $total = (int)$cnt->fetchColumn();

            $stmt = db()->prepare("
                SELECT q.id, q.quote_no, q.quote_date, q.valid_until, q.total, q.status,
                       c.name AS company,
                       (SELECT id FROM invoices WHERE quote_id = q.id LIMIT 1) AS invoice_id
                FROM quotations q
                JOIN companies c ON q.company_id = c.id
                WHERE $w ORDER BY q.id DESC LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            json_response(['success'=>true,'rows'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage]);
            break;
        }

        /* ── Save (create / update) ──────────────────────────── */
        case 'save': {
            $id         = (int)($_POST['id']          ?? 0);
            $company_id = (int)($_POST['company_id']  ?? 0);
            $quote_no   = trim($_POST['quote_no']     ?? '');
            $quote_date = trim($_POST['quote_date']   ?? '');
            $valid_until= trim($_POST['valid_until']  ?? '') ?: null;
            $discount   = max(0, (float)($_POST['discount']  ?? 0));
            $tax_pct    = max(0, (float)($_POST['tax_pct']   ?? 0));
            $note       = trim($_POST['note']         ?? '');
            $terms      = trim($_POST['terms']        ?? '');
            $items      = json_decode($_POST['items'] ?? '[]', true) ?: [];

            if (!$company_id) json_response(['success'=>false,'error'=>'Party is required'], 422);
            if (!$quote_date) json_response(['success'=>false,'error'=>'Quote date is required'], 422);
            if (empty($items)) json_response(['success'=>false,'error'=>'At least one line item required'], 422);
            if (!$quote_no)   $quote_no = next_quote_no();

            // Compute totals
            $subtotal = 0;
            foreach ($items as &$it) {
                $it['qty']        = max(0, (float)($it['qty']        ?? 0));
                $it['unit_price'] = max(0, (float)($it['unit_price'] ?? 0));
                $it['line_total'] = round($it['qty'] * $it['unit_price'], 2);
                $subtotal        += $it['line_total'];
            }
            unset($it);
            $t = calc_totals(round($subtotal, 2), $discount, $tax_pct);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($id) {
                    $pdo->prepare('UPDATE quotations SET company_id=?,quote_no=?,quote_date=?,valid_until=?,
                        subtotal=?,discount=?,tax_pct=?,tax_amount=?,total=?,note=?,terms=?,updated_at=NOW()
                        WHERE id=?')
                        ->execute([$company_id,$quote_no,$quote_date,$valid_until,
                                   $t['subtotal'],$t['discount'],$t['tax_pct'],$t['tax_amount'],$t['total'],
                                   $note,$terms,$id]);
                    $pdo->prepare('DELETE FROM quotation_items WHERE quote_id=?')->execute([$id]);
                } else {
                    $pdo->prepare('INSERT INTO quotations
                        (company_id,quote_no,quote_date,valid_until,subtotal,discount,tax_pct,tax_amount,total,note,terms,status)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,\'draft\')')
                        ->execute([$company_id,$quote_no,$quote_date,$valid_until,
                                   $t['subtotal'],$t['discount'],$t['tax_pct'],$t['tax_amount'],$t['total'],
                                   $note,$terms]);
                    $id = (int)$pdo->lastInsertId();
                }

                $si = $pdo->prepare('INSERT INTO quotation_items
                    (quote_id,description,qty,unit,unit_price,line_total,note,sort_order)
                    VALUES (?,?,?,?,?,?,?,?)');
                foreach ($items as $ord => $it) {
                    $si->execute([$id, $it['description'] ?? '', $it['qty'],
                                  $it['unit'] ?? '', $it['unit_price'], $it['line_total'],
                                  $it['note'] ?? '', $ord]);
                }

                $pdo->commit();
                json_response(['success'=>true,'id'=>$id]);
            } catch (Exception $ex) { $pdo->rollBack(); throw $ex; }
            break;
        }

        /* ── Update status only ──────────────────────────────── */
        case 'set_status': {
            $id     = (int)($_POST['id']     ?? 0);
            $status = trim($_POST['status']  ?? '');
            $valid  = ['draft','sent','accepted','rejected','expired'];
            if (!$id || !in_array($status, $valid))
                json_response(['success'=>false,'error'=>'Invalid'],422);
            db()->prepare('UPDATE quotations SET status=?,updated_at=NOW() WHERE id=?')->execute([$status,$id]);
            json_response(['success'=>true]);
            break;
        }

        /* ── Delete ──────────────────────────────────────────── */
        case 'delete': {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'],422);
            // block if converted to invoice
            $linked = db()->prepare('SELECT id FROM invoices WHERE quote_id=?');
            $linked->execute([$id]);
            if ($linked->fetch())
                json_response(['success'=>false,'error'=>'Quote is already converted to an invoice'],422);
            db()->prepare('DELETE FROM quotations WHERE id=?')->execute([$id]);
            json_response(['success'=>true]);
            break;
        }

        /* ── View ────────────────────────────────────────────── */
        case 'view': {
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'ID required'],422);

            $q = db()->prepare('
                SELECT qt.*, c.name AS company, c.address AS co_address, c.mobile AS co_mobile
                FROM quotations qt
                JOIN companies c ON qt.company_id=c.id
                WHERE qt.id=?');
            $q->execute([$id]); $q = $q->fetch();
            if (!$q) json_response(['success'=>false,'error'=>'Not found'],404);

            $items = db()->prepare('SELECT * FROM quotation_items WHERE quote_id=? ORDER BY sort_order,id');
            $items->execute([$id]);

            $inv = db()->prepare('SELECT id,invoice_no FROM invoices WHERE quote_id=?');
            $inv->execute([$id]); $invoice = $inv->fetch();

            json_response(['success'=>true,'quote'=>$q,'items'=>$items->fetchAll(),'invoice'=>$invoice]);
            break;
        }

        /* ── Convert to invoice ──────────────────────────────── */
        case 'convert': {
            $quote_id = (int)($_POST['quote_id'] ?? 0);
            if (!$quote_id) json_response(['success'=>false,'error'=>'Quote ID required'],422);

            // Check not already converted
            $chk = db()->prepare('SELECT id FROM invoices WHERE quote_id=?');
            $chk->execute([$quote_id]);
            if ($chk->fetch())
                json_response(['success'=>false,'error'=>'Already converted to invoice'],422);

            $q = db()->prepare('SELECT * FROM quotations WHERE id=?');
            $q->execute([$quote_id]); $q = $q->fetch();
            if (!$q) json_response(['success'=>false,'error'=>'Quote not found'],404);

            $items = db()->prepare('SELECT * FROM quotation_items WHERE quote_id=? ORDER BY sort_order,id');
            $items->execute([$quote_id]); $items = $items->fetchAll();

            // Need a stock_out_id to link — quotation-based invoices don't require a delivery
            // We generate a "standalone" invoice with quote_id set and stock_out_id = NULL
            // (requires the invoices table to allow NULL stock_out_id — handled in schema)
            // Generate invoice number using AUTO_INCREMENT (same strategy as billing module)
            $invAutoStmt = db()->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES
                                        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'invoices'");
            $invN = (int)$invAutoStmt->fetchColumn();
            if ($invN < 1) $invN = (int)db()->query("SELECT COALESCE(MAX(id),0)+1 FROM invoices")->fetchColumn();
            $inv_no   = 'BILL-' . str_pad($invN, 5, '0', STR_PAD_LEFT);
            $inv_date = date('Y-m-d');

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO invoices
                    (quote_id,stock_out_id,company_id,invoice_no,invoice_date,subtotal,discount,tax_pct,tax_amount,total,note,status)
                    VALUES (?,NULL,?,?,?,?,?,?,?,?,?,\'sent\')')
                    ->execute([$quote_id,$q['company_id'],$inv_no,$inv_date,
                               $q['subtotal'],$q['discount'],$q['tax_pct'],$q['tax_amount'],$q['total'],$q['note']]);
                $inv_id = (int)$pdo->lastInsertId();

                $si = $pdo->prepare('INSERT INTO invoice_items (invoice_id,description,qty,unit,unit_price,line_total,sort_order) VALUES (?,?,?,?,?,?,?)');
                foreach ($items as $ord => $it) {
                    $si->execute([$inv_id,$it['description'],$it['qty'],$it['unit'],$it['unit_price'],$it['line_total'],$ord]);
                }

                // Mark quote accepted + converted
                $pdo->prepare("UPDATE quotations SET status='accepted',updated_at=NOW() WHERE id=?")->execute([$quote_id]);
                $pdo->commit();

                json_response(['success'=>true,'invoice_id'=>$inv_id,'invoice_no'=>$inv_no]);
            } catch (Exception $ex) { $pdo->rollBack(); throw $ex; }
            break;
        }

        /* ── Duplicate quote ─────────────────────────────────── */
        case 'duplicate': {
            $src_id = (int)($_POST['id'] ?? 0);
            if (!$src_id) json_response(['success'=>false,'error'=>'ID required'],422);

            $q = db()->prepare('SELECT * FROM quotations WHERE id=?');
            $q->execute([$src_id]); $q = $q->fetch();
            if (!$q) json_response(['success'=>false,'error'=>'Not found'],404);

            $items = db()->prepare('SELECT * FROM quotation_items WHERE quote_id=? ORDER BY sort_order,id');
            $items->execute([$src_id]); $items = $items->fetchAll();

            $new_no = next_quote_no();
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO quotations
                    (company_id,quote_no,quote_date,valid_until,subtotal,discount,tax_pct,tax_amount,total,note,terms,status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,\'draft\')')
                    ->execute([$q['company_id'],$new_no,date('Y-m-d'),null,
                               $q['subtotal'],$q['discount'],$q['tax_pct'],$q['tax_amount'],$q['total'],
                               $q['note'],$q['terms']]);
                $new_id = (int)$pdo->lastInsertId();

                $si = $pdo->prepare('INSERT INTO quotation_items (quote_id,description,qty,unit,unit_price,line_total,note,sort_order) VALUES (?,?,?,?,?,?,?,?)');
                foreach ($items as $ord => $it) {
                    $si->execute([$new_id,$it['description'],$it['qty'],$it['unit'],$it['unit_price'],$it['line_total'],$it['note']??'',$ord]);
                }
                $pdo->commit();
                json_response(['success'=>true,'id'=>$new_id,'quote_no'=>$new_no]);
            } catch (Exception $ex) { $pdo->rollBack(); throw $ex; }
            break;
        }

        default:
            json_response(['success'=>false,'error'=>'Unknown action'],400);
    }
} catch (PDOException $e) {
    json_response(['success'=>false,'error'=>'DB: '.$e->getMessage()],500);
}
