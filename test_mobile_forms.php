<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mobile Form Styles Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 1rem 0;
        }
        
        .mobile-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .device-info {
            position: fixed;
            top: 10px;
            left: 10px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            z-index: 9999;
        }
        
        /* Enhanced Form Styles */
        .filter-card {
            border: 1px solid #edf0f7;
            border-radius: 16px;
            background: linear-gradient(135deg, #f8fbff 0%, #e8f4ff 100%);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            position: relative;
            margin-bottom: 2rem;
        }
        
        .filter-card .card-body {
            padding: 1.5rem;
        }
        
        .filter-card .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-card .form-select {
            background-color: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #495057;
            transition: all 0.3s ease;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%230aa20c' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1.25em;
            padding-right: 2.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        }
        
        .filter-card .form-select:hover {
            border-color: #0aa20c;
            box-shadow: 0 4px 8px rgba(10, 162, 12, 0.15);
            transform: translateY(-1px);
        }
        
        .filter-card .form-select:focus {
            border-color: #0aa20c;
            box-shadow: 0 0 0 0.2rem rgba(10, 162, 12, 0.25);
            outline: none;
        }
        
        .filter-card .form-select:active {
            border-color: #0c9213;
            box-shadow: 0 0 0 0.2rem rgba(12, 146, 19, 0.25);
        }
        
        .filter-card .form-select option {
            padding: 0.75rem;
            background-color: white;
            color: #495057;
            font-weight: 500;
        }
        
        .filter-card .form-select option:hover {
            background-color: #f8fbff;
        }
        
        .filter-card .form-select option:checked {
            background-color: #0aa20c;
            color: white;
            font-weight: 600;
        }
        
        .filter-card .input-group {
            position: relative;
        }
        
        .filter-card .input-group .form-control {
            background-color: white;
            border: 2px solid #e9ecef;
            border-radius: 10px 0 0 10px;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #495057;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        }
        
        .filter-card .input-group .form-control:hover {
            border-color: #0aa20c;
            box-shadow: 0 4px 8px rgba(10, 162, 12, 0.15);
            transform: translateY(-1px);
        }
        
        .filter-card .input-group .form-control:focus {
            border-color: #0aa20c;
            box-shadow: 0 0 0 0.2rem rgba(10, 162, 12, 0.25);
            outline: none;
        }
        
        .filter-card .input-group .btn {
            background: linear-gradient(135deg, #0aa20c 0%, #0c9213 100%);
            border: none;
            border-radius: 0 10px 10px 0;
            padding: 0.75rem 1rem;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(10, 162, 12, 0.3);
        }
        
        .filter-card .input-group .btn:hover {
            background: linear-gradient(135deg, #0c9213 0%, #0aa20c 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(10, 162, 12, 0.4);
        }
        
        .filter-card .input-group .btn:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(10, 162, 12, 0.3);
        }
        
        .filter-card .input-group .btn i {
            font-size: 0.9rem;
        }
        
        /* Enhanced filter section title */
        .filter-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0aa20c 0%, #0c9213 50%, #ae9e0f 100%);
            border-radius: 16px 16px 0 0;
        }
        
        .filter-card {
            position: relative;
        }
        
        /* Mobile form enhancements */
        @media (max-width: 768px) {
            .filter-card {
                margin-bottom: 1rem;
                border-radius: 12px;
            }
            
            .filter-card .card-body {
                padding: 1rem;
            }
            
            .filter-card .form-label {
                font-size: 0.8rem;
                margin-bottom: 0.4rem;
                letter-spacing: 0.3px;
            }
            
            .filter-card .form-select {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                padding-right: 2.5rem;
                border-radius: 8px;
                min-height: 48px; /* Touch-friendly height */
            }
            
            .filter-card .input-group .form-control {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                border-radius: 8px 0 0 8px;
                min-height: 48px; /* Touch-friendly height */
            }
            
            .filter-card .input-group .btn {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                border-radius: 0 8px 8px 0;
                min-height: 48px; /* Touch-friendly height */
            }
            
            /* Remove hover effects on mobile for better performance */
            .filter-card .form-select:hover,
            .filter-card .input-group .form-control:hover,
            .filter-card .input-group .btn:hover {
                transform: none;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            }
            
            /* Active states for mobile */
            .filter-card .form-select:active,
            .filter-card .input-group .form-control:active,
            .filter-card .input-group .btn:active {
                transform: scale(0.98);
                transition: transform 0.1s ease;
            }
        }
        
        @media (max-width: 576px) {
            .filter-card {
                margin-bottom: 0.75rem;
                border-radius: 10px;
            }
            
            .filter-card .card-body {
                padding: 0.75rem;
            }
            
            .filter-card .form-label {
                font-size: 0.75rem;
                margin-bottom: 0.3rem;
                letter-spacing: 0.2px;
            }
            
            .filter-card .form-select {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
                padding-right: 2.2rem;
                border-radius: 6px;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            .filter-card .input-group .form-control {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
                border-radius: 6px 0 0 6px;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            .filter-card .input-group .btn {
                padding: 0.7rem 0.6rem;
                font-size: 0.85rem;
                border-radius: 0 6px 6px 0;
                min-height: 44px; /* iOS touch target minimum */
            }
            
            /* Better spacing for small screens */
            .filter-card .row.g-3 {
                gap: 0.75rem;
            }
            
            /* Make dropdown arrow larger on mobile */
            .filter-card .form-select {
                background-size: 1.4em;
                background-position: right 0.6rem center;
            }
        }
        
        /* Extra small screens (iPhone SE, etc.) */
        @media (max-width: 400px) {
            .filter-card .form-label {
                font-size: 0.7rem;
            }
            
            .filter-card .form-select {
                padding: 0.6rem 0.7rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .input-group .form-control {
                padding: 0.6rem 0.7rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .input-group .btn {
                padding: 0.6rem 0.5rem;
                font-size: 0.8rem;
                min-height: 40px;
            }
            
            .filter-card .card-body {
                padding: 0.5rem;
            }
        }
        
        /* Device indicators */
        @media (max-width: 400px) {
            .device-info::after { content: " iPhone SE"; }
        }
        @media (min-width: 401px) and (max-width: 576px) {
            .device-info::after { content: " Mobile"; }
        }
        @media (min-width: 577px) and (max-width: 768px) {
            .device-info::after { content: " Tablet"; }
        }
        @media (min-width: 769px) {
            .device-info::after { content: " Desktop"; }
        }
        
        /* Touch feedback */
        .filter-card .form-select,
        .filter-card .input-group .form-control,
        .filter-card .input-group .btn {
            -webkit-tap-highlight-color: rgba(10, 162, 12, 0.1);
        }
        
        /* Prevent zoom on iOS */
        @supports (-webkit-touch-callout: none) {
            .filter-card .form-select,
            .filter-card .input-group .form-control {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="device-info">Device:</div>
    
    <div class="mobile-container">
        <h2 class="text-center mb-4">Mobile Form Styles Test</h2>
        
        <!-- Test Form -->
        <div class="filter-card">
            <div class="card-body">
                <h3 class="mb-4">Filter Options</h3>
                <form class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Academic Year</label>
                        <select class="form-select">
                            <option value="">-- All Years --</option>
                            <option value="2025/2026" selected>2025/2026</option>
                            <option value="2024/2025">2024/2025</option>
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
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Specific Date</label>
                        <div class="input-group">
                            <input type="date" class="form-control" value="2025-12-13">
                            <button type="button" class="btn" title="Use today">
                                <i class="fas fa-calendar-day"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label">Status</label>
                        <select class="form-select">
                            <option value="all" selected>All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Individual Form Elements -->
        <div class="filter-card">
            <div class="card-body">
                <h4 class="mb-3">Individual Elements</h4>
                
                <div class="mb-3">
                    <label class="form-label">Simple Select</label>
                    <select class="form-select">
                        <option>Option 1</option>
                        <option selected>Option 2</option>
                        <option>Option 3</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Date Input</label>
                    <div class="input-group">
                        <input type="date" class="form-control">
                        <button type="button" class="btn">
                            <i class="fas fa-calendar-day"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Features Info -->
        <div class="alert alert-info">
            <h5><i class="fas fa-mobile-alt me-2"></i>Mobile Optimizations</h5>
            <ul class="mb-0">
                <li>Touch-friendly minimum heights (44px-48px)</li>
                <li>Removed hover effects for better performance</li>
                <li>Active states with scale animation</li>
                <li>Larger dropdown arrows on mobile</li>
                <li>Optimized padding for touch targets</li>
                <li>Prevented zoom on iOS</li>
            </ul>
        </div>
    </div>
    
    <script>
        // Test touch interactions
        document.querySelectorAll('.form-select, .form-control, .btn').forEach(element => {
            element.addEventListener('touchstart', function() {
                this.style.backgroundColor = 'rgba(10, 162, 12, 0.05)';
            });
            
            element.addEventListener('touchend', function() {
                setTimeout(() => {
                    this.style.backgroundColor = '';
                }, 150);
            });
        });
        
        // Show current viewport
        function updateViewport() {
            const width = window.innerWidth;
            const height = window.innerHeight;
            console.log(`Viewport: ${width}x${height}`);
        }
        
        window.addEventListener('resize', updateViewport);
        updateViewport();
    </script>
</body>
</html>
