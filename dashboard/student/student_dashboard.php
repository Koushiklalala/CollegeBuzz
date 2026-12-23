<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'student') {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Determine sorting
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$order_by = '';

switch ($sort) {
    case 'posted_by_asc':
        $order_by = "COALESCE(NULLIF(CONCAT(f.first_name, ' ', f.last_name), ' '), n.pstby) ASC";
        break;
    case 'posted_by_desc':
        $order_by = "COALESCE(NULLIF(CONCAT(f.first_name, ' ', f.last_name), ' '), n.pstby) DESC";
        break;
    case 'oldest':
        $order_by = 'pdt ASC';
        break;
    case 'newest':
    default:
        $order_by = 'pdt DESC';
        break;
}

// Get active notifications (not expired)
$sql = "SELECT n.*, f.first_name, f.last_name 
        FROM notification n
        LEFT JOIN faculty f ON n.pstby = f.f_id
        WHERE n.expdt >= CURDATE()
        ORDER BY $order_by";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | CollegeBuzz</title>
    <style>
        :root {
            --primary: #1a4b8c;
            --secondary: #0c2d5a;
            --accent: #2a9d8f;
            --light: #e9f2f9;
            --dark: #0a1a2e;
            --success: #2a9d8f;
            --warning: #e9c46a;
            --danger: #e76f51;
            --info: #457b9d;
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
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
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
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
            border-left: 3px solid transparent;
        }
        
        .sidebar-nav a:hover {
            background: rgba(255,255,255,0.15);
            border-left-color: var(--accent);
        }
        
        .sidebar-nav .active a {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--accent);
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f1f5f9;
        }
        
        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .main-header h2 {
            color: var(--dark);
            font-size: 1.8rem;
            margin: 0;
            font-weight: 600;
        }
        
        /* Sorting Controls */
        .sorting-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .sort-btn {
            padding: 8px 15px;
            border-radius: 20px;
            border: none;
            background: white;
            color: var(--dark);
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .sort-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .sort-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        /* Notifications Grid */
        .notifications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        /* Notification Card */
        .notification-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid var(--accent);
        }
        
        .notification-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 20px -5px rgba(0, 0, 0, 0.1);
        }
        
        .notification-header {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .notification-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .faculty-name {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        .post-date {
            color: #64748b;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .notification-body {
            padding: 20px;
        }
        
        .notification-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0 0 15px 0;
            line-height: 1.4;
        }
        
        .notification-description {
            color: #475569;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .notification-footer {
            padding: 15px 20px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .expiry-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .department-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #e0f2fe;
            color: #0369a1;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .no-notifications {
            grid-column: 1 / -1;
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
        }
        
        .no-notifications i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .no-notifications h3 {
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .no-notifications p {
            color: #64748b;
            max-width: 500px;
            margin: 0 auto;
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
                        <a href="student_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="profile.php">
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
            </header>

            <!-- Sorting Controls -->
            <div class="sorting-controls">
                <button class="sort-btn <?= $sort == 'newest' ? 'active' : '' ?>" onclick="window.location.href='student_dashboard.php?sort=newest'">
                    <i class="fas fa-fire"></i> Newest First
                </button>
                <button class="sort-btn <?= $sort == 'oldest' ? 'active' : '' ?>" onclick="window.location.href='student_dashboard.php?sort=oldest'">
                    <i class="fas fa-history"></i> Oldest First
                </button>
                <button class="sort-btn <?= $sort == 'posted_by_asc' ? 'active' : '' ?>" onclick="window.location.href='student_dashboard.php?sort=posted_by_asc'">
                    <i class="fas fa-sort-alpha-down"></i> Faculty (A-Z)
                </button>
                <button class="sort-btn <?= $sort == 'posted_by_desc' ? 'active' : '' ?>" onclick="window.location.href='student_dashboard.php?sort=posted_by_desc'">
                    <i class="fas fa-sort-alpha-up"></i> Faculty (Z-A)
                </button>
            </div>

            <!-- Notifications Grid -->
            <div class="notifications-grid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($notification = $result->fetch_assoc()): ?>
                        <div class="notification-card">
                            <div class="notification-header">
                                <div class="notification-meta">
                                    <?php $posterName = trim(($notification['first_name'] ?? '') . ' ' . ($notification['last_name'] ?? '')) ?: $notification['pstby']; ?>
                                    <h4 class="faculty-name"><?= htmlspecialchars($posterName) ?></h4>
                                    <div class="post-date">
                                        <i class="far fa-clock"></i>
                                        <?= date('M d, Y h:i A', strtotime($notification['pdt'])) ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="notification-body">
                                <h3 class="notification-title"><?= htmlspecialchars($notification['sbj']) ?></h3>
                                <div class="notification-description">
                                    <?= nl2br(htmlspecialchars($notification['descpn'])) ?>
                                </div>
                            </div>
                            
                            <div class="notification-footer">
                                <span class="expiry-badge">
                                    <i class="fas fa-clock"></i>
                                    Expires: <?= date('M d, Y', strtotime($notification['expdt'])) ?>
                                </span>
                                <span class="department-badge">
                                    <i class="fas fa-building"></i>
                                    <?= htmlspecialchars($notification['dept']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-notifications">
                        <i class="far fa-bell-slash"></i>
                        <h3>No Active Notifications</h3>
                        <p>There are currently no active notifications. Please check back later or contact your faculty if you're expecting something.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>