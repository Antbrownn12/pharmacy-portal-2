<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Process Sale </title>
</head>

<body>
    <header>
        <h1>Process Sale </h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="post" action="index.php?action=processSale">
            <label>Prescription ID <input type="number" name="prescription_id" min="1" required></label>
            <p></p>
            <label>Quantity sold <input type="number" name="quantity_sold" min="1" required></label>
            <p></p>
            <button type="submit">Process Sale</button>
        </form>
        <?php if ($saved): ?>
    <p role="status">Sale recorded successfully.</p>
<?php endif; ?>

<?php if ($error !== null): ?>
    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
    </main>
</body>

</html>