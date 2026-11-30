<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock </title>
</head>

<body>
    <header>
        <h1>Low Stock </h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php">
    <input type="hidden" name="action" value="lowStock">
    <label>
        Maximum units available
        <input type="number" name="threshold" min="0" required
               value="<?= is_int($threshold) ? $threshold : '' ?>">
    </label>
    <button type="submit">Search</button>
</form>

<?php if ($error !== null): ?>
    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($threshold !== null): ?>
    <?php if ($lowStockRows === []): ?>
        <p>No medications have <?= (int) $threshold ?> or fewer units available.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Medication ID</th>
                    <th>Medication</th>
                    <th>Units Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lowStockRows as $row): ?>
                    <tr>
                        <td><?= (int) $row['medicationId'] ?></td>
                        <td><?= htmlspecialchars($row['medicationName'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $row['quantityAvailable'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
    </main>
</body>

</html>