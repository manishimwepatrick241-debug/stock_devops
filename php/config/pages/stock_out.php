<?php
$database = new Database();
$db = $database->getConnection();

// Get products for dropdown
$stmt = $db->query("SELECT id, product_code, product_name, current_stock FROM products ORDER BY product_name");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock_out'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $unit_price = $_POST['unit_price'];
    $total_amount = $quantity * $unit_price;
    $customer_name = $_POST['customer_name'];
    $invoice_no = $_POST['invoice_no'];
    $remarks = $_POST['remarks'];
    $transaction_date = $_POST['transaction_date'];
    
    // Check if enough stock is available
    $check = $db->prepare("SELECT current_stock FROM products WHERE id = ?");
    $check->execute([$product_id]);
    $current = $check->fetch(PDO::FETCH_ASSOC);
    
    if ($current['current_stock'] >= $quantity) {
        $stmt = $db->prepare("
            INSERT INTO stock_out (product_id, quantity, unit_price, total_amount, customer_name, invoice_no, remarks, transaction_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$product_id, $quantity, $unit_price, $total_amount, $customer_name, $invoice_no, $remarks, $transaction_date])) {
            // Update current stock
            $update = $db->prepare("UPDATE products SET current_stock = current_stock - ? WHERE id = ?");
            $update->execute([$quantity, $product_id]);
            $success = "Stock out recorded successfully!";
        } else {
            $error = "Error recording stock out!";
        }
    } else {
        $error = "Insufficient stock! Available: " . $current['current_stock'];
    }
}
?>

<div class="stock-out">
    <h2>Stock Out</h2>
    
    <?php if(isset($success)): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="stock-form" id="stockOutForm">
        <div class="form-group">
            <label>Product:</label>
            <select name="product_id" id="product_id" required onchange="updateMaxStock()">
                <option value="">Select Product</option>
                <?php foreach($products as $product): ?>
                    <option value="<?php echo $product['id']; ?>" data-stock="<?php echo $product['current_stock']; ?>">
                        <?php echo $product['product_code'] . ' - ' . $product['product_name'] . ' (Stock: ' . $product['current_stock'] . ')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Quantity:</label>
            <input type="number" name="quantity" id="quantity" required min="1" onchange="validateQuantity()">
            <span id="stock_warning" class="warning"></span>
        </div>
        
        <div class="form-group">
            <label>Unit Price ($):</label>
            <input type="number" step="0.01" name="unit_price" required>
        </div>
        
        <div class="form-group">
            <label>Customer Name:</label>
            <input type="text" name="customer_name">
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
        
        <button type="submit" name="add_stock_out" class="btn-submit">Record Stock Out</button>
    </form>
</div>

<script>
function updateMaxStock() {
    const select = document.getElementById('product_id');
    const selectedOption = select.options[select.selectedIndex];
    const maxStock = selectedOption.getAttribute('data-stock');
    const quantityInput = document.getElementById('quantity');
    quantityInput.max = maxStock;
}

function validateQuantity() {
    const quantity = parseInt(document.getElementById('quantity').value);
    const select = document.getElementById('product_id');
    const selectedOption = select.options[select.selectedIndex];
    const maxStock = parseInt(selectedOption.getAttribute('data-stock'));
    const warning = document.getElementById('stock_warning');
    
    if (quantity > maxStock) {
        warning.innerHTML = 'Warning: Quantity exceeds available stock!';
        warning.style.color = 'red';
    } else {
        warning.innerHTML = '';
    }
}
</script>
