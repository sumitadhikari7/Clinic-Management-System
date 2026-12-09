<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}
require 'dbconnect.php';

$filterField = 'status';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = recordId($_POST['item_id'] ?? null);
    $status = postValue('status');
    if (!in_array($status, ['Available', 'Low Stock', 'Expired'], true)) {
        http_response_code(422);
        exit('Invalid status.');
    }

    saveRecord($conn, 'UPDATE inventory SET status = ? WHERE item_id = ?', [$status, $id], recordsUrl('inventory_view.php', $filterField));
}

$filterOptions = ['Available', 'Low Stock', 'Expired'];
$filter = recordFilterValue($filterField);
$sql = 'SELECT * FROM inventory';
$result = $filter === ''
    ? $conn->query($sql)
    : $conn->execute_query($sql . ' WHERE status = ?', [$filter]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Inventory | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main list-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Inventory</h1>
            <a class="button button--primary" href="inventory.php"><span aria-hidden="true">+</span> Add item</a>
        </header>
        <?php require 'record_filter.php'; ?>
        <div class="table-frame" tabindex="0" role="region" aria-label="Inventory table">
            <table class="records-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Item Name</th>
                        <th scope="col" role="columnheader">Category</th>
                        <th scope="col" role="columnheader">Quantity</th>
                        <th scope="col" role="columnheader">Expiry Date</th>
                        <th scope="col" role="columnheader">Supplier Name</th>
                        <th scope="col" role="columnheader">Received On</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach ($result as $row): ?>
                <tr role="row">
                    <td role="cell"><span class="cell-label" aria-hidden="true">ID</span><?php echo h($row['item_id']);?></td>
                    <td role="cell" class="record-name"><span class="cell-label" aria-hidden="true">Item Name</span><?php echo h($row['item_name']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Category</span><?php echo h($row['category']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Quantity</span><?php echo h($row['quantity']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Expiry Date</span><?php echo h($row['expiry_date'] ?: '—');?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Supplier Name</span><?php echo h($row['supplier_name']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Received On</span><?php echo h($row['received_on']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Status</span>
                        <form action="" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="item_id" value="<?php echo h($row['item_id']);?>">
                            <select name="status" aria-label="Status" onchange="this.form.submit()" >
                                <option value="Available" <?php if(strcasecmp($row['status'], 'Available') === 0) echo 'selected';?>>Available</option>
                                <option value="Expired" <?php if($row['status']=='Expired') echo 'selected';?>>Expired</option>
                                <option value="Low Stock" <?php if($row['status']=='Low Stock') echo 'selected';?>>Low Stock</option>
                            </select>
                        </form>
                    </td>
                    <td role="cell" class="actions-cell"><span class="cell-label" aria-hidden="true">Actions</span>
                        <div class="cell-actions">
                            <a class="edit" href="updt_inventory.php?item_id=<?php echo h($row['item_id']); ?>">Edit</a>
                            <form method="post" action="delete_invent.php" onsubmit="return confirm('Delete this inventory item?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="item_id" value="<?= h($row['item_id']) ?>">
                                <button type="submit" class="dlt">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($result->num_rows === 0): ?>
                    <tr role="row"><td class="empty-table" colspan="9" role="cell">No matching records.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>

</html>
