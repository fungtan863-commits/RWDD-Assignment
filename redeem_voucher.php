<?php
session_start();
require_once __DIR__ . '/dbconn.php';

if (empty($_SESSION['account_id'])) {
    header('Location: login.php');
    exit;
}

$account_id = (int) $_SESSION['account_id'];
$flash_msg = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Helper: generate a UUID v4 string for voucher_uid
function generateUuidV4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// Helper: get current points balance for this account
function getPointsBalance(mysqli $conn, int $account_id): int
{
    $stmt = $conn->prepare(
        'SELECT COALESCE(SUM(points_change), 0) AS balance
         FROM points_transactions
         WHERE account_id = ?'
    );
    $stmt->bind_param('i', $account_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['balance'] ?? 0);
}

// Handle POST actions: "issue" (spend points for voucher) or "redeem" (use owned voucher)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'issue') {
        $voucher_id = (int) ($_POST['voucher_id'] ?? 0);

        if ($voucher_id <= 0) {
            $_SESSION['flash_message'] = 'Invalid voucher selected.';
            $_SESSION['flash_type'] = 'error';
            header('Location: redeem_voucher.php');
            exit;
        }

        mysqli_begin_transaction($conn);
        try {
            // 1. Fetch active voucher details
            $v_stmt = $conn->prepare(
                "SELECT voucher_id, voucher_name, points_required, validity_days
                 FROM vouchers
                 WHERE voucher_id = ? AND voucher_status = 'ACTIVE'
                 FOR UPDATE"
            );
            $v_stmt->bind_param('i', $voucher_id);
            $v_stmt->execute();
            $voucher = $v_stmt->get_result()->fetch_assoc();
            $v_stmt->close();

            if (!$voucher) {
                throw new RuntimeException('This voucher is not available.');
            }

            $cost = (int) $voucher['points_required'];
            $validity_days = (int) $voucher['validity_days'];
            $balance = getPointsBalance($conn, $account_id);

            if ($balance < $cost) {
                throw new RuntimeException("Not enough points. You need {$cost} pts, but have {$balance} pts.");
            }

            // 2. Create voucher instance
            $voucher_uid = generateUuidV4();
            $temp_serial = 'GC-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $expiry_date = date('Y-m-d 23:59:59', strtotime("+{$validity_days} days"));

            $ins_inst = $conn->prepare(
                "INSERT INTO voucher_instances
                    (voucher_uid, serial_number, voucher_id, account_id, issued_at, expiry_date, voucher_status, redeemed_at)
                 VALUES (?, ?, ?, ?, NOW(), ?, 'AVAILABLE', NULL)"
            );
            $ins_inst->bind_param('ssiis', $voucher_uid, $temp_serial, $voucher_id, $account_id, $expiry_date);
            $ins_inst->execute();
            $instance_id = (int) $conn->insert_id;
            $ins_inst->close();

            // 3. Log ISSUED in voucher_transactions
            $tx_desc = 'Issued ' . $voucher['voucher_name'];
            $ins_tx = $conn->prepare(
                "INSERT INTO voucher_transactions
                    (voucher_instance_id, account_id, transaction_type, points_spent, transaction_date, transaction_description)
                 VALUES (?, ?, 'ISSUED', ?, NOW(), ?)"
            );
            $ins_tx->bind_param('iiis', $instance_id, $account_id, $cost, $tx_desc);
            $ins_tx->execute();
            $ins_tx->close();

            // 4. Deduct points from points_transactions
            $neg_points = -$cost;
            $pts_desc = 'Redeemed voucher: ' . $voucher['voucher_name'] . " ({$temp_serial})";
            $ins_pts = $conn->prepare(
                "INSERT INTO points_transactions
                    (account_id, transaction_type, points_change, description, source_type, source_id)
                 VALUES (?, 'VOUCHER_REDEMPTION', ?, ?, 'VOUCHER', ?)"
            );
            $ins_pts->bind_param('iisi', $account_id, $neg_points, $pts_desc, $instance_id);
            $ins_pts->execute();
            $ins_pts->close();

            mysqli_commit($conn);
            $_SESSION['flash_message'] = "Successfully claimed \"{$voucher['voucher_name']}\" (Serial: {$temp_serial})!";
            $_SESSION['flash_type'] = 'success';
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $_SESSION['flash_message'] = $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }

        header('Location: redeem_voucher.php');
        exit;
    }

    if ($action === 'redeem') {
        $instance_id = (int) ($_POST['voucher_instance_id'] ?? 0);

        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare(
                "SELECT vi.voucher_instance_id, vi.serial_number, vi.voucher_status, vi.expiry_date, v.voucher_name
                 FROM voucher_instances vi
                 JOIN vouchers v ON vi.voucher_id = v.voucher_id
                 WHERE vi.voucher_instance_id = ? AND vi.account_id = ?
                 FOR UPDATE"
            );
            $stmt->bind_param('ii', $instance_id, $account_id);
            $stmt->execute();
            $inst = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$inst) {
                throw new RuntimeException('Voucher not found.');
            }
            if ($inst['voucher_status'] !== 'AVAILABLE') {
                throw new RuntimeException('This voucher has already been redeemed.');
            }
            if (strtotime($inst['expiry_date']) < time()) {
                throw new RuntimeException('This voucher has expired.');
            }

            // Mark voucher instance as REDEEMED
            $upd = $conn->prepare(
                "UPDATE voucher_instances
                 SET voucher_status = 'REDEEMED', redeemed_at = NOW()
                 WHERE voucher_instance_id = ? AND account_id = ?"
            );
            $upd->bind_param('ii', $instance_id, $account_id);
            $upd->execute();
            $upd->close();

            // Log REDEEMED in voucher_transactions
            $tx_desc = 'Redeemed ' . $inst['voucher_name'] . ' (' . $inst['serial_number'] . ')';
            $ins_tx = $conn->prepare(
                "INSERT INTO voucher_transactions
                    (voucher_instance_id, account_id, transaction_type, points_spent, transaction_date, transaction_description)
                 VALUES (?, ?, 'REDEEMED', 0, NOW(), ?)"
            );
            $ins_tx->bind_param('iis', $instance_id, $account_id, $tx_desc);
            $ins_tx->execute();
            $ins_tx->close();

            mysqli_commit($conn);
            $_SESSION['flash_message'] = "Voucher {$inst['serial_number']} marked as REDEEMED.";
            $_SESSION['flash_type'] = 'success';
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $_SESSION['flash_message'] = $e->getMessage();
            $_SESSION['flash_type'] = 'error';
        }

        header('Location: redeem_voucher.php');
        exit;
    }
}

// Fetch current points balance
$current_balance = getPointsBalance($conn, $account_id);

// Fetch active vouchers catalog
$vouchers = [];
$v_res = $conn->query(
    "SELECT voucher_id, voucher_name, voucher_description, points_required, validity_days
     FROM vouchers
     WHERE voucher_status = 'ACTIVE'
     ORDER BY points_required ASC"
);
if ($v_res) {
    while ($row = $v_res->fetch_assoc()) {
        $vouchers[] = $row;
    }
}

// Fetch user's claimed voucher instances
$my_vouchers = [];
$mv_stmt = $conn->prepare(
    "SELECT vi.voucher_instance_id, vi.serial_number, vi.issued_at, vi.expiry_date,
            vi.voucher_status, vi.redeemed_at, v.voucher_name, v.voucher_description
     FROM voucher_instances vi
     JOIN vouchers v ON vi.voucher_id = v.voucher_id
     WHERE vi.account_id = ?
     ORDER BY vi.issued_at DESC"
);
$mv_stmt->bind_param('i', $account_id);
$mv_stmt->execute();
$mv_res = $mv_stmt->get_result();
while ($row = $mv_res->fetch_assoc()) {
    $my_vouchers[] = $row;
}
$mv_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redeem Vouchers — GreenCommute APU</title>
    <style>
        body {
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            background: #f4f7f5;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1100px;
            margin: 28px auto;
            padding: 0 20px 40px;
        }
        .balance-card {
            background: #2D6A4F;
            color: #fff;
            border-radius: 14px;
            padding: 22px 26px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
        }
        .balance-card h1 {
            margin: 0 0 4px;
            font-size: 1.5rem;
        }
        .balance-card p {
            margin: 0;
            opacity: 0.9;
        }
        .points-badge {
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 12px;
            padding: 12px 20px;
            text-align: right;
        }
        .points-badge span {
            display: block;
            font-size: 0.8rem;
            opacity: 0.9;
        }
        .points-badge strong {
            font-size: 1.8rem;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        h2 {
            margin: 28px 0 14px;
            color: #1b4332;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 16px;
        }
        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }
        .card h3 {
            margin: 0 0 6px;
            font-size: 1.1rem;
            color: #111827;
        }
        .card p {
            margin: 0 0 12px;
            font-size: 0.92rem;
            color: #4b5563;
        }
        .meta {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 14px;
        }
        .btn {
            display: inline-block;
            width: 100%;
            padding: 10px 14px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.92rem;
        }
        .btn-primary {
            background: #2D6A4F;
            color: #fff;
        }
        .btn-primary:hover {
            background: #40916C;
        }
        .btn-primary:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }
        th, td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.92rem;
        }
        th {
            background: #ecfdf5;
            color: #065f46;
            font-weight: 600;
        }
        .status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .status-available {
            background: #dcfce7;
            color: #166534;
        }
        .status-redeemed {
            background: #e5e7eb;
            color: #374151;
        }
        .status-expired {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
    <?php
$role = strtoupper(trim($_SESSION['active_role'] ?? $_SESSION['role'] ?? ''));
if ($role === 'TRANSPORT_VERIFIER') {
    require_once __DIR__ . '/verifierHeader.php';
} else {
    require_once __DIR__ . '/commuterHeader.php';
}
?>

    <main class="container">
        <section class="balance-card">
            <div>
                <h1>Redeem Vouchers</h1>
                <p>Exchange your GreenCommute points for campus rewards.</p>
            </div>
            <div class="points-badge">
                <span>Your Points Balance</span>
                <strong><?php echo number_format($current_balance); ?> pts</strong>
            </div>
        </section>

        <?php if ($flash_msg !== ''): ?>
            <div class="alert <?php echo $flash_type === 'error' ? 'alert-error' : 'alert-success'; ?>">
                <?php echo htmlspecialchars($flash_msg, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <h2>Available Vouchers</h2>
        <div class="grid">
            <?php if (empty($vouchers)): ?>
                <p>No active vouchers available right now.</p>
            <?php else: ?>
                <?php foreach ($vouchers as $v): ?>
                    <?php
                        $cost = (int) $v['points_required'];
                        $can_afford = $current_balance >= $cost;
                    ?>
                    <div class="card">
                        <div>
                            <h3><?php echo htmlspecialchars($v['voucher_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p><?php echo htmlspecialchars($v['voucher_description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="meta">
                                Cost: <strong><?php echo number_format($cost); ?> pts</strong> &middot;
                                Valid for <?php echo (int) $v['validity_days']; ?> days
                            </div>
                        </div>
                        <form method="POST" action="redeem_voucher.php">
                            <input type="hidden" name="action" value="issue">
                            <input type="hidden" name="voucher_id" value="<?php echo (int) $v['voucher_id']; ?>">
                            <button type="submit" class="btn btn-primary" <?php echo $can_afford ? '' : 'disabled'; ?>>
                                <?php echo $can_afford ? 'Claim Voucher (' . number_format($cost) . ' pts)' : 'Need ' . number_format($cost - $current_balance) . ' more pts'; ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <h2>My Vouchers</h2>
        <?php if (empty($my_vouchers)): ?>
            <p>You haven't claimed any vouchers yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Serial Number</th>
                        <th>Voucher</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_vouchers as $mv): ?>
                        <?php
                            $is_available = $mv['voucher_status'] === 'AVAILABLE';
                            $is_expired = strtotime($mv['expiry_date']) < time();
                        ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($mv['serial_number'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td>
                                <strong><?php echo htmlspecialchars($mv['voucher_name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small><?php echo htmlspecialchars($mv['voucher_description'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars(date('d M Y', strtotime($mv['expiry_date'])), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($is_available && $is_expired): ?>
                                    <span class="status status-expired">EXPIRED</span>
                                <?php elseif ($is_available): ?>
                                    <span class="status status-available">AVAILABLE</span>
                                <?php else: ?>
                                    <span class="status status-redeemed">
                                        <?php echo htmlspecialchars($mv['voucher_status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_available && !$is_expired): ?>
                                    <form method="POST" action="redeem_voucher.php" style="margin:0;">
                                        <input type="hidden" name="action" value="redeem">
                                        <input type="hidden" name="voucher_instance_id" value="<?php echo (int) $mv['voucher_instance_id']; ?>">
                                        <button type="submit" class="btn btn-primary" style="width:auto; padding:6px 12px;">Use Now</button>
                                    </form>
                                <?php elseif ($is_available && $is_expired): ?>
                                    <small>Expired <?php echo htmlspecialchars(date('d M Y', strtotime($mv['expiry_date'])), ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php else: ?>
                                    <small>Used <?php echo $mv['redeemed_at'] ? htmlspecialchars(date('d M Y', strtotime($mv['redeemed_at'])), ENT_QUOTES, 'UTF-8') : ''; ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>