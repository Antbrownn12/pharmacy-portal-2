<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add User </title>
</head>

<body>
    <header>
        <h1>Add User </h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <?php if ($saved): ?>
    <p role="status">User added successfully.</p>
<?php endif; ?>

<?php if ($error !== null): ?>
    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="post" action="index.php?action=addUser">
    <p>
        <label>
            Username
            <input name="user_name" maxlength="50" required
                   value="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>">
        </label>
    </p>
    <p>
        <label>
            Contact information
            <input name="contact_info" maxlength="225" required
                   value="<?= htmlspecialchars($contactInfo, ENT_QUOTES, 'UTF-8') ?>">
        </label>
    </p>
    <p>
        <label>
            User type
            <select name="user_type" required>
                <option value="patient" <?= $userType === 'patient' ? 'selected' : '' ?>>Patient</option>
                <option value="pharmacist" <?= $userType === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
            </select>
        </label>
    </p>
    <button type="submit">Add User</button>
</form>
        <p>TODO: Validate inputs, call database method, and display result.</p>
    </main>
</body>

</html>