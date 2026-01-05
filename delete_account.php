<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$query = "SELECT profile_picture FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

$delete_query = "DELETE FROM users WHERE id = $user_id";

if (mysqli_query($conn, $delete_query)) {
    if ($user['profile_picture'] != 'default-avatar.png' && file_exists('uploads/profiles/' . $user['profile_picture'])) {
        unlink('uploads/profiles/' . $user['profile_picture']);
    }
    
    session_unset();
    session_destroy();
    
    header("Location: login.php");
    exit();
} else {
    echo "Error deleting account: " . mysqli_error($conn);
}
?>