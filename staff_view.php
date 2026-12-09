<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'admin') {
    redirect('login.php', 302);
}
require 'dbconnect.php';

$filterField = 'role';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $id = recordId($_POST['staff_id'] ?? null);
    $status = postValue('status');
    if (!in_array($status, ['Available', 'On Leave'], true)) {
        http_response_code(422);
        exit('Invalid status.');
    }

    saveRecord($conn, 'UPDATE staffs SET status = ? WHERE staff_id = ?', [$status, $id], recordsUrl('staff_view.php', $filterField));
}

$filterOptions = ['Doctor', 'Nurse', 'Pharmacist', 'Receptionist', 'Cleaner'];
$filter = recordFilterValue($filterField);
$sql = 'SELECT staffs.*, EXISTS (SELECT 1 FROM staff_photos WHERE staff_photos.staff_id = staffs.staff_id) AS has_photo
        FROM staffs';
$result = $filter === ''
    ? $conn->query($sql)
    : $conn->execute_query($sql . ' WHERE role = ?', [$filter]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff records | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main list-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Staff records</h1>
            <a class="button button--primary" href="staff.php"><span aria-hidden="true">+</span> Add staff member</a>
        </header>
        <?php require 'record_filter.php'; ?>
        <div class="table-frame" tabindex="0" role="region" aria-label="Staff records table">
            <table class="records-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Name</th>
                        <th scope="col" role="columnheader">Role</th>
                        <th scope="col" role="columnheader">Department</th>
                        <th scope="col" role="columnheader">Contact</th>
                        <th scope="col" role="columnheader">Email</th>
                        <th scope="col" role="columnheader">Joined On</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach ($result as $row): ?>
                <tr role="row">
                    <td role="cell"><span class="cell-label" aria-hidden="true">ID</span><?php echo h($row['staff_id']);?></td>
                    <td role="cell" class="record-name"><span class="cell-label" aria-hidden="true">Name</span>
                        <span class="staff-identity">
                            <?php if ($row['has_photo']): ?>
                                <img class="staff-photo" src="staff_photo.php?staff_id=<?= h($row['staff_id']) ?>" alt="" loading="lazy">
                            <?php endif; ?>
                            <?= h($row['name']) ?>
                        </span>
                    </td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Role</span><?php echo h($row['role']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Department</span><?php echo h($row['department'] ?: '—');?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Contact</span><?php echo h($row['contact']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Email</span><?php echo h($row['email']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Joined On</span><?php echo h($row['joined']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Status</span>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="staff_id" value="<?php echo h($row['staff_id']); ?>">
                            <select name="status" aria-label="Status" onchange="this.form.submit()">
                                <option value="Available" <?php if($row['status'] == 'Available') echo 'selected'; ?>>Available</option>
                                <option value="On Leave" <?php if($row['status'] == 'On Leave') echo 'selected'; ?>>On Leave</option>
                            </select>
                        </form>
                    </td>
                    <td role="cell" class="actions-cell"><span class="cell-label" aria-hidden="true">Actions</span>
                        <div class="cell-actions">
                            <a class="edit" href="updt_staff.php?staff_id=<?php echo h($row['staff_id']); ?>">Edit</a>
                            <form method="post" action="delete_staff.php" onsubmit="return confirm('Delete this staff record?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="staff_id" value="<?= h($row['staff_id']) ?>">
                                <button type="submit" class="delete">Delete</button>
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
