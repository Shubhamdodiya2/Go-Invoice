<?php
/**
 * Public API: Submit Payment Confirmation
 * Responsibility: Allows public guests (customers) to report a payment against an invoice securely using a token.
 */

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/database.php';

// Headers: Allow public access
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendFailureResponse('Only POST requests are allowed.', 405);
}

try {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!$payload) {
        sendFailureResponse('Invalid request payload.');
    }

    $invoice_id = isset($payload['invoice_id']) ? (int)$payload['invoice_id'] : 0;
    $token = isset($payload['token']) ? trim($payload['token']) : '';
    $amount = isset($payload['amount']) ? (float)$payload['amount'] : 0.0;
    $payment_date = isset($payload['payment_date']) ? trim($payload['payment_date']) : '';
    $payment_method = isset($payload['payment_method']) ? strtolower(trim($payload['payment_method'])) : 'online';
    $reference_number = isset($payload['reference_number']) ? trim($payload['reference_number']) : '';
    $notes = isset($payload['notes']) ? trim($payload['notes']) : '';

    if ($invoice_id <= 0 || empty($token)) {
        sendFailureResponse('Invoice ID and secure token are required.');
    }

    if ($amount <= 0) {
        sendFailureResponse('Payment amount must be greater than zero.');
    }

    if (empty($payment_date)) {
        sendFailureResponse('Payment date is required.');
    }

    if (empty($reference_number)) {
        sendFailureResponse('Transaction reference or Reference number is required.');
    }

    // Fetch the sales invoice
    $stmt = $pdo->prepare("SELECT * FROM `sales_invoices` WHERE `id` = ? LIMIT 1");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        sendFailureResponse('Invoice not found.', 404);
    }

    // Secure token validation: md5($id . $total_amount)
    $expectedToken = md5($invoice['id'] . $invoice['total_amount']);
    if ($token !== $expectedToken) {
        sendFailureResponse('Unauthorized access. Invalid secure token.', 403);
    }

    // Validate payment method
    $allowed_methods = ['cash', 'credit', 'cheque', 'online'];
    if (!in_array($payment_method, $allowed_methods, true)) {
        $payment_method = 'online';
    }

    // Check if the reference number was already submitted to prevent duplicates
    $chk = $pdo->prepare("SELECT id FROM `payments` WHERE `invoice_id` = ? AND `reference_number` = ? AND `status` != 'rejected' LIMIT 1");
    $chk->execute([$invoice_id, $reference_number]);
    if ($chk->fetch()) {
        sendFailureResponse('A confirmation with this transaction reference has already been submitted.');
    }

    // Compose payment notes
    $composedNotes = "Customer Self-Reported Confirmation. Customer Notes: " . $notes;

    // Insert payment record as pending
    $insertStmt = $pdo->prepare("
        INSERT INTO `payments` (`user_id`, `invoice_id`, `customer_id`, `amount`, `payment_date`, `payment_method`, `status`, `reference_number`, `notes`) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?)
    ");
    $insertStmt->execute([
        $invoice['user_id'],
        $invoice['id'],
        $invoice['customer_id'],
        $amount,
        $payment_date,
        $payment_method,
        $reference_number,
        $composedNotes
    ]);

    $paymentId = (int)$pdo->lastInsertId();

    sendSuccessResponse(['payment_id' => $paymentId], 'Payment confirmation submitted successfully. The merchant will verify it shortly.');

} catch (Exception $e) {
    error_log("Payment Confirmation Error: " . $e->getMessage());
    sendFailureResponse('Server error: ' . $e->getMessage(), 500);
}

/**
 * Helpers
 */
function sendFailureResponse($message, $httpCode = 400) {
    ob_clean();
    http_response_code($httpCode);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function sendSuccessResponse($data = [], $message = 'Success') {
    ob_clean();
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
    exit;
}
?>
