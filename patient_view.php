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
    $id = recordId($_POST['id'] ?? null);
    $status = postValue('status');
    if (!in_array($status, ['discharged'], true)) {
        http_response_code(422);
        exit('Invalid status.');
    }

    saveRecord($conn, 'UPDATE patients SET status = ? WHERE id = ?', [$status, $id], recordsUrl('patient_view.php', $filterField));
}

$filterOptions = ['active', 'inactive', 'discharged', 'deceased'];
$filter = recordFilterValue($filterField);
$sql = 'SELECT * FROM patients';
$result = $filter === ''
    ? $conn->query($sql)
    : $conn->execute_query($sql . ' WHERE status = ?', [$filter]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Patient records | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main list-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Patient records</h1>
            <a class="button button--primary" href="patient.php"><span aria-hidden="true">+</span> Add patient</a>
        </header>
        <?php require 'record_filter.php'; ?>
        <div class="table-frame" tabindex="0" role="region" aria-label="Patient records table">
            <table class="records-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Full Name</th>
                        <th scope="col" role="columnheader">Age</th>
                        <th scope="col" role="columnheader">Gender</th>
                        <th scope="col" role="columnheader">Address</th>
                        <th scope="col" role="columnheader">Phone Number</th>
                        <th scope="col" role="columnheader">Visit Date</th>
                        <th scope="col" role="columnheader">Diagnosis</th>
                        <th scope="col" role="columnheader">Medication</th>
                        <th scope="col" role="columnheader">Follow-up Date</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach ($result as $row): ?>
                <tr role="row">
                    <td role="cell"><span class="cell-label" aria-hidden="true">ID</span><?php echo h($row['id']);?></td>
                    <td role="cell" class="record-name"><span class="cell-label" aria-hidden="true">Full Name</span><?php echo h($row['name']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Age</span><?php echo h($row['age']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Gender</span><?php echo h($row['gender']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Address</span><?php echo h($row['address']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Phone Number</span><?php echo h($row['phone']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Visit Date</span><?php echo h($row['visit_date']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Diagnosis</span><?php echo h($row['diagnosis']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Medication</span><?php echo h($row['medication']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Follow-up Date</span><?php echo h($row['followup_date'] ?: '—');?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Status</span><?= statusBadge($row['status']) ?></td>
                    <td role="cell" class="actions-cell"><span class="cell-label" aria-hidden="true">Actions</span>
                        <div class="cell-actions">
                            <a class="edit" href="updt_patient.php?id=<?php echo h($row['id']); ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Discharge this patient?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                                <button type="submit" class="discharge" name="status" value="discharged"
                                    <?= $row['status'] === 'discharged' ? 'disabled' : '' ?>>Discharge</button>
                            </form>
                            <form method="post" action="delete_patient.php" onsubmit="return confirm('Delete this patient record?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                                <button type="submit" class="delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($result->num_rows === 0): ?>
                    <tr role="row"><td class="empty-table" colspan="12" role="cell">No matching records.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
