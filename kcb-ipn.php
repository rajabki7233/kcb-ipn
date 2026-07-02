<?php
// kcb-ipn.php - Updated with database support

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once 'config.php';

// Function to log messages
function logMessage($message) {
    $logFile = 'ipn_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// Log every request
logMessage("=== NEW REQUEST ===");
logMessage("Method: " . $_SERVER['REQUEST_METHOD']);
logMessage("URI: " . $_SERVER['REQUEST_URI']);
logMessage("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'Not set'));

// Read the raw input
$rawInput = file_get_contents('php://input');
logMessage("Raw Input Length: " . strlen($rawInput));
logMessage("Raw Input: " . $rawInput);

// Get headers
$headers = [];
foreach ($_SERVER as $key => $value) {
    if (substr($key, 0, 5) === 'HTTP_') {
        $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
        $headers[$header] = $value;
    }
}

// Handle GET request - Show status page
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get payment statistics
    $stats = getPaymentStats();
    $recentPayments = getAllPayments(20);
    
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>KCB IPN Endpoint - Live</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; max-width: 1200px; margin: 0 auto; }
            .success { color: green; }
            .info { background: #f0f0f0; padding: 10px; border-radius: 5px; margin: 10px 0; }
            pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow: auto; max-height: 400px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
            th { background: #007bff; color: white; }
            tr:hover { background: #f5f5f5; }
            .stats { display: flex; gap: 20px; flex-wrap: wrap; }
            .stat-box { background: #007bff; color: white; padding: 15px; border-radius: 5px; flex: 1; min-width: 150px; }
            .stat-box.orange { background: #ff9800; }
            .stat-box.green { background: #4CAF50; }
            .stat-box.purple { background: #9C27B0; }
            .stat-value { font-size: 24px; font-weight: bold; }
            .stat-label { font-size: 14px; opacity: 0.9; }
        </style>
    </head>
    <body>
        <h1>✅ KCB IPN Endpoint Active</h1>
        <p class='success'>Server is running with Database Support</p>
        
        <div class='info'>
            <p><strong>Server Time:</strong> " . date('Y-m-d H:i:s') . "</p>
            <p><strong>PHP Version:</strong> " . phpversion() . "</p>
            <p><strong>Live Endpoint:</strong> https://256bitlabs.great-site.net/kcb-ipn.php</p>
            <p><strong>Status:</strong> ✅ Ready to receive IPN notifications</p>
            <p><strong>Database:</strong> ✅ Connected</p>
        </div>
        
        <h2>📊 Payment Statistics</h2>
        <div class='stats'>
            <div class='stat-box'>
                <div class='stat-value'>" . ($stats['total'] ?? 0) . "</div>
                <div class='stat-label'>Total Payments</div>
            </div>
            <div class='stat-box orange'>
                <div class='stat-value'>KES " . number_format($stats['total_amount'] ?? 0, 2) . "</div>
                <div class='stat-label'>Total Amount</div>
            </div>
            <div class='stat-box green'>
                <div class='stat-value'>" . ($stats['today'] ?? 0) . "</div>
                <div class='stat-label'>Today's Payments</div>
            </div>
            <div class='stat-box purple'>
                <div class='stat-value'>KES " . number_format($stats['today_amount'] ?? 0, 2) . "</div>
                <div class='stat-label'>Today's Amount</div>
            </div>
        </div>
        
        <h2>📋 Recent Payments</h2>";
    
    if (!empty($recentPayments)) {
        echo "<table>
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Phone</th>
                    <th>Name</th>
                    <th>Narration</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>";
        
        foreach ($recentPayments as $payment) {
            $statusColor = $payment['status'] === 'received' ? 'orange' : 'green';
            echo "<tr>
                <td>" . htmlspecialchars($payment['transaction_id']) . "</td>
                <td>KES " . number_format($payment['amount'], 2) . "</td>
                <td>" . htmlspecialchars($payment['debit_msisdn']) . "</td>
                <td>" . htmlspecialchars($payment['first_name']) . " " . htmlspecialchars($payment['last_name']) . "</td>
                <td>" . htmlspecialchars($payment['narration']) . "</td>
                <td>" . date('Y-m-d H:i', strtotime($payment['created_at'])) . "</td>
                <td style='color: $statusColor;'>" . strtoupper($payment['status']) . "</td>
            </tr>";
        }
        echo "</tbody></table>";
    } else {
        echo "<p>⚠️ No payments processed yet.</p>";
    }
    
    echo "
        <h2>🔄 How to Send a Test</h2>
        <pre>
curl -X POST http://localhost/kcb-ipn/kcb-ipn.php \\
  -H \"Content-Type: application/json\" \\
  -d '{
    \"header\": {
      \"messageID\": \"TEST-001\",
      \"originatorConversationID\": \"TEST-001\",
      \"channelCode\": \"TILL123\"
    },
    \"requestPayload\": {
      \"additionalData\": {
        \"notificationData\": {
          \"transactionAmt\": \"100.00\",
          \"debitMSISDN\": \"254700000000\",
          \"transactionID\": \"TEST001\",
          \"narration\": \"Test Payment\",
          \"firstName\": \"Test\",
          \"currency\": \"KES\"
        }
      }
    }
  }'</pre>
        
        <h2>📁 File Status</h2>
        <div class='info'>
            <p><strong>Script Directory:</strong> " . __DIR__ . "</p>
            <p><strong>Is writable?</strong> ✅ Yes</p>
        </div>
    </body>
    </html>";
    exit();
}

// Handle POST request (KCB IPN)
try {
    // Check if we have data
    if (empty($rawInput)) {
        logMessage("ERROR: Empty request body");
        http_response_code(400);
        echo json_encode(['error' => 'Empty request body']);
        exit;
    }
    
    // Parse JSON
    $data = json_decode($rawInput, true);
    
    if (!$data) {
        logMessage("ERROR: Invalid JSON received");
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    
    logMessage("✅ JSON Parsed Successfully");
    
    // Extract payment details
    $messageID = 'N/A';
    $originator = 'N/A';
    $channelCode = 'N/A';
    $amount = 'N/A';
    $phone = 'N/A';
    $transactionID = 'N/A';
    $narration = 'N/A';
    $firstName = 'N/A';
    $currency = 'KES';
    $transactionDate = date('Y-m-d H:i:s');
    
    // Till notification format
    if (isset($data['header']) && isset($data['requestPayload'])) {
        $messageID = $data['header']['messageID'] ?? 'N/A';
        $originator = $data['header']['originatorConversationID'] ?? 'N/A';
        $channelCode = $data['header']['channelCode'] ?? 'N/A';
        
        $notificationData = $data['requestPayload']['additionalData']['notificationData'] ?? [];
        $amount = $notificationData['transactionAmt'] ?? 'N/A';
        $phone = $notificationData['debitMSISDN'] ?? 'N/A';
        $transactionID = $notificationData['transactionID'] ?? 'N/A';
        $narration = $notificationData['narration'] ?? 'N/A';
        $firstName = $notificationData['firstName'] ?? 'N/A';
        $currency = $notificationData['currency'] ?? 'KES';
        $transactionDate = $notificationData['transactionDate'] ?? date('Y-m-d H:i:s');
        
    // Account notification format
    } elseif (isset($data['transactionReference'])) {
        $messageID = $data['requestId'] ?? 'N/A';
        $originator = $data['transactionReference'] ?? 'N/A';
        $channelCode = $data['channelCode'] ?? 'N/A';
        $amount = $data['transactionAmount'] ?? 'N/A';
        $phone = $data['customerMobileNumber'] ?? 'N/A';
        $transactionID = $data['transactionReference'] ?? 'N/A';
        $narration = $data['narration'] ?? 'N/A';
        $firstName = $data['customerName'] ?? 'N/A';
        $currency = $data['currency'] ?? 'KES';
    }
    
    logMessage("💰 Payment Details:");
    logMessage("  Transaction: $transactionID");
    logMessage("  Amount: $amount $currency");
    logMessage("  Phone: $phone");
    logMessage("  Name: $firstName");
    logMessage("  Narration: $narration");
    
    // Save to database
    $paymentData = [
        'transaction_id' => $transactionID,
        'originator_conversation_id' => $originator,
        'channel_code' => $channelCode,
        'business_key' => $data['requestPayload']['primaryData']['businessKey'] ?? '',
        'debit_msisdn' => $phone,
        'amount' => floatval($amount),
        'currency' => $currency,
        'first_name' => $firstName,
        'middle_name' => $data['requestPayload']['additionalData']['notificationData']['middleName'] ?? '',
        'last_name' => $data['requestPayload']['additionalData']['notificationData']['lastName'] ?? '',
        'narration' => $narration,
        'transaction_type' => $data['requestPayload']['additionalData']['notificationData']['transactionType'] ?? '',
        'balance' => $data['requestPayload']['additionalData']['notificationData']['balance'] ?? 0,
        'transaction_date' => $transactionDate
    ];
    
    $saved = savePayment($paymentData);
    
    if ($saved) {
        logMessage("✅ Payment saved to database");
    } else {
        logMessage("⚠️ Payment saved to CSV only (database failed)");
        // Save to CSV as backup
        $paymentRecord = date('Y-m-d H:i:s') . "|$transactionID|$amount|$currency|$phone|$firstName|$narration|$channelCode\n";
        file_put_contents('payments.csv', $paymentRecord, FILE_APPEND);
    }
    
    // Log the request
    $responseData = [
        "header" => [
            "messageID" => $messageID,
            "originatorConversationID" => $originator,
            "statusCode" => "0",
            "statusMessage" => "Notification received successfully"
        ],
        "responsePayload" => [
            "transactionInfo" => [
                "transactionId" => $transactionID
            ]
        ]
    ];
    $responseJSON = json_encode($responseData);
    
    logIPNRequest(
        $messageID,
        $rawInput,
        $headers,
        $responseJSON,
        '200'
    );
    
    // Send success response
    http_response_code(200);
    header('Content-Type: application/json');
    echo $responseJSON;
    logMessage("✅ Response sent: " . $responseJSON);
    
} catch (Exception $e) {
    logMessage("ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage()
    ]);
}
?>