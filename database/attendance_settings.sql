-- Attendance Time Settings Table
CREATE TABLE IF NOT EXISTS `attendance_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_type` enum('exam','class','event') NOT NULL,
  `present_before_minutes` int(11) NOT NULL DEFAULT 30 COMMENT 'Minutes before start time to mark as present',
  `present_after_minutes` int(11) NOT NULL DEFAULT 10 COMMENT 'Minutes after start time to mark as present',
  `late_start_minutes` int(11) NOT NULL DEFAULT 11 COMMENT 'Minutes after start time when late period begins',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_setting_type` (`setting_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO `attendance_settings` (`setting_type`, `present_before_minutes`, `present_after_minutes`, `late_start_minutes`) VALUES
('exam', 30, 10, 11),
('class', 15, 5, 6),
('event', 45, 15, 16)
ON DUPLICATE KEY UPDATE
  `present_before_minutes` = VALUES(`present_before_minutes`),
  `present_after_minutes` = VALUES(`present_after_minutes`),
  `late_start_minutes` = VALUES(`late_start_minutes`);
