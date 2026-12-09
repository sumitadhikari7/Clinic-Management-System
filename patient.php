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
        'INSERT INTO patients (name, age, gender, address, phone, visit_date, diagnosis, medication, followup_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            postValue('pname'),
            postValue('age'),
            postValue('gender'),
            postValue('address'),
            postValue('contact'),
            postValue('vdate'),
            postValue('diagnosis'),
            postValue('prescribe'),
            postValue('fdate', true),
            postValue('status'),
        ],
        'patient.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Add patient | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Add patient</h1>
            <a class="back-link" href="patient_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="patient.php" method="post" id="patientform" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="pname">Patient Name</label>
                <input type="text" id="pname" name="pname" required>
            </div>
            <div class="form-group">
                <label for="age">Age</label>
                <input type="number" id="age" name="age" required>
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select name="gender" id="gender" required>
                    <option value="" disabled selected>Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Others</option>
                </select>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" id="address" required>
            </div>
            <div class="form-group">
                <label for="contact">Phone Number</label>
                <input type="tel" name="contact" id="contact" required>
            </div>
            <div class="form-group">
                <label for="vdate">Visit Date</label>
                <input type="date" id="vdate" name="vdate" required>
            </div>
            <div class="form-group">
                <label for="diagnosis">Diagnosis</label>
                <input type="text" name="diagnosis" id="diagnosis" required>
            </div>
            <div class="form-group">
                <label for="prescribe">Prescribed Medication</label>
                <input type="text" name="prescribe" id="prescribe" required>
            </div>
            <div class="form-group">
                <label for="fdate">Follow-up date <span class="optional">(optional)</span></label>
                <input type="date" id="fdate" name="fdate">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="active" selected>Active</option>
                    <option value="discharged">Discharged</option>
                    <option value="inactive">Inactive</option>
                    <option value="deceased">Deceased</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Add Patient">
            </div>
        </form>
    </main>
</body>
</html>
