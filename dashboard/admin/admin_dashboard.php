<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get counts for dashboard
$studentCount = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Approved'")->fetch_assoc()['count'];
$pendingStudents = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$facultyCount = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE approval_status = 'Approved'")->fetch_assoc()['count'];
$pendingFaculty = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$notificationCount = $conn->query("SELECT COUNT(*) as count FROM notification WHERE expdt > NOW()")->fetch_assoc()['count'];

// Get recent admin activities - MODIFIED QUERY
$activities = $conn->query("
    (SELECT 'student_approval' as type, CONCAT('Approved student: ', first_name, ' ', last_name) as description, 
            NOW() as timestamp 
     FROM student 
     WHERE approval_status = 'Approved' 
     ORDER BY s_id DESC LIMIT 3)
    UNION
    (SELECT 'faculty_approval' as type, CONCAT('Approved faculty: ', first_name, ' ', last_name) as description, 
            NOW() as timestamp 
     FROM faculty 
     WHERE approval_status = 'Approved'
     ORDER BY f_id DESC LIMIT 3)
    UNION
    (SELECT 'notification' as type, CONCAT('Posted notification: ', sbj) as description, 
            pdt as timestamp 
     FROM notification 
     ORDER BY pdt DESC LIMIT 3)
    ORDER BY timestamp DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CollegeBuzz</title>
    <style>
        :root {
            --primary: #1a4b8c;      /* Deep blue */
            --secondary: #0c2d5a;    /* Darker blue */
            --accent: #2a9d8f;       /* Teal */
            --light: #e9f2f9;        /* Light blue */
            --dark: #0a1a2e;         /* Navy */
            --success: #2a9d8f;      /* Teal */
            --warning: #e9c46a;      /* Gold */
            --danger: #e76f51;       /* Coral */
            --info: #457b9d;         /* Soft blue */
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            color: #333;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
            color: white;
            padding: 20px 0;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            padding: 0 20px;
            margin-bottom: 30px;
        }
        
        .logo {
            height: 40px;
            margin-right: 10px;
        }
        
        .sidebar-nav ul {
            list-style: none;
            padding: 0;
        }
        
        .sidebar-nav li {
            margin-bottom: 5px;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-nav a:hover {
            background: rgba(255,255,255,0.15);
        }
        
        .sidebar-nav .active a {
            background: var(--accent);
            color: white;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 25px;
        }
        
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .main-header h2 {
            color: var(--dark);
            font-size: 1.8rem;
            margin: 0;
        }
        
        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid var(--primary);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }
        
        .card.pending {
            border-top-color: var(--warning);
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-bottom: 15px;
            font-size: 1.2rem;
            background: linear-gradient(135deg, var(--primary), var(--info));
        }
        
        .card.pending .card-icon {
            background: linear-gradient(135deg, var(--warning), #f4a261);
        }
        
        .card h3 {
            margin: 0 0 10px 0;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .card p.count {
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 15px 0;
            color: var(--primary);
        }
        
        .card.pending p.count {
            color: var(--warning);
        }
        
        .card a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .card a:hover {
            color: var(--accent);
        }
        
        /* Recent Activities */
        .recent-activities {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .recent-activities h3 {
            margin: 0 0 20px 0;
            color: var(--dark);
            font-size: 1.3rem;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .activity-list {
            margin-top: 10px;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary);
            font-size: 1rem;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-content p {
            margin: 0 0 5px 0;
            color: var(--dark);
        }
        
        .activity-content small {
            color: #64748b;
            font-size: 0.85rem;
        }
        
        .admin-badge {
            display: inline-block;
            background: var(--light);
            color: var(--primary);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--accent);
            color: white;
        }
        
        .btn-primary:hover {
            background: #21867a;
        }
    </style>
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
            <a href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="notifications.php">
                <i class="fas fa-bell"></i>
                <span>Notifications</span>
                <?php if($notificationCount > 0): ?>
                    <span class="notification-badge"><?= $notificationCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="registered_student.php"> 
                <i class="fas fa-users"></i>
                <span>Students</span>
            </a>
        </li>
        <li>
            <a href="registered_faculty.php"> 
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Faculty</span>
            </a>
        </li>
        <li>
            <a href="approvals.php">
                <i class="fas fa-check-circle"></i>
                <span>Approvals</span>
                <?php if(($pendingStudents + $pendingFaculty) > 0): ?>
                    <span class="notification-badge"><?= $pendingStudents + $pendingFaculty ?></span>
                <?php endif; ?>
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
                        <i class="fas fa-plus"></i> New Notification
                    </button>
                </div>
            </header>

            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <!-- Students Card -->
                <div class="card">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Approved Students</h3>
                    <p class="count"><?= $studentCount ?></p>
                    <a href="registered_student.php"> 
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Faculty Card -->
                <div class="card">
                    <div class="card-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3>Approved Faculty</h3>
                    <p class="count"><?= $facultyCount ?></p>
                    <a href="registered_faculty.php">  <!-- Changed from users_list.php?tab=faculty -->
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Pending Approvals Card -->
                <div class="card pending">
                    <div class="card-icon">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <h3>Pending Approvals</h3>
                    <p class="count"><?= $pendingStudents + $pendingFaculty ?></p>
                    <a href="approvals.php">
                        Review <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <!-- Notifications Card -->
                <div class="card">
                    <div class="card-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3>Active Notifications</h3>
                    <p class="count"><?= $notificationCount ?></p>
                    <a href="notifications.php">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Recent Activities Section -->
            <div class="recent-activities">
        <h3>Recent Activities</h3>
        <div class="activity-list">
            <?php if ($activities->num_rows > 0): ?>
                <?php while($activity = $activities->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <?php 
                            $icon = 'fa-bell';
                            if($activity['type'] == 'student_approval') $icon = 'fa-user-graduate';
                            if($activity['type'] == 'faculty_approval') $icon = 'fa-user-tie';
                            ?>
                            <i class="fas <?= $icon ?>"></i>
                        </div>
                        <div class="activity-content">
                            <p><?= htmlspecialchars($activity['description']) ?></p>
                            <small><?= date('M d, Y h:i A', strtotime($activity['timestamp'])) ?></small>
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
    </div>
        </main>
    </div>

    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>