<?php
session_start();
require_once 'app.php';
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'admin') {
    redirect('login.php', 302);
}

$id = recordId($_GET['staff_id'] ?? null);
require 'dbconnect.php';

$row = $conn->execute_query('SELECT staffs.*, EXISTS (SELECT 1 FROM staff_photos WHERE staff_photos.staff_id = staffs.staff_id) AS has_photo
                            FROM staffs WHERE staff_id = ?', [$id])->fetch_assoc();
if (!$row) {
    http_response_code(404);
    exit('Record not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    require __DIR__ . '/staff_photo_upload.php';
    saveStaffRecord(
        $conn,
        'UPDATE staffs SET name = ?, role = ?, department = ?, contact = ?, email = ?, joined = ? WHERE staff_id = ?',
        [
            postValue('name'),
            postValue('role'),
            postValue('department', true),
            postValue('tel'),
            postValue('email'),
            postValue('join'),
            $id,
        ],
        $id,
        'staff_view.php'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit staff member | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main form-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Edit staff member</h1>
            <a class="back-link" href="staff_view.php"><span aria-hidden="true">←</span> Back to records</a>
        </header>
        <form action="" method="post" enctype="multipart/form-data" id="staff-form" class="record-form panel">
            <?= csrfField() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" name="name" id="name" value="<?php echo h($row['name']);?>" required>
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" id="role" required>

                        <option value="Doctor" <?php if ($row['role']=='Doctor') echo 'selected'; ?>>Doctor</option>
                        <option value="Nurse" <?php if($row['role']=='Nurse') echo 'selected';?>>Nurse</option>
                        <option value="Receptionist" <?php if($row['role']=='Receptionist') echo 'selected';?>>Receptionist</option>
                        <option value="Pharmacist" <?php if($row['role']=='Pharmacist') echo 'selected';?>>Pharmacist</option>
                        <option value="Cleaner" <?php if($row['role']=='Cleaner') echo 'selected';?>>Cleaner</option>
                        <option value="" disabled>Select Role</option>
                    </select>
                </div>

            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="department">Department <span class="optional">(optional)</span></label>
                    <select name="department" id="department">
                        <option value="Pediatrics" <?php if($row['department']=='Pediatrics') echo 'selected';?>>Pediatrics</option>
                        <option value="Emergency" <?php if($row['department']=='Emergency') echo 'selected';?>>Emergency</option>
                        <option value="" <?php if($row['department']=='') echo 'selected'?>>No department</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tel">Contact</label>
                    <input type="tel" name="tel" required id="tel" value="<?php echo h($row['contact']);?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo h($row['email']);?>">
                </div>
                <div class="form-group">
                    <label for="join">Joined On</label>
                    <input type="date" id="join" name="join" required value="<?php echo h($row['joined']);?>">
                </div>
            </div>
            <div class="form-group">
                <label for="photo">Profile photo <span class="optional">(optional)</span></label>
                <?php if ($row['has_photo']): ?>
                    <img class="staff-photo staff-photo--preview" src="staff_photo.php?staff_id=<?= h($id) ?>" alt="Current profile photo">
                <?php endif; ?>
                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help">
                <small class="optional" id="photo-help">JPEG, PNG, or WebP, up to 2 MB. Leave blank to keep the current photo.</small>
            </div>
            <div class="form-actions">
                <input type="submit" value="Update Staff" name="update">
            </div>
        </form>
           
    </main>
</body>

</html>
