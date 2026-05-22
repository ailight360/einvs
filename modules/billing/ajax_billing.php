<?php
ob_start();
require_once '../../includes/config.php';
ob_clean();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthenticated']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

/* ── helpers ─────────────────────────────────────────────── */
function next_invoice_no(): string {
    // Use AUTO_INCREMENT value to avoid race conditions under concurrent requests
    $stmt = db()->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'invoices'");
    $n = (int)$stmt->fetchColumn();
    if ($n < 1) {
        // Fallback if AUTO_INCREMENT is unavailable (e.g. insufficient privileges)
        $fb = db()->query("SELECT COALESCE(MAX(id),0)+1 FROM invoices");
        $n  = (int)$fb->fetchColumn();
    }
    return 'BILL-' . str_pad($n, 5, '0', STR_PAD_LEFT);
}

function recalc_invoice_status(int $inv_id): void {
    $inv = db()->prepare('SELECT total, status FROM invoices WHERE id=?');
    $inv->execute([$inv_id]);
    $row = $inv->fetch();
    if (!$row || $row['status'] === 'void') return; // Never overwrite a voided invoice

    $total = (float)$row['total'];

    $paid_stmt = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id=?');
    $paid_stmt->execute([$inv_id]);
    $paid = (float)$paid_stmt->fetchColumn();

    if ($paid <= 0)           $status = 'sent';
    elseif ($paid >= $total)  $status = 'paid';
    else                      $status = 'partial';

    db()->prepare('UPDATE invoices SET status=? WHERE id=?')->execute([$status, $inv_id]);
}

function invoice_paid_amount(int $inv_id): float {
    $s = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id=?');
    $s->execute([$inv_id]);
    return (float)$s->fetchColumn();
}

try {
    switch ($action) {

        /* ── Auto invoice number ─────────────────────────────── */
        case 'next_no':
            json_response(['success' => true, 'no' => next_invoice_no()]);
            break;

        /* ── List invoices ───────────────────────────────────── */
        case 'list': {
            $page     = max(1,(int)($_GET['page']      ?? 1));
            $perPage  = 20;
            $search   = trim($_GET['search']           ?? '');
            $company  = (int)($_GET['company_id']      ?? 0);
            $status   = trim($_GET['status']           ?? '');
            $offset   = ($page-1)*$perPage;

            $where = ['1=1']; $params = [];
            if ($search) {
                $where[]  = '(inv.invoice_no LIKE ? OR c.name LIKE ?)';
                $params[] = "%$search%"; $params[] = "%$search%";
            }
            if ($company) { $where[] = 'inv.company_id=?'; $params[] = $company; }
            if ($status)  { $where[] = 'inv.status=?';     $params[] = $status; }
            $w = implode(' AND ', $where);

            $cnt = db()->prepare("SELECT COUNT(*) FROM invoices inv JOIN companies c ON inv.company_id=c.id WHERE $w");            $cnt->execute($params); $total = (int)$cnt->fetchColumn();

            $stmt = db()->prepare("
                SELECT inv.id, inv.invoice_no, inv.invoice_date, inv.due_date,
                       inv.total, inv.status, inv.stock_out_id, inv.quote_id,
                       c.name AS company,
                       COALESCE(so.invoice, '') AS so_invoice,
                       COALESCE(qt.quote_no,  '') AS quote_no_ref,
                       COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id=inv.id),0) AS paid
                FROM invoices inv
                JOIN companies c       ON inv.company_id  = c.id
                LEFT JOIN stock_out so ON inv.stock_out_id = so.id
                LEFT JOIN quotations qt ON inv.quote_id    = qt.id
                WHERE $w ORDER BY inv.id DESC LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['due']     = round($r['total'] - $r['paid'], 2);
                $r['paid']    = round($r['paid'], 2);
            }
            json_response(['success'=>true,'rows'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage]);
            break;
        }

        /* ── Load stock_out items to prefill invoice ─────────── */
        case 'prefill': {
            $so_id = (int)($_GET['stock_out_id'] ?? 0);
            if (!$so_id) json_response(['success'=>false,'error'=>'stock_out_id required'],422);

            $hdr = db()->prepare('SELECT so.*, c.name AS company FROM stock_out so JOIN companies c ON so.company_id=c.id WHERE so.id=?');
            $hdr->execute([$so_id]); $hdr = $hdr->fetch();
            if (!$hdr) json_response(['success'=>false,'error'=>'Stock Out not found'],404);

            // Check if invoice already exists
            $exists = db()->prepare('SELECT id FROM invoices WHERE stock_out_id=?');
            $exists->execute([$so_id]);
            $existing_id = $exists->fetchColumn();

            $items = db()->prepare("
                SELECT i.id, i.row_type, i.qty,
                       COALESCE(p.value,'')  AS product_name,
                       COALESCE(qu.value,'') AS qty_uom,
                       COALESCE(g.name,'')   AS group_name,
                       COALESCE(gp1.value,'') AS p1_name,
                       COALESCE(gp2.value,'') AS p2_name
                FROM stock_out_items i
                LEFT JOIN dropdown_values p   ON i.product_id     = p.id
                LEFT JOIN dropdown_values qu  ON i.qty_uom_id     = qu.id
                LEFT JOIN group_products  g   ON i.group_id       = g.id
                LEFT JOIN dropdown_values gp1 ON g.product1_id    = gp1.id
                LEFT JOIN dropdown_values gp2 ON g.product2_id    = gp2.id
                WHERE i.stock_out_id=? ORDER BY i.sort_order, i.id");
            $items->execute([$so_id]);
            $raw = $items->fetchAll();

            // Build invoice line suggestions
            $lines = [];
            foreach ($raw as $it) {
                if ($it['row_type'] === 'single') {
                    $desc = $it['product_name'];
                    $qty  = (float)$it['qty'];
                    $unit = $it['qty_uom'];
                    $lines[] = ['so_item_id'=>$it['id'],'description'=>$desc,'qty'=>$qty,'unit'=>$unit,'unit_price'=>0,'line_total'=>0];
                } else {
                    // Group: two lines — one per product; second line uses null so_item_id to avoid FK ambiguity
                    $qty = (float)$it['qty'];
                    $uom = '';
                    $d1  = $it['p1_name'] ?: 'Product 1';
                    $d2  = $it['p2_name'] ?: 'Product 2';
                    $lines[] = ['so_item_id'=>$it['id'], 'description'=>$d1,'qty'=>$qty,'unit'=>$uom,'unit_price'=>0,'line_total'=>0];
                    $lines[] = ['so_item_id'=>null,       'description'=>$d2,'qty'=>$qty,'unit'=>$uom,'unit_price'=>0,'line_total'=>0];
                }
            }

            json_response(['success'=>true,'header'=>$hdr,'lines'=>$lines,'existing_invoice_id'=>$existing_id ?: null,'next_no'=>next_invoice_no()]);
            break;
        }

        /* ── Save invoice ────────────────────────────────────── */
        case 'save': {
            $id          = (int)($_POST['id']           ?? 0);
            $so_id       = (int)($_POST['stock_out_id'] ?? 0);
            $company_id  = (int)($_POST['company_id']   ?? 0);
            $inv_no      = trim($_POST['invoice_no']    ?? '');
            $inv_date    = trim($_POST['invoice_date']  ?? '');
            $due_date    = trim($_POST['due_date']      ?? '') ?: null;
            $discount    = max(0,(float)($_POST['discount']  ?? 0));
            $tax_pct     = max(0,(float)($_POST['tax_pct']   ?? 0));
            $note        = trim($_POST['note']          ?? '');
            $items_json  = $_POST['items']              ?? '[]';
            $items       = json_decode($items_json, true) ?: [];

            if (!$so_id)    json_response(['success'=>false,'error'=>'Stock Out required'],422);
            if (!$company_id) json_response(['success'=>false,'error'=>'Company required'],422);
            if (!$inv_date) json_response(['success'=>false,'error'=>'Invoice date required'],422);
            if (!$inv_no)   $inv_no = next_invoice_no();

            // Compute totals
            $subtotal = 0;
            foreach ($items as &$it) {
                $it['qty']        = max(0,(float)($it['qty']        ?? 0));
                $it['unit_price'] = max(0,(float)($it['unit_price'] ?? 0));
                $it['line_total'] = round($it['qty'] * $it['unit_price'], 2);
                $subtotal        += $it['line_total'];
            }
            $subtotal   = round($subtotal, 2);
            $after_disc = max(0, $subtotal - $discount);
            $tax_amount = round($after_disc * $tax_pct / 100, 2);
            $total      = round($after_disc + $tax_amount, 2);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($id) {
                    $pdo->prepare('UPDATE invoices SET stock_out_id=?,company_id=?,invoice_no=?,invoice_date=?,due_date=?,
                        subtotal=?,discount=?,tax_pct=?,tax_amount=?,total=?,note=?,updated_at=NOW() WHERE id=?')
                        ->execute([$so_id,$company_id,$inv_no,$inv_date,$due_date,$subtotal,$discount,$tax_pct,$tax_amount,$total,$note,$id]);
                    $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id=?')->execute([$id]);
                } else {
                    $pdo->prepare('INSERT INTO invoices (stock_out_id,company_id,invoice_no,invoice_date,due_date,subtotal,discount,tax_pct,tax_amount,total,note,status)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,\'draft\')')
                        ->execute([$so_id,$company_id,$inv_no,$inv_date,$due_date,$subtotal,$discount,$tax_pct,$tax_amount,$total,$note]);
                    $id = (int)$pdo->lastInsertId();
                }

                $si = $pdo->prepare('INSERT INTO invoice_items (invoice_id,stock_out_item_id,description,qty,unit,unit_price,line_total,sort_order) VALUES (?,?,?,?,?,?,?,?)');
                foreach ($items as $ord => $it) {
                    $si->execute([$id, $it['so_item_id'] ?: null, $it['description'] ?? '', $it['qty'], $it['unit'] ?? '', $it['unit_price'], $it['line_total'], $ord]);
                }

                $pdo->commit();
                // Recalc status properly for both new and edited invoices
                recalc_invoice_status($id);
                json_response(['success'=>true,'id'=>$id]);
            } catch (Exception $ex) { $pdo->rollBack(); throw $ex; }
            break;
        }

        /* ── Delete invoice ──────────────────────────────────── */
        case 'delete': {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'Invalid ID'],422);
            // Check no payments
            $cnt = db()->prepare('SELECT COUNT(*) FROM payments WHERE invoice_id=?'); $cnt->execute([$id]);
            if ((int)$cnt->fetchColumn() > 0)
                json_response(['success'=>false,'error'=>'Cannot delete – payments exist. Void instead.'],422);
            db()->prepare('DELETE FROM invoices WHERE id=?')->execute([$id]);
            json_response(['success'=>true]);
            break;
        }

        /* ── Void invoice ────────────────────────────────────── */
        case 'void': {
            $id = (int)($_POST['id'] ?? 0);
            db()->prepare('UPDATE invoices SET status=\'void\' WHERE id=?')->execute([$id]);
            json_response(['success'=>true]);
            break;
        }

        /* ── View invoice ────────────────────────────────────── */
        case 'view': {
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) json_response(['success'=>false,'error'=>'ID required'],422);

            $hdr = db()->prepare('
                SELECT inv.*, c.name AS company, c.address AS co_address, c.mobile AS co_mobile,
                       COALESCE(so.invoice, \'\') AS so_invoice
                FROM invoices inv
                JOIN companies c       ON inv.company_id  = c.id
                LEFT JOIN stock_out so ON inv.stock_out_id = so.id
                WHERE inv.id=?');
            $hdr->execute([$id]); $hdr = $hdr->fetch();
            if (!$hdr) json_response(['success'=>false,'error'=>'Not found'],404);

            $items = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order,id');
            $items->execute([$id]);

            $paid = invoice_paid_amount($id);
            $hdr['paid'] = round($paid,2);
            $hdr['due']  = round($hdr['total'] - $paid, 2);

            $pmts = db()->prepare('SELECT * FROM payments WHERE invoice_id=? ORDER BY payment_date,id');
            $pmts->execute([$id]);

            json_response(['success'=>true,'invoice'=>$hdr,'items'=>$items->fetchAll(),'payments'=>$pmts->fetchAll()]);
            break;
        }

        /* ── Add payment ─────────────────────────────────────── */
        case 'add_payment': {
            $inv_id  = (int)($_POST['invoice_id']    ?? 0);
            $date    = trim($_POST['payment_date']   ?? '');
            $amount  = (float)($_POST['amount']      ?? 0);
            $method  = trim($_POST['method']         ?? 'cash');
            $ref     = trim($_POST['reference']      ?? '');
            $note    = trim($_POST['note']           ?? '');

            if (!$inv_id) json_response(['success'=>false,'error'=>'Invoice required'],422);
            if (!$date)   json_response(['success'=>false,'error'=>'Date required'],422);
            if ($amount <= 0) json_response(['success'=>false,'error'=>'Amount must be > 0'],422);

            // Get company_id and total from invoice
            $c = db()->prepare('SELECT company_id, total, status FROM invoices WHERE id=?');
            $c->execute([$inv_id]); $row = $c->fetch();
            if (!$row) json_response(['success'=>false,'error'=>'Invoice not found'],404);
            if ($row['status'] === 'void') json_response(['success'=>false,'error'=>'Cannot add payment to a voided invoice'],422);

            // Overpayment guard
            $alreadyPaid = invoice_paid_amount($inv_id);
            $maxAllowed  = round((float)$row['total'] - $alreadyPaid, 2);
            if ($amount > $maxAllowed + 0.01) {
                json_response(['success'=>false,'error'=>"Amount ($amount) exceeds outstanding balance ($maxAllowed)"],422);
            }

            db()->prepare('INSERT INTO payments (invoice_id,company_id,payment_date,amount,method,reference,note) VALUES (?,?,?,?,?,?,?)')
                ->execute([$inv_id,$row['company_id'],$date,$amount,$method,$ref,$note]);

            recalc_invoice_status($inv_id);
            $paid = invoice_paid_amount($inv_id);

            $inv  = db()->prepare('SELECT total,status FROM invoices WHERE id=?');
            $inv->execute([$inv_id]); $inv = $inv->fetch();

            json_response(['success'=>true,'paid'=>round($paid,2),'due'=>round($inv['total']-$paid,2),'status'=>$inv['status']]);
            break;
        }

        /* ── Delete payment ──────────────────────────────────── */
        case 'delete_payment': {
            $pid = (int)($_POST['id'] ?? 0);
            if (!$pid) json_response(['success'=>false,'error'=>'Invalid ID'],422);

            $p = db()->prepare('SELECT invoice_id FROM payments WHERE id=?');
            $p->execute([$pid]); $row = $p->fetch();
            if (!$row) json_response(['success'=>false,'error'=>'Not found'],404);

            db()->prepare('DELETE FROM payments WHERE id=?')->execute([$pid]);
            recalc_invoice_status((int)$row['invoice_id']);
            json_response(['success'=>true]);
            break;
        }

        /* ── Statement: party-wise ledger ────────────────────── */
        case 'statement': {
            $company_id = (int)($_GET['company_id'] ?? 0);
            $from       = trim($_GET['from']        ?? '');
            $to         = trim($_GET['to']          ?? '');

            if (!$company_id) json_response(['success'=>false,'error'=>'company_id required'],422);

            $c = db()->prepare('SELECT * FROM companies WHERE id=?');
            $c->execute([$company_id]); $company = $c->fetch();
            if (!$company) json_response(['success'=>false,'error'=>'Company not found'],404);

            // Build unified ledger: invoices as DR, payments as CR
            $ledger = [];

            $iWhere = 'company_id=? AND status != \'void\'';
            $iParams = [$company_id];
            if ($from) { $iWhere .= ' AND invoice_date >= ?'; $iParams[] = $from; }
            if ($to)   { $iWhere .= ' AND invoice_date <= ?'; $iParams[] = $to;   }

            $iStmt = db()->prepare("SELECT id, invoice_date AS date, invoice_no AS ref, 'Invoice' AS type, total AS debit, 0 AS credit, status FROM invoices WHERE $iWhere ORDER BY invoice_date,id");
            $iStmt->execute($iParams);
            foreach ($iStmt->fetchAll() as $r) {
                $ledger[] = ['date'=>$r['date'],'type'=>'Invoice','ref'=>$r['ref'],'debit'=>(float)$r['debit'],'credit'=>0,'note'=>$r['status'],'inv_id'=>$r['id']];
            }

            $pWhere = 'company_id=?';
            $pParams = [$company_id];
            if ($from) { $pWhere .= ' AND payment_date >= ?'; $pParams[] = $from; }
            if ($to)   { $pWhere .= ' AND payment_date <= ?'; $pParams[] = $to;   }

            $pStmt = db()->prepare("SELECT p.id, p.payment_date AS date, CONCAT('PMT-',LPAD(p.id,5,'0')) AS ref, p.amount, p.method, p.reference, p.invoice_id FROM payments p WHERE $pWhere ORDER BY payment_date,id");
            $pStmt->execute($pParams);
            foreach ($pStmt->fetchAll() as $r) {
                $note = ucfirst($r['method']); if ($r['reference']) $note .= ' '.$r['reference'];
                $ledger[] = ['date'=>$r['date'],'type'=>'Payment','ref'=>$r['ref'],'debit'=>0,'credit'=>(float)$r['amount'],'note'=>$note,'inv_id'=>$r['invoice_id']];
            }

            // Sort by date then type (Invoice before Payment on same day)
            usort($ledger, fn($a,$b) => $a['date'] <=> $b['date'] ?: ($a['type'] === 'Invoice' ? -1 : 1));

            // Running balance
            $balance = 0;
            foreach ($ledger as &$row) {
                $balance += $row['debit'] - $row['credit'];
                $row['balance'] = round($balance, 2);
            }

            // Summary — apply the same date filters so cards match the ledger
            $iWhere2  = "company_id=? AND status!='void'";
            $iParams2 = [$company_id];
            if ($from) { $iWhere2 .= ' AND invoice_date >= ?'; $iParams2[] = $from; }
            if ($to)   { $iWhere2 .= ' AND invoice_date <= ?'; $iParams2[] = $to;   }

            $pWhere2  = 'company_id=?';
            $pParams2 = [$company_id];
            if ($from) { $pWhere2 .= ' AND payment_date >= ?'; $pParams2[] = $from; }
            if ($to)   { $pWhere2 .= ' AND payment_date <= ?'; $pParams2[] = $to;   }

            $totInv  = db()->prepare("SELECT COALESCE(SUM(total),0) FROM invoices WHERE $iWhere2");
            $totInv->execute($iParams2); $total_invoiced = (float)$totInv->fetchColumn();

            $totPaid = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE $pWhere2");
            $totPaid->execute($pParams2); $total_paid = (float)$totPaid->fetchColumn();

            json_response([
                'success'         => true,
                'company'         => $company,
                'ledger'          => $ledger,
                'total_invoiced'  => round($total_invoiced,2),
                'total_paid'      => round($total_paid,2),
                'outstanding'     => round($total_invoiced - $total_paid,2),
            ]);
            break;
        }

        /* ── Summary: all parties outstanding ───────────────── */
        case 'summary': {
            $rows = db()->query("
                SELECT c.id, c.name,
                    COALESCE(SUM(CASE WHEN inv.status!='void' THEN inv.total ELSE 0 END),0) AS total_invoiced,
                    COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.company_id=c.id),0) AS total_paid
                FROM companies c
                LEFT JOIN invoices inv ON inv.company_id=c.id
                GROUP BY c.id, c.name
                HAVING total_invoiced > 0
                ORDER BY c.name")->fetchAll();
            foreach ($rows as &$r) {
                $r['outstanding'] = round($r['total_invoiced'] - $r['total_paid'], 2);
            }
            json_response(['success'=>true,'rows'=>$rows]);
            break;
        }

        default:
            json_response(['success'=>false,'error'=>'Unknown action'],400);
    }
} catch (PDOException $e) {
    json_response(['success'=>false,'error'=>'DB: '.$e->getMessage()],500);
}
