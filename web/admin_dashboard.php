<?php
session_start();

// Check if user is logged in AND has the 'admin' role
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

$currentPage = "admin"; // Set current page for sidebar active state
$currentView = $_GET['view'] ?? 'patients'; // Default view is 'patients'

include 'includes/db_connect.php'; // Include database connection

$data = []; // Initialize an empty array to hold fetched data
$tableName = '';
$idColumn = '';
$displayColumns = [];

// Determine which table to query based on $currentView
switch ($currentView) {
    case 'patients':
        $tableName = 'patients';
        $idColumn = 'patient_id';
        $displayColumns = [
            'patient_id' => 'ID',
            'username' => 'Username',
            'full_name' => 'Full Name',
            'email' => 'Email',
            'contact_number' => 'Contact'
        ];
        break;
    case 'doctors':
        $tableName = 'doctors';
        $idColumn = 'doctor_id';
        $displayColumns = [
            'doctor_id' => 'ID',
            'username' => 'Username',
            'full_name' => 'Full Name',
            'specialization' => 'Specialization',
            'email' => 'Email',
            'contact_number' => 'Contact'
        ];
        break;
    case 'pharmacists':
        $tableName = 'pharmacists';
        $idColumn = 'pharmacist_id';
        $displayColumns = [
            'pharmacist_id' => 'ID',
            'username' => 'Username',
            'full_name' => 'Full Name',
            'email' => 'Email',
            'contact_number' => 'Contact'
        ];
        break;
    default:
        // Handle invalid view, redirect or show error
        $currentView = 'patients'; // Fallback
        $tableName = 'patients';
        $idColumn = 'patient_id';
        $displayColumns = [
            'patient_id' => 'ID',
            'username' => 'Username',
            'full_name' => 'Full Name',
            'email' => 'Email',
            'contact_number' => 'Contact'
        ];
        break;
}

// Fetch data from the selected table
try {
    $sql = "SELECT " . implode(', ', array_keys($displayColumns)) . " FROM " . $tableName;
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Database error fetching " . $tableName . ": " . $e->getMessage());
    $message = "<p style='color: red;'>Error fetching data. Please try again later.</p>";
    $data = [];
}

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
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">Admin Dashboard</h2>
        <p>Welcome, Admin <?php echo htmlspecialchars($_SESSION['username']); ?>! Your Admin ID: <?php echo htmlspecialchars($_SESSION['user_id']); ?></p>

        <div class="dashboard-actions">
            <a href="add_member.php?role=<?php echo htmlspecialchars($currentView); ?>" class="add-new-button">
                <i class="fas fa-plus"></i> Add New <?php echo ucfirst(rtrim($currentView, 's')); ?>
            </a>
        </div>

        <div class="tab-navigation">
            <a href="admin_dashboard.php?view=patients" class="<?php echo ($currentView == 'patients') ? 'active' : ''; ?>">Patients</a>
            <a href="admin_dashboard.php?view=doctors" class="<?php echo ($currentView == 'doctors') ? 'active' : ''; ?>">Doctors</a>
            <a href="admin_dashboard.php?view=pharmacists" class="<?php echo ($currentView == 'pharmacists') ? 'active' : ''; ?>">Pharmacists</a>
        </div>

        <div class="data-table-container">
            <h3><?php echo ucfirst($currentView); ?> List</h3>
            <?php if ($message): echo $message; endif; ?>

            <?php if (!empty($data)): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <?php foreach ($displayColumns as $colName => $colLabel): ?>
                                <th><?php echo htmlspecialchars($colLabel); ?></th>
                            <?php endforeach; ?>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <?php foreach ($displayColumns as $colName => $colLabel): ?>
                                    <td><?php echo htmlspecialchars($row[$colName]); ?></td>
                                <?php endforeach; ?>
                                <td class="action-buttons">
                                    <a href="edit_member.php?role=<?php echo htmlspecialchars($currentView); ?>&id=<?php echo htmlspecialchars($row[$idColumn]); ?>" class="edit-button">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="delete_member.php?role=<?php echo htmlspecialchars($currentView); ?>&id=<?php echo htmlspecialchars($row[$idColumn]); ?>" class="delete-button" onclick="return confirm('Are you sure you want to delete this <?php echo ucfirst(rtrim($currentView, 's')); ?>?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No <?php echo strtolower($currentView); ?> found.</p>
            <?php endif; ?>
        </div>
        <p><a href="logout.php">Logout</a></p>
    </div>
</body>
</html>