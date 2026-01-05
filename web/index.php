<?php
session_start();
$currentPage = "home";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Home</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        /* This internal style was only added to improve appearance of cards on index.php */
        /* It is now fully integrated into style.css */
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <h2 class="page-title">Home</h2>

        <div class="cards-container">
            <div class="card admin">
                <a href="admin_login.php">
                    <div class="card-content">
                        <span class="card-title">Admin</span>
                    </div>
                    <i class="fas fa-users card-icon"></i>
                </a>
            </div>

            <div class="card patient">
                <a href="patient_login.php">
                    <div class="card-content">
                        <span class="card-title">Patient</span>
                    </div>
                    <i class="fas fa-procedures card-icon"></i>
                </a>
            </div>

            <div class="card doctor">
                <a href="doctor_login.php">
                    <div class="card-content">
                        <span class="card-title">Doctor</span>
                    </div>
                    <i class="fas fa-user-md card-icon"></i>
                </a>
            </div>

            <div class="card pharmacist">
                <a href="pharmacist_login.php">
                    <div class="card-content">
                        <span class="card-title">Pharmacist</span>
                    </div>
                    <i class="fas fa-capsules card-icon"></i>
                </a>
            </div>
        </div>
    </div>
</body>
</html>