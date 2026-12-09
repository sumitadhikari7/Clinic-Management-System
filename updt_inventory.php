<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}

$id = recordId($_GET['item_id'] ?? null);
require 'dbconnect.php';

$row = $conn->execute_query('SELECT * FROM inventory WHERE item_id = ?', [$id])->fetch_assoc();
if (!$row) {
    http_response_code(404);
    exit('Record not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    saveRecord(
        $conn,
        'UPDATE inventory SET item_name = ?, category = ?, quantity = ?, expiry_date = ?, supplier_name = ?, received_on = ?, status = ? WHERE item_id = ?',
        [
            postValue('iname'),
            postValue('cat'),
            postValue('quantity'),
            postValue('expiry_date', true),
            postValue('sname'),
            postValue('date_received'),
            postValue('status'),
            $id,
        ],
        'inventory_view.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit inventory item | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Edit inventory item</h1>
            <a class="back-link" href="inventory_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="" method="post" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="iname">Item Name</label>
                <input type="text" id="iname" name="iname" value="<?php echo h($row['item_name']);?>" required>
            </div>
            <div class="form-group">
                <label for="cat">Category</label>
                <select name="cat" id="cat" required>
                    <option value="" disabled <?php if(empty($row['category'])) echo 'selected'; ?>>Select a category</option>
                    <option value="Medicine" <?php if($row['category']=='Medicine') echo 'selected';?>>Medicine</option>
                    <option value="Equipment" <?php if($row['category']=='Equipment') echo 'selected';?>>Equipment</option>
                    <option value="Equipments" <?php if($row['category']=='Equipments') echo 'selected';?>>Equipments</option>
                    <option value="Antibiotics" <?php if($row['category']=='Antibiotics') echo 'selected';?>>Antibiotics</option>
                    <option value="Vaccine" <?php if($row['category']=='Vaccine') echo 'selected';?>>Vaccine</option>
                    <option value="Disposables" <?php if($row['category']=='Disposables') echo 'selected';?>>Disposables</option>
                    <option value="First Aid" <?php if($row['category']=='First Aid') echo 'selected';?>>First Aid</option>
                </select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" name="quantity" id="quantity" value="<?php echo h($row['quantity']);?>" required>
            </div>
            <div class="form-group">
                <label for="expiry_date">Expiry date <span class="optional">(optional)</span></label>
                <input type="date" name="expiry_date" id="expiry_date" value="<?php echo h($row['expiry_date']);?>">
            </div>
            <div class="form-group">
                <label for="sname">Supplier Name</label>
                <input type="text" id="sname" name="sname" value="<?php echo h($row['supplier_name']);?>" required>
            </div>
            <div class="form-group">
                <label for="date_received">Received On</label>
                <input type="date" name="date_received" id="date_received" value="<?php echo h($row['received_on']);?>" required>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" required>
                    <option value="Available" <?php if(strcasecmp($row['status'], 'Available') === 0) echo 'selected';?>>Available</option>
                    <option value="Low Stock" <?php if($row['status']=='Low Stock') echo 'selected';?>>Low Stock</option>
                    <option value="Expired" <?php if($row['status']=='Expired') echo 'selected';?>>Expired</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Update Item" name="update">
            </div>
        </form>
    </main>
</body>
</html>
