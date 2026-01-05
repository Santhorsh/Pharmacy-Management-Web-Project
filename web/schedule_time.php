<?php
session_start();

// Ensure only logged-in doctors can access this page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'doctor') {
    header("Location: doctor_login.php");
    exit();
}

$currentPage = "doctor"; // For sidebar highlighting
$doctorId = $_SESSION['user_id'];
$message = '';

include 'includes/db_connect.php';

// Handle form submission for adding a new schedule
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_schedule'])) {
    $dayOfWeek = $_POST['day_of_week'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
    $slotDuration = $_POST['slot_duration_minutes'] ?? 30; // Default to 30

    // Basic validation
    if (empty($dayOfWeek) || empty($startTime) || empty($endTime)) {
        $message = "<div class='message error'>Please fill all required fields.</div>";
    } elseif (!in_array($dayOfWeek, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])) {
        $message = "<div class='message error'>Invalid day of week selected.</div>";
    } elseif ($startTime >= $endTime) {
        $message = "<div class='message error'>Start time must be before end time.</div>";
    } elseif ($slotDuration <= 0 || $slotDuration > 240 || ($slotDuration % 15 != 0)) { // Slot duration must be positive, max 4 hours, and multiple of 15
        $message = "<div class='message error'>Slot duration must be a positive number, a multiple of 15 (e.g., 15, 30, 45), and max 240 minutes.</div>";
    } else {
        try {
            // Check for overlapping schedules for the same doctor and day
            $stmt_check = $conn->prepare("
                SELECT schedule_id FROM doctor_schedules
                WHERE doctor_id = ? AND day_of_week = ?
                AND (
                    (start_time < ? AND end_time > ?) OR
                    (start_time < ? AND end_time > ?) OR
                    (? <= start_time AND ? >= end_time)
                )
            ");
            $stmt_check->bind_param("isssssss", $doctorId, $dayOfWeek, $endTime, $startTime, $startTime, $endTime, $startTime, $endTime);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check->num_rows > 0) {
                $message = "<div class='message error'>An overlapping schedule already exists for this day and time. Please adjust the times.</div>";
            } else {
                // Insert new schedule
                $stmt = $conn->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("isssi", $doctorId, $dayOfWeek, $startTime, $endTime, $slotDuration);

                if ($stmt->execute()) {
                    $message = "<div class='message success'>Schedule added successfully!</div>";
                } else {
                    $message = "<div class='message error'>Error adding schedule: " . $stmt->error . "</div>";
                }
                $stmt->close();
            }
            $stmt_check->close();
        } catch (Exception $e) {
            error_log("Error adding doctor schedule: " . $e->getMessage());
            $message = "<div class='message error'>An unexpected error occurred. Please try again.</div>";
        }
    }
}

// Handle deletion of a schedule
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_schedule'])) {
    $scheduleIdToDelete = $_POST['schedule_id_to_delete'] ?? null;

    if (empty($scheduleIdToDelete)) {
        $message = "<div class='message error'>Invalid schedule ID for deletion.</div>";
    } else {
        try {
            // Ensure the doctor owns this schedule before deleting
            $stmt = $conn->prepare("DELETE FROM doctor_schedules WHERE schedule_id = ? AND doctor_id = ?");
            $stmt->bind_param("ii", $scheduleIdToDelete, $doctorId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $message = "<div class='message success'>Schedule deleted successfully!</div>";
            } else {
                $message = "<div class='message error'>Could not delete schedule or schedule not found for your account.</div>";
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Error deleting doctor schedule: " . $e->getMessage());
            $message = "<div class='message error'>An unexpected error occurred during deletion.</div>";
        }
    }
}


// Fetch existing schedules for the logged-in doctor
$schedules = [];
try {
    // Order by day of week specifically, then by start time
    $stmt = $conn->prepare("SELECT schedule_id, day_of_week, start_time, end_time, slot_duration_minutes FROM doctor_schedules WHERE doctor_id = ? ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), start_time");
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $schedules[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching doctor schedules: " . $e->getMessage());
    $message .= "<div class='message error'>Error loading existing schedules.</div>";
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
    <title>Schedule Appointments</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/doctor_styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <h2 class="page-title">Manage Your Appointment Schedule</h2>

        <?php if ($message): ?>
            <div class="message-container">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="schedule-form-container">
            <div class="section-header">
                <i class="fas fa-plus-circle"></i>
                <h3>Add New Schedule Slot</h3>
            </div>
            <form method="POST" action="schedule_time.php">
                <div class="input-group">
                    <label for="day_of_week">Day of Week:</label>
                    <select id="day_of_week" name="day_of_week" required>
                        <option value="">--Select Day--</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                        <option value="Sunday">Sunday</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="start_time">Start Time:</label>
                    <input type="time" id="start_time" name="start_time" required>
                </div>
                <div class="input-group">
                    <label for="end_time">End Time:</label>
                    <input type="time" id="end_time" name="end_time" required>
                </div>
                <div class="input-group">
                    <label for="slot_duration_minutes">Slot Duration (minutes):</label>
                    <input type="number" id="slot_duration_minutes" name="slot_duration_minutes" value="30" min="15" step="15" required>
                </div>
                <div class="action-buttons">
                    <button type="submit" name="add_schedule" class="save-schedule-button">
                        <i class="fas fa-save"></i> Save Schedule
                    </button>
                </div>
            </form>
        </div>

        <div class="schedule-form-container">
            <div class="section-header">
                <i class="fas fa-list-alt"></i>
                <h3>My Current Schedules</h3>
            </div>
            <?php if (!empty($schedules)): ?>
                <div class="data-table-container">
                    <table class="schedule-table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Slot Duration</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($schedule['day_of_week']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($schedule['start_time'], 0, 5)); ?></td>
                                    <td><?php echo htmlspecialchars(substr($schedule['end_time'], 0, 5)); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['slot_duration_minutes']); ?> mins</td>
                                    <td>
                                        <form method="POST" action="schedule_time.php" onsubmit="return confirm('Are you sure you want to delete this schedule? This will affect future appointment bookings.');">
                                            <input type="hidden" name="schedule_id_to_delete" value="<?php echo htmlspecialchars($schedule['schedule_id']); ?>">
                                            <button type="submit" name="delete_schedule" class="delete-schedule-button">
                                                <i class="fas fa-trash-alt"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-schedule-found">
                    <p>No schedules found. Please add a new schedule using the form above.</p>
                </div>
            <?php endif; ?>
            <a href="doctor_dashboard.php" class="back-to-dashboard-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</body>
</html>