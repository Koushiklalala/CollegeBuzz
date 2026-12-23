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

// Initialize variables
$student_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';
$show_password_form = false;
$security_verified = false;

// Get student data
$student = $conn->query("SELECT * FROM student WHERE s_id = '$student_id'")->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone_no = $conn->real_escape_string($_POST['phone_no']);
    $address = $conn->real_escape_string($_POST['address']);

    $sql = "UPDATE student SET 
            first_name = '$first_name', 
            last_name = '$last_name', 
            email = '$email', 
            phone_no = '$phone_no', 
            address = '$address'
            WHERE s_id = '$student_id'";
    
    if ($conn->query($sql)) {
        $success_msg = "Profile updated successfully!";
        // Update session variables
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        // Refresh student data
        $student = $conn->query("SELECT * FROM student WHERE s_id = '$student_id'")->fetch_assoc();
    } else {
        $error_msg = "Error updating profile: " . $conn->error;
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify_security'])) {
        // Verify security question
        $security_answer = $conn->real_escape_string($_POST['security_answer']);
        $sql = "SELECT sqr_ans FROM student WHERE s_id = '$student_id'";
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();
        
        if (strtolower(trim($row['sqr_ans'])) == strtolower(trim($security_answer))) {
            $security_verified = true;
            $show_password_form = true;
        } else {
            $error_msg = "Security answer is incorrect!";
            $show_password_form = true;
        }
    }
    elseif (isset($_POST['change_password'])) {
        // Change password
        $current_password = $conn->real_escape_string($_POST['current_password']);
        $new_password = $conn->real_escape_string($_POST['new_password']);
        $confirm_password = $conn->real_escape_string($_POST['confirm_password']);
        
        // Verify current password
        $sql = "SELECT password FROM student WHERE s_id = '$student_id'";
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();
        
        if ($row['password'] == $current_password) {
            if ($new_password == $confirm_password) {
                $update_sql = "UPDATE student SET password = '$new_password' WHERE s_id = '$student_id'";
                if ($conn->query($update_sql)) {
                    $success_msg = "Password changed successfully!";
                    $show_password_form = false;
                    $security_verified = false;
                } else {
                    $error_msg = "Error updating password.";
                    $show_password_form = true;
                }
            } else {
                $error_msg = "New passwords don't match!";
                $show_password_form = true;
            }
        } else {
            $error_msg = "Current password is incorrect!";
            $show_password_form = true;
        }
    }
}

// Check if password form should be shown
if (isset($_GET['changepass'])) {
    $show_password_form = true;
}

if (empty($student['sqr_qns'])) {
    $security_verified = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile | CollegeBuzz</title>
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
        
        /* Profile Content */
        .profile-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .alert-icon {
            font-size: 1.2rem;
        }
        
        /* Profile View */
        .profile-view {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 30px;
        }
        
        .profile-sidebar {
            text-align: center;
        }
        
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: #e2e8f0;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 3rem;
        }
        
        .profile-actions {
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            justify-content: center;
            margin-bottom: 10px;
        }
        
        .btn-primary {
            background: var(--accent);
            color: white;
        }
        
        .btn-primary:hover {
            background: #21867a;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }
        
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        
        /* Profile Details */
        .profile-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .detail-group {
            margin-bottom: 20px;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .detail-value {
            padding: 10px;
            background: #f8fafc;
            border-radius: 6px;
            border-left: 3px solid var(--primary);
        }
        
        /* Forms */
        .profile-form {
            background: #f8fafc;
            padding: 25px;
            border-radius: 8px;
            margin-top: 20px;
            border: 1px solid #e2e8f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-group input, 
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* Security Question */
        .security-question {
            background: #fef9c3;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #f59e0b;
        }
        
        .security-question p {
            margin: 0 0 10px 0;
            font-weight: 500;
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
                        <a href="student_dashboard.php">
                            <i class="fas fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active">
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
                <h2>Student Profile</h2>
            </header>

            <!-- Alert Messages -->
            <?php if($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle alert-icon"></i>
                    <?= $success_msg ?>
                </div>
            <?php endif; ?>
            
            <?php if($error_msg): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle alert-icon"></i>
                    <?= $error_msg ?>
                </div>
            <?php endif; ?>

            <!-- Profile View -->
            <?php if(!isset($_GET['edit']) && !$show_password_form): ?>
                <div class="profile-container">
                    <div class="profile-view">
                        <div class="profile-sidebar">
                            <div class="profile-photo">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <h3><?= htmlspecialchars($student['first_name']) ?> <?= htmlspecialchars($student['last_name']) ?></h3>
                            <p><?= htmlspecialchars($student['s_id']) ?></p>
                            
                            <div class="profile-actions">
                                <button class="btn btn-primary" onclick="window.location.href='profile.php?edit=1'">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </button>
                                <button class="btn btn-secondary" onclick="window.location.href='profile.php?changepass=1'">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </div>
                        
                        <div class="profile-details">
                            <div class="detail-group">
                                <h3>Personal Information</h3>
                                <div class="detail-item">
                                    <div class="detail-label">First Name</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['first_name']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Last Name</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['last_name']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Email</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['email']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Phone</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['phone_no']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Address</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['address']) ?></div>
                                </div>
                            </div>
                            
                            <div class="detail-group">
                                <h3>Academic Information</h3>
                                <div class="detail-item">
                                    <div class="detail-label">Student ID</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['s_id']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Class</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['cls']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Section</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['sec']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Course</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['crs']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">University ID</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['uni_id']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Edit Profile Form -->
            <?php if(isset($_GET['edit']) && !$show_password_form): ?>
                <div class="profile-container">
                    <form method="POST" action="profile.php">
                        <h3>Edit Profile</h3>
                        <div class="profile-form">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone_no">Phone Number</label>
                                <input type="tel" id="phone_no" name="phone_no" value="<?= htmlspecialchars($student['phone_no']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" rows="3"><?= htmlspecialchars($student['address']) ?></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">Cancel</button>
                                <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            
            <!-- Password Change Form -->
            <?php if($show_password_form): ?>
                <div class="profile-container">
                    <?php if(!$security_verified): ?>
                        <form method="POST" action="profile.php?changepass=1">
                            <h3>Verify Security Question</h3>
                            <div class="profile-form">
                                <div class="security-question">
                                    <p><strong>Security Question:</strong> <?= htmlspecialchars($student['sqr_qns']) ?></p>
                                </div>
                                
                                <div class="form-group">
                                    <label for="security_answer">Your Answer</label>
                                    <input type="text" id="security_answer" name="security_answer" required>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">Cancel</button>
                                    <button type="submit" name="verify_security" class="btn btn-primary">Verify</button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="profile.php?changepass=1">
                            <h3>Change Password</h3>
                            <div class="profile-form">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" id="current_password" name="current_password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" required>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">Cancel</button>
                                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>