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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle new notification or update
    if (isset($_POST['subject']) && isset($_POST['description']) && isset($_POST['expiry'])) {
        if (!empty($_POST['id'])) {
            // Update existing notification
            $stmt = $conn->prepare("UPDATE notification SET sbj = ?, descpn = ?, expdt = ? WHERE n_id = ?");
            $stmt->bind_param("ssss", $_POST['subject'], $_POST['description'], $_POST['expiry'], $_POST['id']);
        } else {
            // Create new notification with unique 6-char ID (N + 5 digits)
            do {
                $next_id = 'N' . str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
                $chk = $conn->prepare("SELECT 1 FROM notification WHERE n_id = ?");
                $chk->bind_param("s", $next_id);
                $chk->execute();
                $exists = $chk->get_result()->num_rows > 0;
            } while ($exists);
            
            $posted_date = date('Y-m-d H:i:s');
            $posted_by = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
            $department = 'Office';
            
            $stmt = $conn->prepare("INSERT INTO notification (n_id, sbj, descpn, pdt, dept, pstby, expdt) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", 
                $next_id,
                $_POST['subject'],
                $_POST['description'],
                $posted_date,
                $department,
                $posted_by,
                $_POST['expiry']
            );
        }
        
        if ($stmt->execute()) {
            header("Location: notifications.php");
            exit();
        } else {
            die("Error: " . $conn->error);
        }
    }
}

// Handle delete notification
if (isset($_GET['delete'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM notification WHERE n_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    header("Location: notifications.php");
    exit();
}

// Get sort parameter
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
$order_by = "ORDER BY ";
switch ($sort) {
    case 'date_asc': $order_by .= "pdt ASC"; break;
    case 'date_desc': $order_by .= "pdt DESC"; break;
    case 'posted_by_asc': $order_by .= "pstby ASC"; break;
    case 'posted_by_desc': $order_by .= "pstby DESC"; break;
    case 'expiry_asc': $order_by .= "expdt ASC"; break;
    case 'expiry_desc': $order_by .= "expdt DESC"; break;
    default: $order_by .= "pdt DESC"; break;
}

// Get active notifications (not expired)
$notifications = $conn->query("SELECT * FROM notification WHERE expdt >= CURDATE() $order_by");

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
    <title>Notifications | CollegeBuzz</title>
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
        
        /* Notification List */
        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .notification-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary);
            position: relative;
        }
        
        .notification-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .notification-title {
            margin: 0;
            color: var(--dark);
            font-size: 1.2rem;
        }
        
        .notification-meta {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .notification-content {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .notification-actions {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        /* Dropdown Menu - Improved */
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
            z-index: 10; /* Higher than modal */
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
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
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
        
        .btn-secondary {
            background: var(--info);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #3a6a8a;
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
                    <li class="active">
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
                <h2>Notifications Management</h2>
                <button id="newNotificationBtn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Notification
                </button>
            </header>

            <!-- Sort Controls -->
            <div class="sort-controls">
                <span class="sort-label">Sort by:</span>
                <select class="sort-select" onchange="window.location.href='notifications.php?sort='+this.value">
                    <option value="date_desc" <?= $sort == 'date_desc' ? 'selected' : '' ?>>Date (Newest First)</option>
                    <option value="date_asc" <?= $sort == 'date_asc' ? 'selected' : '' ?>>Date (Oldest First)</option>
                    <option value="posted_by_asc" <?= $sort == 'posted_by_asc' ? 'selected' : '' ?>>Posted By (A-Z)</option>
                    <option value="posted_by_desc" <?= $sort == 'posted_by_desc' ? 'selected' : '' ?>>Posted By (Z-A)</option>
                    <option value="expiry_asc" <?= $sort == 'expiry_asc' ? 'selected' : '' ?>>Expiry (Soonest First)</option>
                    <option value="expiry_desc" <?= $sort == 'expiry_desc' ? 'selected' : '' ?>>Expiry (Latest First)</option>
                </select>
            </div>

            <!-- Notifications List -->
            <div class="notification-list">
                <?php if ($notifications->num_rows > 0): ?>
                    <?php while($notification = $notifications->fetch_assoc()): ?>
                        <div class="notification-card">
                            <div class="notification-actions">
                                <div class="dropdown" id="dropdown-<?= $notification['n_id'] ?>">
                                    <button class="dropdown-btn" onclick="toggleDropdown('<?= $notification['n_id'] ?>')">⋮</button>
                                    <div class="dropdown-content">
                                        <a href="#" onclick="openEditModal(
                                            '<?= $notification['n_id'] ?>',
                                            '<?= htmlspecialchars(addslashes($notification['sbj'])) ?>',
                                            '<?= htmlspecialchars(addslashes($notification['descpn'])) ?>',
                                            '<?= $notification['expdt'] ?>'
                                        )">Edit</a>
                                        <a href="?delete=1&id=<?= $notification['n_id'] ?>&sort=<?= $sort ?>" 
                                           onclick="return confirm('Are you sure you want to delete this notification?')">Delete</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="notification-header">
                                <h3 class="notification-title"><?= htmlspecialchars($notification['sbj']) ?></h3>
                            </div>
                            
                            <div class="notification-meta">
                                <span>ID: <?= htmlspecialchars($notification['n_id']) ?></span>
                                <span>Posted: <?= date('M d, Y H:i', strtotime($notification['pdt'])) ?></span>
                                <span>By: <?= htmlspecialchars($notification['pstby']) ?></span>
                                <span>Expires: <?= date('M d, Y', strtotime($notification['expdt'])) ?></span>
                            </div>
                            
                            <div class="notification-content">
                                <p><?= nl2br(htmlspecialchars($notification['descpn'])) ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="notification-card">
                        <h3 class="notification-title">No Active Notifications</h3>
                        <div class="notification-content">
                            <p>There are currently no active notifications. Create a new one using the button above.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">New Notification</h3>
                <span class="close">&times;</span>
            </div>
            <form id="notificationForm" method="POST">
                <input type="hidden" name="id" id="notificationId">
                
                <div class="form-group">
                    <label class="form-label">Subject:</label>
                    <input type="text" class="form-control" name="subject" id="subject" required maxlength="100">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Description:</label>
                    <textarea class="form-control" name="description" id="description" required maxlength="1500"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Expiry Date:</label>
                    <input type="date" class="form-control" name="expiry" id="expiry" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Notification</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    
    <script>
        // Modal handling
        const modal = document.getElementById('notificationModal');
        const newBtn = document.getElementById('newNotificationBtn');
        const closeBtn = document.querySelector('.close');
        
        function openModal() {
            document.getElementById('modalTitle').textContent = 'New Notification';
            document.getElementById('notificationForm').reset();
            document.getElementById('notificationId').value = '';
            
            // Set default expiry date to 14 days from now
            const defaultExpiry = new Date();
            defaultExpiry.setDate(defaultExpiry.getDate() + 14);
            document.getElementById('expiry').valueAsDate = defaultExpiry;
            
            modal.style.display = 'block';
        }
        
        function openEditModal(id, subject, description, expiry) {
            document.getElementById('modalTitle').textContent = 'Edit Notification';
            document.getElementById('notificationId').value = id;
            document.getElementById('subject').value = subject;
            document.getElementById('description').value = description;
            document.getElementById('expiry').value = expiry.split(' ')[0]; // Ensure only date part
            
            // Close any open dropdowns
            closeAllDropdowns();
            
            modal.style.display = 'block';
        }
        
        function closeModal() {
            modal.style.display = 'none';
        }
        
        newBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        
        window.addEventListener('click', function(event) {
            if (event.target == modal) {
                closeModal();
            }
        });
        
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
    </script>
</body>
</html>
<?php $conn->close(); ?>