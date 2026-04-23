<?php
$database = new Database();
$db = $database->getConnection();

// Get total products
$stmt = $db->query("SELECT COUNT(*) as total FROM products");
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get total stock value
$stmt = $db->query("SELECT SUM(quantity * unit_price) as total_value FROM stock_in");
$total_stock_in = $stmt->fetch(PDO::FETCH_ASSOC)['total_value'] ?? 0;

$stmt = $db->query("SELECT SUM(quantity * unit_price) as total_value FROM stock_out");
$total_stock_out = $stmt->fetch(PDO::FETCH_ASSOC)['total_value'] ?? 0;

// Get low stock products (less than 10)
$stmt = $db->query("SELECT * FROM products WHERE current_stock < 10 ORDER BY current_stock ASC LIMIT 5");
$low_stock = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent transactions
$stmt = $db->query("
    SELECT 'IN' as type, si.*, p.product_name 
    FROM stock_in si 
    JOIN products p ON si.product_id = p.id 
    ORDER BY si.created_at DESC LIMIT 5
");
$recent_in = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->query("
    SELECT 'OUT' as type, so.*, p.product_name 
    FROM stock_out so 
    JOIN products p ON so.product_id = p.id 
    ORDER BY so.created_at DESC LIMIT 5
");
$recent_out = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="dashboard">
    <h2>Dashboard</h2>
    
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Products</h3>
            <div class="stat-value"><?php echo $total_products; ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Stock In Value</h3>
            <div class="stat-value">$<?php echo number_format($total_stock_in, 2); ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Stock Out Value</h3>
            <div class="stat-value">$<?php echo number_format($total_stock_out, 2); ?></div>
        </div>
        <div class="stat-card">
            <h3>Net Stock Value</h3>
            <div class="stat-value">$<?php echo number_format($total_stock_in - $total_stock_out, 2); ?></div>
        </div>
    </div>

    <div class="alert-section">
        <h3>Low Stock Alert</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product Code</th>
                    <th>Product Name</th>
                    <th>Current Stock</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($low_stock as $product): ?>
                <tr>
                    <td><?php echo $product['product_code']; ?></td>
                    <td><?php echo $product['product_name']; ?></td>
                    <td><?php echo $product['current_stock']; ?></td>
                    <td class="status-low">Low Stock</td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($low_stock)): ?>
                <tr><td colspan="4">No low stock products</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
