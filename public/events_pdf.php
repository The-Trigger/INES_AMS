<?php
require_once '../config/config.php';

$db = new Database();

// Get month parameter
$month = $_GET['month'] ?? date('Y-m');
$monthName = date('F Y', strtotime($month . '-01'));

// Get events for the month
$startDate = $month . '-01';
$endDate = date('Y-m-t', strtotime($startDate));

$events = $db->fetchAll("
    SELECT * FROM events
    WHERE start_date BETWEEN ? AND ? AND status = 'scheduled'
    ORDER BY start_date ASC, start_time ASC
", [$startDate, $endDate]);

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Events_Calendar_' . $month . '.pdf"');

// Simple PDF generation using HTML to PDF conversion
// For production, consider using libraries like TCPDF or mPDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Events Calendar - <?php echo $monthName; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #28a745;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #28a745;
            margin: 0;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #666;
        }
        .event {
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 15px;
            padding: 15px;
            background: #f9f9f9;
        }
        .event-date {
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 10px;
        }
        .event-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        .event-details {
            margin-bottom: 8px;
        }
        .event-details strong {
            color: #28a745;
        }
        .event-description {
            color: #666;
            line-height: 1.4;
        }
        .no-events {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 40px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INES Attendance Management System</h1>
        <p>Events Calendar - <?php echo $monthName; ?></p>
        <p>Generated on <?php echo date('F j, Y \a\t g:i A'); ?></p>
    </div>

    <?php if (!empty($events)): ?>
        <?php foreach ($events as $event): ?>
        <div class="event">
            <div class="event-date">
                <?php echo date('l, F j, Y', strtotime($event['start_date'])); ?>
                <?php if ($event['start_time']): ?>
                    at <?php echo date('g:i A', strtotime($event['start_time'])); ?>
                <?php endif; ?>
            </div>
            
            <div class="event-title"><?php echo htmlspecialchars($event['title']); ?></div>
            
            <div class="event-details">
                <?php if ($event['category']): ?>
                    <strong>Category:</strong> <?php echo htmlspecialchars($event['category']); ?><br>
                <?php endif; ?>
                
                <?php if ($event['location']): ?>
                    <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?><br>
                <?php endif; ?>
                
                <?php if ($event['start_time'] && $event['end_time']): ?>
                    <strong>Duration:</strong> 
                    <?php echo date('g:i A', strtotime($event['start_time'])); ?> - 
                    <?php echo date('g:i A', strtotime($event['end_time'])); ?><br>
                <?php endif; ?>
            </div>
            
            <?php if ($event['description']): ?>
            <div class="event-description">
                <?php echo nl2br(htmlspecialchars($event['description'])); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-events">
            <h3>No Events Scheduled</h3>
            <p>There are no events scheduled for <?php echo $monthName; ?>.</p>
        </div>
    <?php endif; ?>

    <div class="footer">
        <p>&copy; <?php echo date('Y'); ?> INES Attendance Management System. All rights reserved.</p>
        <p>This document was automatically generated from the events database.</p>
    </div>

    <script>
        // Auto-trigger print dialog for PDF generation
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
