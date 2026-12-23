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

// Handle student deletion
if (isset($_GET['delete'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM student WHERE s_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    header("Location: registered_student.php");
    exit();
}

// Get sort parameter
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id_asc';
$order_by = "ORDER BY ";
switch ($sort) {
    case 'id_asc': $order_by .= "s_id ASC"; break;
    case 'id_desc': $order_by .= "s_id DESC"; break;
    case 'name_asc': $order_by .= "first_name ASC, last_name ASC"; break;
    case 'name_desc': $order_by .= "first_name DESC, last_name DESC"; break;
    case 'dept_asc': $order_by .= "dept ASC"; break;
    case 'dept_desc': $order_by .= "dept DESC"; break;
    default: $order_by .= "s_id ASC"; break;
}

// Get all approved students
$students = $conn->query("SELECT * FROM student WHERE approval_status = 'Approved' $order_by");

// Get counts for sidebar
$studentCount = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Approved'")->fetch_assoc()['count'];
$pendingStudents = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$facultyCount = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE approval_status = 'Approved'")->fetch_assoc()['count'];
$pendingFaculty = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$notificationCount = $conn->query("SELECT COUNT(*) as count FROM notification WHERE expdt > NOW()")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Students | CollegeBuzz</title>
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
        
        /* Sort Controls */
        .sort-controls {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
        }
        
        .sort-label {
            font-weight: 500;
            color: var(--dark);
        }
        
        .sort-select {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background-color: white;
        }
        
        /* Student Cards */
        .student-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .student-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary);
            position: relative;
        }
        
        .student-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        
        .student-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .student-title {
            margin: 0;
            color: var(--dark);
            font-size: 1.2rem;
        }
        
        .student-meta {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .student-content {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .student-actions {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        /* Dropdown Menu */
        .dropdown {
            position: relative;
            display: inline-block;
        }
        
        .dropdown-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--dark);
            padding: 5px;
            font-size: 1.2em;
        }
        
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 120px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-radius: 4px;
            z-index: 10;
        }
        
        .dropdown-content a {
            display: block;
            padding: 8px 12px;
            text-decoration: none;
            color: var(--dark);
        }
        
        .dropdown-content a:hover {
            background-color: var(--light);
        }
        
        .dropdown.active .dropdown-content {
            display: block;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 5;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 25px;
            border-radius: 8px;
            width: 80%;
            max-width: 600px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .modal-title {
            margin: 0;
            color: var(--dark);
        }
        
        .close {
            color: #aaa;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #333;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .detail-item {
            margin-bottom: 10px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #555;
            display: block;
            margin-bottom: 3px;
        }
        
        .detail-value {
            color: #333;
        }
        
        /* Badge */
        .badge {
            background-color: var(--primary);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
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
                    <li class="active">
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
                <h2>Registered Students</h2>
                <div class="header-info">
                    <span class="badge">Total: <?= $studentCount ?></span>
                </div>
            </header>

            <!-- Sort Controls -->
            <div class="sort-controls">
                <span class="sort-label">Sort by:</span>
                <select class="sort-select" onchange="window.location.href='registered_student.php?sort='+this.value">
                    <option value="id_asc" <?= $sort == 'id_asc' ? 'selected' : '' ?>>ID (Ascending)</option>
                    <option value="id_desc" <?= $sort == 'id_desc' ? 'selected' : '' ?>>ID (Descending)</option>
                    <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name (A-Z)</option>
                    <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name (Z-A)</option>
                    <option value="dept_asc" <?= $sort == 'dept_asc' ? 'selected' : '' ?>>Department (A-Z)</option>
                    <option value="dept_desc" <?= $sort == 'dept_desc' ? 'selected' : '' ?>>Department (Z-A)</option>
                </select>
            </div>

            <!-- Students List -->
            <div class="student-list">
                <?php if ($students->num_rows > 0): ?>
                    <?php while($student = $students->fetch_assoc()): ?>
                        <div class="student-card">
                            <div class="student-actions">
                                <div class="dropdown" id="dropdown-<?= $student['s_id'] ?>">
                                    <button class="dropdown-btn" onclick="toggleDropdown('<?= $student['s_id'] ?>')">⋮</button>
                                    <div class="dropdown-content">
                                        <a href="#" onclick="showStudentDetails(<?= htmlspecialchars(json_encode($student), ENT_QUOTES, 'UTF-8') ?>)">View Details</a>
                                        <a href="?delete=1&id=<?= $student['s_id'] ?>" 
                                           onclick="return confirm('Are you sure you want to delete this student?')">Delete</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="student-header">
                                <h3 class="student-title"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h3>
                            </div>
                            
                            <div class="student-meta">
                                <span>ID: <?= htmlspecialchars($student['s_id']) ?></span>
                                <span>Department: <?= htmlspecialchars($student['dept']) ?></span>
                                <span>Class: <?= htmlspecialchars($student['cls']) ?></span>
                                <span>Section: <?= htmlspecialchars($student['sec']) ?></span>
                            </div>
                            
                            <div class="student-content">
                                <p>Email: <?= htmlspecialchars($student['email']) ?></p>
                                <p>Phone: <?= htmlspecialchars($student['phone_no']) ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="student-card">
                        <h3 class="student-title">No Students Found</h3>
                        <div class="student-content">
                            <p>There are currently no registered students.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Student Details Modal -->
    <div id="studentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Student Details</h3>
                <span class="close">&times;</span>
            </div>
            <div id="studentDetailsContent" class="modal-body"></div>
        </div>
    </div>

    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    
    <script>
        // Dropdown handling
        function toggleDropdown(id) {
            const dropdown = document.getElementById('dropdown-'+id);
            const isActive = dropdown.classList.contains('active');
            
            // Close all dropdowns first
            closeAllDropdowns();
            
            // Open this one if it wasn't active
            if (!isActive) {
                dropdown.classList.add('active');
            }
        }
        
        function closeAllDropdowns() {
            document.querySelectorAll('.dropdown').forEach(dropdown => {
                dropdown.classList.remove('active');
            });
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.matches('.dropdown-btn') && !event.target.closest('.dropdown-content')) {
                closeAllDropdowns();
            }
        });
        
        // Student details modal
        const studentModal = document.getElementById('studentModal');
        const closeBtn = document.querySelector('.close');
        
        function showStudentDetails(student) {
            const content = document.getElementById('studentDetailsContent');
            content.innerHTML = `
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Full Name:</span>
                        <span class="detail-value">${student.first_name} ${student.last_name}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Student ID:</span>
                        <span class="detail-value">${student.s_id}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value">${student.email}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value">${student.phone_no}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Department:</span>
                        <span class="detail-value">${student.dept}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Class:</span>
                        <span class="detail-value">${student.cls}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Section:</span>
                        <span class="detail-value">${student.sec || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Course:</span>
                        <span class="detail-value">${student.crs || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">University ID:</span>
                        <span class="detail-value">${student.uni_id || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Address:</span>
                        <span class="detail-value">${student.address || 'N/A'}</span>
                    </div>
                </div>
            `;
            studentModal.style.display = 'block';
        }
        
        function closeModal() {
            studentModal.style.display = 'none';
        }
        
        closeBtn.addEventListener('click', closeModal);
        
        window.addEventListener('click', function(event) {
            if (event.target == studentModal) {
                closeModal();
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>