<?php
// FinanceManager class moved to config/functions.php for centralization

function getFinanceManager() { 
    global $db; 
    // Use the centralized FinanceManager class from config/functions.php
    // Note: This function may need to be updated to match the new constructor signature
    return new FinanceManager(1); // Placeholder finance ID - should be updated based on current user
}
?>


