<?php
session_start();
require_once '../api/database.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Bill ID is required.");
}

$bill_id = intval($_GET['id']);
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT 
        b.id, b.bill_number, b.bill_date, b.due_date, b.amount, b.arrears, b.penalty, b.other_charges, b.total_amount, b.status,
        TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as consumer_name, c.address as service_address,
        m.meter_number as account_number,
        mr.current_reading, mr.previous_reading, mr.consumption, mr.reading_date as current_reading_date,
        (SELECT reading_date FROM meter_readings WHERE meter_id = mr.meter_id AND reading_date < mr.reading_date ORDER BY reading_date DESC LIMIT 1) as prev_reading_date
    FROM bills b
    JOIN customers c ON b.customer_id = c.id
    JOIN meter_readings mr ON b.reading_id = mr.id
    JOIN meters m ON mr.meter_id = m.id
    WHERE b.id = ?
");
$stmt->execute([$bill_id]);
$bill = $stmt->fetch();

if (!$bill) {
    die("Bill not found.");
}

// Recalculate penalty if needed (similar to api/customer.php logic)
if ($bill['status'] !== 'Paid' && strtotime($bill['due_date']) < strtotime(date('Y-m-d'))) {
    $penalty_rate = $pdo->query("SELECT value FROM settings WHERE name = 'penalty_rate'")->fetchColumn();
    $penalty_rate = $penalty_rate !== false ? (float)$penalty_rate : 50.00;
    
    // If not already applied in DB, though generated column might not auto update here unless cron/update runs
    if ($bill['penalty'] == 0) {
        $bill['penalty'] = $penalty_rate;
        $bill['total_amount'] = $bill['amount'] + $bill['arrears'] + $bill['penalty'] + $bill['other_charges'];
    }
}

$reading_time = strtotime($bill['current_reading_date']);
$to_mo = date('m', $reading_time);
$to_day = date('d', $reading_time);
$year = date('Y', $reading_time);

// Use actual previous reading date if available
$prev_time = $bill['prev_reading_date'] ? strtotime($bill['prev_reading_date']) : strtotime("-1 month", $reading_time);
$from_mo = date('m', $prev_time);
$from_day = date('d', $prev_time);

$due_date_str = date('n/j/y', strtotime($bill['due_date']));
$cutting_date = date('n/j/y', strtotime($bill['due_date'] . ' + 5 days')); // example: 5 days after due date
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?= htmlspecialchars($bill['bill_number']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Courier+Prime:ital,wght@0,400;0,700;1,400;1,700&display=swap');
        body {
            font-family: 'Courier Prime', monospace, sans-serif;
            background-color: transparent; /* Transparent to blend with modal */
            margin: 0;
            padding: 15px;
            display: flex;
            justify-content: center;
        }
        .invoice-paper {
            background-color: #4db8ff; /* the blue slip color from image */
            width: 95%;
            max-width: 390px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            color: #000;
            font-size: 14px;
            position: relative;
            margin: 0 auto;
            border-radius: 4px;
        }
        .header {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            line-height: 1.2;
        }
        .header .title {
            font-size: 18px;
            text-transform: uppercase;
        }
        .header .sub-title {
            font-size: 14px;
        }
        .header .bill-title {
            margin-top: 10px;
            font-size: 16px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }
        .header .bill-no {
            border: 2px solid #000;
            padding: 2px 5px;
            font-size: 16px;
            background: rgba(255,255,255,0.2);
        }
        .info-row {
            display: flex;
            margin-bottom: 5px;
        }
        .info-label {
            width: 140px;
        }
        .info-value {
            flex: 1;
            border-bottom: 1px dotted #000;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 10px;
            text-align: center;
        }
        table, th, td {
            border: 1px solid #000;
        }
        th {
            font-weight: normal;
            font-size: 12px;
            padding: 5px;
        }
        td {
            padding: 5px;
            font-weight: bold;
        }
        .section-title {
            text-align: left;
            margin-left: 5px;
            font-size: 12px;
        }
        .amounts {
            margin-top: 15px;
        }
        .amount-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .amount-row.total {
            font-weight: bold;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }
        .footer-section {
            margin-top: 25px;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            width: 80%;
            margin-top: 20px;
            margin-bottom: 5px;
        }
        .signature-label {
            font-size: 12px;
        }
        .notice {
            margin-top: 20px;
            border: 2px solid #000;
            padding: 5px;
            font-size: 11px;
            text-align: center;
            font-weight: bold;
        }
        .print-btn-container {
            text-align: center;
            margin-bottom: 20px;
            width: 100%;
        }
        .print-btn {
            background-color: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-family: inherit;
        }
        @media print {
            body { background: none; padding: 0; display: block; }
            .invoice-paper { box-shadow: none; width: 100%; max-width: 400px; -webkit-print-color-adjust: exact; print-color-adjust: exact; margin: 0 auto; }
            .print-btn-container { display: none !important; }
        }

        /* Custom Small Scrollbar */
        ::-webkit-scrollbar {
            width: 4px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.05);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>

    <div class="print-btn-container">
        <button class="print-btn" onclick="window.print()" id="manualPrintBtn"> Print Invoice</button>
    </div>
    <script>
        // Hide the internal print button if we are inside an iframe (the admin/customer modal)
        if (window.self !== window.top) {
            const btn = document.getElementById('manualPrintBtn');
            if (btn) btn.style.display = 'none';
        }
    </script>

    <div class="invoice-paper">

        <div class="header">
            <div class="title">PANAON WATER SUPPLY SYSTEM</div>
            <div class="sub-title">(E-PAWASS) LGU OPERATED<br>Panaon, Misamis Occidental</div>
            <div class="bill-title">
                WATER BILL
                <div class="bill-no">NO <?= htmlspecialchars($bill['bill_number']) ?></div>
            </div>
        </div>

        <div class="info-row">
            <div class="info-label">Consumer's Name:</div>
            <div class="info-value"><?= htmlspecialchars($bill['consumer_name']) ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Service Address:</div>
            <div class="info-value"><?= htmlspecialchars($bill['service_address']) ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Account Number:</div>
            <div class="info-value"><?= htmlspecialchars(str_pad($bill['account_number'], 4, '0', STR_PAD_LEFT)) ?></div>
        </div>

        <table>
            <tr>
                <td colspan="4" class="section-title">SERVICE</td>
                <td rowspan="4" style="vertical-align:bottom; padding-bottom:10px;">
                    <div style="font-size:10px; border-bottom:1px solid #000;">DUE DATE</div>
                    <?= $due_date_str ?>
                </td>
            </tr>
            <tr>
                <th colspan="2">FROM</th>
                <th colspan="2">TO</th>
            </tr>
            <tr>
                <th>MO.</th><th>DAY</th>
                <th>MO.</th><th>DAY</th>
            </tr>
            <tr>
                <td><?= $from_mo ?></td><td><?= $from_day ?></td>
                <td><?= $to_mo ?></td><td><?= $to_day ?></td>
            </tr>
        </table>

        <table>
            <tr>
                <td colspan="3" class="section-title">READING</td>
                <td rowspan="2" style="vertical-align:bottom; padding-bottom:10px;">
                    <div style="font-size:10px; border-bottom:1px solid #000;">RATE / m³</div>
                    ₱<?= number_format($bill['water_rate'] ?? 25.00, 2) ?>
                </td>
                <td rowspan="2" style="vertical-align:bottom; padding-bottom:10px;">
                    <div style="font-size:10px; border-bottom:1px solid #000;">AMOUNT</div>
                    ₱<?= number_format($bill['amount'], 2) ?>
                </td>
            </tr>
            <tr>
                <th>CURRENT</th>
                <th>PREVIOUS</th>
                <th>CONSUMED</th>
            </tr>
            <tr>
                <td><?= htmlspecialchars($bill['current_reading']) ?></td>
                <td><?= htmlspecialchars($bill['previous_reading']) ?></td>
                <td><?= htmlspecialchars($bill['consumption']) ?> m³</td>
                <td></td>
                <td></td>
            </tr>
        </table>

        <div class="amounts">
            <div class="amount-row">
                <span>Arrears ..................................</span>
                <span><?= number_format($bill['arrears'], 2) ?></span>
            </div>
            <div class="amount-row">
                <span>Late Payment Penalty Charge ..............</span>
                <span><?= number_format($bill['penalty'], 2) ?></span>
            </div>
            <?php if ($bill['other_charges'] > 0): ?>
            <div class="amount-row">
                <span>Other Charges ...........................</span>
                <span><?= number_format($bill['other_charges'], 2) ?></span>
            </div>
            <?php endif; ?>
            <div class="amount-row total">
                <span>TOTAL AMOUNT DUE .........................</span>
                <span><?= number_format($bill['total_amount'], 2) ?></span>
            </div>
        </div>

        <div class="footer-section">
            <div class="signature-line"></div>
            <div class="signature-label">Signature of Collector</div>

            <div style="margin-top: 15px;">
                CUTTING / PADLOCK DATE <span style="border-bottom: 1px dotted #000; width: 100px; display: inline-block; text-align: center;"><?= $cutting_date ?></span>
            </div>

            <div class="notice">
                IMPORTANT NOTICE<br>
                PLEASE PAY THIS BILL ON OR BEFORE DUE DATE<br>
                TO AVOID PENALTY AND OR DISCONNECTION
            </div>
        </div>
    </div>

</body>
</html>
