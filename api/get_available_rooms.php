<?php
session_start();
require_once '../config/config.php';

header('Content-Type: application/json; charset=utf-8');

// Clean any output
while (ob_get_level()) ob_end_clean();
ob_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

require_once '../classes/Database.php';
$db = new Database();

$start_time = $_GET['start_time'] ?? '';
$end_time = $_GET['end_time'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$days = $_GET['days'] ?? '';

if (!$start_time || !$end_time || !$start_date || !$end_date || !$days) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

// Convert days string to array
$selectedDays = explode(',', $days);
error_log("Room availability check - Days: " . json_encode($selectedDays));
error_log("Room availability check - Time slot: $start_time - $end_time");
error_log("Room availability check - Date range: $start_date to $end_date");

try {
    // Get all active rooms
    $allRooms = $db->fetchAll("SELECT id, name, number, capacity FROM rooms WHERE status = 'active' ORDER BY name");
    
    // Check room availability based on module_assignments (not timetables)
    $availableRooms = [];
    $dayNumMap = [
        'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
        'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
    ];
    
    // Check what academic years exist in the database
    $existingYears = $db->fetchAll("
        SELECT DISTINCT academic_year, semester
        FROM module_assignments ma
        WHERE ma.status = 'active'
        ORDER BY academic_year DESC, semester DESC
        LIMIT 1
    ");
    
    // Get current academic year and semester
    $currentYear = date('Y');
    $currentMonth = date('n');
    if ($currentMonth >= 9) {
        $academicYear = $currentYear . '/' . ($currentYear + 1);
        $semester = 1;
    } elseif ($currentMonth >= 1 && $currentMonth <= 6) {
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2;
    } else {
        $academicYear = ($currentYear - 1) . '/' . $currentYear;
        $semester = 2;
    }
    
    // If we have existing years and no modules for current year, use the most recent
    if (!empty($existingYears)) {
        // Check if there are any assignments for the calculated academic year
        $checkYear = $db->fetchRow("
            SELECT COUNT(*) as count
            FROM module_assignments ma
            WHERE ma.academic_year = ? AND ma.semester = ? AND ma.status = 'active'
        ", [$academicYear, $semester]);
        
        if ($checkYear && $checkYear['count'] == 0) {
            // Use the most recent academic year from database
            $academicYear = $existingYears[0]['academic_year'];
            $semester = $existingYears[0]['semester'];
        }
    }
    
    foreach ($allRooms as $room) {
        $totalDays = count($selectedDays);
        $occupiedDays = 0;
        
        // Check only the selected days for conflicts
        foreach ($selectedDays as $dayName) {
            $dayName = trim($dayName);
            if (!isset($dayNumMap[$dayName])) continue;
            
            // Check if room is occupied on this day/time
            $conflict = $db->fetchRow("
                SELECT COUNT(*) as count
                FROM module_assignments ma
                WHERE ma.room_id = ? 
                AND ma.day_of_week = ?
                AND ma.start_time = ? 
                AND ma.end_time = ?
                AND ma.status = 'active'
                AND ma.academic_year = ?
                AND ma.semester = ?
            ", [$room['id'], $dayName, $start_time, $end_time, $academicYear, $semester]);
            
            if ($conflict && $conflict['count'] > 0) {
                $occupiedDays++;
            }
        }
        
        // Determine availability status
        if ($occupiedDays === 0) {
            // Completely available for all selected days
            $room['status'] = 'available';
            $room['available_days'] = $totalDays;
            $room['occupied_days'] = 0;
            $availableRooms[] = $room;
        } elseif ($occupiedDays < $totalDays) {
            // Partially available (some days are free)
            $room['status'] = 'partial';
            $room['available_days'] = $totalDays - $occupiedDays;
            $room['occupied_days'] = $occupiedDays;
            $availableRooms[] = $room;
        }
        // If fully occupied for all selected days, don't include in results
    }
    
    // Debug: Log what we found
    error_log("Room availability check - Academic Year: $academicYear, Semester: $semester");
    error_log("Time slot: $start_time - $end_time");
    error_log("Available rooms: " . count($availableRooms));
    
    // Sort by availability (fully available first)
    usort($availableRooms, function($a, $b) {
        if ($a['status'] === 'available' && $b['status'] !== 'available') return -1;
        if ($a['status'] !== 'available' && $b['status'] === 'available') return 1;
        return $a['name'] <=> $b['name'];
    });
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'rooms' => $availableRooms,
        'total_rooms' => count($allRooms),
        'available_count' => count($availableRooms)
    ]);
    
} catch (Exception $e) {
    error_log("Get Available Rooms Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error: ' . $e->getMessage()]);
}
?>
