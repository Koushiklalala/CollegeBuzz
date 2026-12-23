<?php
session_start();
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['faculty', 'admin'])) {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle sorting (allowlist column names)
$allowedSorts = ['pdt', 'expdt', 'sbj', 'first_name'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowedSorts) ? $_GET['sort'] : 'pdt';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Handle form submission for new notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $subject = $_POST['subject'];
    $description = $_POST['description'];
    $expiry = $_POST['expiry'];

    // Determine department for the poster
    $dept = 'Office';
    if ($_SESSION['user_type'] === 'faculty') {
        $deptStmt = $conn->prepare("SELECT dept FROM faculty WHERE f_id = ?");
        $deptStmt->bind_param("s", $_SESSION['user_id']);
        $deptStmt->execute();
        $deptRow = $deptStmt->get_result()->fetch_assoc();
        if ($deptRow && !empty($deptRow['dept'])) {
            $dept = $deptRow['dept'];
        }
    }

    // Generate unique 6-char notification ID (N + 5 digits)
    do {
        $id = 'N' . str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
        $chk = $conn->prepare("SELECT 1 FROM notification WHERE n_id = ?");
        $chk->bind_param("s", $id);
        $chk->execute();
        $exists = $chk->get_result()->num_rows > 0;
    } while ($exists);

    $stmt = $conn->prepare("INSERT INTO notification (n_id, sbj, descpn, pdt, dept, pstby, expdt) VALUES (?, ?, ?, NOW(), ?, ?, ?)");
    $stmt->bind_param("ssssss", $id, $subject, $description, $dept, $_SESSION['user_id'], $expiry);

    if ($stmt->execute()) {
        header("Location: notifications.php");
        exit();
    }
}

// Handle update notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = $_POST['notification_id'];
    $subject = $_POST['subject'];
    $description = $_POST['description'];
    $expiry = $_POST['expiry'];
    
    // Check if current user is admin or the original poster
    $checkStmt = $conn->prepare("SELECT pstby FROM notification WHERE n_id = ?");
    $checkStmt->bind_param("s", $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($_SESSION['user_type'] === 'admin' || $row['pstby'] === $_SESSION['user_id']) {
            $updateStmt = $conn->prepare("UPDATE notification SET sbj = ?, descpn = ?, expdt = ? WHERE n_id = ?");
            $updateStmt->bind_param("ssss", $subject, $description, $expiry, $id);
            
            if ($updateStmt->execute()) {
                header("Location: notifications.php");
                exit();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Check if current user is admin or the original poster
    $checkStmt = $conn->prepare("SELECT pstby FROM notification WHERE n_id = ?");
    $checkStmt->bind_param("s", $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($_SESSION['user_type'] === 'admin' || $row['pstby'] === $_SESSION['user_id']) {
            $delStmt = $conn->prepare("DELETE FROM notification WHERE n_id = ?");
            $delStmt->bind_param("s", $id);
            $delStmt->execute();
        }
    }
    header("Location: notifications.php");
    exit();
}

$notifications = $conn->query("SELECT n.*, f.first_name, f.last_name 
                               FROM notification n
                               LEFT JOIN faculty f ON n.pstby = f.f_id
                               ORDER BY $sort $order");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <link rel="stylesheet" href="faculty_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Additional styles for sequential notification layout */
        .sequential-notifications {
            margin-top: 2rem;
        }
        
        .notification-item {
            padding: 1.5rem;
            border-left: 4px solid var(--primary);
            margin-bottom: 1.5rem;
            background: white;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .notification-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transform: translateX(5px);
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .notification-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin-right: 1rem;
        }
        
        .notification-meta {
            display: flex;
            gap: 15px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .notification-content {
            margin: 1rem 0;
            line-height: 1.6;
            color: #444;
        }
        
        .notification-actions {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray);
            transition: color 0.2s;
            font-size: 1rem;
        }
        
        .action-btn:hover {
            color: var(--primary);
        }
        
        .posted-by {
            font-size: 0.9rem;
            color: var(--gray);
            font-style: italic;
            margin-top: 0.5rem;
        }
        
        .expiry-info {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--warning);
            font-size: 0.85rem;
        }
        
        /* Modal adjustments */
        .modal-content {
            max-width: 600px;
            width: 90%;
        }
        
        /* Sort controls */
        .sort-controls {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 1.5rem 0;
            background: white;
            padding: 1rem;
            border-radius: 8px;
        }
        
        .sort-label {
            font-weight: 500;
            color: var(--dark);
        }
        
        .sort-select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: white;
        }
        
        .sort-order-btn {
            background: var(--light);
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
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
                    <li class="active">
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
                <h2>Notifications Management</h2>
                <div class="header-actions">
                    <button onclick="openCreateModal()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Notification
                    </button>
                </div>
            </header>

            <!-- Sort Controls -->
            <div class="sort-controls">
                <span class="sort-label">Sort by:</span>
                <select id="sortField" class="sort-select" onchange="updateSort()">
                    <option value="pdt" <?= $sort === 'pdt' ? 'selected' : '' ?>>Date Posted</option>
                    <option value="expdt" <?= $sort === 'expdt' ? 'selected' : '' ?>>Expiry Date</option>
                    <option value="sbj" <?= $sort === 'sbj' ? 'selected' : '' ?>>Subject</option>
                    <option value="first_name" <?= $sort === 'first_name' ? 'selected' : '' ?>>Posted By</option>
                </select>
                <button class="sort-order-btn" onclick="toggleSortOrder()">
                    <i class="fas fa-sort-<?= $order === 'DESC' ? 'down' : 'up' ?>"></i>
                    <?= $order === 'DESC' ? 'Descending' : 'Ascending' ?>
                </button>
            </div>

            <!-- Sequential Notifications List -->
            <div class="sequential-notifications">
                <?php if ($notifications->num_rows > 0): ?>
                    <?php while($row = $notifications->fetch_assoc()): ?>
                    <div class="notification-item">
                        <?php 
                        $canEdit = ($_SESSION['user_type'] === 'admin' || $row['pstby'] === $_SESSION['user_id']);
                        if ($canEdit): ?>
                        <div class="notification-actions">
                            <button onclick="openEditModal(
                                '<?= $row['n_id'] ?>',
                                '<?= htmlspecialchars($row['sbj'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($row['descpn'], ENT_QUOTES) ?>',
                                '<?= date('Y-m-d\TH:i', strtotime($row['expdt'])) ?>'
                            )" class="action-btn" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=1&id=<?= $row['n_id'] ?>" class="action-btn" title="Delete"
                               onclick="return confirm('Are you sure you want to delete this notification?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <div class="notification-header">
                            <h3 class="notification-title"><?= htmlspecialchars($row['sbj']) ?></h3>
                        </div>
                        
                        <div class="notification-meta">
                            <span><i class="far fa-calendar"></i> <?= date('M d, Y', strtotime($row['pdt'])) ?></span>
                            <span><i class="far fa-clock"></i> <?= date('h:i A', strtotime($row['pdt'])) ?></span>
                        </div>
                        
                        <div class="notification-content">
                            <p><?= nl2br(htmlspecialchars($row['descpn'])) ?></p>
                        </div>
                        
                        <div class="posted-by">
                            <?php $poster = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: $row['pstby']; ?>
                            <i class="fas fa-user"></i> Posted by: <?= htmlspecialchars($poster) ?>
                        </div>
                        
                        <div class="expiry-info">
                            <i class="fas fa-hourglass-half"></i>
                            Expires: <?= date('M d, Y h:i A', strtotime($row['expdt'])) ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <div class="notification-content">
                            <p>No notifications found. Create your first notification using the button above.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Create Notification Modal -->
        <div id="createModal" class="modal">
            <div class="modal-content">
                <button class="close-modal" onclick="closeCreateModal()">&times;</button>
                <h2>New Notification</h2>
                <form method="POST">
                    <input type="hidden" name="create" value="1">
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" required class="form-control" rows="5"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="datetime-local" name="expiry" required 
                               value="<?= date('Y-m-d\TH:i', strtotime('+14 days')) ?>" class="form-control">
                    </div>
                    <div class="form-actions">
                        <button type="button" onclick="closeCreateModal()" class="btn btn-secondary">Cancel</button>
                        <button type="submit" class="btn btn-success">Post Notification</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Edit Notification Modal -->
        <div id="editModal" class="modal">
            <div class="modal-content">
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
                <h2>Edit Notification</h2>
                <form id="editForm" method="POST">
                    <input type="hidden" name="update" value="1">
                    <input type="hidden" name="notification_id" id="edit_notification_id">
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" id="edit_subject" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" required class="form-control" rows="5"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="datetime-local" name="expiry" id="edit_expiry" required class="form-control">
                    </div>
                    <div class="form-actions">
                        <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Cancel</button>
                        <button type="submit" class="btn btn-success">Update Notification</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Modal functions
    function openCreateModal() {
        document.getElementById('createModal').style.display = 'flex';
    }
    
    function closeCreateModal() {
        document.getElementById('createModal').style.display = 'none';
    }
    
    function openEditModal(id, subject, description, expiry) {
        document.getElementById('edit_notification_id').value = id;
        document.getElementById('edit_subject').value = subject;
        document.getElementById('edit_description').value = description;
        document.getElementById('edit_expiry').value = expiry;
        document.getElementById('editModal').style.display = 'flex';
    }
    
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }
    
    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            closeCreateModal();
            closeEditModal();
        }
    }
    
    // Sorting functions
    function updateSort() {
        const sortField = document.getElementById('sortField').value;
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortField);
        window.location.href = url.toString();
    }
    
    function toggleSortOrder() {
        const url = new URL(window.location.href);
        const currentOrder = url.searchParams.get('order');
        url.searchParams.set('order', currentOrder === 'asc' ? 'desc' : 'asc');
        window.location.href = url.toString();
    }
    </script>
</body>
</html>