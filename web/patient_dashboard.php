<?php
session_start();

// Ensure only logged-in patients can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'patient') {
    header("Location: patient_login.php");
    exit();
}

$currentPage = "patient"; // Set current page for sidebar active state
$patientId = $_SESSION['user_id']; // Get the logged-in patient's ID

include 'includes/db_connect.php'; // Include database connection

$patientProfile = null;
$appointments = [];
$message = '';

// Handle messages from redirects (e.g., after booking)
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'appointment_success') {
        $message = "<div class='message success'>Appointment booked successfully!</div>";
    } elseif ($_GET['status'] == 'error' && isset($_GET['msg'])) {
        $message = "<div class='message error'>" . htmlspecialchars($_GET['msg']) . "</div>";
    }
    // Clear URL parameters after displaying message
    // history.replaceState({}, document.title, window.location.pathname); // This should be handled by JS
}

// Fetch Patient Profile
try {
    $stmt = $conn->prepare("SELECT username, full_name, dob, gender, contact_number, email, address FROM patients WHERE patient_id = ?");
    $stmt->bind_param("i", $patientId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $patientProfile = $result->fetch_assoc();
    } else {
        $message .= "<div class='message error'>Patient profile not found.</div>";
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error fetching patient profile: " . $e->getMessage());
    $message .= "<div class='message error'>Error fetching profile. Please try again later.</div>";
}

// Fetch Patient Appointments
try {
    // Join with doctors table to get doctor's name
    $stmt = $conn->prepare("SELECT a.appointment_id, d.full_name AS doctor_name, d.specialization, a.appointment_date, a.appointment_time, a.reason, a.status FROM appointments a JOIN doctors d ON a.doctor_id = d.doctor_id WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
    $stmt->bind_param("i", $patientId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error fetching appointments: " . $e->getMessage());
    $message .= "<div class='message error'>Error fetching appointments. Please try again later.</div>";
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
    <title>Patient Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/patient_style.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>

        <?php if ($message): ?>
            <div class="message-container">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="profile-card-container">
            <div class="section-header">
                <i class="fas fa-user-circle"></i>
                <h3>My Profile</h3>
            </div>
            <?php if ($patientProfile): ?>
                <div class="profile-details-grid">
                    <div class="profile-detail-item">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['username']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['full_name']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Date of Birth:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['dob']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Gender:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['gender']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Contact:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['contact_number']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($patientProfile['email']); ?></span>
                    </div>
                     <div class="profile-detail-item full-width"> <span class="label">Address:</span>
                        <span class="value"><?php echo nl2br(htmlspecialchars($patientProfile['address'])); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <p>Could not load profile details.</p>
            <?php endif; ?>
        </div>

        <div class="appointments-section">
            <div class="section-header">
                <i class="fas fa-calendar-check"></i>
                <h3>My Appointments</h3>
            </div>
            <?php if (!empty($appointments)): ?>
                <div class="data-table-container"> <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['specialization']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($appointment['appointment_time'], 0, 5)); ?></td> <td><?php echo htmlspecialchars($appointment['reason']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-appointments">
                    <p>You don't have any appointments scheduled yet.</p>
                    <a href="book_appointment.php" class="book-appointment-button">
                        <i class="fas fa-calendar-plus"></i> Book New Appointment
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <p style="margin-top: 30px; text-align: center;"><a href="logout.php" class="back-button"><i class="fas fa-sign-out-alt"></i> Logout</a></p>
    </div>

    <script>
        // Optional: JavaScript to remove URL parameters after message is shown
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('status')) {
                // Remove the status parameter from the URL without reloading the page
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });
    </script>
</body>
</html>