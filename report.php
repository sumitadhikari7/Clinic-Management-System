<?php
session_start();
if(!isset($_SESSION['username']) || !isset($_SESSION['role'])){
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reports | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <main class="main report-page" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Reports</h1>
        </header>
        <form class="report-form panel" id="report-form">
            <div class="form-group">
                <label for="reportType">Report type</label>
                <select name="type" id="reportType">
                    <option value="visits">Patient visits</option>
                    <option value="appointments">Appointments</option>
                    <option value="inventories">Inventory expiry</option>
                </select>
            </div>
            <div class="form-group">
                <label for="startDate">Start date</label>
                <input type="date" name="sdate" id="startDate" required>
            </div>
            <div class="form-group">
                <label for="endDate">End date</label>
                <input type="date" name="edate" id="endDate" required>
            </div>
            <button class="button button--primary" type="submit">Generate report</button>
        </form>
        <p class="report-message" id="report-message" role="status"></p>
        <section class="report-output" id="report-output" aria-labelledby="report-title" hidden>
            <h2 id="report-title">Report results</h2>
            <div class="table-frame" tabindex="0" role="region" aria-label="Report results">
                <table class="report-table">
                    <thead id="outputhead"></thead>
                    <tbody id="outputbody"></tbody>
                </table>
            </div>
        </section>
    </main>
    <script>
        const reportForm = document.getElementById('report-form');
        const reportButton = reportForm.querySelector('button');
        const reportOutput = document.getElementById('report-output');
        const reportMessage = document.getElementById('report-message');
        const outputHead = document.getElementById('outputhead');
        const outputBody = document.getElementById('outputbody');
        const columns = {
            visits: ['Patient', 'Date', 'Diagnosis'],
            appointments: ['Name', 'Doctor', 'Date and time'],
            inventories: ['Item', 'Quantity', 'Expiry date']
        };

        reportForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const body = new URLSearchParams(new FormData(reportForm));
            reportOutput.hidden = true;

            if (body.get('sdate') > body.get('edate')) {
                reportMessage.textContent = 'The end date must be on or after the start date.';
                return;
            }

            reportMessage.textContent = 'Generating report…';
            reportButton.disabled = true;
            try {
                const response = await fetch('reportfetch.php', {method: 'POST', body});
                if (!response.ok) throw new Error('Report request failed');
                const row = document.createElement('tr');
                for (const column of columns[body.get('type')]) {
                    const header = document.createElement('th');
                    header.scope = 'col';
                    header.textContent = column;
                    row.append(header);
                }
                outputHead.replaceChildren(row);
                outputBody.innerHTML = await response.text();
                reportOutput.hidden = false;
                reportMessage.textContent = '';
            } catch {
                reportMessage.textContent = 'The report could not be generated. Please try again.';
            } finally {
                reportButton.disabled = false;
            }
        });
    </script>
</body>
</html>
