<?php
session_start();

// Ensure only logged-in pharmacists or admins can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || ($_SESSION['role'] !== 'pharmacist' && $_SESSION['role'] !== 'admin')) {
    // Adjust this redirection based on your actual login page structure
    header("Location: ../pharmacist_login.php"); // Assuming pharmacist_login.php is the most relevant redirect
    exit();
}

// Include your database connection file.
// This path assumes db_connect.php is in clinical_management_system/includes/db_connect.php
// and this file (manage_stock.php) is in clinical_management_system/admin_page/.
// So, from admin_page, to go to includes, you go up one level (..) then down into includes.
require_once __DIR__ . '/includes/db_connect.php';

// --- Handle AJAX requests ---
// Check if the request is an AJAX request
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json'); // Respond with JSON for AJAX

    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        // Fetch all stock items
        if ($action === 'fetch') {
            try {
                // Assuming your stock table is named 'medicines' with columns: id, name, quantity, unit_price, expiry_date, supplier
                $stmt = $conn->prepare("SELECT id, name, quantity, unit_price, expiry_date, supplier FROM medicines ORDER BY name ASC");
                $stmt->execute();
                $result = $stmt->get_result();
                $stock_items = [];
                while ($row = $result->fetch_assoc()) {
                    $stock_items[] = $row;
                }
                echo json_encode(['success' => true, 'data' => $stock_items]);
            } catch (Exception $e) {
                error_log("Error fetching stock: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Failed to fetch stock items. ' . $e->getMessage()]); // Added message for debugging
            } finally {
                if (isset($stmt)) $stmt->close();
                $conn->close(); // Close connection after AJAX response
            }
            exit(); // Stop script execution after sending JSON response
        }
    } elseif (isset($_POST['action'])) {
        $action = $_POST['action'];

        // Add or Edit stock item
        if ($action === 'add' || $action === 'edit') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT); // Will be null for 'add'
            $itemName = filter_input(INPUT_POST, 'itemName', FILTER_SANITIZE_STRING);
            $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
            $unitPrice = filter_input(INPUT_POST, 'unitPrice', FILTER_VALIDATE_FLOAT);
            $expiryDate = filter_input(INPUT_POST, 'expiryDate', FILTER_SANITIZE_STRING);
            $supplier = filter_input(INPUT_POST, 'supplier', FILTER_SANITIZE_STRING);

            if (empty($itemName) || $quantity === false || $unitPrice === false) {
                echo json_encode(['success' => false, 'message' => 'Invalid input. Please fill all required fields correctly.']);
                exit();
            }

            try {
                if ($action === 'add') {
                    $stmt = $conn->prepare("INSERT INTO medicines (name, quantity, unit_price, expiry_date, supplier) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sisss", $itemName, $quantity, $unitPrice, $expiryDate, $supplier);
                } else { // 'edit'
                    if (!$id) {
                        echo json_encode(['success' => false, 'message' => 'Item ID is required for editing.']);
                        exit();
                    }
                    $stmt = $conn->prepare("UPDATE medicines SET name = ?, quantity = ?, unit_price = ?, expiry_date = ?, supplier = ? WHERE id = ?");
                    $stmt->bind_param("sisssi", $itemName, $quantity, $unitPrice, $expiryDate, $supplier, $id);
                }

                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Item ' . ($action === 'add' ? 'added' : 'updated') . ' successfully.']);
                } else {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
            } catch (Exception $e) {
                error_log("Stock " . $action . " error: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Failed to ' . ($action === 'add' ? 'add' : 'update') . ' item. ' . $e->getMessage()]); // Added message for debugging
            } finally {
                if (isset($stmt)) $stmt->close();
                $conn->close(); // Close connection after AJAX response
            }
            exit(); // Stop script execution after sending JSON response
        }

        // Delete stock item
        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid item ID for deletion.']);
                exit();
            }

            try {
                $stmt = $conn->prepare("DELETE FROM medicines WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Item deleted successfully.']);
                } else {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
            } catch (Exception $e) {
                error_log("Stock delete error: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Failed to delete item. ' . $e->getMessage()]); // Added message for debugging
            } finally {
                if (isset($stmt)) $stmt->close();
                $conn->close(); // Close connection after AJAX response
            }
            exit(); // Stop script execution after sending JSON response
        }
    }
}
// --- End of AJAX handling ---

// If it's not an AJAX request, display the HTML page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Stock Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="./css/style.css"> <link rel="stylesheet" href="./css/stock_style.css"> <style>
        /* Add/Adjust styles as needed, especially for modal, table, and buttons */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        .header h1 {
            color: #333;
            font-size: 28px;
            margin: 0;
        }
        .add-item-btn {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .add-item-btn:hover {
            background-color: #218838;
        }
        .search-bar {
            margin-bottom: 20px;
        }
        .search-bar input[type="text"] {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .stock-table-container {
            background-color: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            overflow-x: auto; /* For responsive tables */
        }
        #stockTable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        #stockTable th, #stockTable td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        #stockTable th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 14px;
        }
        #stockTable tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        #stockTable tr:hover {
            background-color: #f1f1f1;
        }
        .action-buttons .btn {
            padding: 8px 12px;
            font-size: 14px;
            border-radius: 5px;
            text-decoration: none;
            margin-right: 5px;
            cursor: pointer;
        }
        .btn-edit {
            background-color: #007bff;
            color: white;
            border: none;
        }
        .btn-edit:hover {
            background-color: #0056b3;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
            border: none;
        }
        .btn-delete:hover {
            background-color: #c82333;
        }

        /* Modal Styles */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
            padding-top: 60px;
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; /* 15% from the top and centered */
            padding: 30px;
            border: 1px solid #888;
            border-radius: 12px;
            width: 90%; /* Could be more responsive */
            max-width: 500px;
            box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2), 0 6px 20px 0 rgba(0,0,0,0.19);
            animation-name: animatetop;
            animation-duration: 0.4s;
        }
        /* Add Animation */
        @-webkit-keyframes animatetop {
            from {top:-300px; opacity:0}
            to {top:0; opacity:1}
        }
        @keyframes animatetop {
            from {top:-300px; opacity:0}
            to {top:0; opacity:1}
        }
        .close-button {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-button:hover,
        .close-button:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
        .modal-content h2 {
            margin-top: 0;
            color: #4361ee;
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .modal-content form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .modal-content form input[type="text"],
        .modal-content form input[type="number"],
        .modal-content form input[type="date"] {
            width: calc(100% - 20px);
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .modal-content form button[type="submit"] {
            background-color: #4361ee;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            width: 100%;
            margin-top: 10px;
        }
        .modal-content form button[type="submit"]:hover {
            background-color: #304ed8;
        }
        /* Message styling for popups (e.g., from script) */
        .message-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: bold;
            color: white;
            z-index: 1001;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            display: none; /* Hidden by default */
        }
        .message-popup.success {
            background-color: #28a745;
        }
        .message-popup.error {
            background-color: #dc3545;
        }
        .back-button {
            display: inline-block;
            background-color: #6c757d; /* Grey button */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s ease;
            margin-bottom: 20px;
        }
        .back-button:hover {
            background-color: #5a6268; /* Darker grey on hover */
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content">
        <a href="pharmacist_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <header class="header">
            <h1>Stock Management</h1>
            <button class="add-item-btn" onclick="openModal()"><i class="fas fa-plus-circle"></i> Add New Item</button>
        </header>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search by item name or supplier..." onkeyup="searchStock()">
        </div>

        <div class="stock-table-container">
            <table id="stockTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Item Name</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Expiry Date</th>
                        <th>Supplier</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    </tbody>
            </table>
        </div>
    </div>

    <div id="itemModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal()">&times;</span>
            <h2><span id="modalTitle">Add New Stock Item</span></h2>
            <form id="itemForm">
                <input type="hidden" id="itemId" name="id">
                <label for="itemName">Item Name:</label>
                <input type="text" id="itemName" name="itemName" required>

                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" required min="0">

                <label for="unitPrice">Unit Price:</label>
                <input type="number" id="unitPrice" name="unitPrice" step="0.01" required min="0">

                <label for="expiryDate">Expiry Date:</label>
                <input type="date" id="expiryDate" name="expiryDate">

                <label for="supplier">Supplier:</label>
                <input type="text" id="supplier" name="supplier">

                <button type="submit" id="submitBtn">Add Item</button>
            </form>
        </div>
    </div>

    <div id="messagePopup" class="message-popup"></div>

    <script src="./js/stock_script.js"></script>
</body>
</html>