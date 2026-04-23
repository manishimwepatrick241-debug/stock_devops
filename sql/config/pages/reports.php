<?php
$database = new Database();
$db = $database->getConnection();

$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'daily';
$report_data = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $date = $_POST['date'];
    
    switch($report_type) {
        case 'daily':
            // Daily report
            $stmt = $db->prepare("
                SELECT 'IN' as type, si.*, p.product_name, p.product_code 
                FROM stock_in si 
                JOIN products p ON si.product_id = p.id 
                WHERE si.transaction_date = ?
                UNION ALL
                SELECT 'OUT' as type, so.*, p.product_name, p.product_code 
                FROM stock_out so 
                JOIN products p ON so.product_id = p.id 
                WHERE so.transaction_date = ?
                ORDER BY created_at
            ");
            $stmt->execute([$date, $date]);
            $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get summary
            $stmt = $db->prepare("
                SELECT 
                    (SELECT SUM(quantity * unit_price) FROM stock_in WHERE transaction_date = ?) as total_in,
                    (SELECT SUM(quantity * unit_price) FROM stock_out WHERE transaction_date = ?) as total_out
            ");
            $stmt->execute([$date, $date]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            break;
            
        case 'monthly':
            $year = substr($date, 0, 4);
            $month = substr($date, 5, 2);
            $stmt = $db->prepare("
                SELECT 
                    DATE(transaction_date) as trans_date,
                    COUNT(DISTINCT id) as transaction_count,
                    SUM(quantity * unit_price) as total_value
                FROM stock_in 
                WHERE YEAR(transaction_date) = ? AND MONTH(transaction_date) = ?
                GROUP BY DATE(transaction_date)
            ");
            $stmt->execute([$year, $month]);
            $monthly_in = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $db->prepare("
                SELECT 
                    DATE(transaction_date) as trans_date,
                    COUNT(DISTINCT id) as transaction_count,
                    SUM(quantity * unit_price) as total_value
                FROM stock_out 
                WHERE YEAR(transaction_date) = ? AND MONTH(transaction_date) = ?
                GROUP BY DATE(transaction_date)
            ");
            $stmt->execute([$year, $month]);
            $monthly_out = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $report_data = ['in' => $monthly_in, 'out' => $monthly_out];
            break;
            
        case 'yearly':
            $year = $date;
            $stmt = $db->prepare("
                SELECT 
                    MONTH(transaction_date) as month,
                    COUNT(DISTINCT id) as transaction_count,
                    SUM(quantity * unit_price) as total_value
                FROM stock_in 
                WHERE YEAR(transaction_date) = ?
                GROUP BY MONTH(transaction_date)
                ORDER BY month
            ");
            $stmt->execute([$year]);
            $yearly_in = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $db->prepare("
                SELECT 
                    MONTH(transaction_date) as month,
                    COUNT(DISTINCT id) as transaction_count,
                    SUM(quantity * unit_price) as total_value
                FROM stock_out 
                WHERE YEAR(transaction_date) = ?
                GROUP BY MONTH(transaction_date)
                ORDER BY month
            ");
            $stmt->execute([$year]);
            $yearly_out = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $report_data = ['in' => $yearly_in, 'out' => $yearly_out];
            break;
    }
}
?>

<div class="reports">
    <h2>Reports</h2>
    
    <form method="POST" class="report-form">
        <div class="form-group">
            <label>Report Type:</label>
            <select name="report_type" id="report_type" onchange="updateDateInput()">
                <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                <option value="yearly" <?php echo $report_type == 'yearly' ? 'selected' : ''; ?>>Yearly Report</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Date:</label>
            <input type="date" name="date" id="date" required>
        </div>
        
        <button type="submit" name="generate_report" class="btn-submit">Generate Report</button>
    </form>
    
    <?php if($report_data !== null): ?>
        <div class="report-output">
            <h3><?php echo ucfirst($report_type); ?> Report</h3>
            
            <?php if($report_type == 'daily'): ?>
                <div class="summary">
                    <p>Total Stock In: $<?php echo number_format($summary['total_in'] ?? 0, 2); ?></p>
                    <p>Total Stock Out: $<?php echo number_format($summary['total_out'] ?? 0, 2); ?></p>
                    <p>Net Movement: $<?php echo number_format(($summary['total_in'] ?? 0) - ($summary['total_out'] ?? 0), 2); ?></p>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total</th>
                            <th>Party</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($report_data as $transaction): ?>
                        <tr>
                            <td class="type-<?php echo strtolower($transaction['type']); ?>">
                                <?php echo $transaction['type']; ?>
                            </td>
                            <td><?php echo $transaction['product_name']; ?></td>
                            <td><?php echo $transaction['quantity']; ?></td>
                            <td>$<?php echo number_format($transaction['unit_price'], 2); ?></td>
                            <td>$<?php echo number_format($transaction['total_amount'], 2); ?></td>
                            <td>
                                <?php echo $transaction['type'] == 'IN' ? $transaction['supplier'] : $transaction['customer_name']; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
            <?php elseif($report_type == 'monthly'): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Stock In Count</th>
                            <th>Stock In Value</th>
                            <th>Stock Out Count</th>
                            <th>Stock Out Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $dates = array_unique(array_merge(
                            array_column($report_data['in'], 'trans_date'),
                            array_column($report_data['out'], 'trans_date')
                        ));
                        sort($dates);
                        
                        foreach($dates as $date):
                            $in_data = array_filter($report_data['in'], function($item) use ($date) {
                                return $item['trans_date'] == $date;
                            });
                            $out_data = array_filter($report_data['out'], function($item) use ($date) {
                                return $item['trans_date'] == $date;
                            });
                            $in = reset($in_data);
                            $out = reset($out_data);
                        ?>
                        <tr>
                            <td><?php echo $date; ?></td>
                            <td><?php echo $in ? $in['transaction_count'] : 0; ?></td>
                            <td>$<?php echo number_format($in ? $in['total_value'] : 0, 2); ?></td>
                            <td><?php echo $out ? $out['transaction_count'] : 0; ?></td>
                            <td>$<?php echo number_format($out ? $out['total_value'] : 0, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
            <?php elseif($report_type == 'yearly'): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Stock In Count</th>
                            <th>Stock In Value</th>
                            <th>Stock Out Count</th>
                            <th>Stock Out Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $months = range(1, 12);
                        foreach($months as $month):
                            $in_data = array_filter($report_data['in'], function($item) use ($month) {
                                return $item['month'] == $month;
                            });
                            $out_data = array_filter($report_data['out'], function($item) use ($month) {
                                return $item['month'] == $month;
                            });
                            $in = reset($in_data);
                            $out = reset($out_data);
                        ?>
                        <tr>
                            <td><?php echo date('F', mktime(0, 0, 0, $month, 1)); ?></td>
                            <td><?php echo $in ? $in['transaction_count'] : 0; ?></td>
                            <td>$<?php echo number_format($in ? $in['total_value'] : 0, 2); ?></td>
                            <td><?php echo $out ? $out['transaction_count'] : 0; ?></td>
                            <td>$<?php echo number_format($out ? $out['total_value'] : 0, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function updateDateInput() {
    const type = document.getElementById('report_type').value;
    const dateInput = document.getElementById('date');
    const today = new Date().toISOString().split('T')[0];
    
    if (type === 'daily') {
        dateInput.type = 'date';
        dateInput.value = today;
    } else if (type === 'monthly') {
        dateInput.type = 'month';
        dateInput.value = today.substring(0, 7);
    } else if (type === 'yearly') {
        dateInput.type = 'number';
        dateInput.placeholder = 'Enter Year (e.g., 2024)';
        dateInput.value = new Date().getFullYear();
        dateInput.min = '2000';
        dateInput.max = '2100';
    }
}
updateDateInput();
</script>