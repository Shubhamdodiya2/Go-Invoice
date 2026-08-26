<?php
/**
 * Merchant API: Verify/Approve or Reject self-reported payments
 * Responsibility: Allows authenticated merchants to approve or reject customer-submitted payment confirmations.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/database.php';

// Configure session matching other APIs
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} else {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Ensure user is authenticated
if (!isset($_SESSION['user_id'])) {
    sendError('Authentication required.', 401);
}

$user_id = (int)$_SESSION['user_id'];
if ($user_id <= 0) {
    sendError('Invalid session user ID.', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Only POST requests are allowed.', 405);
}

try {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!$payload) {
        sendError('Invalid JSON payload.');
    }

    $payment_id = isset($payload['payment_id']) ? (int)$payload['payment_id'] : 0;
    $action = isset($payload['action']) ? strtolower(trim($payload['action'])) : '';

    if ($payment_id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        sendError('Payment ID and action (approve/reject) are required.');
    }

    // Fetch the payment record and verify it belongs to this merchant
    $stmt = $pdo->prepare("SELECT * FROM `payments` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
    $stmt->execute([$payment_id, $user_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        sendError('Payment confirmation record not found.', 404);
    }

    if ($payment['status'] !== 'pending') {
        sendError('This payment is already processed. Current status is: ' . $payment['status']);
    }

    $invoice_id = $payment['invoice_id'];
    if (!$invoice_id) {
        sendError('No sales invoice linked to this payment record.');
    }

    // Fetch sales invoice
    $invStmt = $pdo->prepare("SELECT * FROM `sales_invoices` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
    $invStmt->execute([$invoice_id, $user_id]);
    $invoice = $invStmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        sendError('Associated sales invoice not found.', 404);
    }

    $pdo->beginTransaction();

    if ($action === 'approve') {
        // 1. Mark payment as verified
        $updPayment = $pdo->prepare("UPDATE `payments` SET `status` = 'verified' WHERE `id` = ?");
        $updPayment->execute([$payment_id]);

        // 2. Add payment amount to invoice paid_amount
        $newPaidAmount = (float)$invoice['paid_amount'] + (float)$payment['amount'];
        $totalAmount = (float)$invoice['total_amount'];

        // 3. Recalculate payment status
        if ($newPaidAmount >= $totalAmount) {
            $newStatus = 'paid';
        } elseif ($newPaidAmount > 0) {
            $newStatus = 'partial';
        } else {
            $newStatus = 'pending';
        }

        // 4. Update sales invoice
        $updInvoice = $pdo->prepare("UPDATE `sales_invoices` SET `paid_amount` = ?, `payment_status` = ? WHERE `id` = ?");
        $updInvoice->execute([$newPaidAmount, $newStatus, $invoice_id]);

        $pdo->commit();
        sendSuccess(['payment_status' => $newStatus, 'paid_amount' => $newPaidAmount], 'Payment approved and applied to invoice balance.');

    } else {
        // action === 'reject'
        // 1. Mark payment as rejected
        $updPayment = $pdo->prepare("UPDATE `payments` SET `status` = 'rejected' WHERE `id` = ?");
        $updPayment->execute([$payment_id]);

        $pdo->commit();
        sendSuccess([], 'Payment confirmation was rejected.');
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Payment verification error: " . $e->getMessage());
    sendError('Server error: ' . $e->getMessage(), 500);
}

/**
 * Helpers
 */
function sendError($message, $status = 400) {
    ob_clean();
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function sendSuccess($data = [], $message = 'Success') {
    ob_clean();
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
    exit;
}
?>
