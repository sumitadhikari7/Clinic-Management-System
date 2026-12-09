<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}

$id = recordId($_GET['id'] ?? null);
require 'dbconnect.php';

$row = $conn->execute_query('SELECT * FROM patients WHERE id = ?', [$id])->fetch_assoc();
if (!$row) {
    http_response_code(404);
    exit('Record not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    saveRecord(
        $conn,
        'UPDATE patients SET name = ?, age = ?, gender = ?, address = ?, phone = ?, visit_date = ?, diagnosis = ?, medication = ?, followup_date = ?, status = ? WHERE id = ?',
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
            $id,
        ],
        'patient_view.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit patient | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Edit patient</h1>
            <a class="back-link" href="patient_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="" method="post" id="patientform" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="pname">Patient Name</label>
                <input type="text" id="pname" name="pname" value="<?php echo h($row['name']);?>" required>
            </div>
            <div class="form-group">
                <label for="age">Age</label>
                <input type="number" id="age" name="age" value="<?php echo h($row['age']);?>" required>
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select name="gender" id="gender" required>
                    <option value="" disabled selected>Select Gender</option>
                    <option value="male"<?php if($row['gender']=='male') echo 'selected';?>>Male</option>
                    <option value="female" <?php if($row['gender']=='female') echo 'selected';?>>Female</option>
                    <option value="other" <?php if($row['gender']=='other') echo 'selected';?>>Others</option>
                </select>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <input type="text" name="address" id="address" value="<?php echo h($row['address']);?>" required>
            </div>
            <div class="form-group">
                <label for="contact">Phone Number</label>
                <input type="tel" name="contact" id="contact" value="<?php echo h($row['phone']);?>" required>
            </div>
            <div class="form-group">
                <label for="vdate">Visit Date</label>
                <input type="date" id="vdate" name="vdate" value="<?php echo h($row['visit_date']);?>" required>
            </div>
            <div class="form-group">
                <label for="diagnosis">Diagnosis</label>
                <input type="text" name="diagnosis" id="diagnosis" value="<?php echo h($row['diagnosis']);?>" required>
            </div>
            <div class="form-group">
                <label for="prescribe">Prescribed Medication</label>
                <input type="text" name="prescribe" id="prescribe" value="<?php echo h($row['medication']);?>" required>
            </div>
            <div class="form-group">
                <label for="fdate">Follow-up date <span class="optional">(optional)</span></label>
                <input type="date" id="fdate" name="fdate" value="<?php echo h($row['followup_date']);?>">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="active" <?php if ($row['status'] === 'active') echo 'selected'; ?>>Active</option>
                    <option value="discharged" <?php if($row['status']=='discharged') echo 'selected';?>>Discharged</option>
                    <option value="inactive" <?php if($row['status']=='inactive') echo 'selected';?>>Inactive</option>
                    <option value="deceased" <?php if($row['status']=='deceased') echo 'selected'?>>Deceased</option>
                </select>
            </div>
            <div class="form-actions">
                <input type="submit" value="Update Patient" name="update">
            </div>
        </form>
    </main>
</body>
</html>
