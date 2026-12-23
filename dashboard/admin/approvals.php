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

// Handle approval/rejection
if (isset($_GET['action'], $_GET['id'], $_GET['type'])) {
    $id = $_GET['id'];
    $type = $_GET['type'];
    $current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'faculty';
    
    if (in_array($type, ['faculty', 'student'], true)) {
        $sql = null;
        if ($_GET['action'] == 'approve') {
            $sql = "UPDATE $type SET approval_status = 'Approved' WHERE " . ($type == 'faculty' ? 'f_id' : 's_id') . " = ?";
        } elseif ($_GET['action'] == 'reject') {
            $sql = "DELETE FROM $type WHERE " . ($type == 'faculty' ? 'f_id' : 's_id') . " = ?";
        }
        if ($sql) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $id);
            $stmt->execute();
        }
    }
    
    // Redirect to prevent form resubmission but maintain the current tab
    header("Location: approvals.php?tab=" . urlencode($current_tab));
    exit();
}

// Get pending requests
$pendingFaculty = $conn->query("SELECT * FROM faculty WHERE approval_status = 'Pending'");
$pendingStudents = $conn->query("SELECT * FROM student WHERE approval_status = 'Pending'");

// Get counts for sidebar
$pendingStudentsCount = $pendingStudents->num_rows;
$pendingFacultyCount = $pendingFaculty->num_rows;
$notificationCount = $conn->query("SELECT COUNT(*) as count FROM notification WHERE expdt > NOW()")->fetch_assoc()['count'];

// Determine current tab and selected user
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'faculty';
$selected_user = isset($_GET['view']) ? $_GET['view'] : null;
$selected_type = isset($_GET['type']) ? $_GET['type'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Requests | CollegeBuzz</title>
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
        
        /* Sidebar Styles - Matches admin_dashboard.php */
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
        
        .notification-badge {
            background: var(--danger);
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 0.7rem;
            margin-left: auto;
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
        
        /* Approval Content Styles */
        .approval-content {
            display: flex;
            gap: 20px;
        }
        
        .approval-list {
            flex: 2;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        .approval-details {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: #64748b;
            position: relative;
        }
        
        .tab-btn.active {
            color: var(--primary);
            font-weight: 500;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        th {
            background: var(--light);
            color: var(--dark);
            font-weight: 600;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        /* Action Buttons */
        .action-btn {
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.85rem;
            margin-right: 5px;
            display: inline-block;
        }
        
        .view-btn {
            background: var(--info);
            color: white;
        }
        
        .approve-btn {
            background: var(--success);
            color: white;
        }
        
        .reject-btn {
            background: var(--danger);
            color: white;
        }
        
        /* Details Section */
        .details-container {
            margin-top: 20px;
        }
        
        .user-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #e2e8f0;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 2.5rem;
        }
        
        .detail-item {
            margin-bottom: 15px;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
            display: block;
        }
        
        .detail-value {
            background: #f8fafc;
            padding: 10px;
            border-radius: 6px;
            border-left: 3px solid var(--primary);
        }
        
        .no-selection {
            text-align: center;
            padding: 40px 0;
            color: #64748b;
        }
        
        .no-selection i {
            font-size: 2rem;
            color: #cbd5e1;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Navigation - Matches admin_dashboard.php -->
        <aside class="sidebar">
            <div class="logo-container">
                <img src="../../images/Logo.png" alt="CollegeBuzz Logo" class="logo">
                <h1>CollegeBuzz</h1>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="admin_dashboard.php">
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
                    <li class="active">
                        <a href="approvals.php">
                            <i class="fas fa-check-circle"></i>
                            <span>Approvals</span>
                            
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
                <h2>Approval Requests</h2>
            </header>

            <div class="approval-content">
                <div class="approval-list">
                    <div class="tabs">
                        <a href="approvals.php?tab=faculty" class="tab-btn <?= $current_tab == 'faculty' ? 'active' : '' ?>">Faculty</a>
                        <a href="approvals.php?tab=students" class="tab-btn <?= $current_tab == 'students' ? 'active' : '' ?>">Students</a>
                    </div>
                    
                    <?php if ($current_tab == 'faculty'): ?>
                        <?php if ($pendingFaculty->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $pendingFaculty->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['f_id'] ?></td>
                                    <td><?= $row['first_name'] ?> <?= $row['last_name'] ?></td>
                                    <td><?= $row['dept'] ?></td>
                                    <td>
                                        <a href="approvals.php?tab=faculty&view=<?= $row['f_id'] ?>&type=faculty" class="action-btn view-btn">View</a>
                                        <a href="approvals.php?action=approve&type=faculty&id=<?= $row['f_id'] ?>&tab=faculty" class="action-btn approve-btn">Approve</a>
                                        <a href="approvals.php?action=reject&type=faculty&id=<?= $row['f_id'] ?>&tab=faculty" class="action-btn reject-btn">Reject</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div class="no-selection">
                            <i class="fas fa-user-check"></i>
                            <p>No pending faculty requests</p>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($pendingStudents->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Class</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $pendingStudents->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['s_id'] ?></td>
                                    <td><?= $row['first_name'] ?> <?= $row['last_name'] ?></td>
                                    <td><?= $row['dept'] ?></td>
                                    <td><?= $row['cls'] ?></td>
                                    <td>
                                        <a href="approvals.php?tab=students&view=<?= $row['s_id'] ?>&type=student" class="action-btn view-btn">View</a>
                                        <a href="approvals.php?action=approve&type=student&id=<?= $row['s_id'] ?>&tab=students" class="action-btn approve-btn">Approve</a>
                                        <a href="approvals.php?action=reject&type=student&id=<?= $row['s_id'] ?>&tab=students" class="action-btn reject-btn">Reject</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div class="no-selection">
                            <i class="fas fa-user-check"></i>
                            <p>No pending student requests</p>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div class="approval-details">
                    <?php if ($selected_user && in_array($selected_type, ['faculty', 'student'], true)): 
                        // Fetch the selected user's details
                        $sql = "SELECT * FROM $selected_type WHERE " . ($selected_type == 'faculty' ? 'f_id' : 's_id') . " = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("s", $selected_user);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();
                        
                        if ($user):
                    ?>
                        <div class="user-photo">
                            <i class="fas fa-<?= $selected_type == 'faculty' ? 'user-tie' : 'user-graduate' ?>"></i>
                        </div>
                        
                        <div class="details-container">
                            <div class="detail-item">
                                <span class="detail-label">Full Name</span>
                                <div class="detail-value"><?= $user['first_name'] ?> <?= $user['last_name'] ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">ID</span>
                                <div class="detail-value"><?= $selected_type == 'faculty' ? $user['f_id'] : $user['s_id'] ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Email</span>
                                <div class="detail-value"><?= $user['email'] ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Phone</span>
                                <div class="detail-value"><?= $user['phone_no'] ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Department</span>
                                <div class="detail-value"><?= $user['dept'] ?></div>
                            </div>
                            
                            <?php if ($selected_type == 'faculty'): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Designation</span>
                                    <div class="detail-value"><?= $user['desg'] ?? 'N/A' ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Date of Joining</span>
                                    <div class="detail-value"><?= $user['doj'] ?? 'N/A' ?></div>
                                </div>
                            <?php else: ?>
                                <div class="detail-item">
                                    <span class="detail-label">Class</span>
                                    <div class="detail-value"><?= $user['cls'] ?? 'N/A' ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Section</span>
                                    <div class="detail-value"><?= $user['sec'] ?? 'N/A' ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Course</span>
                                    <div class="detail-value"><?= $user['crs'] ?? 'N/A' ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-selection">
                            <i class="fas fa-exclamation-circle"></i>
                            <p>User not found</p>
                        </div>
                    <?php endif; ?>
                    <?php else: ?>
                        <div class="no-selection">
                            <i class="fas fa-user"></i>
                            <p>Select a user to view details</p>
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