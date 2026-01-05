<?php
session_start();

// Ensure only logged-in admins can access this script
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include 'includes/db_connect.php';

$role = $_GET['role'] ?? '';
$id = $_GET['id'] ?? 0;

$tableName = '';
$idColumn = '';
$redirectPage = 'admin_dashboard.php?view=';
$successMessage = '';
$errorMessage = '';

// Validate role and set table/column names
switch ($role) {
    case 'patients':
        $tableName = 'patients';
        $idColumn = 'patient_id';
        $redirectPage .= 'patients';
        $successMessage = 'Patient deleted successfully.';
        $errorMessage = 'Error deleting patient.';
        break;
    case 'doctors':
        $tableName = 'doctors';
        $idColumn = 'doctor_id';
        $redirectPage .= 'doctors';
        $successMessage = 'Doctor deleted successfully.';
        $errorMessage = 'Error deleting doctor.';
        break;
    case 'pharmacists':
        $tableName = 'pharmacists';
        $idColumn = 'pharmacist_id';
        $redirectPage .= 'pharmacists';
        $successMessage = 'Pharmacist deleted successfully.';
        $errorMessage = 'Error deleting pharmacist.';
        break;
    default:
        header("Location: admin_dashboard.php?view=patients&status=error&msg=Invalid role for deletion.");
        exit();
}

// Ensure ID is valid
if ($id <= 0) {
    header("Location: " . $redirectPage . "&status=error&msg=Invalid ID for deletion.");
    exit();
}

// Perform deletion
try {
    $sql = "DELETE FROM $tableName WHERE $idColumn = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id); // 'i' for integer

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header("Location: " . $redirectPage . "&status=success&msg=" . urlencode($successMessage));
        } else {
            header("Location: " . $redirectPage . "&status=error&msg=" . urlencode("No record found with ID " . $id));
        }
    } else {
        header("Location: " . $redirectPage . "&status=error&msg=" . urlencode($errorMessage . ": " . $stmt->error));
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error deleting from " . $tableName . ": " . $e->getMessage());
    header("Location: " . $redirectPage . "&status=error&msg=" . urlencode("An unexpected error occurred during deletion."));
}

$conn->close();
exit();
?>