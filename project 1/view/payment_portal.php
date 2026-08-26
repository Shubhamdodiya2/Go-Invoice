<?php
/**
 * Public Customer Payment Portal
 * Responsibility: Renders a beautiful guest-facing page for checking invoice details, paying via UPI/bank, and submitting payment confirmation.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

// 1. Validation & Fetching
$invoice = null;
$error_msg = '';

if ($invoice_id <= 0 || empty($token)) {
    $error_msg = 'Access Denied: Missing invoice ID or secure authentication token.';
} else {
    try {
        // Fetch invoice, customer, and merchant details in a single query
        $stmt = $pdo->prepare("
            SELECT si.*, 
                   c.name AS customer_name, c.address AS customer_address, c.gst_number AS customer_gst, c.mobile AS customer_phone, c.email AS customer_email, c.company_name AS customer_company,
                   u.business_name AS merchant_name, u.address AS merchant_address, u.mobile AS merchant_phone, u.gst_number AS merchant_gst
            FROM `sales_invoices` si
            INNER JOIN `customers` c ON c.id = si.customer_id
            INNER JOIN `users` u ON u.id = si.user_id
            WHERE si.id = ? LIMIT 1
        ");
        $stmt->execute([$invoice_id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            $error_msg = 'Access Denied: The requested invoice could not be found.';
        } else {
            // Verify token hash
            $expectedToken = md5($invoice['id'] . $invoice['total_amount']);
            if ($token !== $expectedToken) {
                $error_msg = 'Access Denied: The security token for this invoice is invalid.';
                $invoice = null; // Reset to hide content
            }
        }
    } catch (Exception $e) {
        $error_msg = 'An error occurred while loading the invoice: ' . $e->getMessage();
        $invoice = null;
    }
}

// 2. Fetch items if invoice is valid
$items = [];
$bank = [];
$logo = '../images/invoicelogo.png';

if ($invoice) {
    try {
        // Fetch items
        $stmt = $pdo->prepare("
            SELECT sii.*, p.name AS product_name, p.hsn_sac AS hsn
            FROM `sales_invoice_items` sii 
            LEFT JOIN `products` p ON p.id = sii.product_id
            WHERE sii.invoice_id = ? ORDER BY sii.id ASC
        ");
        $stmt->execute([$invoice_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch bank details
        $bs = $pdo->prepare("SELECT * FROM `user_bank_details` WHERE `user_id` = ? LIMIT 1");
        $bs->execute([$invoice['user_id']]);
        $bank = $bs->fetch(PDO::FETCH_ASSOC) ?: [];

        // Fetch logo
        $ps = $pdo->prepare("SELECT logo_path FROM `user_profiles` WHERE `user_id` = ? LIMIT 1");
        $ps->execute([$invoice['user_id']]);
        $row = $ps->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['logo_path'])) {
            $logo = $row['logo_path'];
        }
    } catch (Exception $e) {
        // Fallback gracefully
    }
}

// Helper to prevent XSS
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$outstandingBalance = $invoice ? ($invoice['total_amount'] - $invoice['paid_amount']) : 0;
$paymentPercentage = $invoice ? (($invoice['paid_amount'] / $invoice['total_amount']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $invoice ? 'Pay Invoice #' . e($invoice['invoice_number']) . ' - ' . e($invoice['merchant_name']) : 'Access Denied - GoInvoice'; ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --primary-light: #e0e7ff;
            --success: #10b981;
            --success-light: #d1fae5;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            --warning: #f59e0b;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --bg-light: #f9fafb;
            --bg-glass: rgba(255, 255, 255, 0.85);
            --border-color: #e5e7eb;
            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Public Header */
        header {
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            padding: 16px 24px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-dark);
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .brand img {
            height: 36px;
            width: auto;
        }

        .container {
            max-width: 1200px;
            width: 100%;
            margin: 40px auto;
            padding: 0 24px;
            flex-grow: 1;
        }

        /* Error/Access Denied Card */
        .error-card {
            background: var(--bg-glass);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 48px;
            text-align: center;
            box-shadow: var(--shadow-lg);
            max-width: 550px;
            margin: 60px auto;
        }

        .error-card i {
            font-size: 4rem;
            color: var(--danger);
            margin-bottom: 24px;
            animation: pulse 2s infinite;
        }

        .error-card h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.75rem;
            margin-bottom: 12px;
        }

        .error-card p {
            color: var(--text-muted);
            margin-bottom: 24px;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Main Portal Layout */
        .portal-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 32px;
            align-items: start;
        }

        @media (max-width: 992px) {
            .portal-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Card styles */
        .glass-card {
            background: var(--bg-glass);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transition: var(--transition);
        }

        .card-header {
            padding: 24px;
            border-bottom: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.4);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-body {
            padding: 24px;
        }

        /* Invoice Preview Details */
        .invoice-banner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px dashed var(--border-color);
        }

        .merchant-logo {
            max-height: 60px;
            width: auto;
            object-fit: contain;
        }

        .merchant-info h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }

        .meta-item {
            font-size: 0.9rem;
        }

        .meta-label {
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .meta-value {
            font-weight: 600;
            color: var(--text-dark);
        }

        .party-box {
            background: #f3f4f6;
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 24px;
        }

        .party-title {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--text-muted);
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .party-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .party-desc {
            font-size: 0.85rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Product Table */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 24px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            text-align: left;
        }

        th, td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background: #f9fafb;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* Summary area */
        .summary-wrapper {
            margin-left: auto;
            max-width: 320px;
            font-size: 0.9rem;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }

        .summary-line.total {
            border-top: 1px solid var(--border-color);
            font-weight: 700;
            font-size: 1.05rem;
            color: var(--text-dark);
            padding-top: 12px;
        }

        .summary-line.balance {
            font-weight: 800;
            font-size: 1.2rem;
            color: var(--danger);
            background: var(--danger-light);
            border-radius: var(--radius-sm);
            padding: 10px 12px;
            margin-top: 8px;
        }

        /* Payment progress */
        .progress-container {
            margin-top: 24px;
        }

        .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--success);
            border-radius: 4px;
            transition: width 0.5s ease-out;
        }

        /* Instruction column */
        .qr-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            background: var(--primary-light);
            padding: 24px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            border: 1px solid rgba(79, 70, 229, 0.15);
        }

        .qr-section img {
            background: white;
            padding: 12px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            margin-bottom: 12px;
            width: 180px;
            height: 180px;
        }

        .qr-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 4px;
        }

        .qr-desc {
            font-size: 0.8rem;
            color: var(--primary-dark);
            opacity: 0.8;
            max-width: 250px;
            line-height: 1.4;
        }

        /* Bank Details list */
        .bank-details-box {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 24px;
        }

        .bank-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--bg-light);
            font-size: 0.85rem;
        }

        .bank-row:last-child {
            border-bottom: none;
        }

        .bank-label {
            color: var(--text-muted);
            font-weight: 500;
        }

        .bank-val {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-copy {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 4px;
            transition: var(--transition);
        }

        .btn-copy:hover {
            background: var(--primary-light);
        }

        /* Form styling */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }

        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .btn-submit:hover {
            background: var(--primary-dark);
        }

        .btn-submit:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* Custom notifications */
        .toast-notification {
            position: fixed;
            bottom: 24px;
            right: 24px;
            padding: 16px 24px;
            border-radius: var(--radius-md);
            color: white;
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .toast-notification.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast-notification.success {
            background: var(--success);
        }

        .toast-notification.danger {
            background: var(--danger);
        }

        /* Animations */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Footer */
        footer {
            text-align: center;
            padding: 24px;
            font-size: 0.8rem;
            color: var(--text-muted);
            border-top: 1px solid var(--border-color);
            background: rgba(255,255,255,0.3);
            margin-top: auto;
        }
    </style>
</head>
<body>

    <!-- Portal Header -->
    <header>
        <a href="#" class="brand">
            <img src="../images/invoicelogo.png" alt="GoInvoice">
            <span>GoInvoice Portal</span>
        </a>
        <div style="font-size: 0.85rem; color: var(--text-muted);">
            <i class="fa-solid fa-lock" style="color: var(--success);"></i> Secure Connection
        </div>
    </header>

    <div class="container">
        <?php if ($error_msg): ?>
            <!-- Access Denied Card -->
            <div class="error-card">
                <i class="fa-solid fa-shield-halved"></i>
                <h2>Access Restrained</h2>
                <p><?php echo e($error_msg); ?></p>
                <a href="../front/index.html" class="btn-submit" style="text-decoration:none; display:inline-flex; width:auto; padding: 10px 24px;">Return Home</a>
            </div>
        <?php else: ?>
            <!-- Main Grid -->
            <div class="portal-grid">
                
                <!-- Left Card: Invoice Receipt Preview -->
                <div class="glass-card">
                    <div class="card-header">
                        <div class="card-title">
                            <i class="fa-solid fa-file-invoice-dollar" style="color: var(--primary);"></i>
                            Invoice #<?php echo e($invoice['invoice_number']); ?>
                        </div>
                        <span class="badge" style="
                            padding: 6px 12px; 
                            border-radius: 50px; 
                            font-size: 0.75rem; 
                            font-weight: 700;
                            text-transform: uppercase;
                            background: <?php echo $invoice['payment_status'] === 'paid' ? 'var(--success-light)' : ($invoice['payment_status'] === 'partial' ? 'var(--primary-light)' : 'var(--danger-light)'); ?>;
                            color: <?php echo $invoice['payment_status'] === 'paid' ? 'var(--success)' : ($invoice['payment_status'] === 'partial' ? 'var(--primary)' : 'var(--danger)'); ?>;
                        ">
                            <?php echo e($invoice['payment_status']); ?>
                        </span>
                    </div>
                    
                    <div class="card-body">
                        <!-- Logo & Merchant Title -->
                        <div class="invoice-banner">
                            <div class="merchant-info">
                                <h3><?php echo e($invoice['merchant_name']); ?></h3>
                                <div style="font-size:0.8rem; color:var(--text-muted); margin-top:4px;">
                                    <?php if(!empty($invoice['merchant_address'])): ?><div><?php echo e($invoice['merchant_address']); ?></div><?php endif; ?>
                                    <?php if(!empty($invoice['merchant_phone'])): ?><div>Phone: <?php echo e($invoice['merchant_phone']); ?></div><?php endif; ?>
                                    <?php if(!empty($invoice['merchant_gst'])): ?><div>GSTIN: <?php echo e($invoice['merchant_gst']); ?></div><?php endif; ?>
                                </div>
                            </div>
                            <img class="merchant-logo" src="<?php echo e($logo); ?>" alt="Business Logo" onerror="this.style.display='none'">
                        </div>

                        <!-- Meta Info Grid -->
                        <div class="meta-grid">
                            <div class="meta-item">
                                <div class="meta-label">Invoice Date</div>
                                <div class="meta-value"><?php echo e($invoice['invoice_date']); ?></div>
                            </div>
                            <div class="meta-item" style="text-align: right;">
                                <div class="meta-label">Due Date</div>
                                <div class="meta-value"><?php echo e($invoice['due_date'] ?: 'Upon Receipt'); ?></div>
                            </div>
                        </div>

                        <!-- Customer Box -->
                        <div class="party-box">
                            <div class="party-title">Bill To</div>
                            <div class="party-name"><?php echo e($invoice['customer_company'] ?: $invoice['customer_name']); ?></div>
                            <div class="party-desc">
                                <?php if($invoice['customer_company']): ?><div>Contact: <?php echo e($invoice['customer_name']); ?></div><?php endif; ?>
                                <?php if(!empty($invoice['customer_address'])): ?><div>Address: <?php echo e($invoice['customer_address']); ?></div><?php endif; ?>
                                <?php if(!empty($invoice['customer_phone'])): ?><div>Phone: <?php echo e($invoice['customer_phone']); ?></div><?php endif; ?>
                                <?php if(!empty($invoice['customer_gst'])): ?><div>GSTIN: <?php echo e($invoice['customer_gst']); ?></div><?php endif; ?>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <h4 style="font-family:'Outfit', sans-serif; font-size:0.95rem; margin-bottom:12px; font-weight:600;">Items List</h4>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product / Service</th>
                                        <th style="text-align: right;">Qty</th>
                                        <th style="text-align: right;">Rate</th>
                                        <th style="text-align: right;">GST</th>
                                        <th style="text-align: right;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): 
                                        $qty = (float)$item['quantity'];
                                        $rate = (float)$item['unit_price'];
                                        $line_total = (float)$item['total_amount'];
                                        $gst_rate = (float)$item['gst_rate'];
                                    ?>
                                        <tr>
                                            <td style="font-weight: 500;">
                                                <?php echo e($item['product_name'] ?: 'General Service'); ?>
                                                <?php if(!empty($item['hsn'])): ?><div style="font-size:0.75rem; color:var(--text-muted); font-weight:normal;">HSN: <?php echo e($item['hsn']); ?></div><?php endif; ?>
                                            </td>
                                            <td style="text-align: right;"><?php echo e($qty); ?></td>
                                            <td style="text-align: right;">₹<?php echo number_format($rate, 2); ?></td>
                                            <td style="text-align: right;"><?php echo e($gst_rate); ?>%</td>
                                            <td style="text-align: right; font-weight: 600;">₹<?php echo number_format($line_total, 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Summary Block -->
                        <div class="summary-wrapper">
                            <div class="summary-line">
                                <span class="bank-label">Subtotal:</span>
                                <span style="font-weight: 600;">₹<?php echo number_format((float)$invoice['subtotal'], 2); ?></span>
                            </div>
                            <div class="summary-line">
                                <span class="bank-label">Tax (GST):</span>
                                <span style="font-weight: 600;">₹<?php echo number_format((float)$invoice['gst_amount'], 2); ?></span>
                            </div>
                            <div class="summary-line total">
                                <span>Grand Total:</span>
                                <span>₹<?php echo number_format((float)$invoice['total_amount'], 2); ?></span>
                            </div>
                            <div class="summary-line">
                                <span class="bank-label" style="color:var(--success);">Amount Paid:</span>
                                <span style="font-weight: 600; color:var(--success);">₹<?php echo number_format((float)$invoice['paid_amount'], 2); ?></span>
                            </div>
                            <div class="summary-line balance">
                                <span>Outstanding Balance:</span>
                                <span>₹<?php echo number_format($outstandingBalance, 2); ?></span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="progress-container">
                            <div class="progress-labels">
                                <span>Progress</span>
                                <span><?php echo number_format($paymentPercentage, 0); ?>% Paid</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $paymentPercentage; ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Card: Payment Options & Submission -->
                <div class="glass-card">
                    <div class="card-header">
                        <div class="card-title">
                            <i class="fa-solid fa-credit-card" style="color: var(--primary);"></i>
                            Make Payment
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($outstandingBalance <= 0): ?>
                            <!-- Fully paid view -->
                            <div style="text-align: center; padding: 40px 20px;">
                                <i class="fa-solid fa-circle-check" style="font-size: 4rem; color: var(--success); margin-bottom: 16px;"></i>
                                <h3 style="font-family:'Outfit',sans-serif; margin-bottom: 8px;">Fully Paid!</h3>
                                <p style="color:var(--text-muted); font-size:0.9rem;">Thank you! This invoice has been completely settled.</p>
                            </div>
                        <?php else: ?>
                            <!-- UPI Payment Instructions -->
                            <?php if (!empty($bank['upi_id'])): 
                                $upiUrl = "upi://pay?pa=" . urlencode($bank['upi_id']) . "&pn=" . urlencode($invoice['merchant_name']) . "&am=" . $outstandingBalance . "&tn=" . urlencode($invoice['invoice_number']) . "&cu=INR";
                                $qrApi = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($upiUrl);
                            ?>
                                <div class="qr-section">
                                    <div class="qr-title"><i class="fa-solid fa-qrcode"></i> Scan & Pay via UPI</div>
                                    <div class="qr-desc" style="margin-bottom: 12px;">Scan with GPay, PhonePe, Paytm or any banking app</div>
                                    <img src="<?php echo $qrApi; ?>" alt="UPI QR Code">
                                    <div class="bank-val" style="font-size: 0.85rem;">
                                        <span>UPI ID: <strong><?php echo e($bank['upi_id']); ?></strong></span>
                                        <button class="btn-copy" onclick="copyToClipboard('<?php echo e($bank['upi_id']); ?>', this)" title="Copy UPI ID">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Bank Details Box -->
                            <?php if (!empty($bank['account_number'])): ?>
                                <h4 style="font-family:'Outfit', sans-serif; font-size:0.95rem; margin-bottom:10px; font-weight:600;"><i class="fa-solid fa-building-columns"></i> Bank Transfer Details</h4>
                                <div class="bank-details-box">
                                    <div class="bank-row">
                                        <span class="bank-label">Bank Name:</span>
                                        <span class="bank-val"><?php echo e($bank['bank_name']); ?></span>
                                    </div>
                                    <div class="bank-row">
                                        <span class="bank-label">Account Holder:</span>
                                        <span class="bank-val"><?php echo e($bank['account_holder']); ?></span>
                                    </div>
                                    <div class="bank-row">
                                        <span class="bank-label">Account Number:</span>
                                        <span class="bank-val">
                                            <span><?php echo e($bank['account_number']); ?></span>
                                            <button class="btn-copy" onclick="copyToClipboard('<?php echo e($bank['account_number']); ?>', this)">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </span>
                                    </div>
                                    <div class="bank-row">
                                        <span class="bank-label">IFSC Code:</span>
                                        <span class="bank-val">
                                            <span><?php echo e($bank['ifsc']); ?></span>
                                            <button class="btn-copy" onclick="copyToClipboard('<?php echo e($bank['ifsc']); ?>', this)">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Form: Report Confirmation -->
                            <h4 style="font-family:'Outfit', sans-serif; font-size:0.95rem; margin-bottom:12px; font-weight:600;"><i class="fa-solid fa-receipt"></i> Submit Payment Confirmation</h4>
                            <form id="paymentConfirmForm">
                                <input type="hidden" name="invoice_id" value="<?php echo $invoice_id; ?>">
                                <input type="hidden" name="token" value="<?php echo e($token); ?>">
                                
                                <div class="form-group">
                                    <label for="amount">Amount Settled (₹)<span style="color:var(--danger)">*</span></label>
                                    <input type="number" step="0.01" class="form-control" name="amount" id="amount" value="<?php echo $outstandingBalance; ?>" max="<?php echo $outstandingBalance; ?>" min="0.01" required>
                                </div>

                                <div class="form-group">
                                    <label for="reference_number">Transaction Reference / UTR / Cheque No.<span style="color:var(--danger)">*</span></label>
                                    <input type="text" class="form-control" name="reference_number" id="reference_number" placeholder="Enter Transaction UTR, UPI Ref or Cheque No" required>
                                </div>

                                <div class="form-group">
                                    <label for="payment_date">Date of Payment<span style="color:var(--danger)">*</span></label>
                                    <input type="date" class="form-control" name="payment_date" id="payment_date" required>
                                </div>

                                <div class="form-group">
                                    <label for="payment_method">Payment Mode</label>
                                    <select class="form-control" name="payment_method" id="payment_method">
                                        <option value="online">Online Transfer / UPI / Card</option>
                                        <option value="cheque">Cheque</option>
                                        <option value="cash">Cash</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="notes">Notes / Remarks</label>
                                    <textarea class="form-control" name="notes" id="notes" rows="3" placeholder="Add any details (e.g. Bank paid from, name on account)"></textarea>
                                </div>

                                <button type="submit" id="btnConfirmSubmit" class="btn-submit">
                                    <i class="fa-solid fa-circle-check"></i> Submit Payment Confirmation
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        <?php endif; ?>
    </div>

    <!-- Custom toast element -->
    <div id="toast" class="toast-notification"></div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> GoInvoice. All rights reserved. Secure guest billing.</p>
    </footer>

    <script>
        // Set today's date on the date picker
        document.addEventListener('DOMContentLoaded', function() {
            var datePicker = document.getElementById('payment_date');
            if (datePicker) {
                var today = new Date();
                var yyyy = today.getFullYear();
                var mm = String(today.getMonth() + 1).padStart(2, '0');
                var dd = String(today.getDate()).padStart(2, '0');
                datePicker.value = yyyy + '-' + mm + '-' + dd;
            }
        });

        // Clipboard Copy Helper
        function copyToClipboard(text, buttonElement) {
            navigator.clipboard.writeText(text).then(function() {
                var originalHtml = buttonElement.innerHTML;
                buttonElement.innerHTML = '<i class="fa-solid fa-check" style="color:var(--success)"></i>';
                showToast('Copied to clipboard!', 'success');
                setTimeout(function() {
                    buttonElement.innerHTML = originalHtml;
                }, 1500);
            }).catch(function() {
                showToast('Failed to copy', 'danger');
            });
        }

        // Show Custom Toast
        function showToast(message, type) {
            var toast = document.getElementById('toast');
            toast.className = 'toast-notification ' + type;
            toast.innerHTML = (type === 'success' ? '<i class="fa-solid fa-circle-check"></i> ' : '<i class="fa-solid fa-triangle-exclamation"></i> ') + message;
            toast.classList.add('show');
            setTimeout(function() {
                toast.classList.remove('show');
            }, 3000);
        }

        // Define if merchant session is active on server
        var isMerchantLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

        // Handle Confirmation Form Submission
        var confirmForm = document.getElementById('paymentConfirmForm');
        if (confirmForm) {
            confirmForm.addEventListener('submit', async function(event) {
                event.preventDefault();
                
                var submitBtn = document.getElementById('btnConfirmSubmit');
                var originalBtnHtml = submitBtn.innerHTML;
                
                // Disable button and show spinner
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Submitting...';
                
                var formData = new FormData(confirmForm);
                var payload = {};
                formData.forEach(function(value, key){
                    payload[key] = value;
                });
                
                try {
                    var response = await fetch('../api/submit_payment_confirmation.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    
                    var data = await response.json();
                    
                    if (response.ok && data.success === true) {
                        if (typeof Swal === 'function') {
                            Swal.fire({
                                title: 'Success!',
                                text: data.message || 'Payment confirmation submitted successfully!',
                                icon: 'success',
                                confirmButtonColor: '#4f46e5'
                            });
                        } else {
                            showToast(data.message, 'success');
                        }
                        
                        // Dynamically update the card body to show success without manual page reload
                        var parentContainer = confirmForm.parentNode;
                        var btnHtml = isMerchantLoggedIn ? 
                            `<a href="pending_payments.php" class="btn-submit" style="text-decoration: none; display: inline-flex; width: 100%; justify-content: center; background: #059669; align-items: center; gap: 8px; margin-top: 16px;">
                                <i class="fa-solid fa-arrow-left"></i> Back to Pending Payments
                             </a>` : 
                            `<a href="../front/index.html" class="btn-submit" style="text-decoration: none; display: inline-flex; width: 100%; justify-content: center; align-items: center; gap: 8px; margin-top: 16px;">
                                <i class="fa-solid fa-house"></i> Return to Homepage
                             </a>`;

                        parentContainer.innerHTML = `
                            <div style="text-align: center; padding: 30px 20px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; color: #065f46; box-shadow: var(--shadow-sm); animation: pulse 2s infinite;">
                                <i class="fa-solid fa-circle-check" style="font-size: 3rem; color: #10b981; margin-bottom: 16px;"></i>
                                <h4 style="font-family:'Outfit', sans-serif; font-size:1.1rem; margin-bottom: 8px; font-weight:700;">Confirmation Submitted</h4>
                                <p style="font-size: 0.85rem; line-height:1.5; color: #047857; margin-bottom: 12px;">Your payment report has been recorded. The merchant will verify it shortly.</p>
                                <div style="background: white; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 12px; font-size: 0.8rem; text-align: left; color: var(--text-dark);">
                                    <div style="margin-bottom: 4px;"><strong>Reference No:</strong> <code>${payload.reference_number}</code></div>
                                    <div style="margin-bottom: 4px;"><strong>Amount Submitted:</strong> ₹${Number(payload.amount).toFixed(2)}</div>
                                    <div><strong>Status:</strong> <span class="badge bg-warning text-dark" style="background:#f59e0b; color:#fff; border-radius:4px; padding:2px 6px;">Awaiting Review</span></div>
                                </div>
                                ${btnHtml}
                            </div>
                        `;
                    } else {
                        throw new Error(data.error || 'Failed to submit confirmation');
                    }
                } catch(error) {
                    if (typeof Swal === 'function') {
                        Swal.fire({
                            title: 'Submission Failed',
                            text: error.message,
                            icon: 'error',
                            confirmButtonColor: '#4f46e5'
                        });
                    } else {
                        showToast(error.message, 'danger');
                    }
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
            });
        }
    </script>
</body>
</html>
