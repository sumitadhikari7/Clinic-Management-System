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
    if (!in_array($status, ['cancelled', 'completed'], true)) {
        http_response_code(422);
        exit('Invalid status.');
    }

    $appointment = $conn->execute_query(
        'SELECT appointment_date, appointment_time FROM appointments WHERE appointment_id = ?',
        [$id]
    )->fetch_assoc();
    if (!$appointment) {
        http_response_code(404);
        exit('Appointment not found.');
    }

    require __DIR__ . '/bookings.php';
    $date = $appointment['appointment_date'];
    $time = $appointment['appointment_time'];
    try {
        saveAppointment(
            $conn,
            'UPDATE appointments SET status = ? WHERE appointment_id = ? AND appointment_date = ? AND appointment_time = ?',
            [$status, $id, $date, $time],
            $date,
            $time,
            $status,
            $id
        );
        redirect(recordsUrl('appoint_view.php', $filterField));
    } catch (BookingConflict $conflict) {
        http_response_code(409);
        $bookingError = $conflict->getMessage();
    }
}

$filterOptions = ['scheduled', 'completed', 'cancelled'];
$filter = recordFilterValue($filterField);
$sql = 'SELECT a.*, COALESCE(p.name, a.visitor_name) AS attendee_name, s.name AS doctor_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN staffs s ON a.doctor = s.staff_id';
$result = $filter === ''
    ? $conn->query($sql)
    : $conn->execute_query($sql . ' WHERE a.status = ?', [$filter]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Appointments | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main list-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Appointments</h1>
            <div class="page-heading__actions">
                <a class="button button--secondary" href="booking_review.php">Online bookings</a>
                <a class="button button--primary" href="appoint.php"><span aria-hidden="true">+</span> Schedule appointment</a>
            </div>
        </header>
        <?php if (isset($bookingError)): ?>
            <p class="form-alert booking-summary" role="alert"><?= h($bookingError) ?></p>
        <?php endif; ?>
        <?php require 'record_filter.php'; ?>
        <div class="table-frame" tabindex="0" role="region" aria-label="Appointments table">
            <table class="records-table" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID</th>
                        <th scope="col" role="columnheader">Name</th>
                        <th scope="col" role="columnheader">Doctor</th>
                        <th scope="col" role="columnheader">Date</th>
                        <th scope="col" role="columnheader">Time</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Actions</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach ($result as $row): ?>
                <tr role="row">
                    <td role="cell"><span class="cell-label" aria-hidden="true">ID</span><?php echo h($row['appointment_id']);?></td>
                    <td role="cell" class="record-name"><span class="cell-label" aria-hidden="true">Name</span><?= h($row['attendee_name']) ?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Doctor</span><?php echo h($row['doctor_name'] ?? 'Unassigned');?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Date</span><?php echo h($row['appointment_date']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Time</span><?php echo h($row['appointment_time']);?></td>
                    <td role="cell"><span class="cell-label" aria-hidden="true">Status</span><?= statusBadge($row['status']) ?></td>
                    <td role="cell" class="actions-cell"><span class="cell-label" aria-hidden="true">Actions</span>
                        <div class="cell-actions">
                            <a class="edit" href="updt_appoint.php?appointment_id=<?php echo h($row['appointment_id']); ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Cancel this appointment?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= h($row['appointment_id']) ?>">
                                <button type="submit" class="cancel" name="status" value="cancelled"
                                    <?= $row['status'] === 'cancelled' ? 'disabled' : '' ?>>Cancel</button>
                            </form>
                            <form method="post" onsubmit="return confirm('Mark this appointment as completed?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= h($row['appointment_id']) ?>">
                                <button type="submit" class="complete" name="status" value="completed"
                                    <?= $row['status'] === 'completed' ? 'disabled' : '' ?>>Complete</button>
                            </form>
                            <form method="post" action="delete_appoint.php" onsubmit="return confirm('Delete this appointment?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="appointment_id" value="<?= h($row['appointment_id']) ?>">
                                <button type="submit" class="delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($result->num_rows === 0): ?>
                    <tr role="row"><td class="empty-table" colspan="7" role="cell">No matching records.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
