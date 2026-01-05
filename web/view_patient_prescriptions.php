<?php
// Add these lines IMMEDIATELY at the top of the file
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // This line should follow after the error reporting setup



// Ensure only logged-in pharmacists can access this page
// Redirects to the login page if not logged in or if the role is not 'pharmacist'
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'pharmacist') {
    header("Location: ../pharmacist_login.php"); // Adjust path if your login is elsewhere
    exit();
}

// Include your database connection file
// Assumes db_connect.php is in admin_page/includes/
require_once __DIR__ . '/includes/db_connect.php';

$patient_id_to_search = null;
$patient_details = null;
$prescriptions = [];
$message = ''; // To store messages for the user (e.g., no patient found, error)

// Check if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['patient_id'])) {
    $patient_id_to_search = trim($_POST['patient_id']);

    // Validate the input: ensure it's not empty and is a number
    if (empty($patient_id_to_search) || !is_numeric($patient_id_to_search)) {
        $message = "<div class='message error'>Please enter a valid Patient ID.</div>";
    } else {
        $patient_id_to_search = intval($patient_id_to_search); // Convert to integer for safe querying

        try {
            // --- Step 1: Fetch patient details ---
            // Prepare the SQL statement to prevent SQL injection vulnerabilities
            $stmt_patient = $conn->prepare("SELECT id, name, email, phone FROM patients WHERE id = ?");
            if (!$stmt_patient) {
                // If prepare fails, it's a critical database error, log it.
                throw new Exception("Prepare statement for patient details failed: " . $conn->error);
            }
            $stmt_patient->bind_param("i", $patient_id_to_search); // 'i' for integer type
            $stmt_patient->execute();
            $result_patient = $stmt_patient->get_result();

            if ($result_patient->num_rows > 0) {
                $patient_details = $result_patient->fetch_assoc(); // Fetch the patient's data
            } else {
                $message = "<div class='message info'>No patient found with ID: " . htmlspecialchars($patient_id_to_search) . ".</div>";
            }
            $stmt_patient->close(); // Close the prepared statement for patient details

            // --- Step 2: Fetch prescriptions if a patient was successfully found ---
            if ($patient_details) {
                $sql_prescriptions = "
                    SELECT
                        p.id AS prescription_id,
                        p.prescription_date,
                        p.diagnosis,
                        p.notes,
                        p.updated_at,
                        d.name AS doctor_name
                    FROM
                        prescriptions p
                    JOIN
                        doctors d ON p.doctor_id = d.id
                    WHERE
                        p.patient_id = ?
                    ORDER BY
                        p.updated_at DESC, p.prescription_date DESC"; // Order by most recently updated/prescribed first

                $stmt_prescriptions = $conn->prepare($sql_prescriptions);
                if (!$stmt_prescriptions) {
                    throw new Exception("Prepare statement for prescriptions failed: " . $conn->error);
                }
                $stmt_prescriptions->bind_param("i", $patient_id_to_search);
                $stmt_prescriptions->execute();
                $result_prescriptions = $stmt_prescriptions->get_result();

                if ($result_prescriptions->num_rows > 0) {
                    while ($row = $result_prescriptions->fetch_assoc()) {
                        $prescriptions[] = $row; // Add each prescription row to the array
                    }
                } else {
                    $message = "<div class='message info'>No prescriptions found for " . htmlspecialchars($patient_details['name']) . ".</div>";
                }
                $stmt_prescriptions->close(); // Close the prepared statement for prescriptions
            }

        } catch (Exception $e) {
            // Log the error to your server's error log for debugging (e.g., in /var/log/apache2/error.log or PHP error log)
            error_log("Error fetching data for pharmacist (Patient ID: " . $patient_id_to_search . "): " . $e->getMessage());
            $message = "<div class='message error'>An internal error occurred while loading data. Please try again.</div>";
            // Avoid showing raw database errors to end-users in a production environment for security.
        }
    }
}

// Close the main database connection here, after all data fetches are done in this block.
// This ensures that subsequent includes (like for sidebar) don't try to reuse a closed connection,
// and also that the connection is closed when the script finishes its primary logic.
if (isset($conn)) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Patient Prescriptions</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="./css/billing.css"> <style>
        /* Specific styles for this page (from previous responses) */
        .search-container {
            background-color: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            display: flex;
            align-items: flex-end; /* Aligns items to the bottom, useful for labels above inputs */
            gap: 15px; /* Spacing between elements */
            flex-wrap: wrap; /* Allows items to wrap on smaller screens */
        }
        .search-container .form-group {
            margin-bottom: 0; /* Override default form-group margin */
            flex-grow: 1; /* Allows the form group to take available space */
            min-width: 200px; /* Minimum width before wrapping */
        }
        .search-container button {
            margin-top: 0; /* Adjust button alignment */
            padding: 10px 20px;
            height: fit-content; /* Ensure button height matches input field */
        }
        .patient-details-card {
            background-color: #e6f7ff; /* Light blue background */
            border: 1px solid #91d5ff; /* Slightly darker blue border */
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            color: #262626; /* Darker text for readability */
            font-size: 1.1em;
        }
        .patient-details-card h3 {
            margin-top: 0;
            color: #1890ff; /* A prominent blue for headings */
            font-size: 24px;
            margin-bottom: 15px;
            border-bottom: 1px solid #bae7ff; /* Light border below heading */
            padding-bottom: 10px;
        }
        .patient-details-card p {
            margin: 8px 0;
        }
        .patient-details-card strong {
            color: #0050b3; /* A darker blue for emphasized text */
        }

        /* Styles for individual prescription cards */
        .prescription-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
            transition: transform 0.2s ease; /* Smooth hover effect */
        }
        .prescription-card:hover {
            transform: translateY(-3px); /* Lighter lift effect on hover */
        }
        .prescription-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .prescription-header h3 {
            margin: 0;
            font-size: 22px;
            color: #4361ee; /* Primary color for prescription ID */
        }
        .prescription-header span {
            font-size: 14px;
            color: #777; /* Subtler color for dates */
        }
        .prescription-details p {
            margin: 8px 0;
            font-size: 16px;
            color: #555;
        }
        .prescription-details strong {
            color: #333; /* Stronger color for labels */
        }
        .medicine-list {
            list-style: none;
            padding: 0;
            margin-top: 15px;
            border-top: 1px solid #eee; /* Separator for medicine list */
            padding-top: 15px;
        }
        .medicine-item {
            background-color: #f8f8f8; /* Light background for each medicine item */
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 10px;
            font-size: 15px;
            display: flex;
            flex-wrap: wrap; /* Allows medicine details to wrap */
            justify-content: space-between; /* Spreads out items */
            align-items: center; /* Vertically centers items */
        }
        .medicine-item:last-child {
            margin-bottom: 0; /* No bottom margin for the last item */
        }
        .medicine-item span {
            flex: 1; /* Allows items to take equal space */
            min-width: 150px; /* Minimum width for each span before wrapping */
            margin-right: 10px;
            margin-bottom: 5px; /* Small margin for wrapped items */
        }
        .medicine-item span strong {
            color: #4361ee; /* Highlight medicine details */
        }
        .notes-section {
            background-color: #e6f7ff; /* Light blue background for notes */
            border-left: 5px solid #2196f3; /* Blue left border */
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            color: #333;
        }
        .notes-section p {
            margin: 0;
            line-height: 1.5;
        }
        /* Message styling */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .message.info {
            background-color: #e0f7fa; /* Light cyan */
            color: #007bb5; /* Darker cyan */
            border: 1px solid #00bcd4;
        }
        .message.error {
            background-color: #ffebee; /* Light red */
            color: #c62828; /* Darker red */
            border: 1px solid #ef5350;
        }
        .back-button {
            display: inline-block;
            background-color: #6c757d; /* Grey button */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s ease;
            margin-bottom: 20px;
        }
        .back-button:hover {
            background-color: #5a6268; /* Darker grey on hover */
        }
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .search-container {
                flex-direction: column;
                align-items: stretch;
            }
            .search-container .form-group {
                min-width: unset;
                width: 100%;
            }
            .search-container button {
                width: 100%;
            }
            .prescription-card {
                padding: 15px;
            }
            .prescription-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .prescription-header h3 {
                margin-bottom: 5px;
            }
            .medicine-item {
                flex-direction: column;
                align-items: flex-start;
            }
            .medicine-item span {
                min-width: unset;
                width: 100%;
                margin-right: 0;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <?php
    // Include the sidebar. Assuming it's in admin_page/includes/sidebar.php
    include __DIR__ . '/includes/sidebar.php';
    ?>

    <div class="main-content">
        <a href="pharmacist_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h1 class="page-title">View Patient Prescriptions</h1>

        <div class="search-container">
            <form action="" method="post" style="display: flex; flex-grow: 1; gap: 15px; flex-wrap: wrap;">
                <div class="form-group">
                    <label for="patient_id">Enter Patient ID</label>
                    <input type="text" id="patient_id" name="patient_id" placeholder="e.g., 123" required
                           value="<?php echo htmlspecialchars($patient_id_to_search ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <?php echo $message; // Display any messages (info or error) to the user ?>

        <?php if ($patient_details) : // Only display patient and prescription details if a patient was found ?>
            <div class="patient-details-card">
                <h3>Patient Details</h3>
                <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($patient_details['id']); ?></p>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($patient_details['name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($patient_details['email']); ?></p>
                <?php if (!empty($patient_details['phone'])): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient_details['phone']); ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($prescriptions)) : // Check if there are any prescriptions for this patient ?>
                <?php foreach ($prescriptions as $prescription) : ?>
                    <div class="prescription-card">
                        <div class="prescription-header">
                            <h3>Prescription ID: <?php echo htmlspecialchars($prescription['prescription_id']); ?></h3>
                            <span>Date: <?php echo date('F j, Y', strtotime($prescription['prescription_date'])); ?></span>
                        </div>
                        <div class="prescription-details">
                            <p><strong>Doctor:</strong> <?php echo htmlspecialchars($prescription['doctor_name']); ?></p>
                            <p><strong>Diagnosis:</strong> <?php echo htmlspecialchars($prescription['diagnosis']); ?></p>
                            <?php if ($prescription['notes']) : ?>
                                <div class="notes-section">
                                    <p><strong>Doctor's Notes:</strong> <?php echo nl2br(htmlspecialchars($prescription['notes'])); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($prescription['updated_at'] && $prescription['updated_at'] != $prescription['prescription_date']) : ?>
                                <p style="font-size: 0.9em; color: #888; text-align: right;">
                                    <i class="fas fa-pencil-alt"></i> Last Updated: <?php echo date('F j, Y h:i A', strtotime($prescription['updated_at'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <h4>Prescribed Medicines:</h4>
                        <ul class="medicine-list">
                            <?php
                            // For each prescription, re-establish a database connection to fetch its specific medicines.
                            // This approach is straightforward. If you encounter performance issues with many prescriptions,
                            // you could optimize by fetching all medicines for all prescriptions in one query earlier.
                            require_once __DIR__ . '/includes/db_connect.php'; // Reconnect

                            $medicine_sql = "
                                SELECT
                                    pm.dosage,
                                    pm.instructions,
                                    pm.duration,
                                    m.name AS medicine_name
                                FROM
                                    prescription_medicines pm
                                JOIN
                                    medicines m ON pm.medicine_id = m.id
                                WHERE
                                    pm.prescription_id = ?";
                            $medicine_stmt = $conn->prepare($medicine_sql);
                            if ($medicine_stmt) {
                                $medicine_stmt->bind_param("i", $prescription['prescription_id']);
                                $medicine_stmt->execute();
                                $medicine_result = $medicine_stmt->get_result();

                                if ($medicine_result->num_rows > 0) {
                                    while ($med = $medicine_result->fetch_assoc()) {
                                        echo "<li class='medicine-item'>";
                                        echo "<span><strong>Medicine:</strong> " . htmlspecialchars($med['medicine_name']) . "</span>";
                                        echo "<span><strong>Dosage:</strong> " . htmlspecialchars($med['dosage']) . "</span>";
                                        echo "<span><strong>Instructions:</strong> " . htmlspecialchars($med['instructions']) . "</span>";
                                        echo "<span><strong>Duration:</strong> " . htmlspecialchars($med['duration']) . "</span>";
                                        echo "</li>";
                                    }
                                } else {
                                    echo "<li class='medicine-item'>No medicines listed for this prescription.</li>";
                                }
                                $medicine_stmt->close();
                            } else {
                                // Log error if the statement preparation itself failed
                                echo "<li class='medicine-item' style='color: red;'>Error fetching medicines for this prescription.</li>";
                                error_log("Error preparing medicine fetch for prescription ID " . $prescription['prescription_id'] . ": " . $conn->error);
                            }
                            // Close the connection for the medicine fetch
                            $conn->close();
                            ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="message info">No prescriptions found for this patient.</div>
            <?php endif; ?>

        <?php endif; // End of if ($patient_details) block ?>
    </div>
</body>
</html>