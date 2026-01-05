<?php
session_start();

// Ensure only logged-in doctors can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'doctor') {
    header("Location: doctor_login.php");
    exit();
}

$currentPage = "doctor"; // Set current page for sidebar active state
$doctorId = $_SESSION['user_id']; // Get the logged-in doctor's ID

include 'includes/db_connect.php'; // Include database connection

$doctorProfile = null;
$message = '';
$upcomingAppointments = [];

// Fetch Doctor Profile
try {
    $stmt = $conn->prepare("SELECT username, full_name, specialization, contact_number, email, license_number FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $doctorProfile = $result->fetch_assoc();
    } else {
        $message .= "<div class='message error'>Doctor profile not found.</div>";
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error fetching doctor profile: " . $e->getMessage());
    $message .= "<div class='message error'>Error fetching profile. Please try again later.</div>";
}

// Fetch Upcoming Appointments for this doctor
try {
    $stmt = $conn->prepare("
        SELECT
            a.appointment_id,
            p.full_name AS patient_name,
            a.appointment_date,
            a.appointment_time,
            a.reason,
            a.status
        FROM
            appointments a
        JOIN
            patients p ON a.patient_id = p.patient_id
        WHERE
            a.doctor_id = ? AND a.appointment_date >= CURDATE()
        ORDER BY
            a.appointment_date ASC, a.appointment_time ASC
    ");
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $upcomingAppointments[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error fetching upcoming appointments: " . $e->getMessage());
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
    <title>Doctor Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/patient_style.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">Welcome, Dr. <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>

        <?php if ($message): ?>
            <div class="message-container">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="profile-card-container">
            <div class="section-header">
                <i class="fas fa-user-md"></i>
                <h3>My Profile</h3>
            </div>
            <?php if ($doctorProfile): ?>
                <div class="profile-details-grid">
                    <div class="profile-detail-item">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['username']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['full_name']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Specialization:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['specialization']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Contact:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['contact_number']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['email']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">License No.:</span>
                        <span class="value"><?php echo htmlspecialchars($doctorProfile['license_number']); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <p>Could not load profile details.</p>
            <?php endif; ?>
        </div>

        <div class="appointments-section">
            <div class="section-header">
                <i class="fas fa-calendar-alt"></i>
                <h3>Upcoming Appointments</h3>
            </div>
            <?php if (!empty($upcomingAppointments)): ?>
                <div class="data-table-container">
                    <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>Patient Name</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($appointment['appointment_time'], 0, 5)); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['reason']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-appointments">
                    <p>You have no upcoming appointments.</p>
                </div>
            <?php endif; ?>

           <div class="dashboard-actions">
                <a href="schedule_time.php" class="action-button primary-button">
                    <i class="fas fa-clock"></i> Schedule Time for Appointments
                </a>
                <a href="create_prescription.php" class="action-button secondary-button">
                    <i class="fas fa-prescription"></i> Create Patient Prescription
                </a>
            </div>
            <div style="clear: both;"></div> </div>
        <p style="margin-top: 30px; text-align: center;"><a href="logout.php" class="back-button"><i class="fas fa-sign-out-alt"></i> Logout</a></p>
    </div>
</body>
</html>