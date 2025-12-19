<?php
// Execute sponsors table creation
require_once '../../config/config.php';

try {
    $db = new Database();
    
    // Read and execute the SQL file
    $sqlFile = '../database/create_sponsors_table.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Split by semicolons and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $db->query($statement);
            }
        }
        
        echo "Sponsors table created successfully!";
    } else {
        echo "SQL file not found.";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
