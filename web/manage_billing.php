<?php
session_start();

// Ensure only logged-in pharmacists can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'pharmacist') {
    header("Location: ../pharmacist_login.php"); // Adjust path if login is elsewhere
    exit();
}

// Path to your database connector: in 'includes' folder within 'admin_page'
require_once __DIR__ . '/includes/db_connect.php';

$medicines_data = []; // Will store all medicine data for client-side filtering/lookup
$categories_options = []; // Will store unique categories for the filter dropdown

try {
    // Fetch all medicines with their details (id, name, unit_price, stock_quantity, category)
    $sql_medicines = "SELECT id, name, unit_price, stock_quantity, category FROM medicines ORDER BY name ASC";
    $result_medicines = $conn->query($sql_medicines);
    if ($result_medicines && $result_medicines->num_rows > 0) {
        while ($row = $result_medicines->fetch_assoc()) {
            $medicines_data[] = $row;
        }
    }

    // Fetch unique categories
    $sql_categories = "SELECT DISTINCT category FROM medicines WHERE category IS NOT NULL AND category != '' ORDER BY category ASC";
    $result_categories = $conn->query($sql_categories);
    if ($result_categories && $result_categories->num_rows > 0) {
        while ($row = $result_categories->fetch_assoc()) {
            $categories_options[] = htmlspecialchars($row['category']);
        }
    }

} catch (Exception $e) {
    error_log("Database error in manage_billing.php: " . $e->getMessage());
    // Optionally, set an error message for the user if database fetch fails
    // $message = "<div class='message error'>Error loading data. Please try again.</div>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

// Convert medicines_data to JSON for JavaScript access
$medicines_json = json_encode($medicines_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Billing</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="./css/billing.css">
</head>
<body>
    <?php
    // Path to sidebar: in 'includes' folder within 'admin_page'
    include __DIR__ . '/includes/sidebar.php';
    ?>

    <div class="main-content">
        <div class="billing-container">
            <div class="billing-header">
                <h2><i class="fas fa-file-invoice-dollar"></i> Pharmacy Billing</h2>
            </div>

            <div class="customer-info">
                <div class="info-group">
                    <label for="customer-name">Customer Name</label>
                    <input type="text" id="customer-name" value="" required>
                </div>
                <div class="info-group">
                    <label for="prescription-id">Prescription ID (Optional)</label>
                    <input type="text" id="prescription-id" value="">
                </div>
            </div>

            <div class="medicine-form">
                <h3><i class="fas fa-plus-circle"></i> Add Medicine</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="medicine-category">Category</label>
                        <select id="medicine-category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_options as $cat) : ?>
                                <option value="<?php echo $cat; ?>">
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="medicine-search">Medicine Name/ID</label>
                        <input type="text" id="medicine-search" placeholder="Type medicine name or ID" autocomplete="off">
                        <input type="hidden" id="selected-medicine-id">
                        <div id="medicine-suggestions" class="suggestions-list"></div>
                    </div>
                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" min="1" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="unit-price">Unit Price ($)</label>
                        <input type="number" id="unit-price" min="0" step="0.01" value="0.00" readonly>
                    </div>
                    <div class="form-group">
                        <button class="btn btn-primary" id="add-medicine"><i class="fas fa-plus"></i> Add</button>
                    </div>
                </div>
            </div>

            <table class="medicines-table">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Quantity</th>
                        <th>Unit Price ($)</th>
                        <th>Total ($)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="medicines-list">
                </tbody>
            </table>

            <div class="summary">
                <div class="summary-item">
                    <span class="summary-label">Subtotal:</span>
                    <span class="summary-value" id="subtotal">$0.00</span>
                </div>
                <div class="summary-item total">
                    <span class="summary-label">Total:</span>
                    <span class="summary-value" id="total">$0.00</span>
                </div>
            </div>

            <div class="text-right">
                <button class="btn print-btn" id="print-bill"><i class="fas fa-print"></i> Print Bill</button>
                <button class="btn btn-primary" id="save-bill"><i class="fas fa-save"></i> Save Bill</button>
                <button class="btn" id="refresh-form-btn" style="background-color: #6c757d; color: white;">
                    <i class="fas fa-sync-alt"></i> Refresh Form
                </button>
            </div>
        </div>
    </div>

    <script>
        const allMedicinesData = <?php echo $medicines_json; ?>;
    </script>
    <script src="../js/billing.js"></script>
</body>
</html>