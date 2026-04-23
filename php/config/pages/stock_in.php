<?php
$database = new Database();
$db = $database->getConnection();

// Get products for dropdown
$stmt = $db->query("SELECT id, product_code, product_name FROM products ORDER BY product_name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock_in'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $unit_price = $_POST['unit_price'];
    $total_amount = $quantity * $unit_price;
    $supplier = $_POST['supplier'];
    $invoice_no = $_POST['invoice_no'];
    $remarks = $_POST['remarks'];
    $transaction_date = $_POST['transaction_date'];
    
    $stmt = $db->prepare("
        INSERT INTO stock_in (product_id, quantity, unit_price, total_amount, supplier, invoice_no, remarks, transaction_date) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$product_id, $quantity, $unit_price, $total_amount, $supplier, $invoice_no, $remarks, $transaction_date])) {
        // Update current stock
        $update = $db->prepare("UPDATE products SET current_stock = current_stock + ? WHERE id = ?");
        $update->execute([$quantity, $product_id]);
        $success = "Stock added successfully!";
    } else {
        $error = "Error adding stock!";
    }
}
?>

<div class="stock-in">
    <h2>Stock In</h2>
    
    <?php if(isset($success)): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="stock-form">
        <div class="form-group">
            <label>Product:</label>
            <select name="product_id" required>
                <option value="">Select Product</option>
                <?php foreach($products as $product): ?>
                    <option value="<?php echo $product['id']; ?>">
                        <?php echo $product['product_code'] . ' - ' . $product['product_name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Quantity:</label>
            <input type="number" name="quantity" required min="1">
        </div>
        
        <div class="form-group">
            <label>Unit Price ($):</label>
            <input type="number" step="0.01" name="unit_price" required>
        </div>
        
        <div class="form-group">
            <label>Supplier:</label>
            <input type="text" name="supplier">
        </div>
        
        <div class="form-group">
            <label>Invoice No:</label>
            <input type="text" name="invoice_no">
        </div>
        
        <div class="form-group">
            <label>Transaction Date:</label>
            <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        
        <div class="form-group">
            <label>Remarks:</label>
            <textarea name="remarks" rows="3"></textarea>
        </div>
        
        <button type="submit" name="add_stock_in" class="btn-submit">Add Stock</button>
    </form>
</div>
