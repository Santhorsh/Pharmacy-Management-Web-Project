<?php
// This API could be used if you want to fetch medicine data on demand (e.g., for very large databases)
// For now, the client-side JS gets all medicine data at once.

// CORRECTED db_connect.php path: From 'php' folder, go up to 'clinical_management_system/',
// then into 'admin_page/includes'
require_once __DIR__ . '/../admin_page/includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search_term = $_GET['term'] ?? ''; // Search term from the client
    $medicine_id = $_GET['id'] ?? null; // Specific ID lookup

    $sql = "SELECT id, name, unit_price, stock_quantity, category FROM medicines WHERE 1=1";
    $params = [];
    $types = "";

    if ($medicine_id) {
        $sql .= " AND id = ?";
        $params[] = $medicine_id;
        $types .= "i";
    } elseif (!empty($search_term)) {
        $sql .= " AND (name LIKE ? OR id = ?)"; // Search by name or exact ID
        $params[] = "%" . $conn->real_escape_string($search_term) . "%"; // For LIKE
        $params[] = intval($search_term); // For exact ID match
        $types .= "si"; // string, integer
    }

    $sql .= " ORDER BY name ASC LIMIT 10"; // Limit suggestions

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        // Use call_user_func_array for binding a variable number of parameters
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $medicines = [];
    while ($row = $result->fetch_assoc()) {
        $medicines[] = $row;
    }

    echo json_encode($medicines);
    $stmt->close();

} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(["message" => "Invalid request method"]);
}

$conn->close();
?>