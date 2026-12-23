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

// Handle user deletion
if (isset($_GET['delete'])) {
    $id = $_GET['id'];
    $type = $_GET['type'];
    
    $sql = "DELETE FROM $type WHERE " . ($type == 'faculty' ? 'f_id' : 's_id') . " = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $id);
    $stmt->execute();
    
    // Redirect to prevent form resubmission
    header("Location: users_list.php?tab=" . $_GET['tab']);
    exit();
}

// Get all approved users
$faculty = $conn->query("SELECT * FROM faculty WHERE approval_status = 'Approved'");
$students = $conn->query("SELECT * FROM student WHERE approval_status = 'Approved'");

$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'faculty';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users List</title>
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .tab-btn.active {
            background-color: #3498db;
            color: white;
        }
        .view-details {
            background: #3498db;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
        }
        .view-details:hover {
            background: #2980b9;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 60%;
            border-radius: 5px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }
        .detail-item {
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            color: #555;
        }
        .detail-value {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="users-container">
        <h2>Registered Users</h2>
        
        <div class="tabs">
            <button class="tab-btn <?= $currentTab == 'faculty' ? 'active' : '' ?>" onclick="showTab('faculty')">Faculty</button>
            <button class="tab-btn <?= $currentTab == 'students' ? 'active' : '' ?>" onclick="showTab('students')">Students</button>
        </div>
        
        <div id="faculty" class="tab-content <?= $currentTab == 'faculty' ? 'active' : '' ?>">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Details</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $faculty->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['f_id'] ?></td>
                        <td><?= $row['first_name'] ?> <?= $row['last_name'] ?></td>
                        <td><?= $row['dept'] ?></td>
                        <td><?= $row['email'] ?></td>
                        <td><?= $row['phone_no'] ?></td>
                        <td>
                            <button class="view-details" onclick="showDetails('faculty', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">View</button>
                        </td>
                        <td>
                            <a href="?delete=1&type=faculty&id=<?= $row['f_id'] ?>&tab=faculty" class="delete-btn" onclick="return confirm('Are you sure you want to delete this faculty member?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div id="students" class="tab-content <?= $currentTab == 'students' ? 'active' : '' ?>">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Class</th>
                        <th>Details</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['s_id'] ?></td>
                        <td><?= $row['first_name'] ?> <?= $row['last_name'] ?></td>
                        <td><?= $row['dept'] ?></td>
                        <td><?= $row['email'] ?></td>
                        <td><?= $row['phone_no'] ?></td>
                        <td><?= $row['cls'] ?></td>
                        <td>
                            <button class="view-details" onclick="showDetails('student', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">View</button>
                        </td>
                        <td>
                            <a href="?delete=1&type=student&id=<?= $row['s_id'] ?>&tab=students" class="delete-btn" onclick="return confirm('Are you sure you want to delete this student?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle">User Details</h3>
            <div id="modalContent"></div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Update URL parameter
            window.location.href = `users_list.php?tab=${tabName}`;
        }
        
        function showDetails(type, data) {
            const modal = document.getElementById('detailsModal');
            const title = document.getElementById('modalTitle');
            const content = document.getElementById('modalContent');
            
            title.textContent = `${type === 'faculty' ? 'Faculty' : 'Student'} Details`;
            
            let html = `
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Full Name:</span>
                        <span class="detail-value">${data.first_name} ${data.last_name}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">ID:</span>
                        <span class="detail-value">${type === 'faculty' ? data.f_id : data.s_id}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value">${data.email}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value">${data.phone_no}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Department:</span>
                        <span class="detail-value">${data.dept}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Address:</span>
                        <span class="detail-value">${data.address || 'N/A'}</span>
                    </div>
            `;
            
            if (type === 'faculty') {
                html += `
                    <div class="detail-item">
                        <span class="detail-label">Designation:</span>
                        <span class="detail-value">${data.desg || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date of Joining:</span>
                        <span class="detail-value">${data.doj || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Qualification:</span>
                        <span class="detail-value">${data.qlfn || 'N/A'}</span>
                    </div>
                `;
            } else {
                html += `
                    <div class="detail-item">
                        <span class="detail-label">Class:</span>
                        <span class="detail-value">${data.cls || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Section:</span>
                        <span class="detail-value">${data.sec || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Course:</span>
                        <span class="detail-value">${data.crs || 'N/A'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">University ID:</span>
                        <span class="detail-value">${data.uni_id || 'N/A'}</span>
                    </div>
                `;
            }
            
            html += `</div>`;
            content.innerHTML = html;
            modal.style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('detailsModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>