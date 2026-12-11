<?php
/**
 * Quick Add Customer AJAX Endpoint (for Order / Quotation forms)
 * Russel's Glass, Wood and Metals
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth_check.php';
authorizeRoles([ROLE_OWNER, ROLE_SALES]);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

validateCsrfOrDie();

$customerType  = sanitize($_POST['customer_type'] ?? 'Homeowner');
$name          = sanitize($_POST['name'] ?? '');
$companyName   = sanitize($_POST['company_name'] ?? '');
$contactNumber = sanitize($_POST['contact_number'] ?? '');
$email         = sanitize($_POST['email'] ?? '');
$address       = buildStructuredAddress($_POST, 'addr_', 'address');

if (!in_array($customerType, ['Homeowner', 'Contractor', 'Business'], true)) {
    $customerType = 'Homeowner';
}

if (empty($name)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Customer name is required.']);
    exit;
}
if (empty($contactNumber)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Contact number is required.']);
    exit;
}
if (empty($address)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter at least Barangay and City / Municipality for the site address.']);
    exit;
}
if ($customerType === 'Business' && empty($companyName)) {
    $companyName = $name;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        INSERT INTO customers (customer_type, name, company_name, contact_number, email, address, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$customerType, $name, $companyName ?: null, $contactNumber, $email ?: null, $address]);
    $newCustomerId = (int)$pdo->lastInsertId();

    logActivity($_SESSION['user_id'], 'CREATE_CUSTOMER', "Quick-added customer: {$name} ({$customerType})");

    echo json_encode([
        'success'  => true,
        'customer' => [
            'id'             => $newCustomerId,
            'name'           => $name,
            'customer_type'  => $customerType,
            'contact_number' => $contactNumber
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error while saving customer.']);
}
