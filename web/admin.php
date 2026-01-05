<?php
session_start(); // Start session to potentially check for login status or display user info later
$currentPage = "home"; // Set the current page for sidebar active state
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
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <h2 class="page-title">Home</h2>

        <div class="cards-container">
            <div class="card admin">
                <div class="card-content">
                    <span class="card-title">Admin</span>
                    </div>
                <i class="fas fa-users card-icon"></i>
            </div>

            <div class="card patient">
                <div class="card-content">
                    <span class="card-title">Patient</span>
                </div>
                <i class="fas fa-procedures card-icon"></i>
            </div>

            <div class="card doctor">
                <div class="card-content">
                    <span class="card-title">Doctor</span>
                </div>
                <i class="fas fa-user-md card-icon"></i>
            </div>

            <div class="card pharmacist">
                <div class="card-content">
                    <span class="card-title">Pharmacist</span>
                </div>
                <i class="fas fa-capsules card-icon"></i>
            </div>
        </div>
        </div>
</body>
</html>