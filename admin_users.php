<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user profile picture before deletion
$query = "SELECT profile_picture FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Delete user from database
$delete_query = "DELETE FROM users WHERE id = $user_id";

if (mysqli_query($conn, $delete_query)) {
    // Delete profile picture if not default
    if ($user['profile_picture'] != 'default-avatar.png' && file_exists('uploads/profiles/' . $user['profile_picture'])) {
        unlink('uploads/profiles/' . $user['profile_picture']);
    }
    
    // Destroy session
    session_unset();
    session_destroy();
    
    // Redirect to login with success message
    header("Location: login.php");
    exit();
} else {
    echo "Error deleting account: " . mysqli_error($conn);
}
?>