<?php
session_start();

// Ensure only logged-in patients can access this script
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'patient') {
    header("Location: patient_login.php?status=error&msg=Unauthorized access.");
    exit();
}

include 'includes/db_connect.php';

$patientId = $_SESSION['user_id'];
$message = '';
$status = 'error';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $doctorId = $_POST['doctor_id'] ?? null;
    $appointmentDate = $_POST['appointment_date'] ?? null;
    $appointmentTime = $_POST['appointment_time'] ?? null;
    $reason = $_POST['reason'] ?? '';

    if (empty($doctorId) || empty($appointmentDate) || empty($appointmentTime)) {
        $message = "Missing required appointment details.";
    } else {
        // Convert time to HH:MM:SS format for database if needed (e.g., if JS sends '09:00 AM')
        $appointmentTimeFormatted = date('H:i:s', strtotime($appointmentTime));

        try {
            // Check if the slot is still available (prevent double booking)
            $stmt_check = $conn->prepare("SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status = 'Scheduled'");
            $stmt_check->bind_param("iss", $doctorId, $appointmentDate, $appointmentTimeFormatted);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check->num_rows > 0) {
                $message = "This time slot has just been booked. Please select another.";
            } else {
                // Insert the new appointment
                $stmt_insert = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, 'Scheduled')");
                $stmt_insert->bind_param("iisss", $patientId, $doctorId, $appointmentDate, $appointmentTimeFormatted, $reason);

                if ($stmt_insert->execute()) {
                    $message = "Appointment booked successfully!";
                    $status = 'success';
                } else {
                    $message = "Error booking appointment: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            }
            $stmt_check->close();
        } catch (Exception $e) {
            error_log("Error booking appointment: " . $e->getMessage());
            $message = "An unexpected error occurred during booking.";
        }
    }
} else {
    $message = "Invalid request method.";
}

$conn->close();

// Redirect back to patient dashboard with a message
header("Location: patient_dashboard.php?status=" . $status . "&msg=" . urlencode($message));
exit();
?>