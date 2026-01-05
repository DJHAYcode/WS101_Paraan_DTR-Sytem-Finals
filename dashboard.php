<?php
require_once 'config/database.php';

// Start session only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Handle DTR form submission for faculty
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dtr_submit']) && $user['user_type'] === 'faculty') {
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];
    $date = date('Y-m-d');

    // Prevent multiple entries for the same day
    $check_query = "SELECT * FROM dtr WHERE user_id = $user_id AND date = '$date'";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) === 0) {
        $insert_query = "INSERT INTO dtr (user_id, date, time_in, time_out) VALUES ($user_id, '$date', '$time_in', '$time_out')";
        mysqli_query($conn, $insert_query);
        $message = "DTR recorded successfully!";
    } else {
        $message = "You have already recorded your DTR for today.";
    }
}

// For admin: fetch all faculty DTR records
$faculty_dtr = [];
if ($user['user_type'] === 'admin') {
    $dtr_query = "
        SELECT dtr.*, users.full_name 
        FROM dtr 
        JOIN users ON dtr.user_id = users.id 
        WHERE users.user_type = 'faculty'
        ORDER BY dtr.date DESC, dtr.time_in ASC
    ";
    $faculty_dtr = mysqli_query($conn, $dtr_query);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - DTR System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <div class="nav-container">
            <h1>DTR System</h1>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <?php if ($user['user_type'] == 'admin'): ?>
                    <a href="admin_users.php">Manage Users</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="dashboard-box">
            <h2>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</h2>
            
            <!-- Faculty Profile Section -->
            <div class="profile-section">
                <div class="profile-image">
                    <img src="uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                         alt="Profile Picture" 
                         onerror="this.src='uploads/profiles/default-avatar.png'">
                </div>
                
                <div class="profile-details">
                    <h3>User Details</h3>
                    <div class="detail-row">
                        <span class="label">Full Name:</span>
                        <span class="value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Username:</span>
                        <span class="value"><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="label">User Type:</span>
                        <span class="value badge badge-<?php echo $user['user_type']; ?>">
                            <?php echo ucfirst($user['user_type']); ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Member Since:</span>
                        <span class="value"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="actions">
                <a href="delete_account.php" class="btn btn-danger" 
                   onclick="return confirm('Are you sure you want to delete your account? This action cannot be undone!');">
                    Delete My Account
                </a>
            </div>

            <!-- DTR Interface for Faculty -->
            <?php if ($user['user_type'] === 'faculty'): ?>
                <div class="dtr-box">
                    <h3>Daily Time Record</h3>
                    <?php if (!empty($message)) echo "<div class='alert alert-success'>{$message}</div>"; ?>
                    <form method="POST">
                        <div class="form-group">
                            <label for="time_in">Time In:</label>
                            <input type="time" name="time_in" id="time_in" required>
                        </div>
                        <div class="form-group">
                            <label for="time_out">Time Out:</label>
                            <input type="time" name="time_out" id="time_out" required>
                        </div>
                        <button type="submit" name="dtr_submit" class="btn">Submit</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- DTR Table for Admin -->
            <?php if ($user['user_type'] === 'admin'): ?>
                <div class="admin-dtr-box">
                    <h3>Faculty Daily Time Records</h3>
                    <div class="table-container">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>Faculty Name</th>
                                    <th>Date</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($faculty_dtr) > 0): ?>
                                    <?php while($row = mysqli_fetch_assoc($faculty_dtr)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                                            <td><?php echo htmlspecialchars($row['time_in']); ?></td>
                                            <td><?php echo htmlspecialchars($row['time_out']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No DTR records found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>
