<?php
define('PUBLIC_ACCESS', true);
$pageTitle = 'Events & Calendar';
$pageDescription = 'Academic calendar, events and important dates';

require_once 'includes/header.php';

// Get current date and view mode
$currentDate = date('Y-m-d');
$viewMode = $_GET['view'] ?? 'upcoming';
$month = $_GET['month'] ?? date('Y-m');

// Get events based on view mode
if ($viewMode === 'calendar') {
    // Calendar view - get events for the selected month
    $startDate = $month . '-01';
    $endDate = date('Y-m-t', strtotime($startDate));
    
    $events = $db->fetchAll("
        SELECT * FROM events 
        WHERE (start_date BETWEEN ? AND ?) 
        OR (end_date BETWEEN ? AND ?)
        OR (start_date <= ? AND end_date >= ?)
        ORDER BY start_date ASC, start_time ASC
    ", [$startDate, $endDate, $startDate, $endDate, $startDate, $endDate]);
} else {
    // Upcoming/past events
    $dateCondition = $viewMode === 'upcoming' ? '>=' : '<';
    $orderDirection = $viewMode === 'upcoming' ? 'ASC' : 'DESC';
    
    $events = $db->fetchAll("
        SELECT * FROM events 
        WHERE start_date {$dateCondition} ? 
        AND status != 'cancelled'
        ORDER BY start_date {$orderDirection}, start_time {$orderDirection}
        LIMIT 50
    ", [$currentDate]);
}

// Get event categories
$categories = $db->fetchAll("
    SELECT DISTINCT category 
    FROM events 
    WHERE status = 'scheduled'
    ORDER BY category
");

?>

<!-- Additional CSS for events page -->
<style>
        .events-hero {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-green-dark) 100%);
            color: var(--white);
            padding: 3rem 0;
            text-align: center;
        }
        
        .view-tabs {
            display: flex;
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin: 2rem 0;
            overflow: hidden;
        }
        
        .view-tab {
            flex: 1;
            padding: 1rem 2rem;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-decoration: none;
            color: var(--dark-gray);
            text-align: center;
        }
        
        .view-tab.active {
            background: var(--primary-green);
            color: var(--white);
        }
        
        .view-tab.pdf-download {
            background: #dc3545;
            color: var(--white);
            margin-left: auto;
        }
        
        .view-tab.pdf-download:hover {
            background: #c82333;
            color: var(--white);
        }
        
        .view-tab:hover:not(.active) {
            background: var(--light-gray);
        }
        
        .calendar-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 2rem;
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }
        
        .calendar-nav {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .calendar-nav button {
            background: var(--primary-green);
            color: var(--white);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .calendar-nav button:hover {
            background: var(--primary-green-dark);
        }
        
        .calendar-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin: 0 2rem;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: var(--border-color);
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .calendar-header-cell {
            background: var(--primary-green);
            color: var(--white);
            padding: 1rem;
            text-align: center;
            font-weight: 600;
        }
        
        .calendar-cell {
            background: var(--white);
            min-height: 120px;
            padding: 0.5rem;
            position: relative;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .calendar-cell:hover {
            background: var(--light-gray);
        }
        
        .calendar-cell.other-month {
            background: #f8f9fa;
            color: var(--medium-gray);
        }
        
        .calendar-cell.today {
            background: rgba(40, 167, 69, 0.1);
            border: 2px solid var(--primary-green);
        }
        
        .calendar-date {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .calendar-events {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .calendar-event {
            background: var(--secondary-yellow);
            color: var(--dark-gray);
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .calendar-event:hover {
            background: var(--primary-green);
            color: var(--white);
        }
        
        .calendar-event.academic {
            background: var(--primary-green);
            color: var(--white);
        }
        
        .calendar-event.sports {
            background: #dc3545;
            color: var(--white);
        }
        
        .calendar-event.cultural {
            background: #6f42c1;
            color: var(--white);
        }
        
        .events-list {
            display: grid;
            gap: 1.5rem;
        }
        
        .event-card {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 2rem;
            transition: var(--transition);
            cursor: pointer;
            border-left: 4px solid var(--primary-green);
        }
        
        .event-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        
        .event-card.academic {
            border-left-color: var(--primary-green);
        }
        
        .event-card.sports {
            border-left-color: #dc3545;
        }
        
        .event-card.cultural {
            border-left-color: #6f42c1;
        }
        
        .event-card.general {
            border-left-color: var(--secondary-yellow);
        }
        
        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .event-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 0.5rem;
        }
        
        .event-category {
            background: var(--primary-green);
            color: var(--white);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .event-date-time {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 1rem;
            color: var(--medium-gray);
        }
        
        .event-date-time i {
            color: var(--primary-green);
            width: 16px;
        }
        
        .event-description {
            color: var(--medium-gray);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .event-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--medium-gray);
            font-weight: 500;
        }
        
        .event-location i {
            color: var(--primary-green);
        }
        
        /* Modal Styles */
        .event-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal-content {
            background: var(--white);
            max-width: 600px;
            margin: 2rem auto;
            border-radius: var(--border-radius);
            position: relative;
        }
        
        .modal-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 2rem;
            color: var(--medium-gray);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .modal-close:hover {
            color: var(--dark-gray);
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-actions {
            padding: 1rem 2rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 1rem;
        }
        
        .export-btn {
            background: var(--secondary-yellow);
            color: var(--dark-gray);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .export-btn:hover {
            background: var(--secondary-yellow-dark);
        }
        
        @media (max-width: 768px) {
            .view-tabs {
                flex-direction: column;
            }
            
            .calendar-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .calendar-nav {
                justify-content: center;
            }
            
            .calendar-grid {
                grid-template-columns: repeat(7, 1fr);
                gap: 1px;
            }
            
            .calendar-cell {
                min-height: 80px;
                padding: 0.25rem;
            }
            
            .calendar-event {
                font-size: 0.6rem;
                padding: 1px 2px;
            }
            
            .event-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .event-date-time {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }
            
            .modal-content {
                margin: 1rem;
                max-width: none;
            }
        }
</style>
    
    <!-- Hero Section -->
    <section class="events-hero">
        <div class="container">
            <h1>Events & Academic Calendar</h1>
            <p>Stay informed about upcoming events, important dates, and academic activities</p>
        </div>
    </section>
    
    <main class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
        
        <!-- View Tabs -->
        <div class="view-tabs">
            <a href="?view=upcoming" class="view-tab <?php echo $viewMode === 'upcoming' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-plus"></i>
                Upcoming Events
            </a>
            <a href="?view=calendar" class="view-tab <?php echo $viewMode === 'calendar' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i>
                Calendar View
            </a>
            <a href="?view=past" class="view-tab <?php echo $viewMode === 'past' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i>
                Past Events
            </a>
            <a href="events_pdf.php?month=<?php echo $month; ?>" class="view-tab pdf-download" target="_blank">
                <i class="fas fa-file-pdf"></i>
                Download PDF
            </a>
        </div>
        
        <?php if ($viewMode === 'calendar'): ?>
            <!-- Calendar View -->
            <div class="calendar-header">
                <div class="calendar-nav">
                    <button onclick="changeMonth(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <h2 class="calendar-title" id="calendarTitle">
                        <?php echo date('F Y', strtotime($month . '-01')); ?>
                    </h2>
                    <button onclick="changeMonth(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                
                <div>
                    <button class="export-btn" onclick="exportCalendar()">
                        <i class="fas fa-download"></i>
                        Export PDF
                    </button>
                </div>
            </div>
            
            <div class="calendar-grid" id="calendarGrid">
                <!-- Calendar will be generated by JavaScript -->
            </div>
            
        <?php else: ?>
            <!-- List View -->
            <div class="events-list">
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $event): ?>
                        <div class="event-card <?php echo $event['category']; ?>" onclick="openEventModal(<?php echo $event['id']; ?>)">
                            <div class="event-header">
                                <div>
                                    <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <span class="event-category <?php echo $event['category']; ?>">
                                        <?php echo ucfirst($event['category']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="event-date-time">
                                <div>
                                    <i class="fas fa-calendar"></i>
                                    <?php 
                                    $startDate = date('M d, Y', strtotime($event['start_date']));
                                    $endDate = $event['end_date'] && $event['end_date'] !== $event['start_date'] 
                                        ? ' - ' . date('M d, Y', strtotime($event['end_date'])) 
                                        : '';
                                    echo $startDate . $endDate;
                                    ?>
                                </div>
                                
                                <?php if ($event['start_time']): ?>
                                    <div>
                                        <i class="fas fa-clock"></i>
                                        <?php 
                                        echo date('H:i', strtotime($event['start_time']));
                                        if ($event['end_time']) {
                                            echo ' - ' . date('H:i', strtotime($event['end_time']));
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($event['description']): ?>
                                <p class="event-description">
                                    <?php echo htmlspecialchars(substr($event['description'], 0, 200)); ?>
                                    <?php echo strlen($event['description']) > 200 ? '...' : ''; ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($event['location']): ?>
                                <div class="event-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($event['location']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($event['organizer']): ?>
                                <div class="event-location" style="margin-top: 0.5rem;">
                                    <i class="fas fa-user-tie"></i>
                                    <span><strong>Organizer:</strong> <?php echo htmlspecialchars($event['organizer']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($event['registration_required']): ?>
                                <div style="margin-top: 0.5rem; color: #ff6b6b;">
                                    <i class="fas fa-user-plus"></i>
                                    <span><strong>Registration Required</strong></span>
                                    <?php if ($event['registration_deadline']): ?>
                                        <span style="display: block; font-size: 0.9rem;">
                                            Deadline: <?php echo date('M d, Y', strtotime($event['registration_deadline'])); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($event['max_participants']): ?>
                                <div style="margin-top: 0.5rem; color: var(--medium-gray);">
                                    <i class="fas fa-users"></i>
                                    <span>Max Participants: <?php echo $event['max_participants']; ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    
                <?php else: ?>
                    <div class="text-center" style="padding: 3rem;">
                        <i class="fas fa-calendar-times fa-3x" style="color: var(--border-color); margin-bottom: 1rem;"></i>
                        <h3>No Events Found</h3>
                        <p style="color: var(--medium-gray);">
                            <?php if ($viewMode === 'upcoming'): ?>
                                No upcoming events are currently scheduled.
                            <?php else: ?>
                                No past events found.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <!-- Event Modal -->
    <div class="event-modal" id="eventModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeEventModal()">
                <i class="fas fa-times"></i>
            </button>
            <div class="modal-header">
                <div id="modalCategory" class="event-category"></div>
                <h2 id="modalTitle" class="event-title"></h2>
                <div class="event-date-time">
                    <div id="modalDate"></div>
                    <div id="modalTime"></div>
                </div>
            </div>
            <div class="modal-body">
                <div id="modalLocation" class="event-location" style="margin-bottom: 1rem;"></div>
                <div id="modalDescription" class="event-description"></div>
            </div>
            <div class="modal-actions">
                <button class="export-btn" onclick="exportEvent()">
                    <i class="fas fa-calendar-plus"></i>
                    Add to Calendar
                </button>
                <button class="export-btn" onclick="shareEvent()">
                    <i class="fas fa-share"></i>
                    Share Event
                </button>
            </div>
        </div>
    </div>
    
    <script>
        let currentMonth = '<?php echo $month; ?>';
        let currentEvents = <?php echo json_encode($events); ?>;
        
        // Generate calendar
        function generateCalendar(month) {
            const grid = document.getElementById('calendarGrid');
            if (!grid) return;
            
            const firstDay = new Date(month + '-01');
            const lastDay = new Date(firstDay.getFullYear(), firstDay.getMonth() + 1, 0);
            const startDate = new Date(firstDay);
            startDate.setDate(startDate.getDate() - firstDay.getDay());
            
            let html = '';
            
            // Header row
            const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            days.forEach(day => {
                html += `<div class="calendar-header-cell">${day}</div>`;
            });
            
            // Calendar cells
            const today = new Date().toISOString().split('T')[0];
            
            for (let i = 0; i < 42; i++) {
                const cellDate = new Date(startDate);
                cellDate.setDate(startDate.getDate() + i);
                const dateStr = cellDate.toISOString().split('T')[0];
                
                const isCurrentMonth = cellDate.getMonth() === firstDay.getMonth();
                const isToday = dateStr === today;
                
                let cellClass = 'calendar-cell';
                if (!isCurrentMonth) cellClass += ' other-month';
                if (isToday) cellClass += ' today';
                
                // Get events for this date
                const dayEvents = currentEvents.filter(event => {
                    const eventStart = event.start_date;
                    const eventEnd = event.end_date || event.start_date;
                    return dateStr >= eventStart && dateStr <= eventEnd;
                });
                
                let eventsHtml = '';
                dayEvents.slice(0, 3).forEach(event => {
                    eventsHtml += `<div class="calendar-event ${event.category}" onclick="openEventModal(${event.id})">${event.title}</div>`;
                });
                
                if (dayEvents.length > 3) {
                    eventsHtml += `<div class="calendar-event">+${dayEvents.length - 3} more</div>`;
                }
                
                html += `
                    <div class="${cellClass}" onclick="selectDate('${dateStr}')">
                        <div class="calendar-date">${cellDate.getDate()}</div>
                        <div class="calendar-events">${eventsHtml}</div>
                    </div>
                `;
            }
            
            grid.innerHTML = html;
        }
        
        // Change month
        function changeMonth(direction) {
            const date = new Date(currentMonth + '-01');
            date.setMonth(date.getMonth() + direction);
            currentMonth = date.toISOString().substr(0, 7);
            
            // Update URL and reload
            window.location.href = `?view=calendar&month=${currentMonth}`;
        }
        
        // Open event modal
        function openEventModal(eventId) {
            fetch(`../api/get_event.php?id=${eventId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const event = data.event;
                        
                        document.getElementById('modalCategory').textContent = 
                            event.category.charAt(0).toUpperCase() + event.category.slice(1);
                        document.getElementById('modalCategory').className = `event-category ${event.category}`;
                        document.getElementById('modalTitle').textContent = event.title;
                        
                        // Format date
                        const startDate = new Date(event.start_date).toLocaleDateString('en-US', {
                            year: 'numeric', month: 'long', day: 'numeric'
                        });
                        const endDate = event.end_date && event.end_date !== event.start_date
                            ? ' - ' + new Date(event.end_date).toLocaleDateString('en-US', {
                                year: 'numeric', month: 'long', day: 'numeric'
                            }) : '';
                        document.getElementById('modalDate').innerHTML = 
                            `<i class="fas fa-calendar"></i> ${startDate}${endDate}`;
                        
                        // Format time
                        let timeHtml = '';
                        if (event.start_time) {
                            const startTime = new Date('2000-01-01 ' + event.start_time).toLocaleTimeString('en-US', {
                                hour: '2-digit', minute: '2-digit'
                            });
                            const endTime = event.end_time 
                                ? ' - ' + new Date('2000-01-01 ' + event.end_time).toLocaleTimeString('en-US', {
                                    hour: '2-digit', minute: '2-digit'
                                }) : '';
                            timeHtml = `<i class="fas fa-clock"></i> ${startTime}${endTime}`;
                        }
                        document.getElementById('modalTime').innerHTML = timeHtml;
                        
                        // Location
                        const locationHtml = event.location 
                            ? `<i class="fas fa-map-marker-alt"></i> ${event.location}`
                            : '';
                        document.getElementById('modalLocation').innerHTML = locationHtml;
                        
                        // Description
                        document.getElementById('modalDescription').innerHTML = 
                            event.description ? event.description.replace(/\n/g, '<br>') : '';
                        
                        // Add organizer and registration details to modal body
                        let detailsHtml = '';
                        if (event.organizer) {
                            detailsHtml += `<div style="margin: 1rem 0; padding-top: 1rem; border-top: 1px solid #eee;">
                                <i class="fas fa-user-tie"></i> <strong>Organizer:</strong> ${event.organizer}
                            </div>`;
                        }
                        if (event.registration_required) {
                            let regHtml = `<div style="margin: 1rem 0; color: #ff6b6b;">
                                <i class="fas fa-user-plus"></i> <strong>Registration Required</strong>`;
                            if (event.registration_deadline) {
                                const deadline = new Date(event.registration_deadline).toLocaleDateString('en-US', {
                                    year: 'numeric', month: 'long', day: 'numeric'
                                });
                                regHtml += `<br><small>Deadline: ${deadline}</small>`;
                            }
                            regHtml += '</div>';
                            detailsHtml += regHtml;
                        }
                        if (event.max_participants && !event.registration_required) {
                            detailsHtml += `<div style="margin: 1rem 0;">
                                <i class="fas fa-users"></i> <strong>Max Participants:</strong> ${event.max_participants}
                            </div>`;
                        }
                        if (detailsHtml) {
                            document.getElementById('modalDescription').innerHTML += detailsHtml;
                        }
                        
                        // Show modal
                        document.getElementById('eventModal').style.display = 'block';
                        document.body.style.overflow = 'hidden';
                        
                        // Store current event for export
                        window.currentEvent = event;
                    }
                })
                .catch(error => {
                    console.error('Error loading event:', error);
                });
        }
        
        // Close event modal
        function closeEventModal() {
            document.getElementById('eventModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Export calendar to PDF
        function exportCalendar() {
            window.open(`../api/export_calendar.php?month=${currentMonth}&format=pdf`, '_blank');
        }
        
        // Export event to calendar
        function exportEvent() {
            if (window.currentEvent) {
                const event = window.currentEvent;
                const startDate = new Date(event.start_date + (event.start_time ? 'T' + event.start_time : 'T00:00:00'));
                const endDate = event.end_date && event.end_time 
                    ? new Date(event.end_date + 'T' + event.end_time)
                    : new Date(startDate.getTime() + (2 * 60 * 60 * 1000)); // 2 hours default
                
                const icsContent = `BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//INES AMS//Event//EN
BEGIN:VEVENT
UID:${event.id}@ines.ac.rw
DTSTAMP:${new Date().toISOString().replace(/[-:]/g, '').split('.')[0]}Z
DTSTART:${startDate.toISOString().replace(/[-:]/g, '').split('.')[0]}Z
DTEND:${endDate.toISOString().replace(/[-:]/g, '').split('.')[0]}Z
SUMMARY:${event.title}
DESCRIPTION:${event.description || ''}
LOCATION:${event.location || ''}
END:VEVENT
END:VCALENDAR`;
                
                const blob = new Blob([icsContent], { type: 'text/calendar' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `${event.title.replace(/[^a-z0-9]/gi, '_')}.ics`;
                a.click();
                URL.revokeObjectURL(url);
            }
        }
        
        // Share event
        function shareEvent() {
            if (window.currentEvent && navigator.share) {
                const event = window.currentEvent;
                navigator.share({
                    title: event.title,
                    text: event.description,
                    url: window.location.href
                });
            } else if (window.currentEvent) {
                // Fallback to copy to clipboard
                const event = window.currentEvent;
                const shareText = `${event.title}\n${event.description}\n${window.location.href}`;
                navigator.clipboard.writeText(shareText).then(() => {
                    alert('Event details copied to clipboard!');
                });
            }
        }
        
        // Close modal when clicking outside
        document.getElementById('eventModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEventModal();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEventModal();
            }
        });
        
        // Initialize calendar if in calendar view
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('calendarGrid')) {
                generateCalendar(currentMonth);
            }
        });
    </script>

<?php
$inlineJS = "
// Events-specific JavaScript initialization
console.log('Events page loaded successfully');
";

require_once 'includes/footer.php';
?>
