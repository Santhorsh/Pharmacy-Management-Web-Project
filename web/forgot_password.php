<?php
session_start();
include 'includes/db_connect.php';

$message = '';
$role = $_GET['role'] ?? ''; // e.g., 'admin', 'patient', 'doctor', 'pharmacist'

// Determine table and ID column based on role
$tableName = '';
$idColumn = '';
$redirectLogin = '';
$formTitle = 'Forgot Password';

switch ($role) {
    case 'admin':
        $tableName = 'admins';
        $idColumn = 'admin_id';
        $redirectLogin = 'admin_login.php';
        $formTitle = 'Admin Forgot Password';
        break;
    case 'patient':
        $tableName = 'patients';
        $idColumn = 'patient_id';
        $redirectLogin = 'patient_login.php';
        $formTitle = 'Patient Forgot Password';
        break;
    case 'doctor':
        $tableName = 'doctors';
        $idColumn = 'doctor_id';
        $redirectLogin = 'doctor_login.php';
        $formTitle = 'Doctor Forgot Password';
        break;
    case 'pharmacist':
        $tableName = 'pharmacists';
        $idColumn = 'pharmacist_id';
        $redirectLogin = 'pharmacist_login.php';
        $formTitle = 'Pharmacist Forgot Password';
        break;
    default:
        // Invalid role, redirect to a general login page or home
        header("Location: index.php");
        exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($newPassword) || empty($confirmPassword)) {
        $message = "<p style='color: red;'>All fields are required.</p>";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "<p style='color: red;'>Passwords do not match.</p>";
    } else {
        // Find the user by username
        $stmt_check = $conn->prepare("SELECT $idColumn FROM $tableName WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows === 1) {
            // User found, proceed to update password (plain text version)
            $stmt_update = $conn->prepare("UPDATE $tableName SET password = ? WHERE username = ?");
            $stmt_update->bind_param("ss", $newPassword, $username); // 'ss' for two strings

            if ($stmt_update->execute()) {
                $message = "<p style='color: green;'>Password successfully reset! You can now log in.</p>";
                // Optionally redirect to login page after a delay or directly
                 header("Location: " . $redirectLogin . "?status=password_reset_success");
                 exit();
            } else {
                $message = "<p style='color: red;'>Error resetting password: " . $stmt_update->error . "</p>";
            }
            $stmt_update->close();
        } else {
            $message = "<p style='color: red;'>Username not found.</p>";
        }
        $stmt_check->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($formTitle); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="login-container">
            <form class="login-form" method="POST" action="forgot_password.php?role=<?php echo htmlspecialchars($role); ?>">
                <h2><?php echo htmlspecialchars($formTitle); ?></h2>
                <?php if ($message): ?>
                    <?php echo $message; ?>
                <?php endif; ?>
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="input-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                <div class="input-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="login-button">Reset Password</button>
                <div class="forgot-password" style="margin-top: 15px; text-align: center;">
                    <a href="<?php echo htmlspecialchars($redirectLogin); ?>">Back to Login</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>