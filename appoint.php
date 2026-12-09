<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}

require 'dbconnect.php';
require_once __DIR__ . '/bookings.php';
$clinic = require __DIR__ . '/public_clinic.php';
$timezone = new DateTimeZone($clinic['timezone']);
$now = new DateTimeImmutable('now', $timezone);
$patientChoice = null;
$visitorChoice = '';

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
            'INSERT INTO appointments (patient_id, visitor_name, doctor, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $patientId,
                $visitorName,
                postValue('doctor', true),
                $date,
                $time,
                $status,
            ],
            $date,
            $time,
            $status
        );
        redirect('appoint.php');
    } catch (BookingConflict | InvalidArgumentException $error) {
        http_response_code($error instanceof BookingConflict ? 409 : 422);
        $bookingError = $error->getMessage();
    }
}

$chosenDay = bookingTime($date ?? '', '00:00', $timezone) ?? defaultBookingDay($now, $clinic);
$dateChoice = $chosenDay->format('Y-m-d');
$minDate = $now->format('Y-m-d');
$timeChoice = appointmentTimeValue($time ?? '');
$timeOptions = staffTimeOptions($conn, $chosenDay, $clinic, $now, null);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Schedule appointment | HealthTrack</title>
    <script src="theme.js"></script>
    <script src="appointment_times.js" defer></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Schedule appointment</h1>
            <a class="back-link" href="appoint_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <?php if (isset($bookingError)): ?>
            <p class="form-alert booking-summary" role="alert"><?= h($bookingError) ?></p>
        <?php endif; ?>
        <form action="appoint.php" method="post" id="appointmentform" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-row">
                <?php require __DIR__ . '/appointment_attendee_fields.php'; ?>
                <div class="form-group">
                    <label for="doctor">Doctor <span class="optional">(optional)</span></label>
                    <select name="doctor" id="doctor">
                        <option value="">Unassigned</option>
                        <?php

                        $sql="SELECT staff_id, name from staffs
                        WHERE role='Doctor'";
                        $result=mysqli_query($conn,$sql);
                        $num = mysqli_num_rows($result);

                        if($num>0){
                            while($row=mysqli_fetch_assoc($result))
                            {
                        ?>      <option value="<?php echo h($row['staff_id']);?>"><?php echo h($row['name']);?></option>  
                        <?php      
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>
            <?php require __DIR__ . '/appointment_slot_fields.php'; ?>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" required>
                    <option value="" disabled selected>Select Status</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Add Appointment" />
            </div>
        </form>
    </main>
</body>
</html>
