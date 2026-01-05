<?php
session_start();

// Ensure only logged-in admins can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include 'includes/db_connect.php';

$role = $_GET['role'] ?? ''; // Get the role from the URL parameter
$formTitle = 'Add New Member';
$tableName = '';
$redirectPage = 'admin_dashboard.php?view=';
$message = '';
$formFields = [];

// Define fields based on role
switch ($role) {
    case 'patients':
        $formTitle = 'Add New Patient';
        $tableName = 'patients';
        $redirectPage .= 'patients';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
            'password' => ['label' => 'Password', 'type' => 'password', 'required' => true], // Still password type for input
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'dob' => ['label' => 'Date of Birth', 'type' => 'date', 'required' => false],
            'gender' => ['label' => 'Gender', 'type' => 'select', 'options' => ['Male', 'Female', 'Other'], 'required' => false],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'required' => false],
        ];
        break;
    case 'doctors':
        $formTitle = 'Add New Doctor';
        $tableName = 'doctors';
        $redirectPage .= 'doctors';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
            'password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'specialization' => ['label' => 'Specialization', 'type' => 'text', 'required' => true],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'license_number' => ['label' => 'License Number', 'type' => 'text', 'required' => true],
        ];
        break;
    case 'pharmacists':
        $formTitle = 'Add New Pharmacist';
        $tableName = 'pharmacists';
        $redirectPage .= 'pharmacists';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
            'password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'license_number' => ['label' => 'License Number', 'type' => 'text', 'required' => true],
        ];
        break;
    default:
        header("Location: admin_dashboard.php?view=patients");
        exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $fieldValues = [];

    foreach ($formFields as $fieldName => $fieldProps) {
        $value = $_POST[$fieldName] ?? '';
        $fieldValues[$fieldName] = trim($value);

        if ($fieldProps['required'] && empty($fieldValues[$fieldName])) {
            $errors[] = $fieldProps['label'] . " is required.";
        }
    }

    if (empty($errors)) {
        // No hashing needed for plain text password
        $passwordToStore = $fieldValues['password'];
        unset($fieldValues['password']); // Remove from list to avoid duplicating in SET clause

        // Prepare SQL statement for insertion
        $columns = implode(', ', array_keys($fieldValues));
        $placeholders = implode(', ', array_fill(0, count($fieldValues), '?'));
        // Add 'password' column manually
        $sql = "INSERT INTO $tableName ($columns, password) VALUES ($placeholders, ?)";

        $stmt = $conn->prepare($sql);

        $types = str_repeat('s', count($fieldValues)) . 's'; // All inputs plus password are strings
        $params = array_values($fieldValues);
        $params[] = $passwordToStore; // Add plain text password to params

        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $message = "<p style='color: green;'>Successfully added new " . rtrim($role, 's') . ".</p>";
            header("Location: " . $redirectPage . "&status=success");
            exit();
        } else {
            if ($conn->errno == 1062) {
                $message = "<p style='color: red;'>Error: Username or Email already exists. Please choose a different one.</p>";
            } else {
                $message = "<p style='color: red;'>Error adding " . rtrim($role, 's') . ": " . $stmt->error . "</p>";
            }
        }
    } else {
        $message = "<p style='color: red;'>" . implode("<br>", $errors) . "</p>";
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $formTitle; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="form-container">
            <form class="data-form" method="POST" action="add_member.php?role=<?php echo htmlspecialchars($role); ?>">
                <h2><?php echo $formTitle; ?></h2>
                <?php if ($message): ?>
                    <?php echo $message; ?>
                <?php endif; ?>

                <?php foreach ($formFields as $fieldName => $fieldProps): ?>
                    <div class="input-group">
                        <label for="<?php echo htmlspecialchars($fieldName); ?>"><?php echo htmlspecialchars($fieldProps['label']); ?><?php echo $fieldProps['required'] ? ' *' : ''; ?></label>
                        <?php if ($fieldProps['type'] == 'select'): ?>
                            <select id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $fieldProps['required'] ? 'required' : ''; ?>>
                                <option value="">Select <?php echo htmlspecialchars($fieldProps['label']); ?></option>
                                <?php foreach ($fieldProps['options'] as $option): ?>
                                    <option value="<?php echo htmlspecialchars($option); ?>"><?php echo htmlspecialchars($option); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($fieldProps['type'] == 'textarea'): ?>
                             <textarea id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $fieldProps['required'] ? 'required' : ''; ?> rows="4"></textarea>
                        <?php else: ?>
                            <input type="<?php echo htmlspecialchars($fieldProps['type']); ?>" id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" value="" <?php echo $fieldProps['required'] ? 'required' : ''; ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="submit-button">Add <?php echo ucfirst(rtrim($role, 's')); ?></button>
                <a href="admin_dashboard.php?view=<?php echo htmlspecialchars($role); ?>" class="back-button" style="margin-top: 15px;">Back to List</a>
            </form>
        </div>
    </div>
</body>
</html>