<?php
// config.php - Database configuration

define('DB_HOST', 'localhost');
define('DB_NAME', 'kcb_ipn');
define('DB_USER', 'root');
define('DB_PASS', '');

// Payment status constants
define('PAYMENT_STATUS_RECEIVED', 'received');
define('PAYMENT_STATUS_PROCESSED', 'processed');
define('PAYMENT_STATUS_FAILED', 'failed');

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Function to get database connection
function getDB() {
    global $pdo;
    return $pdo;
}

// Function to save payment
function savePayment($data) {
    try {
        $pdo = getDB();
        
        // Extract payment data
        $transactionID = $data['transaction_id'] ?? '';
        $originator = $data['originator_conversation_id'] ?? '';
        $channelCode = $data['channel_code'] ?? '';
        $businessKey = $data['business_key'] ?? '';
        $phone = $data['debit_msisdn'] ?? '';
        $amount = $data['amount'] ?? 0;
        $currency = $data['currency'] ?? 'KES';
        $firstName = $data['first_name'] ?? '';
        $middleName = $data['middle_name'] ?? '';
        $lastName = $data['last_name'] ?? '';
        $narration = $data['narration'] ?? '';
        $transactionType = $data['transaction_type'] ?? '';
        $balance = $data['balance'] ?? 0;
        $transactionDate = $data['transaction_date'] ?? date('Y-m-d H:i:s');
        
        // Convert transaction date to proper format
        if (is_string($transactionDate)) {
            $transactionDate = date('Y-m-d H:i:s', strtotime($transactionDate));
        }
        
        // Insert into database
        $sql = "INSERT INTO payments (
            transaction_id, originator_conversation_id, channel_code,
            business_key, debit_msisdn, amount, currency,
            first_name, middle_name, last_name, narration,
            transaction_type, balance, transaction_date, status
        ) VALUES (
            :transaction_id, :originator_conversation_id, :channel_code,
            :business_key, :debit_msisdn, :amount, :currency,
            :first_name, :middle_name, :last_name, :narration,
            :transaction_type, :balance, :transaction_date, :status
        ) ON DUPLICATE KEY UPDATE
            amount = VALUES(amount),
            status = VALUES(status),
            updated_at = CURRENT_TIMESTAMP";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':transaction_id' => $transactionID,
            ':originator_conversation_id' => $originator,
            ':channel_code' => $channelCode,
            ':business_key' => $businessKey,
            ':debit_msisdn' => $phone,
            ':amount' => $amount,
            ':currency' => $currency,
            ':first_name' => $firstName,
            ':middle_name' => $middleName,
            ':last_name' => $lastName,
            ':narration' => $narration,
            ':transaction_type' => $transactionType,
            ':balance' => $balance,
            ':transaction_date' => $transactionDate,
            ':status' => PAYMENT_STATUS_RECEIVED
        ]);
        
        return $pdo->lastInsertId();
        
    } catch (PDOException $e) {
        error_log("Database save error: " . $e->getMessage());
        return false;
    }
}

// Function to log IPN request
function logIPNRequest($messageID, $rawPayload, $headers, $response, $statusCode) {
    try {
        $pdo = getDB();
        
        $sql = "INSERT INTO ipn_logs (
            message_id, raw_payload, headers, response, 
            ip_address, status_code
        ) VALUES (
            :message_id, :raw_payload, :headers, :response,
            :ip_address, :status_code
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':message_id' => $messageID,
            ':raw_payload' => $rawPayload,
            ':headers' => json_encode($headers),
            ':response' => $response,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':status_code' => $statusCode
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Log save error: " . $e->getMessage());
        return false;
    }
}

// Function to get payment by transaction ID
function getPayment($transactionID) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE transaction_id = ?");
        $stmt->execute([$transactionID]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get payment error: " . $e->getMessage());
        return null;
    }
}

// Function to update payment status
function updatePaymentStatus($transactionID, $status) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE transaction_id = ?");
        $stmt->execute([$status, $transactionID]);
        return true;
    } catch (PDOException $e) {
        error_log("Update status error: " . $e->getMessage());
        return false;
    }
}

// Function to get all payments
function getAllPayments($limit = 100) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM payments ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get all payments error: " . $e->getMessage());
        return [];
    }
}

// Function to get payment statistics
function getPaymentStats() {
    try {
        $pdo = getDB();
        $stats = [];
        
        // Total payments
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM payments");
        $stats['total'] = $stmt->fetch()['total'];
        
        // Total amount
        $stmt = $pdo->query("SELECT SUM(amount) as total_amount FROM payments");
        $stats['total_amount'] = $stmt->fetch()['total_amount'] ?? 0;
        
        // Today's payments
        $stmt = $pdo->query("SELECT COUNT(*) as today, SUM(amount) as today_amount 
                             FROM payments 
                             WHERE DATE(created_at) = CURDATE()");
        $result = $stmt->fetch();
        $stats['today'] = $result['today'] ?? 0;
        $stats['today_amount'] = $result['today_amount'] ?? 0;
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Get stats error: " . $e->getMessage());
        return [];
    }
}
?>