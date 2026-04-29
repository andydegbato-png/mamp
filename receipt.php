<?php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

$payment_id = $_GET['id'] ?? 0;
if(!$payment_id) {
    die("Invalid receipt ID.");
}

// Fetch payment and member details
$stmt = $pdo->prepare("SELECT p.*, m.* FROM payments p JOIN members m ON p.member_id = m.ID WHERE p.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();
if(!$payment) {
    die("Receipt not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - <?php echo htmlspecialchars($payment['receipt_number']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .receipt {
            max-width: 800px;
            width: 100%;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 40px;
            position: relative;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid var(--gold, #C7A04B);
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            max-width: 80px;
            margin-bottom: 10px;
        }
        .church-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 600;
            color: #141414;
        }
        .church-tagline {
            font-size: 12px;
            color: #8B8B8B;
            letter-spacing: 1px;
        }
        .receipt-title {
            font-size: 24px;
            font-weight: 600;
            margin: 20px 0 10px;
            color: #2D2D2D;
        }
        .receipt-number {
            background: #f0f0f0;
            display: inline-block;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 500;
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 12px;
            margin: 30px 0;
            border: 1px solid #eee;
            padding: 20px;
            border-radius: 12px;
            background: #fefefe;
        }
        .details-label {
            font-weight: 600;
            color: #2D2D2D;
        }
        .details-value {
            color: #141414;
        }
        .amount {
            font-size: 32px;
            font-weight: 700;
            color: var(--gold, #C7A04B);
            text-align: center;
            margin: 20px 0;
        }
        .footer-note {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #8B8B8B;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .print-btn {
            display: block;
            width: 200px;
            margin: 20px auto 0;
            padding: 12px;
            text-align: center;
            background: var(--gold, #C7A04B);
            color: #141414;
            text-decoration: none;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: inherit;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
                padding: 20px;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
<div class="receipt">
    <div class="receipt-header">
        <?php 
        // Try to load logo if exists
        $logo_path = 'assets/images/logo.png';
        if(file_exists($logo_path)): ?>
            <img src="<?php echo $logo_path; ?>" class="logo" alt="Church Logo">
        <?php endif; ?>
        <div class="church-name"><?php echo SITE_NAME; ?></div>
        <div class="church-tagline"><?php echo SITE_TAGLINE; ?></div>
        <div class="receipt-title">OFFICIAL RECEIPT</div>
        <div class="receipt-number"><?php echo htmlspecialchars($payment['receipt_number']); ?></div>
    </div>

    <div class="details-grid">
        <div class="details-label">Receipt Date:</div>
        <div class="details-value"><?php echo date('F j, Y', strtotime($payment['payment_date'])); ?></div>
        
        <div class="details-label">Member ID:</div>
        <div class="details-value"><?php echo htmlspecialchars($payment['member_id']); ?></div>
        
        <div class="details-label">Member Name:</div>
        <div class="details-value"><?php echo htmlspecialchars($payment['Title'] . ' ' . $payment['FirstName'] . ' ' . $payment['LastName']); ?></div>
        
        <div class="details-label">Amount Paid:</div>
        <div class="details-value amount" style="font-size:24px; margin:0; text-align:left;">GHS <?php echo number_format($payment['amount'], 2); ?></div>
        
        <?php if(!empty($payment['notes'])): ?>
        <div class="details-label">Notes:</div>
        <div class="details-value"><?php echo nl2br(htmlspecialchars($payment['notes'])); ?></div>
        <?php endif; ?>
        
        <div class="details-label">Collected By:</div>
        <div class="details-value"><?php echo htmlspecialchars($payment['collected_by'] ?? 'System'); ?></div>
    </div>

    <div class="footer-note">
        This is a computer-generated receipt. Valid without signature.<br>
        Thank you for your contribution to <?php echo SITE_NAME; ?>.
    </div>
    
    <button class="print-btn" onclick="window.print();">Print Receipt</button>
</div>
</body>
</html>