<?php
session_start();

// Ensure only logged-in pharmacists can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'pharmacist') {
    header("Location: pharmacist_login.php");
    exit();
}

$currentPage = "pharmacist"; // For sidebar highlighting
$pharmacistId = $_SESSION['user_id'];
$message = '';

include 'includes/db_connect.php';

$pharmacistProfile = null;

// Fetch Pharmacist Profile
try {
    $stmt = $conn->prepare("SELECT username, full_name, contact_number, email FROM pharmacists WHERE pharmacist_id = ?");
    $stmt->bind_param("i", $pharmacistId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $pharmacistProfile = $result->fetch_assoc();
    } else {
        $message .= "<div class='message error'>Pharmacist profile not found.</div>";
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Database error fetching pharmacist profile: " . $e->getMessage());
    $message .= "<div class='message error'>Error fetching profile. Please try again later.</div>";
}

// Handle profile update (add this functionality if desired later)
// if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) { ... }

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
    <title>My Profile - Pharmacist</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="patient_css/patient_styles.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">My Pharmacist Profile</h2>

        <?php if ($message): ?>
            <div class="message-container">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="profile-card-container">
            <div class="section-header">
                <i class="fas fa-user-tag"></i>
                <h3>Personal Information</h3>
            </div>
            <?php if ($pharmacistProfile): ?>
                <div class="profile-details-grid">
                    <div class="profile-detail-item">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($pharmacistProfile['username']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($pharmacistProfile['full_name']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Contact:</span>
                        <span class="value"><?php echo htmlspecialchars($pharmacistProfile['contact_number']); ?></span>
                    </div>
                    <div class="profile-detail-item">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($pharmacistProfile['email']); ?></span>
                    </div>
                </div>
                <div style="text-align: right; margin-top: 20px;">
                    </div>
            <?php else: ?>
                <p>Could not load profile details.</p>
            <?php endif; ?>
        </div>

        <p style="margin-top: 30px; text-align: center;"><a href="pharmacist_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Dashboard</a></p>
    </div>
</body>
</html>