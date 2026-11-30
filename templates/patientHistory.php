<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History </title>
</head>

<body>
    <header>
        <h1>Patient History </h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required></label><button
                type="submit">Search</button>
        </form>
        <?php if ($error !== null): ?>
    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($patientId !== null): ?>
    <h2>Prescriptions for patient <?= (int) $patientId ?></h2>

    <?php if ($history === []): ?>
        <p>No prescriptions found for this patient ID.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Prescription ID</th>
                    <th>Medication</th>
                    <th>Date</th>
                    <th>Instructions</th>
                    <th>Quantity</th>
                    <th>Refills</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td><?= (int) $row['prescriptionId'] ?></td>
                        <td><?= htmlspecialchars($row['medicationName'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['prescribedDate'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['dosageInstructions'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $row['quantity'] ?></td>
                        <td><?= (int) $row['refillCount'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
    </main>
</body>

</html>