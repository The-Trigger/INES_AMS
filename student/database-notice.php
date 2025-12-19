<!DOCTYPE html>
<html>
<head>
    <title>Database Setup Notice - INES Student Portal</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .notice { background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d1edff; border: 1px solid #74b9ff; }
        .btn { display: inline-block; padding: 12px 24px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #005a87; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎓 INES Student Portal</h1>
        
        <div class="notice">
            <h3>⚠️ Database Setup Required</h3>
            <p>The Student Portal is ready to use, but for full functionality, you need to set up the database tables.</p>
            <p><strong>Current Status:</strong> Basic functionality available with limited features.</p>
        </div>
        
        <h3>Quick Setup Options:</h3>
        
        <div style="margin: 20px 0;">
            <a href="../database/migrate.php" class="btn">🔧 Run Database Migration</a>
            <a href="../database/setup.php" class="btn btn-secondary">📋 Full Database Setup</a>
        </div>
        
        <h3>What the setup will add:</h3>
        <ul>
            <li>✅ <strong>class_id column</strong> - Link students to their classes</li>
            <li>✅ <strong>Student fees system</strong> - Fee management and payments</li>
            <li>✅ <strong>Attendance tracking</strong> - Detailed attendance records</li>
            <li>✅ <strong>Modules system</strong> - Course materials and assignments</li>
            <li>✅ <strong>Grades tracking</strong> - Academic performance monitoring</li>
        </ul>
        
        <h3>Access the Student Portal:</h3>
        <div style="margin: 20px 0;">
            <a href="index.php" class="btn">🚀 Enter Student Portal</a>
        </div>
        
        <div class="notice success">
            <h4>✅ Temporary Fix Applied</h4>
            <p>The Student Portal will now work even without the database migration, but with limited functionality. Run the migration for full features.</p>
        </div>
        
        <hr>
        <p><small>INES Attendance Management System - Student Portal</small></p>
    </div>
</body>
</html>
