<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'admin') {
    redirect('login.php', 302);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    require 'dbconnect.php';
    require __DIR__ . '/staff_photo_upload.php';
    saveStaffRecord(
        $conn,
        'INSERT INTO staffs (name, role, department, contact, email, joined) VALUES (?, ?, ?, ?, ?, ?)',
        [
            postValue('name'),
            postValue('role'),
            postValue('department', true),
            postValue('tel'),
            postValue('email'),
            postValue('join'),
        ],
        null,
        'staff.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add staff member | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Add staff member</h1>
            <a class="back-link" href="staff_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="staff.php" method="post" enctype="multipart/form-data" id="staff-form" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" id="role" required>

                        <option value="Doctor">Doctor</option>
                        <option value="Nurse">Nurse</option>
                        <option value="Receptionist">Receptionist</option>
                        <option value="Pharmacist">Pharmacist</option>
                        <option value="Cleaner">Cleaner</option>
                        <option value="" disabled selected>Select Role</option>
                    </select>
                </div>

            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="department">Department <span class="optional">(optional)</span></label>
                    <select name="department" id="department">
                        <option value="Pediatrics">Pediatrics</option>
                        <option value="Emergency">Emergency</option>
                        <option value="" selected>No department</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tel">Contact</label>
                    <input type="tel" name="tel" required id="tel">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="join">Joined On</label>
                    <input type="date" id="join" name="join" required>
                </div>
            </div>
            <div class="form-group">
                <label for="photo">Profile photo <span class="optional">(optional)</span></label>
                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help">
                <small class="optional" id="photo-help">JPEG, PNG, or WebP, up to 2 MB.</small>
            </div>
            <div class="form-actions">
                <input type="submit" value="Add Staff">
            </div>
        </form>
           
    </main>
</body>

</html>