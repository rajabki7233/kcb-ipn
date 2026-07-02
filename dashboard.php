<?php
// dashboard.php - Admin Dashboard
require_once 'config.php';

// Get all payments
$payments = getAllPayments(100);
$stats = getPaymentStats();
?>

<!DOCTYPE html>
<html>
<head>
    <title>KCB IPN - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { color: #333; margin-bottom: 20px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat-card .value { font-size: 28px; font-weight: bold; color: #007bff; }
        .stat-card .label { color: #666; font-size: 14px; margin-top: 5px; }
        .stat-card.orange .value { color: #ff9800; }
        .stat-card.green .value { color: #4CAF50; }
        .stat-card.purple .value { color: #9C27B0; }
        
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #007bff; color: white; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-received { background: #ff9800; color: white; }
        .status-processed { background: #4CAF50; color: white; }
        .status-failed { background: #f44336; color: white; }
        
        .refresh-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .refresh-btn:hover { background: #0056b3; }
        
        .filters {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filters input, .filters select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 KCB IPN - Admin Dashboard</h1>
        <button class="refresh-btn" onclick="location.reload()">🔄 Refresh</button>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="value"><?= $stats['total'] ?? 0 ?></div>
                <div class="label">Total Payments</div>
            </div>
            <div class="stat-card orange">
                <div class="value">KES <?= number_format($stats['total_amount'] ?? 0, 2) ?></div>
                <div class="label">Total Amount</div>
            </div>
            <div class="stat-card green">
                <div class="value"><?= $stats['today'] ?? 0 ?></div>
                <div class="label">Today's Payments</div>
            </div>
            <div class="stat-card purple">
                <div class="value">KES <?= number_format($stats['today_amount'] ?? 0, 2) ?></div>
                <div class="label">Today's Amount</div>
            </div>
        </div>
        
        <div class="filters">
            <input type="text" id="searchInput" placeholder="Search by ID, Phone, Name..." onkeyup="filterTable()">
            <select id="statusFilter" onchange="filterTable()">
                <option value="">All Status</option>
                <option value="received">Received</option>
                <option value="processed">Processed</option>
                <option value="failed">Failed</option>
            </select>
        </div>
        
        <div class="table-container">
            <table id="paymentsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Transaction ID</th>
                        <th>Amount</th>
                        <th>Phone</th>
                        <th>Name</th>
                        <th>Narration</th>
                        <th>Channel</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $index => $payment): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= htmlspecialchars($payment['transaction_id']) ?></strong></td>
                        <td>KES <?= number_format($payment['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($payment['debit_msisdn']) ?></td>
                        <td><?= htmlspecialchars($payment['first_name']) ?> <?= htmlspecialchars($payment['last_name']) ?></td>
                        <td><?= htmlspecialchars($payment['narration']) ?></td>
                        <td><?= htmlspecialchars($payment['channel_code']) ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($payment['created_at'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= $payment['status'] ?>">
                                <?= strtoupper($payment['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px; color: #999;">
                            No payments recorded yet
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function filterTable() {
            const input = document.getElementById('searchInput');
            const status = document.getElementById('statusFilter');
            const filter = input.value.toLowerCase();
            const statusFilter = status.value.toLowerCase();
            const table = document.getElementById('paymentsTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent.toLowerCase();
                const statusCell = row.getElementsByTagName('td')[8];
                const statusText = statusCell ? statusCell.textContent.toLowerCase().trim() : '';
                
                const matchesSearch = text.includes(filter);
                const matchesStatus = statusFilter === '' || statusText.includes(statusFilter);
                
                row.style.display = matchesSearch && matchesStatus ? '' : 'none';
            }
        }
    </script>
</body>
</html>