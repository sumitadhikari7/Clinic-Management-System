<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}

$id = recordId($_GET['appointment_id'] ?? null);
require 'dbconnect.php';
require_once __DIR__ . '/bookings.php';
$clinic = require __DIR__ . '/public_clinic.php';
$timezone = new DateTimeZone($clinic['timezone']);
$now = new DateTimeImmutable('now', $timezone);

$row = $conn->execute_query('SELECT * FROM appointments WHERE appointment_id = ?', [$id])->fetch_assoc();
if (!$row) {
    http_response_code(404);
    exit('Record not found.');
}
$patientChoice = $row['patient_id'];
$visitorChoice = $row['visitor_name'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $date = postValue('appointment_date');
    $time = postValue('time');
    $status = postValue('status');
    $patientChoice = postValue('patient_id', true);
    $visitorChoice = trim(postValue('visitor_name', true) ?? '');
    try {
        [$patientId, $visitorName] = appointmentAttendee($patientChoice, $visitorChoice);
        saveAppointment(
            $conn,
            'UPDATE appointments SET patient_id = ?, visitor_name = ?, doctor = ?, appointment_date = ?, appointment_time = ?, status = ? WHERE appointment_id = ?',
            [
                $patientId,
                $visitorName,
                postValue('doctor', true),
                $date,
                $time,
                $status,
                $id,
            ],
            $date,
            $time,
            $status,
            $id
        );
        redirect('appoint_view.php');
    } catch (BookingConflict | InvalidArgumentException $error) {
        http_response_code($error instanceof BookingConflict ? 409 : 422);
        $bookingError = $error->getMessage();
    }
}

$chosenDay = bookingTime($date ?? $row['appointment_date'], '00:00', $timezone)
    ?? $now->setTime(0, 0);
$dateChoice = $chosenDay->format('Y-m-d');
$minDate = min($now->format('Y-m-d'), $row['appointment_date']);
$timeChoice = appointmentTimeValue($time ?? $row['appointment_time']);
$timeOptions = staffTimeOptions($conn, $chosenDay, $clinic, $now, $row);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit appointment | HealthTrack</title>
    <script src="theme.js"></script>
    <script src="appointment_times.js" defer></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Edit appointment</h1>
            <a class="back-link" href="appoint_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <?php if (isset($bookingError)): ?>
            <p class="form-alert booking-summary" role="alert"><?= h($bookingError) ?></p>
        <?php endif; ?>
        <form action="" method="post" id="appointmentform" data-appointment-id="<?= h($id) ?>" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-row">
                <?php require __DIR__ . '/appointment_attendee_fields.php'; ?>
                <div class="form-group">
                    <label for="doctor">Doctor <span class="optional">(optional)</span></label>
                    <select name="doctor" id="doctor">
                        <option value="">Unassigned</option>
                        <?php
                        $sqlDoctors="SELECT staff_id, name from staffs
                        WHERE role='Doctor'";
                        $newresult=mysqli_query($conn,$sqlDoctors);

                        while($doctor=mysqli_fetch_assoc($newresult))
                        {
                            $selected = ($doctor['staff_id'] == $row['doctor']) ? 'selected' : '';
                            echo "<option value='{$doctor['staff_id']}' $selected>" . h($doctor['name']) . "</option>";  
                        }
                        ?>
                    </select>
                </div>
            </div>
            <?php require __DIR__ . '/appointment_slot_fields.php'; ?>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" required>
                    <option value="" disabled>Select Status</option>
                    <option value="scheduled" <?php if ($row['status'] == 'scheduled') echo 'selected'; ?>>Scheduled</option>
                    <option value="completed" <?php if ($row['status'] == 'completed') echo 'selected'; ?>>Completed</option>
                    <option value="cancelled" <?php if ($row['status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Update Appointment" name="update">
            </div>
        </form>
    </main>
</body>
</html>
