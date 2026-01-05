<?php
// This API is used by the Stock Management page (manage_stock.php)
// to fetch stock data.

// CORRECTED db_connect.php path: From 'php' folder, go up to 'clinical_management_system/',
// then into 'admin_page/includes'
require_once __DIR__ . '/../admin_page/includes/db_connect.php';

header('Content-Type: application/json');

$response = ["success" => false, "message" => "", "data" => []];

try {
    // You might want to filter or paginate this in a real application
    $sql = "SELECT id, name AS item_name, unit_price, stock_quantity, expiry_date, category AS supplier FROM medicines"; // Assuming 'category' might be used as 'supplier' here, or you have an actual supplier column.
    $result = $conn->query($sql);

    if ($result) {
        $stock_data = [];
        while ($row = $result->fetch_assoc()) {
            $stock_data[] = $row;
        }
        $response["success"] = true;
        $response["data"] = $stock_data;
    } else {
        throw new Exception("Query failed: " . $conn->error);
    }

} catch (Exception $e) {
    $response["message"] = "Failed to load stock data: " . $e->getMessage();
    error_log("Stock API Error: " . $e->getMessage());
    http_response_code(500); // Internal Server Error
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

echo json_encode($response);
?>