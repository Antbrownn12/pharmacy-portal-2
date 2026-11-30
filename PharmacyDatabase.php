<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Database access layer. Complete the marked TODO methods.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
    string $patientUserName,
    int $medicationId,
    string $dosageInstructions,
    int $quantity
): int {
    if ($medicationId < 1 || $quantity < 1) {
        throw new InvalidArgumentException(
            'Enter a valid medication ID and a quantity greater than zero.'
        );
    }

    $patient = $this->findPatientByUsername(trim($patientUserName));
    if ($patient === null) {
        throw new InvalidArgumentException('Patient username was not found.');
    }

    $patientId = (int) $patient['userId'];
    $stmt = $this->connection->prepare(
        'INSERT INTO Prescriptions
            (userId, medicationId, prescribedDate, dosageInstructions, quantity)
         SELECT ?, medicationId, CURRENT_TIMESTAMP, ?, ?
         FROM Medications
         WHERE medicationId = ?'
    );
    $stmt->bind_param('isii', $patientId, $dosageInstructions, $quantity, $medicationId);

    try {
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            throw new InvalidArgumentException('Medication ID was not found.');
        }

        return (int) $stmt->insert_id;
    } finally {
        $stmt->close();
    }
}

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
        public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);

        if ($userName === '') {
            throw new InvalidArgumentException('Username is required.');
        }

        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new InvalidArgumentException('User type must be patient or pharmacist.');
        }

        $stmt = $this->connection->prepare(
            'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
        );

        try {
            $stmt->bind_param('sss', $userName, $contactInfo, $userType);
            $stmt->execute();

            return (int) $stmt->insert_id;
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                throw new InvalidArgumentException('That username is already taken.', 0, $error);
            }

            throw $error;
        } finally {
            $stmt->close();
        }
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
    $result = $this->connection->query(
    'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
     FROM MedicationInventoryView
     ORDER BY medicationId'
);

return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
            $stmt = $this->connection->prepare(
            "SELECT p.prescriptionId, m.medicationName, p.prescribedDate,
                    p.dosageInstructions, p.quantity, p.refillCount
             FROM Prescriptions AS p
             JOIN Medications AS m ON m.medicationId = p.medicationId
             JOIN Users AS u ON u.userId = p.userId
             WHERE p.userId = ? AND u.userType = 'patient'
             ORDER BY p.prescribedDate DESC, p.prescriptionId DESC"
        );

        try {
            $stmt->bind_param('i', $patientId);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $stmt->close();
        }
        throw new LogicException('TODO: implement getPatientPrescriptionHistory()');
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
        public function getLowStockMedications(int $threshold): array
    {
        if ($threshold < 0) {
            throw new InvalidArgumentException('Threshold must be zero or greater.');
        }

        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, i.quantityAvailable
             FROM Medications AS m
             JOIN Inventory AS i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable ASC, m.medicationId ASC'
        );

        try {
            $stmt->bind_param('i', $threshold);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $stmt->close();
        }
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
       public function processSale(int $prescriptionId, int $quantitySold): void
    {
        if ($prescriptionId < 1 || $quantitySold < 1) {
            throw new InvalidArgumentException(
                'Prescription ID and quantity sold must both be at least 1.'
            );
        }

        $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');

        try {
            $stmt->bind_param('ii', $prescriptionId, $quantitySold);
            $stmt->execute();
        } finally {
            $stmt->close();
        }
    }
}