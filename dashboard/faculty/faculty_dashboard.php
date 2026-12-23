<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'faculty') {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get counts for dashboard
$notificationCount = $conn->query("SELECT COUNT(*) as count FROM notification WHERE expdt > NOW()")->fetch_assoc()['count'];
$studentCount = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Approved'")->fetch_assoc()['count'];
$pendingApprovals = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$recentActivities = $conn->query("
    SELECT 
        n.sbj as title,
        n.descpn as description,
        n.pdt as timestamp,
        CONCAT(f.first_name, ' ', f.last_name) as faculty_name
    FROM notification n
    JOIN faculty f ON n.pstby = f.f_id
    WHERE f.f_id = '{$_SESSION['user_id']}'
    ORDER BY n.pdt DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard | CollegeBuzz</title>
    <link rel="stylesheet" href="faculty_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="logo-container">
                <img src="../../images/Logo.png" alt="CollegeBuzz Logo" class="logo">
                <h1>CollegeBuzz</h1>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="faculty_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="notifications.php">
                            <i class="fas fa-bell"></i>
                            <span>Notifications</span>
                        </a>
                    </li>
                    <li>
                        <a href="users_list.php">
                            <i class="fas fa-users"></i>
                            <span>View Students</span>
                        </a>
                    </li>
                    <li>
                        <a href="approve.php">
                            <i class="fas fa-check-circle"></i>
                            <span>Approvals</span>
                        </a>
                    </li>
                    <li>
                        <a href="profile.php" id="profileBtn">
                        <i class="fas fa-user-circle"></i>
                        <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <a href="../../Login/logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="main-header">
                <h2>Welcome, <?php echo $_SESSION['first_name']; ?></h2>
                <div class="header-actions">
                    <button onclick="window.location.href='notifications.php'" class="btn btn-primary">
                        <i class="fas fa-bell"></i> View Notifications
                    </button>
                </div>
            </header>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <!-- Notifications Card -->
        <div class="card">
            <div class="card-icon bg-primary">
                <i class="fas fa-bell"></i>
            </div>
            <div class="card-info">
                <h3>Active Notifications</h3>
                <p><?php echo $notificationCount; ?></p>
            </div>
            <a href="notifications.php" class="card-link">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Registered Students Card -->
        <div class="card">
            <div class="card-icon bg-success">
                <i class="fas fa-users"></i>
            </div>
            <div class="card-info">
                <h3>Registered Students</h3>
                <p><?php echo $studentCount; ?></p>
            </div>
            <a href="users_list.php" class="card-link">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Pending Approvals Card -->
        <div class="card">
            <div class="card-icon bg-warning">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="card-info">
                <h3>Pending Approvals</h3>
                <p><?php echo $pendingApprovals; ?></p>
            </div>
            <a href="approve.php" class="card-link">
                Review <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- Recent Activities Section -->
    <div class="activity-list">
    <?php if ($recentActivities->num_rows > 0): ?>
        <?php while($activity = $recentActivities->fetch_assoc()): ?>
            <div class="activity-item">
                <div class="activity-icon">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="activity-content">
                    <p><strong><?php echo htmlspecialchars($activity['title']); ?></strong> - <?php echo htmlspecialchars(substr($activity['description'], 0, 50)); ?>...</p>
                    <small>Posted by <?php echo htmlspecialchars($activity['faculty_name']); ?> on <?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?></small>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <div class="activity-content">
                <p>No recent activities found</p>
            </div>
        </div>
    <?php endif; ?>
</div>
</main>
    </div>
</body>
</html>