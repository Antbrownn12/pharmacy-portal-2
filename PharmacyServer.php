<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Controller / routing layer. Complete the marked TODO actions.
 * The original project's templates are NOT included in these two PHP files.
 * Keep or create the referenced templates as part of your implementation.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (Throwable $error) {
            // Starter-only error handler. Students should avoid displaying
            // sensitive DB details in production and implement user-friendly errors.
            http_response_code(500);
            error_log($error->getMessage());
            echo 'Unable to complete the request. Check the application log.';
        }
    }

    /** WORKING EXAMPLE: include the homepage template. */
    private function home(): void
    {
        include __DIR__ . '/templates/home.php';
    }

    /** WORKING EXAMPLE: call a DB method and pass rows to a template. */
    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    /** PARTIAL EXAMPLE: validation + routing provided; DB insert is student work. */
    private function addPrescription(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

        if ($patientUserName === '' || $medicationId === false || $medicationId < 1
            || $quantity === false || $quantity < 1) {
            http_response_code(400);
            echo 'Provide a patient username, valid medication ID, and positive quantity.';
            return;
        }

               try {
            $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
        } catch (InvalidArgumentException $error) {
            http_response_code(400);
            echo '<p>' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
            echo '<p><a href="index.php?action=addPrescription">Back to Add Prescription</a></p>';
            return;
        }
        header('Location: index.php?action=viewPrescription');
        exit;
    }

    /** STUDENT TASK: finish each route and create the corresponding template. */
    private function viewInventory(): void
    {
    $inventory = $this->db->medicationInventory();
    include __DIR__ . '/templates/viewInventory.php';
    }

        private function addUser(): void
    {
        $error = null;
        $userName = '';
        $contactInfo = '';
        $userType = 'patient';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userName = trim(filter_input(INPUT_POST, 'user_name') ?: '');
            $contactInfo = trim(filter_input(INPUT_POST, 'contact_info') ?: '');
            $userType = filter_input(INPUT_POST, 'user_type') ?: '';

            try {
                $this->db->addUser($userName, $contactInfo, $userType);
                header('Location: index.php?action=addUser&saved=1', true, 303);
                return;
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            }
        }

        $saved = $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['saved'] ?? '') === '1';
        include __DIR__ . '/templates/addUser.php';
    }

    private function patientHistory(): void
    {
                $patientId = null;
        $history = [];
        $error = null;

        if (isset($_GET['patient_id'])) {
            $patientId = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if ($patientId === false) {
                http_response_code(400);
                $error = 'Enter a patient ID of 1 or higher.';
            } else {
                $history = $this->db->getPatientPrescriptionHistory($patientId);
            }
        }

        include __DIR__ . '/templates/patientHistory.php';
    }

       private function lowStock(): void
    {
        $threshold = null;
        $lowStockRows = [];
        $error = null;

        if (isset($_GET['threshold'])) {
            $threshold = filter_input(INPUT_GET, 'threshold', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0],
            ]);

            if ($threshold === false || $threshold === null) {
                $error = 'Enter a whole number of 0 or higher.';
            } else {
                $lowStockRows = $this->db->getLowStockMedications($threshold);
            }
        }

        include __DIR__ . '/templates/lowStock.php';
    }

        private function processSale(): void
    {
        $error = null;
        $saved = ($_GET['saved'] ?? '') === '1';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $saved = false;
            $options = ['options' => ['min_range' => 1]];
            $prescriptionId = filter_input(INPUT_POST, 'prescription_id', FILTER_VALIDATE_INT, $options);
            $quantitySold = filter_input(INPUT_POST, 'quantity_sold', FILTER_VALIDATE_INT, $options);

            if (!is_int($prescriptionId) || !is_int($quantitySold)) {
                $error = 'Enter a prescription ID and quantity sold of at least 1.';
            } else {
                try {
                    $this->db->processSale($prescriptionId, $quantitySold);
                    header('Location: index.php?action=processSale&saved=1', true, 303);
                    return;
                } catch (mysqli_sql_exception $exception) {
                    if ($exception->getSqlState() === '45000') {
                        $error = $exception->getMessage();
                    } else {
                        error_log($exception->getMessage());
                        $error = 'Unable to process the sale. Check the application log.';
                    }
                }
            }
        }

        include __DIR__ . '/templates/processSale.php';
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();
