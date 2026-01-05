<?php
session_start();

// Ensure only logged-in pharmacists can access this page
// Assuming your pharmacist login page is ../pharmacist_login.php relative to this file
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'pharmacist') {
    header("Location: ../pharmacist_login.php");
    exit();
}

// You can add logic here to fetch data specific to the pharmacist dashboard,
// such as counts of pending prescriptions, low stock alerts, etc.
// For now, it primarily handles session management and page display.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./css/style.css">
    <style>
        /* Specific styles for the dashboard cards if not already in style.css */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* Responsive grid for cards */
            gap: 25px; /* Spacing between cards */
            padding: 20px 0;
        }

        .card {
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); /* Soft shadow for depth */
            padding: 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            text-decoration: none; /* Remove underline from links */
            color: #333; /* Default text color */
            transition: transform 0.3s ease, box-shadow 0.3s ease; /* Smooth hover effects */
        }

        .card:hover {
            transform: translateY(-8px); /* Lift effect on hover */
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15); /* Stronger shadow on hover */
        }

        .card-icon {
            font-size: 60px; /* Large icons */
            margin-bottom: 20px;
            color: #4361ee; /* A vibrant blue for icons */
        }

        .card-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #333;
        }

        .card p {
            font-size: 16px;
            color: #666;
            line-height: 1.5;
        }

        /* Specific colors for different card types (optional, but good for visual distinction) */
        .card.pharmacist .card-icon { color: #4361ee; } /* Blue for pharmacist-specific tasks */
        .card.admin .card-icon { color: #ff5722; } /* Orange for admin/management tasks */
        .card.patient .card-icon { color: #2196f3; } /* Lighter blue for patient-related tasks */

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .cards-container {
                grid-template-columns: 1fr; /* Stack cards on small screens */
                padding: 15px;
            }
            .card {
                padding: 25px;
            }
            .card-icon {
                font-size: 50px;
                margin-bottom: 15px;
            }
            .card-title {
                font-size: 22px;
            }
            .card p {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <?php
    // Include the sidebar. Assuming your sidebar file is in admin_page/includes/sidebar.php
    include __DIR__ . '/includes/sidebar.php';
    ?>

    <div class="main-content">
        <h1 class="page-title">Pharmacist Dashboard</h1>

        <div class="cards-container">
            <a href="pharmacist_profile.php" class="card pharmacist">
                <div class="card-content">
                    <div class="card-title">My Profile</div>
                    <p>View and update your personal details.</p>
                </div>
                <div class="card-icon"><i class="fas fa-user-tie"></i></div>
            </a>

            <a href="manage_stock.php" class="card admin"> <div class="card-content">
                    <div class="card-title">Stock Management</div>
                    <p>Manage medicine inventory and stock levels.</p>
                </div>
                <div class="card-icon"><i class="fas fa-boxes"></i></div>
            </a>

            <a href="view_patient_prescriptions.php" class="card patient">
                <div class="card-content">
                    <div class="card-title">Patient Prescriptions</div>
                    <p>View and fulfill patient prescriptions.</p>
                </div>
                <div class="card-icon"><i class="fas fa-prescription"></i></div>
            </a>

            <a href="manage_billing.php" class="card pharmacist">
                <div class="card-content">
                    <div class="card-title">Billing</div>
                    <p>Handle patient billing and payments.</p>
                </div>
                <div class="card-icon"><i class="fas fa-file-invoice-dollar"></i></div>
            </a>

            </div>
    </div>
</body>
</html>