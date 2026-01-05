<?php
session_start();

// Ensure only logged-in doctors can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'doctor') {
    header("Location: doctor_login.php");
    exit();
}

$currentPage = "doctor"; // For sidebar highlighting
$doctorId = $_SESSION['user_id'];
$message = '';
$patientDetails = null; // To hold auto-filled patient data

include 'includes/db_connect.php';

// Fetch patient details if patient_id is provided via GET or POST
if (isset($_GET['patient_id']) && is_numeric($_GET['patient_id'])) {
    $searchPatientId = (int)$_GET['patient_id'];
} elseif (isset($_POST['patient_id_search']) && is_numeric($_POST['patient_id_search'])) {
    $searchPatientId = (int)$_POST['patient_id_search'];
} else {
    $searchPatientId = null;
}

if ($searchPatientId) {
    try {
        // CORRECTED LINE: Changed 'date_of_birth' to 'dob'
        $stmt = $conn->prepare("SELECT patient_id, full_name, dob, gender, contact_number, address FROM patients WHERE patient_id = ?");
        $stmt->bind_param("i", $searchPatientId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $patientDetails = $result->fetch_assoc();
        } else {
            $message = "<div class='message error'>No patient found with ID: " . htmlspecialchars($searchPatientId) . "</div>";
            $searchPatientId = null; // Clear ID if not found
        }
        $stmt->close();
    } catch (Exception $e) {
        error_log("Error fetching patient details for prescription: " . $e->getMessage());
        $message = "<div class='message error'>An error occurred while fetching patient details.</div>";
        $searchPatientId = null;
    }
}


// Handle form submission for creating a prescription
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_prescription'])) {
    $patientId = $_POST['patient_id'] ?? null;
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $prescriptionDate = date('Y-m-d'); // Current date

    // Validate patient ID from form
    if (!isset($patientId) || !is_numeric($patientId)) {
        $message = "<div class='message error'>Patient ID is required and must be a number.</div>";
    } elseif (empty($diagnosis)) {
         $message = "<div class='message error'>Diagnosis field cannot be empty.</div>";
    } else {
        // Start a transaction for atomicity
        $conn->begin_transaction();
        try {
            // Insert into prescriptions table
            $stmt_prescription = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, prescription_date, diagnosis, notes) VALUES (?, ?, ?, ?, ?)");
            $stmt_prescription->bind_param("iisss", $patientId, $doctorId, $prescriptionDate, $diagnosis, $notes);

            if ($stmt_prescription->execute()) {
                $prescriptionId = $conn->insert_id; // Get the ID of the newly inserted prescription

                // Insert medicines
                $medicinesAdded = 0;
                if (isset($_POST['medicine_name']) && is_array($_POST['medicine_name'])) {
                    $stmt_medicine = $conn->prepare("INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");

                    foreach ($_POST['medicine_name'] as $index => $medName) {
                        $medName = trim($medName);
                        $dosage = trim($_POST['dosage'][$index] ?? '');
                        $frequency = trim($_POST['frequency'][$index] ?? '');
                        $duration = trim($_POST['duration'][$index] ?? '');
                        $instructions = trim($_POST['instructions'][$index] ?? '');

                        if (!empty($medName)) { // Only add if medicine name is not empty
                            $stmt_medicine->bind_param("isssss", $prescriptionId, $medName, $dosage, $frequency, $duration, $instructions);
                            $stmt_medicine->execute();
                            $medicinesAdded++;
                        }
                    }
                    $stmt_medicine->close();
                }

                if ($medicinesAdded > 0) {
                    $conn->commit();
                    $message = "<div class='message success'>Prescription created successfully with $medicinesAdded medicine(s)!</div>";
                    // Clear form fields after successful submission
                    $patientDetails = null; // Clear patient details so form is fresh
                    $_POST = array(); // Clear all POST data
                    $searchPatientId = null;
                } else {
                    // If no medicines added, roll back the prescription entry as well
                    $conn->rollback();
                    $message = "<div class='message error'>Prescription requires at least one medicine. Transaction rolled back.</div>";
                }
            } else {
                $conn->rollback();
                $message = "<div class='message error'>Error creating prescription: " . $stmt_prescription->error . "</div>";
            }
            $stmt_prescription->close();

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error creating prescription: " . $e->getMessage());
            $message = "<div class='message error'>An unexpected error occurred while creating the prescription.</div>";
        }
    }
}


// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Prescription</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/prescription_styles.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">Create Patient Prescription</h2>

        <?php if ($message): ?>
            <div class="message-container">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="prescription-form-container">
            <div class="section-header">
                <i class="fas fa-file-medical"></i>
                <h3>Prescription Details</h3>
            </div>

            <form method="POST" action="create_prescription.php" class="patient-id-search-form">
                <div class="input-group">
                    <label for="patient_id_search">Enter Patient ID:</label>
                    <input type="number" id="patient_id_search" name="patient_id_search"
                           placeholder="e.g., 123" min="1" required
                           value="<?php echo htmlspecialchars($searchPatientId ?? ''); ?>">
                </div>
                <button type="submit" class="search-patient-button"><i class="fas fa-search"></i> Search Patient</button>
            </form>

            <?php if ($patientDetails || ($searchPatientId && $message)): // Show main form only if patient found or after a search attempt ?>
            <form method="POST" action="create_prescription.php" class="create-prescription-form">
                <input type="hidden" name="patient_id" id="patient_id_hidden" value="<?php echo htmlspecialchars($patientDetails['patient_id'] ?? $searchPatientId ?? ''); ?>">

                <div class="patient-info-display">
                    <h4>Patient Information:</h4>
                    <div class="info-item">
                        <span class="label">Patient Name:</span>
                        <span class="value" id="patient_name_display"><?php echo htmlspecialchars($patientDetails['full_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Date of Birth:</span>
                        <span class="value" id="patient_dob_display"><?php echo htmlspecialchars($patientDetails['dob'] ?? 'N/A'); ?></span> </div>
                    <div class="info-item">
                        <span class="label">Gender:</span>
                        <span class="value" id="patient_gender_display"><?php echo htmlspecialchars($patientDetails['gender'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Contact No.:</span>
                        <span class="value" id="patient_contact_display"><?php echo htmlspecialchars($patientDetails['contact_number'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Address:</span>
                        <span class="value" id="patient_address_display"><?php echo htmlspecialchars($patientDetails['address'] ?? 'N/A'); ?></span>
                    </div>
                </div>

                <hr class="form-separator">

                <div class="input-group">
                    <label for="diagnosis">Diagnosis: <span class="required">*</span></label>
                    <textarea id="diagnosis" name="diagnosis" rows="3" placeholder="e.g., Acute Bacterial Sinusitis" required><?php echo htmlspecialchars($_POST['diagnosis'] ?? ''); ?></textarea>
                </div>

                <div class="input-group">
                    <label for="notes">Doctor's Notes (Optional):</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="e.g., Advised rest and fluids. Follow up in 7 days."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>

                <hr class="form-separator">

                <h4>Medicines:</h4>
                <div id="medicine-fields-container">
                    <div class="medicine-item">
                        <div class="input-group">
                            <label for="medicine_name_0">Medicine Name: <span class="required">*</span></label>
                            <input type="text" id="medicine_name_0" name="medicine_name[]" placeholder="e.g., Amoxicillin" required>
                        </div>
                        <div class="input-group">
                            <label for="dosage_0">Dosage:</label>
                            <input type="text" id="dosage_0" name="dosage[]" placeholder="e.g., 250mg">
                        </div>
                        <div class="input-group">
                            <label for="frequency_0">Frequency:</label>
                            <input type="text" id="frequency_0" name="frequency[]" placeholder="e.g., Twice daily">
                        </div>
                        <div class="input-group">
                            <label for="duration_0">Duration:</label>
                            <input type="text" id="duration_0" name="duration[]" placeholder="e.g., 7 days">
                        </div>
                        <div class="input-group">
                            <label for="instructions_0">Instructions:</label>
                            <textarea id="instructions_0" name="instructions[]" rows="2" placeholder="e.g., Take after food."></textarea>
                        </div>
                        <button type="button" class="remove-medicine-button"><i class="fas fa-minus-circle"></i> Remove</button>
                    </div>
                </div>
                <button type="button" id="add-medicine-button" class="add-medicine-button"><i class="fas fa-plus-circle"></i> Add More Medicine</button>

                <div class="action-buttons">
                    <button type="submit" name="submit_prescription" class="submit-prescription-button">
                        <i class="fas fa-paper-plane"></i> Submit Prescription
                    </button>
                </div>
            </form>
            <?php else: // If no patient details, prompt for ID ?>
                <div class="no-patient-selected">
                    <p>Please enter a Patient ID above to load their details and create a prescription.</p>
                </div>
            <?php endif; ?>

            <a href="doctor_dashboard.php" class="back-to-dashboard-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
    <script src="js/prescription_form.js"></script> </body>
</html>