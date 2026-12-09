<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    require 'dbconnect.php';
    saveRecord(
        $conn,
        'INSERT INTO inventory (item_name, category, quantity, expiry_date, supplier_name, received_on, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [
            postValue('iname'),
            postValue('cat'),
            postValue('quantity'),
            postValue('expiry_date', true),
            postValue('sname'),
            postValue('date_received'),
            postValue('status'),
        ],
        'inventory.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Add inventory item | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Add inventory item</h1>
            <a class="back-link" href="inventory_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="inventory.php" method="post" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="iname">Item Name</label>
                <input type="text" id="iname" name="iname" required>
            </div>
            <div class="form-group">
                <label for="cat">Category</label>
                <select name="cat" id="cat" required>
                    <option value="" selected disabled>Select a category</option>
                    <option value="Medicine">Medicine</option>
                    <option value="Equipments">Equipments</option>
                    <option value="Antibiotics">Antibiotics</option>
                    <option value="Vaccine">Vaccine</option>
                    <option value="Disposables">Disposables</option>
                    <option value="First Aid">First Aid</option>
                </select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" name="quantity" id="quantity" required>
            </div>
            <div class="form-group">
                <label for="expiry_date">Expiry date <span class="optional">(optional)</span></label>
                <input type="date" name="expiry_date" id="expiry_date">
            </div>
            <div class="form-group">
                <label for="sname">Supplier Name</label>
                <input type="text" id="sname" name="sname" required>
            </div>
            <div class="form-group">
                <label for="date_received">Received On</label>
                <input type="date" name="date_received" id="date_received" required>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" required>
                    <option value="Available" selected>Available</option>
                    <option value="Low Stock">Low Stock</option>
                    <option value="Expired">Expired</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Add Item">
            </div>
        </form>
    </main>
</body>
</html>
