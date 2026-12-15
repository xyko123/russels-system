<?php
/**
 * Shared System Utility Functions
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

/**
 * Format numeric value as Philippine Peso currency
 */
function formatCurrency(float|int|string|null $amount): string {
    $val = (float)($amount ?? 0);
    return APP_CURRENCY_SYMBOL . ' ' . number_format($val, 2);
}

/**
 * Format date for user display
 */
function formatDate(?string $date, string $format = 'M d, Y'): string {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime for user display
 */
function formatDateTime(?string $dateTime, string $format = 'M d, Y h:i A'): string {
    if (empty($dateTime) || $dateTime === '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($dateTime));
}

/**
 * Generate sequential reference code (e.g. QT-2026-0001, ORD-2026-0001)
 */
function generateDocNumber(string $prefix, string $table, string $column): string {
    $pdo = getDBConnection();
    $year = date('Y');
    $pattern = "{$prefix}-{$year}-%";

    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$pattern]);
    $lastCode = $stmt->fetchColumn();

    if ($lastCode) {
        $parts = explode('-', $lastCode);
        $seq = (int)end($parts) + 1;
    } else {
        $seq = 1;
    }

    return sprintf("%s-%s-%04d", $prefix, $year, $seq);
}

/**
 * Record action in activity_logs table
 */
function logActivity(?int $userId, string $action, string $details): void {
    try {
        $pdo = getDBConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $action, $details, $ip]);
    } catch (Exception $e) {
        // Suppress failure so core business transaction is not aborted
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Get count of materials currently at or below their reorder level
 */
function getLowStockCount(): int {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM materials WHERE quantity_on_hand <= reorder_level");
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Render Bootstrap Badge for Statuses
 */
function renderStatusBadge(string $status): string {
    $map = [
        // Job Orders
        'Pending'                   => 'bg-warning text-dark',
        'Materials Ready'           => 'bg-info text-dark',
        'In Fabrication'            => 'bg-primary',
        'Finishing'                 => 'bg-secondary',
        'Ready for Install/Delivery'=> 'bg-info text-white',
        'Completed'                 => 'bg-success',
        'Cancelled'                 => 'bg-danger',

        // Payments
        'Unpaid'                    => 'bg-danger',
        'Partial'                   => 'bg-warning text-dark',
        'Paid'                      => 'bg-success',

        // Quotations
        'Draft'                     => 'bg-secondary',
        'Sent'                      => 'bg-primary',
        'Approved'                  => 'bg-success',
        'Rejected'                  => 'bg-danger',
        'Expired'                   => 'bg-dark',

        // Customers / Users
        'Active'                    => 'bg-success',
        'Inactive'                  => 'bg-danger',

        // Inquiries
        'New'                       => 'bg-info text-dark',
        'Quoted'                    => 'bg-primary',
        'Declined'                  => 'bg-danger',
        'Closed'                    => 'bg-secondary'
    ];

    $badgeClass = $map[$status] ?? 'bg-secondary';
    return sprintf('<span class="badge %s px-2 py-1">%s</span>', $badgeClass, e($status));
}

/**
 * Combine structured address inputs (Purok, Street, Barangay, City/Municipality) into a single string
 */
function buildStructuredAddress(array $post, string $prefix = 'addr_', string $fallbackKey = 'address'): string {
    $parts = array_filter([
        sanitize($post[$prefix . 'purok'] ?? ''),
        sanitize($post[$prefix . 'street'] ?? ''),
        sanitize($post[$prefix . 'barangay'] ?? ''),
        sanitize($post[$prefix . 'city'] ?? '')
    ], static fn(string $v): bool => $v !== '');

    if (!empty($parts)) {
        return implode(', ', $parts);
    }

    return sanitize($post[$fallbackKey] ?? '');
}

/**
 * Parse a comma-separated address string into Purok, Street, Barangay, City/Municipality
 */
function parseAddressParts(?string $address): array {
    $result = ['purok' => '', 'street' => '', 'barangay' => '', 'city' => ''];
    if (empty($address)) {
        return $result;
    }

    $parts = array_values(array_filter(array_map('trim', explode(',', $address)), static fn(string $v): bool => $v !== ''));
    $count = count($parts);

    if ($count >= 4) {
        $result['purok']    = $parts[0];
        $result['street']   = $parts[1];
        $result['barangay'] = $parts[2];
        $result['city']     = implode(', ', array_slice($parts, 3));
    } elseif ($count === 3) {
        $result['purok']    = $parts[0];
        $result['barangay'] = $parts[1];
        $result['city']     = $parts[2];
    } elseif ($count === 2) {
        $result['barangay'] = $parts[0];
        $result['city']     = $parts[1];
    } elseif ($count === 1) {
        $result['street']   = $parts[0];
    }

    return $result;
}
