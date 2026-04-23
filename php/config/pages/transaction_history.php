<?php
$database = new Database();
$db = $database->getConnection();
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

$page = isset($_GET['page_num']) ? $_GET['page_num'] : 1;
$limit = (int) 20;
$offset = (int) (($page - 1) * $limit);

// Get total count
$stmt = $db->query("
    SELECT COUNT(*) as total FROM (
        SELECT id FROM stock_in 
        UNION ALL 
        SELECT id FROM stock_out
    ) as combined
");
$total_records = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $limit);

// Get paginated transactions
$stmt = $db->prepare("
    (SELECT 'IN' as type, si.*, p.product_name, p.product_code 
     FROM stock_in si 
     JOIN products p ON si.product_id = p.id)
    UNION ALL
    (SELECT 'OUT' as type, so.*, p.product_name, p.product_code 
     FROM stock_out so 
     JOIN products p ON so.product_id = p.id)
    ORDER BY transaction_date DESC, created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([(int)$limit, (int)$offset]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="transaction-history">
    <h2>Transaction History</h2>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total Amount</th>
                <th>Party</th>
                <th>Invoice No</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($transactions as $transaction): ?>
            <tr>
                <td><?php echo $transaction['transaction_date']; ?></td>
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
                <td><?php echo $transaction['invoice_no']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=transaction_history&page_num=<?php echo $i; ?>" 
                   class="<?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
