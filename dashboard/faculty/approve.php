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

// Handle approval action
if (isset($_GET['approve_id'])) {
    $studentId = $conn->real_escape_string($_GET['approve_id']);
    $sql = "UPDATE student SET approval_status = 'Approved' WHERE s_id = '$studentId'";
    
    if ($conn->query($sql)) {
        $_SESSION['approval_success'] = "Student approved successfully";
    } else {
        $_SESSION['approval_error'] = "Error approving student: " . $conn->error;
    }
    header("Location: approve.php");
    exit();
}

// Handle rejection action
if (isset($_GET['reject_id'])) {
    $studentId = $conn->real_escape_string($_GET['reject_id']);
    $sql = "UPDATE student SET approval_status = 'Rejected' WHERE s_id = '$studentId'";
    
    if ($conn->query($sql)) {
        $_SESSION['approval_success'] = "Student rejected successfully";
    } else {
        $_SESSION['approval_error'] = "Error rejecting student: " . $conn->error;
    }
    header("Location: approve.php");
    exit();
}

// Get pending approvals
$pendingStudents = $conn->query("SELECT * FROM student WHERE approval_status = 'Pending'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Approvals</title>
    <link rel="stylesheet" href="faculty_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Sequential approval list styling */
        .sequential-approvals {
            margin-top: 2rem;
        }
        
        .approval-item {
            padding: 1.5rem;
            border-left: 4px solid var(--warning);
            margin-bottom: 1.5rem;
            background: white;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .approval-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transform: translateX(5px);
        }
        
        .approval-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .student-name {
            font-size: 1.3rem;
            color: var(--dark);
            margin-right: 1rem;
        }
        
        .student-meta {
            display: flex;
            gap: 15px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .student-details {
            margin: 1rem 0;
            line-height: 1.6;
            color: #444;
        }
        
        .approval-actions {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .approve-btn {
            background: linear-gradient(135deg, var(--success), #2ecc71);
            color: white;
            border: none;
        }
        
        .approve-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46,204,113,0.3);
        }
        
        .reject-btn {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: white;
            border: none;
        }
        
        .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        }
        
        /* Alert styles */
        .alert {
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background-color: rgba(39, 174, 96, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        .alert i {
            font-size: 1.2rem;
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
                    <li>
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
                    <li class="active">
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
                <h2>Pending Student Approvals</h2>
                <div class="header-actions">
                    <a href="faculty_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </header>

            <?php if (isset($_SESSION['approval_success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= $_SESSION['approval_success'] ?>
                </div>
                <?php unset($_SESSION['approval_success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['approval_error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $_SESSION['approval_error'] ?>
                </div>
                <?php unset($_SESSION['approval_error']); ?>
            <?php endif; ?>

            <!-- Sequential Approvals List -->
            <div class="sequential-approvals">
                <?php if ($pendingStudents->num_rows > 0): ?>
                    <?php while($student = $pendingStudents->fetch_assoc()): ?>
                    <div class="approval-item">
                        <div class="approval-actions">
                            <a href="approve.php?approve_id=<?= $student['s_id'] ?>" class="action-btn approve-btn">
                                <i class="fas fa-check"></i> Approve
                            </a>
                            <a href="approve.php?reject_id=<?= $student['s_id'] ?>" class="action-btn reject-btn">
                                <i class="fas fa-times"></i> Reject
                            </a>
                        </div>
                        
                        <div class="approval-header">
                            <h3 class="student-name"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h3>
                        </div>
                        
                        <div class="student-meta">
                            <span><i class="fas fa-id-card"></i> <?= htmlspecialchars($student['s_id']) ?></span>
                            <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($student['email']) ?></span>
                        </div>
                        
                        <div class="student-details">
                            <p><i class="fas fa-graduation-cap"></i> Class: <?= htmlspecialchars($student['cls']) ?></p>
                            <p><i class="fas fa-book"></i> Course: <?= htmlspecialchars($student['crs']) ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="approval-item">
                        <div class="student-details">
                            <p>No pending student approvals found.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php $conn->close(); ?>