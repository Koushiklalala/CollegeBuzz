<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'faculty') {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle delete request
if (isset($_POST['delete_student'])) {
    $studentId = $conn->real_escape_string($_POST['student_id']);
    $sql = "DELETE FROM student WHERE s_id = '$studentId'";
    if ($conn->query($sql)) {
        if ($conn->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No student found with that ID']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting student: ' . $conn->error]);
    }
    exit();
}

// Handle sorting (allowlist column names)
$allowedSorts = ['first_name', 'last_name', 'cls', 'crs'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowedSorts) ? $_GET['sort'] : 'first_name';
$order = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';

$students = $conn->query("SELECT s_id, first_name, last_name, cls, crs, sec, uni_id 
                          FROM student 
                          WHERE approval_status = 'Approved'
                          ORDER BY $sort $order");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Students List</title>
    <link rel="stylesheet" href="faculty_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Sequential student list styling to match notifications */
        .sequential-students {
            margin-top: 2rem;
        }
        
        .student-item {
            padding: 1.5rem;
            border-left: 4px solid var(--success);
            margin-bottom: 1.5rem;
            background: white;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .student-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transform: translateX(5px);
        }
        
        .student-header {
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
        
        .student-actions {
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
        
        /* Details modal */
        .details-panel {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
            z-index: 1000;
            width: 90%;
            max-width: 600px;
        }
        
        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .details-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .detail-item {
            margin-bottom: 1rem;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }
        
        .detail-value {
            color: #555;
        }
        
        @media (max-width: 768px) {
            .details-content {
                grid-template-columns: 1fr;
            }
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
                    <li class="active">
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
                <h2>Students List</h2>
                <div class="header-actions">
                    <a href="faculty_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </header>

            <!-- Sort Controls -->
            <div class="sort-controls">
                <span class="sort-label">Sort by:</span>
                <select id="sortField" class="sort-select" onchange="updateSort()">
                    <option value="first_name" <?= $sort === 'first_name' ? 'selected' : '' ?>>First Name</option>
                    <option value="last_name" <?= $sort === 'last_name' ? 'selected' : '' ?>>Last Name</option>
                    <option value="cls" <?= $sort === 'cls' ? 'selected' : '' ?>>Class</option>
                    <option value="crs" <?= $sort === 'crs' ? 'selected' : '' ?>>Course</option>
                </select>
                <button class="sort-order-btn" onclick="toggleSortOrder()">
                    <i class="fas fa-sort-<?= $order === 'DESC' ? 'down' : 'up' ?>"></i>
                    <?= $order === 'DESC' ? 'Descending' : 'Ascending' ?>
                </button>
            </div>

            <!-- Sequential Students List -->
            <div class="sequential-students">
                <?php if ($students->num_rows > 0): ?>
                    <?php while($row = $students->fetch_assoc()): ?>
                    <div class="student-item">
                        <div class="student-actions">
                            <button onclick="showDetails('<?= $row['s_id'] ?>')" class="action-btn" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="deleteStudent('<?= $row['s_id'] ?>')" class="action-btn" title="Remove Student">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        
                        <div class="student-header">
                            <h3 class="student-name"><?= htmlspecialchars($row['first_name']." ".$row['last_name']) ?></h3>
                        </div>
                        
                        <div class="student-meta">
                            <span><i class="fas fa-id-card"></i> <?= htmlspecialchars($row['s_id']) ?></span>
                            <span><i class="fas fa-graduation-cap"></i> <?= htmlspecialchars($row['cls']) ?></span>
                        </div>
                        
                        <div class="student-details">
                            <p><i class="fas fa-book"></i> <?= htmlspecialchars($row['crs']) ?></p>
                            <p><i class="fas fa-users"></i> Section: <?= htmlspecialchars($row['sec']) ?></p>
                            <p><i class="fas fa-university"></i> University ID: <?= htmlspecialchars($row['uni_id']) ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="student-item">
                        <div class="student-details">
                            <p>No approved students found.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <!-- Details Panel -->
        <div id="detailsPanel" class="details-panel">
            <div class="details-header">
                <h2>Student Details</h2>
                <button onclick="hideDetails()" class="close-modal">&times;</button>
            </div>
            <div id="detailsContent" class="details-content"></div>
        </div>
    </div>

    <script>
    // Show student details
    function showDetails(studentId) {
        fetch(`get_student_details.php?id=${studentId}`)
            .then(response => response.json())
            .then(data => {
                const content = `
                    <div class="detail-item">
                        <div class="detail-label">Student ID</div>
                        <div class="detail-value">${data.s_id}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">First Name</div>
                        <div class="detail-value">${data.first_name}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Last Name</div>
                        <div class="detail-value">${data.last_name}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Email</div>
                        <div class="detail-value">${data.email}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Phone</div>
                        <div class="detail-value">${data.phone_no}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Class</div>
                        <div class="detail-value">${data.cls}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Section</div>
                        <div class="detail-value">${data.sec}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Course</div>
                        <div class="detail-value">${data.crs}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">University ID</div>
                        <div class="detail-value">${data.uni_id}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Address</div>
                        <div class="detail-value">${data.address}</div>
                    </div>
                `;
                document.getElementById('detailsContent').innerHTML = content;
                document.getElementById('detailsPanel').style.display = 'block';
            });
    }

    function hideDetails() {
        document.getElementById('detailsPanel').style.display = 'none';
    }

    function deleteStudent(studentId) {
        if(confirm('Are you sure you want to remove this student?')) {
            const formData = new FormData();
            formData.append('delete_student', true);
            formData.append('student_id', studentId);
            
            fetch('users_list.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    alert('Student deleted successfully');
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error deleting student');
                console.error('Error:', error);
            });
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
        url.searchParams.set('order', currentOrder === 'desc' ? 'asc' : 'desc');
        window.location.href = url.toString();
    }
    </script>
</body>
</html>