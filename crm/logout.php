<?php
require_once 'config/database.php';

if (isLoggedIn()) {
    $db = getDB();
    $currentUser = getCurrentUser();
    
    // Log logout activity
    $stmt = $db->prepare("
        INSERT INTO activities (activity_type, subject, description, activity_date, status, assigned_to, created_by) 
        VALUES ('note', 'User Logout', 'User logged out from the system', NOW(), 'completed', ?, ?)
    ");
    $stmt->execute([$currentUser['id'], $currentUser['id']]);
    
    // Destroy session
    session_destroy();
}

// Redirect to login page
header('Location: login.php');
exit;
?>