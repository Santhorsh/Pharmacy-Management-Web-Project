<?php
session_start();
header('Content-Type: application/json');

// Ensure only logged-in pharmacists can access this script
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'pharmacist') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Path to your database connector
// Assuming process_bill.php is in clinical_management_system/php/
// and db_connect.php is in clinical_management_system/admin_page/includes/
require_once __DIR__ . '/../admin_page/includes/db_connect.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Basic validation of incoming data
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received.']);
    exit();
}

if (!isset($data['customerName']) || !isset($data['medicines']) || !is_array($data['medicines']) || empty($data['medicines'])) {
    echo json_encode(['success' => false, 'message' => 'Missing customer name or no medicines added.']);
    exit();
}

$customerName = trim($data['customerName']);
$prescriptionId = isset($data['prescriptionId']) ? trim($data['prescriptionId']) : null;
$medicines = $data['medicines'];
$subtotal = isset($data['subtotal']) ? floatval($data['subtotal']) : 0;
$total = isset($data['total']) ? floatval($data['total']) : 0;
$pharmacist_id = $_SESSION['user_id']; // Get logged-in pharmacist's ID

if (empty($customerName)) {
    echo json_encode(['success' => false, 'message' => 'Customer name cannot be empty.']);
    exit();
}

$conn->begin_transaction(); // Start transaction

try {
    // 1. Insert into bills table
    $stmt = $conn->prepare("INSERT INTO bills (customer_name, prescription_id, subtotal, total, pharmacist_id, bill_date) VALUES (?, ?, ?, ?, ?, NOW())");
    if (!$stmt) {
        throw new Exception("Prepare statement for bills failed: " . $conn->error);
    }
    $stmt->bind_param("ssddi", $customerName, $prescriptionId, $subtotal, $total, $pharmacist_id);
    if (!$stmt->execute()) {
        throw new Exception("Execute statement for bills failed: " . $stmt->error);
    }
    $bill_id = $stmt->insert_id;
    $stmt->close();

    // 2. Process each medicine item
    foreach ($medicines as $item) {
        $medicine_id = isset($item['medicine_id']) ? intval($item['medicine_id']) : 0;
        $quantity = isset($item['quantity']) ? intval($item['quantity']) : 0;
        $unit_price = isset($item['unit_price']) ? floatval($item['unit_price']) : 0.0;

        if ($medicine_id <= 0 || $quantity <= 0 || $unit_price < 0) {
            throw new Exception("Invalid medicine item data received.");
        }

        // 2.1. Check current stock and medicine details (IMPORTANT: Server-side check)
        $stock_stmt = $conn->prepare("SELECT name, stock_quantity FROM medicines WHERE id = ? FOR UPDATE"); // FOR UPDATE locks the row
        if (!$stock_stmt) {
            throw new Exception("Prepare stock check failed: " . $conn->error);
        }
        $stock_stmt->bind_param("i", $medicine_id);
        $stock_stmt->execute();
        $stock_result = $stock_stmt->get_result();
        
        if ($stock_result->num_rows === 0) {
            throw new Exception("Medicine with ID " . $medicine_id . " not found.");
        }
        $medicine_data = $stock_result->fetch_assoc();
        $current_stock = $medicine_data['stock_quantity'];
        $medicine_name = $medicine_data['name'];
        $stock_stmt->close();

        if ($current_stock < $quantity) {
            throw new Exception("Insufficient stock for " . htmlspecialchars($medicine_name) . ". Available: " . $current_stock . ", Requested: " . $quantity);
        }

        // 2.2. Insert into bill_items table
        $stmt_item = $conn->prepare("INSERT INTO bill_items (bill_id, medicine_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        if (!$stmt_item) {
            throw new Exception("Prepare statement for bill_items failed: " . $conn->error);
        }
        $stmt_item->bind_param("iiid", $bill_id, $medicine_id, $quantity, $unit_price);
        if (!$stmt_item->execute()) {
            throw new Exception("Execute statement for bill_items failed: " . $stmt_item->error);
        }
        $stmt_item->close();

        // 2.3. Update medicine stock quantity
        $update_stock_stmt = $conn->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ?");
        if (!$update_stock_stmt) {
            throw new Exception("Prepare stock update failed: " . $conn->error);
        }
        $update_stock_stmt->bind_param("ii", $quantity, $medicine_id);
        if (!$update_stock_stmt->execute()) {
            throw new Exception("Execute stock update failed: " . $update_stock_stmt->error);
        }
        $update_stock_stmt->close();
    }

    $conn->commit(); // Commit transaction if all successful
    echo json_encode(['success' => true, 'message' => 'Bill saved successfully!', 'billId' => $bill_id]);

} catch (Exception $e) {
    $conn->rollback(); // Rollback transaction on error
    error_log("Bill processing error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to save bill: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>