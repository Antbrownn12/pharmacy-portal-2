<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Medication Inventory </title>
    </head>
<body>
    <header><h1>Medication Inventory </h1>
        <nav>
            <a href="index.php">Home</a> 
            | <a href="index.php?action=addPrescription">Add Prescription</a> 
            | <a href="index.php?action=viewPrescription">View Prescriptions</a> 
            | <a href="index.php?action=viewInventory">Inventory</a>
        </nav>
    </header>
    <main>
    <?php if ($inventory === []): ?>
    <p>No inventory records found.</p>
<?php else: ?>
    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th>Medication ID</th>
                <th>Medication</th>
                <th>Strength</th>
                <th>Manufacturer</th>
                <th>Units Available</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventory as $row): ?>
                <tr>
                    <td><?= (int) $row['medicationId'] ?></td>
                    <td><?= htmlspecialchars($row['medicationName'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['dosage'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($row['manufacturer'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $row['quantityAvailable'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
    </main>
</body>
</html>
