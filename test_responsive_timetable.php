<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Responsive Timetable Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .timetable-card .card-header {
            border-bottom: none;
        }
        .filter-card {
            border: 1px solid #edf0f7;
            border-radius: 16px;
            background: #f8fbff;
        }
        .timetable-table thead th {
            background: linear-gradient(135deg, #0aa20cd0, #0c9213ff);
            color: #fff;
            text-transform: uppercase;
            font-size: 0.85rem;
            border: none;
        }
        .timetable-table tbody td {
            min-width: 140px;
        }
        .time-slot {
            background: #eef3ff;
        }
        .class-cell {
            background: #fff;
            min-height: 130px;
            position: relative;
            vertical-align: top;
            padding: 0.25rem !important;
        }
        .session-item {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            margin-bottom: 0.25rem;
            padding: 0.5rem;
        }
        .session-item:last-child {
            margin-bottom: 0;
        }
        .class-name {
            font-weight: 600;
            color: #ae9e0fff;
        }
        .break {
            background: #e3b00bff;
            font-style: italic;
            text-align: center;
            font-weight: 600;
        }
        .free-time {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            background: #eef3ff;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        /* Responsive Styles */
        @media (max-width: 1200px) {
            .timetable-table tbody td {
                min-width: 120px;
                font-size: 0.85rem;
            }
            .session-item {
                padding: 0.4rem;
            }
            .class-name {
                font-size: 0.85rem;
            }
            .teacher, .room {
                font-size: 0.75rem;
            }
        }
        
        @media (max-width: 992px) {
            .timetable-table tbody td {
                min-width: 100px;
                font-size: 0.8rem;
            }
            .session-item {
                padding: 0.3rem;
            }
            .class-name {
                font-size: 0.8rem;
                margin-bottom: 0.25rem;
            }
            .teacher, .room {
                display: none;
            }
            .time-slot {
                font-size: 0.8rem;
            }
            .time-slot small {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
            /* Hide desktop table on mobile */
            .table-responsive .timetable-table {
                display: none;
            }
            
            /* Mobile timetable view */
            .mobile-timetable {
                display: block !important;
            }
            
            .mobile-day-card {
                background: white;
                border: 1px solid #e9ecef;
                border-radius: 12px;
                margin-bottom: 1rem;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .mobile-day-header {
                background: linear-gradient(135deg, #0aa20cd0, #0c9213ff);
                color: white;
                padding: 1rem;
                border-radius: 12px 12px 0 0;
                font-weight: 600;
                text-align: center;
            }
            
            .mobile-day-body {
                padding: 1rem;
            }
            
            .mobile-session {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                border-radius: 8px;
                padding: 0.75rem;
                margin-bottom: 0.75rem;
            }
            
            .mobile-session:last-child {
                margin-bottom: 0;
            }
            
            .mobile-time {
                font-weight: 600;
                color: #0aa20c;
                margin-bottom: 0.5rem;
            }
            
            .mobile-module {
                font-weight: 600;
                color: #ae9e0f;
                margin-bottom: 0.25rem;
            }
            
            .mobile-details {
                font-size: 0.85rem;
                color: #6c757d;
            }
            
            .mobile-details div {
                margin-bottom: 0.25rem;
            }
            
            .mobile-no-classes {
                text-align: center;
                color: #6c757d;
                font-style: italic;
                padding: 2rem;
            }
            
            /* Adjust filters for mobile */
            .filter-card .row {
                gap: 0.5rem;
            }
            
            .filter-card .col-md-3,
            .filter-card .col-md-4 {
                flex: 0 0 100%;
                max-width: 100%;
            }
            
            /* Statistics cards on mobile */
            .row.mt-4 .col-md-4 {
                flex: 0 0 100%;
                max-width: 100%;
                margin-bottom: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .mobile-day-header {
                padding: 0.75rem;
                font-size: 0.9rem;
            }
            
            .mobile-session {
                padding: 0.5rem;
            }
            
            .mobile-time {
                font-size: 0.9rem;
            }
            
            .mobile-module {
                font-size: 0.85rem;
            }
            
            .mobile-details {
                font-size: 0.8rem;
            }
            
            .card-header .d-flex {
                flex-direction: column;
                align-items: flex-start !important;
            }
            
            .card-header .d-flex .btn-group {
                margin-top: 0.5rem;
                width: 100%;
            }
            
            .card-header .d-flex .btn-group .btn {
                flex: 1;
            }
        }
        
        /* Print styles */
        @media print {
            .no-print {
                display: none !important;
            }
            
            .timetable-table {
                font-size: 0.8rem;
            }
            
            .session-item {
                break-inside: avoid;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #000;
            }
        }
        
        /* Test indicators */
        .device-indicator {
            position: fixed;
            top: 10px;
            right: 10px;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 9999;
        }
        
        @media (max-width: 576px) {
            .device-indicator {
                background: #dc3545;
                color: white;
            }
            .device-indicator::after {
                content: " Mobile";
            }
        }
        
        @media (min-width: 577px) and (max-width: 768px) {
            .device-indicator {
                background: #fd7e14;
                color: white;
            }
            .device-indicator::after {
                content: " Tablet";
            }
        }
        
        @media (min-width: 769px) and (max-width: 992px) {
            .device-indicator {
                background: #ffc107;
                color: black;
            }
            .device-indicator::after {
                content: " Small Desktop";
            }
        }
        
        @media (min-width: 993px) {
            .device-indicator {
                background: #28a745;
                color: white;
            }
            .device-indicator::after {
                content: " Desktop";
            }
        }
    </style>
</head>
<body>
    <div class="device-indicator"></div>
    
    <div class="container-fluid py-4">
        <div class="card timetable-card shadow-sm border-0">
            <div class="card-header bg-white border-0 pb-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h5 class="card-title mb-1">
                            <i class="fas fa-calendar-week me-2 text-primary"></i>
                            My Class Timetable (Test)
                        </h5>
                        <small class="text-muted">
                            Test Class · Day program view
                        </small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                        <button type="button" class="btn btn-success btn-sm no-print" onclick="exportToCSV()">
                            <i class="fas fa-download me-1"></i> CSV
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="card filter-card mb-4 no-print">
                    <div class="card-body">
                        <form class="row g-3">
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Academic Year</label>
                                <select class="form-select">
                                    <option value="">-- All Years --</option>
                                    <option value="2025/2026" selected>2025/2026</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label">Category</label>
                                <select class="form-select">
                                    <option value="day" selected>Day Program</option>
                                    <option value="evening">Evening Program</option>
                                    <option value="weekend">Weekend Program</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="card table-card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered timetable-table align-middle text-center mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Time</th>
                                        <th scope="col">Monday</th>
                                        <th scope="col">Tuesday</th>
                                        <th scope="col">Wednesday</th>
                                        <th scope="col">Thursday</th>
                                        <th scope="col">Friday</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="time-slot fw-semibold text-start">
                                            <div>Period 1</div>
                                            <small class="text-muted">08:00-12:30</small>
                                        </td>
                                        <td class="class-cell">
                                            <div class="session-item">
                                                <div class="class-name">Introduction to Programming</div>
                                                <div class="teacher text-muted small">
                                                    <i class="fas fa-chalkboard-teacher me-1"></i>Dr. Smith
                                                </div>
                                                <div class="room text-muted small">
                                                    <i class="fas fa-door-open me-1"></i>Lab A - Room 101
                                                </div>
                                            </div>
                                        </td>
                                        <td class="class-cell">
                                            <span class="free-time">Free</span>
                                        </td>
                                        <td class="class-cell">
                                            <div class="session-item">
                                                <div class="class-name">Business Mathematics</div>
                                                <div class="teacher text-muted small">
                                                    <i class="fas fa-chalkboard-teacher me-1"></i>Prof. Johnson
                                                </div>
                                                <div class="room text-muted small">
                                                    <i class="fas fa-door-open me-1"></i>Room 205
                                                </div>
                                            </div>
                                        </td>
                                        <td class="class-cell">
                                            <span class="free-time">Free</span>
                                        </td>
                                        <td class="class-cell">
                                            <div class="session-item">
                                                <div class="class-name">Introduction to Programming</div>
                                                <div class="teacher text-muted small">
                                                    <i class="fas fa-chalkboard-teacher me-1"></i>Dr. Smith
                                                </div>
                                                <div class="room text-muted small">
                                                    <i class="fas fa-door-open me-1"></i>Lab A - Room 101
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="break" colspan="6">
                                            LUNCH BREAK (12:30 PM - 2:00 PM)
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="time-slot fw-semibold text-start">
                                            <div>Period 2</div>
                                            <small class="text-muted">14:00-17:00</small>
                                        </td>
                                        <td class="class-cell">
                                            <span class="free-time">Free</span>
                                        </td>
                                        <td class="class-cell">
                                            <div class="session-item">
                                                <div class="class-name">Web Development</div>
                                                <div class="teacher text-muted small">
                                                    <i class="fas fa-chalkboard-teacher me-1"></i>Ms. Davis
                                                </div>
                                                <div class="room text-muted small">
                                                    <i class="fas fa-door-open me-1"></i>Lab B - Room 102
                                                </div>
                                            </div>
                                        </td>
                                        <td class="class-cell">
                                            <span class="free-time">Free</span>
                                        </td>
                                        <td class="class-cell">
                                            <span class="free-time">Free</span>
                                        </td>
                                        <td class="class-cell">
                                            <div class="session-item">
                                                <div class="class-name">Web Development</div>
                                                <div class="teacher text-muted small">
                                                    <i class="fas fa-chalkboard-teacher me-1"></i>Ms. Davis
                                                </div>
                                                <div class="room text-muted small">
                                                    <i class="fas fa-door-open me-1"></i>Lab B - Room 102
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Mobile Timetable View -->
                <div class="mobile-timetable" style="display: none;">
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">Monday</div>
                        <div class="mobile-day-body">
                            <div class="mobile-session">
                                <div class="mobile-time">8:00 AM - 12:30 PM (Period 1)</div>
                                <div class="mobile-module">Introduction to Programming</div>
                                <div class="mobile-details">
                                    <div><i class="fas fa-chalkboard-teacher"></i> Dr. Smith</div>
                                    <div><i class="fas fa-door-open"></i> Lab A - Room 101</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">Tuesday</div>
                        <div class="mobile-day-body">
                            <div class="mobile-session">
                                <div class="mobile-time">2:00 PM - 5:00 PM (Period 2)</div>
                                <div class="mobile-module">Web Development</div>
                                <div class="mobile-details">
                                    <div><i class="fas fa-chalkboard-teacher"></i> Ms. Davis</div>
                                    <div><i class="fas fa-door-open"></i> Lab B - Room 102</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">Wednesday</div>
                        <div class="mobile-day-body">
                            <div class="mobile-session">
                                <div class="mobile-time">8:00 AM - 12:30 PM (Period 1)</div>
                                <div class="mobile-module">Business Mathematics</div>
                                <div class="mobile-details">
                                    <div><i class="fas fa-chalkboard-teacher"></i> Prof. Johnson</div>
                                    <div><i class="fas fa-door-open"></i> Room 205</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">Thursday</div>
                        <div class="mobile-day-body">
                            <div class="mobile-no-classes">
                                <i class="fas fa-calendar-times"></i><br>
                                No classes scheduled
                            </div>
                        </div>
                    </div>
                    
                    <div class="mobile-day-card">
                        <div class="mobile-day-header">Friday</div>
                        <div class="mobile-day-body">
                            <div class="mobile-session">
                                <div class="mobile-time">8:00 AM - 12:30 PM (Period 1)</div>
                                <div class="mobile-module">Introduction to Programming</div>
                                <div class="mobile-details">
                                    <div><i class="fas fa-chalkboard-teacher"></i> Dr. Smith</div>
                                    <div><i class="fas fa-door-open"></i> Lab A - Room 101</div>
                                </div>
                            </div>
                            <div class="mobile-session">
                                <div class="mobile-time">2:00 PM - 5:00 PM (Period 2)</div>
                                <div class="mobile-module">Web Development</div>
                                <div class="mobile-details">
                                    <div><i class="fas fa-chalkboard-teacher"></i> Ms. Davis</div>
                                    <div><i class="fas fa-door-open"></i> Lab B - Room 102</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="row mt-4 no-print">
                    <div class="col-md-4">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <h5 class="card-title text-primary">4</h5>
                                <p class="card-text small text-muted">Total Sessions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h5 class="card-title text-success">3</h5>
                                <p class="card-text small text-muted">Different Modules</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <h5 class="card-title text-info">3</h5>
                                <p class="card-text small text-muted">Different Lecturers</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportToCSV() {
            alert('CSV export functionality would be implemented here');
        }
    </script>
</body>
</html>
