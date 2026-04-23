<?php
session_start();
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management System</title>
    <link rel="stylesheet" href="config/pages/assets/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Stock Management System</h1>
            <nav>
                <a href="index.php?page=dashboard">Dashboard</a>
                <a href="index.php?page=stock_in">Stock In</a>
                <a href="index.php?page=stock_out">Stock Out</a>
                <a href="index.php?page=reports">Reports</a>
                <a href="index.php?page=transaction_history">Transactions</a>
            </nav>
        </header>
        <main>
            <?php
            $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
            $allowed_pages = ['dashboard', 'stock_in', 'stock_out', 'reports', 'transaction_history'];
            
            if (in_array($page, $allowed_pages)) {
                include "config/pages/{$page}.php";
            } else {
                include "config/pages/dashboard.php";
            }
            ?>
        </main>
    </div>
</body>
</html>
