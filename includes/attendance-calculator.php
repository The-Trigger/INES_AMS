<?php
class AttendanceCalculator {
    private $db;
    public function __construct($database) { $this->db = $database; }

    public function calculateStudentAttendance($studentId, $startDate = null, $endDate = null) {
        $startDate = $startDate ?: date('Y-m-01');
        $endDate = $endDate ?: date('Y-m-t');
        $total = $this->db->fetchOne(
            "SELECT COUNT(*) FROM attendance_logs WHERE student_id = ? AND DATE(check_in_time) BETWEEN ? AND ?",
            [$studentId, $startDate, $endDate]
        ) ?: 0;
        $present = $this->db->fetchOne(
            "SELECT COUNT(*) FROM attendance_logs WHERE student_id = ? AND status IN ('present','late') AND DATE(check_in_time) BETWEEN ? AND ?",
            [$studentId, $startDate, $endDate]
        ) ?: 0;
        $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
        return ['total_records'=>$total,'present_records'=>$present,'percentage'=>$percentage];
    }
}

function getAttendanceCalculator() { global $db; return new AttendanceCalculator($db); }
?>


