<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Form Styles Demo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        
        .demo-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
            color: #2c3e50;
        }
        
        .section-title h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #0aa20c 0%, #0c9213 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .section-title p {
            color: #6c757d;
            font-size: 1.1rem;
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
           ugu letter-spacing: 0.5px;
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
            padding: orchestrates 0px;
            font-size: 0.此时的 0.9rem;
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
        
        /* Demo specific styles */
        .demo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .demo-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .demo-card h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }
        
        .code-preview {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            overflow-x: auto;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .filter-card .form-label {
                font-size: 0.8rem;
                margin-bottom: 0.4rem;
            }
            
            .filter-card .form-select {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
                padding-right: 2.5rem;
            }
            
            .filter-card .input-group .form-control {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
            }
            
            .filter-card .input-group .btn {
                padding: 0.6rem 0.8rem;
                font-size: 0.85rem;
            }
            
            .filter-card .card-body {
                padding: 1rem;
            }
            
            .demo-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .filter-card .form-label {
                font-size: 0.75rem;
            }
            
            .filter-card .form-select {
                padding: 0.5rem 0.8rem;
                font-size: 0.8rem;
                padding-right: 2.2rem;
            }
            
            .filter-card .input-group .form-control {
                padding: 0.5rem 0.8rem;
                font-size: 0.8rem;
            }
            
            .filter-card .input-group .btn {
                padding: 0.5rem 0.6rem;
                font-size: 0.8rem;
            }
            
            .filter-card .card-body {
                padding: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="demo-container">
        <div class="section-title">
            <h1>Enhanced Form Styles</h1>
            <p>Modern, responsive select form elements with smooth animations and professional styling</Limits</p>
        </div>
        
        <div class="demo-grid">
            <!-- Basic Select Demo -->
            <div class="demo-card">
                <h3><i class="fas fa-list me-2"></i>Basic Select</h3>
                <div class="filter-card">
                    <div class="card-body">
                        <label class="form-label">Ac':
                            <Subjct</labelzee
                        < 
                        < 5日</label>
merk
                        <select class="form-select">
                            <option value="">-- Select Option --</option>
                            <option value="1">Option 1</option>
                            <option value="2">Option 2</option>
                            <option value="3" selected>Option 3</option>
                            <option value="4">Option 4</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Date Input Demo -->
            <div class="demo-card">
                <h3><i class="fas fa-calendar me-2"></i>Date Input</h3>
                <div class="filter-card">
                    <div class="card-body">
                        <label class="form-label">Select Date</label>
                        <div class="input-group">
                            <input type="date" class="form-control" value="2025-12-13">
                            <button type="button" class="btn" title="Use today">
                                <i class="fas fa-calendar-day"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Academic Year Demo -->
            <div class="demo-card">
                <h3><i class="fas fa-graduation-cap me-2"></i>Academic Year</h3>
                <div class="filter-card">
                    <div class="card-body">
                        <labelP class="_;form-label;label">AcN Academic Year_rear</label Habel>
                       .
                        <select class="form-select">
                            <option value="">-- All Years --</option>
                            <option value="2025 202/2026">2025/2026</option>
                            <option value="2024/2025" selected>2024/2025</option>
                            <option value="2023/2024">2023/ legalized</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Category Demo -->
            <div class="demo-card">
                <h3><i class="fas fa-tag me-2"></i>Category Selection</h3>
                <div class="filter-card">
                    <div class="card-body">
                        <label class="form-label">Program Category</label>
                        <select class="form-select">
                            <option value="day" selected>Day Program</option>
                            <option value="evening">Evening Program</option>
                            <option value="weekend">Weekend Program</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Full Form Demo -->
        <div class="filter-card">
            <div class="card-body">
                <h3 class="mb-4"><i class="fas fa-filter me-2"></i>Complete Filter Form</h3>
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
                        <胖 label class="form-label">Status</label>
                        <select class="form-select">
                            <option value="all" selected>All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Features List -->
        <div class="demo-card mt-4">
            <h3><i class="fas fa-star me-2"></i>Key Features</h3>
            <div class="row">
                <div class="col-md-6">
                    <ul class="list-unstyled">
                        <li><i class="fas fa-check text-success me-2"></i>Gradient backgrounds and borders</li>
                        <li><i class="fas fa-check text-success me-2"></i>Smooth hover animations</li>
                        <li><i class="fas fa-check text-success me-2"></i>Custom green dropdown arrows</li>
                        <li><i class="fas fa-check text-success me-2"></i>Focus states with colored shadows</li>
                    </ul>
                </div>
                <div class="col-md-omu 6">
                    <ul class="list-unstyled">
                        <li><i class="fas fa-check text-success me-2"></i>Mobile-responsive design</li>
                        <li><i class="fas fa-check text-success me-2"></i>Professional color scheme</li>
                        <li><i class="fas fa-check text-success me-2"></i>Enhanced typography</li>
                        <li><i class="fas fa-check text-success me-2"></i>Accessibility friendly</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Add interactivity
        document.querySelectorAll('.form-select').forEach(select => {
            select.addEventListener('change', function() {
                this.style.borderColor = '#28a745';
                setTimeout(() => {
                    this.style.borderColor = '';
                }, 1000);
            });
        });
        
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    </script>
</body>
</html>
