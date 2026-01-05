<?php
session_start();

// Ensure only logged-in admins can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

include 'includes/db_connect.php';

$role = $_GET['role'] ?? '';
$id = $_GET['id'] ?? 0;

$formTitle = 'Edit Member';
$tableName = '';
$idColumn = '';
$redirectPage = 'admin_dashboard.php?view=';
$message = '';
$formFields = [];
$memberData = null; // To hold existing member data

// Define fields and table based on role
switch ($role) {
    case 'patients':
        $formTitle = 'Edit Patient';
        $tableName = 'patients';
        $idColumn = 'patient_id';
        $redirectPage .= 'patients';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true, 'readonly' => true],
            'password' => ['label' => 'New Password (leave blank to keep current)', 'type' => 'password', 'required' => false],
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'dob' => ['label' => 'Date of Birth', 'type' => 'date', 'required' => false],
            'gender' => ['label' => 'Gender', 'type' => 'select', 'options' => ['Male', 'Female', 'Other'], 'required' => false],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'required' => false],
        ];
        break;
    case 'doctors':
        $formTitle = 'Edit Doctor';
        $tableName = 'doctors';
        $idColumn = 'doctor_id';
        $redirectPage .= 'doctors';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true, 'readonly' => true],
            'password' => ['label' => 'New Password (leave blank to keep current)', 'type' => 'password', 'required' => false],
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'specialization' => ['label' => 'Specialization', 'type' => 'text', 'required' => true],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'license_number' => ['label' => 'License Number', 'type' => 'text', 'required' => true],
        ];
        break;
    case 'pharmacists':
        $formTitle = 'Edit Pharmacist';
        $tableName = 'pharmacists';
        $idColumn = 'pharmacist_id';
        $redirectPage .= 'pharmacists';
        $formFields = [
            'username' => ['label' => 'Username', 'type' => 'text', 'required' => true, 'readonly' => true],
            'password' => ['label' => 'New Password (leave blank to keep current)', 'type' => 'password', 'required' => false],
            'full_name' => ['label' => 'Full Name', 'type' => 'text', 'required' => true],
            'contact_number' => ['label' => 'Contact Number', 'type' => 'tel', 'required' => false],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
            'license_number' => ['label' => 'License Number', 'type' => 'text', 'required' => true],
        ];
        break;
    default:
        header("Location: admin_dashboard.php?view=patients&status=error&msg=Invalid role selected.");
        exit();
}

// Fetch existing member data for pre-filling the form
if ($id > 0) {
    // Select plain 'password' column
    $sql = "SELECT *, password FROM $tableName WHERE $idColumn = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $memberData = $result->fetch_assoc();
    } else {
        header("Location: " . $redirectPage . "&status=error&msg=Member not found.");
        exit();
    }
    $stmt->close();
} else {
    header("Location: " . $redirectPage . "&status=error&msg=No member ID provided.");
    exit();
}


// Handle form submission for update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $updateFields = [];
    $updateValues = [];
    $updateTypes = '';

    foreach ($formFields as $fieldName => $fieldProps) {
        if ($fieldName == 'password') {
            // Handle password separately
            $newPassword = $_POST['password'] ?? '';
            if (!empty($newPassword)) {
                $updateFields[] = "password = ?"; // Update plain text password
                $updateValues[] = $newPassword;
                $updateTypes .= 's';
            }
        } elseif ($fieldName == 'username' && $fieldProps['readonly']) {
            // Skip username if it's readonly
            continue;
        } else {
            $value = $_POST[$fieldName] ?? '';
            if ($fieldProps['required'] && empty(trim($value))) {
                $errors[] = $fieldProps['label'] . " is required.";
            }
            $updateFields[] = "$fieldName = ?";
            $updateValues[] = trim($value);
            $updateTypes .= 's';
        }
    }

    if (empty($errors)) {
        $sql = "UPDATE $tableName SET " . implode(', ', $updateFields) . " WHERE $idColumn = ?";
        $stmt = $conn->prepare($sql);

        $updateValues[] = $id;
        $updateTypes .= 'i';

        $stmt->bind_param($updateTypes, ...$updateValues);

        if ($stmt->execute()) {
            $message = "<p style='color: green;'>Successfully updated " . rtrim($role, 's') . " details.</p>";
            header("Location: " . $redirectPage . "&status=success");
            exit();
        } else {
            if ($conn->errno == 1062) {
                $message = "<p style='color: red;'>Error: Username or Email/License Number already exists. Please choose a different one.</p>";
            } else {
                $message = "<p style='color: red;'>Error updating " . rtrim($role, 's') . ": " . $stmt->error . "</p>";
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
            <form class="data-form" method="POST" action="edit_member.php?role=<?php echo htmlspecialchars($role); ?>&id=<?php echo htmlspecialchars($id); ?>">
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
                                    <option value="<?php echo htmlspecialchars($option); ?>" <?php echo (isset($memberData[$fieldName]) && $memberData[$fieldName] == $option) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($option); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($fieldProps['type'] == 'textarea'): ?>
                             <textarea id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" <?php echo $fieldProps['required'] ? 'required' : ''; ?> rows="4"><?php echo htmlspecialchars($memberData[$fieldName] ?? ''); ?></textarea>
                        <?php elseif ($fieldName == 'password'): ?>
                             <input type="<?php echo htmlspecialchars($fieldProps['type']); ?>" id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" value="" <?php echo $fieldProps['required'] ? 'required' : ''; ?>>
                        <?php else: ?>
                            <input type="<?php echo htmlspecialchars($fieldProps['type']); ?>" id="<?php echo htmlspecialchars($fieldName); ?>" name="<?php echo htmlspecialchars($fieldName); ?>" value="<?php echo htmlspecialchars($memberData[$fieldName] ?? ''); ?>" <?php echo $fieldProps['required'] ? 'required' : ''; ?> <?php echo $fieldProps['readonly'] ? 'readonly' : ''; ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="submit-button">Update <?php echo ucfirst(rtrim($role, 's')); ?></button>
                <a href="admin_dashboard.php?view=<?php echo htmlspecialchars($role); ?>" class="back-button" style="margin-top: 15px;">Back to List</a>
            </form>
        </div>
    </div>
</body>
</html>