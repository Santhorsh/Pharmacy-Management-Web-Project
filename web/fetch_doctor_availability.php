<?php
session_start();
header('Content-Type: application/json'); // Indicate JSON response

// Ensure only logged-in patients can access this script
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'patient') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

include 'includes/db_connect.php';

$selectedDate = $_GET['date'] ?? '';

$response = ['status' => 'error', 'message' => 'Invalid request.'];

if (!empty($selectedDate)) {
    // Validate date format (basic check)
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $selectedDate)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid date format.']);
        exit();
    }

    $dayOfWeek = date('l', strtotime($selectedDate)); // e.g., 'Monday', 'Tuesday'

    $doctorsAvailability = [];

    try {
        // Step 1: Get all doctors and their active schedules for the selected day
        $stmt = $conn->prepare("
            SELECT
                d.doctor_id,
                d.full_name,
                d.specialization,
                ds.start_time,
                ds.end_time,
                ds.slot_duration_minutes
            FROM doctors d
            JOIN doctor_schedules ds ON d.doctor_id = ds.doctor_id
            WHERE ds.day_of_week = ?
        ");
        $stmt->bind_param("s", $dayOfWeek);
        $stmt->execute();
        $result = $stmt->get_result();

        $scheduledDoctors = []; // To store doctors with schedules
        while ($row = $result->fetch_assoc()) {
            $doctorId = $row['doctor_id'];
            if (!isset($doctorsAvailability[$doctorId])) {
                $doctorsAvailability[$doctorId] = [
                    'doctor_id' => $doctorId,
                    'full_name' => $row['full_name'],
                    'specialization' => $row['specialization'],
                    'schedules' => []
                ];
            }
            $doctorsAvailability[$doctorId]['schedules'][] = [
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'slot_duration_minutes' => $row['slot_duration_minutes']
            ];
            $scheduledDoctors[] = $doctorId; // Keep track of doctors with schedules
        }
        $stmt->close();

        if (empty($doctorsAvailability)) {
            echo json_encode(['status' => 'success', 'doctors' => []]); // No doctors available for this day
            $conn->close();
            exit();
        }

        // Step 2: Get existing appointments for the selected date for these doctors
        $existingAppointments = [];
        if (!empty($scheduledDoctors)) {
            $placeholders = implode(',', array_fill(0, count($scheduledDoctors), '?'));
            $types = str_repeat('i', count($scheduledDoctors)); // 'i' for integer doctor_id

            $sql = "SELECT doctor_id, appointment_time FROM appointments WHERE appointment_date = ? AND doctor_id IN ($placeholders)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s" . $types, $selectedDate, ...$scheduledDoctors);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $existingAppointments[$row['doctor_id']][] = date('H:i', strtotime($row['appointment_time']));
            }
            $stmt->close();
        }

        // Step 3: Calculate available slots for each doctor
        $finalDoctorsData = [];
        foreach ($doctorsAvailability as $doctorId => $doctorInfo) {
            $availableSlots = [];
            foreach ($doctorInfo['schedules'] as $schedule) {
                $startTime = strtotime($schedule['start_time']);
                $endTime = strtotime($schedule['end_time']);
                $slotDuration = $schedule['slot_duration_minutes'] * 60; // Convert to seconds

                for ($currentTime = $startTime; $currentTime < $endTime; $currentTime += $slotDuration) {
                    $slotTime = date('H:i', $currentTime);
                    $formattedSlotTime = date('h:i A', $currentTime); // e.g., 09:00 AM

                    // Check if this slot is already booked
                    if (!isset($existingAppointments[$doctorId]) || !in_array($slotTime, $existingAppointments[$doctorId])) {
                        // Check if the slot is in the past (only for today's date)
                        if ($selectedDate == date('Y-m-d')) {
                            if ($currentTime > time()) { // Only show future slots for today
                                $availableSlots[] = $formattedSlotTime;
                            }
                        } else {
                            $availableSlots[] = $formattedSlotTime;
                        }
                    }
                }
            }
            if (!empty($availableSlots)) {
                $finalDoctorsData[] = [
                    'doctor_id' => $doctorInfo['doctor_id'],
                    'full_name' => $doctorInfo['full_name'],
                    'specialization' => $doctorInfo['specialization'],
                    'available_slots' => $availableSlots
                ];
            }
        }

        $response = ['status' => 'success', 'doctors' => $finalDoctorsData];

    } catch (Exception $e) {
        error_log("Error in fetch_doctor_availability: " . $e->getMessage());
        $response = ['status' => 'error', 'message' => 'Database error.'];
    }
}

$conn->close();
echo json_encode($response);
?>