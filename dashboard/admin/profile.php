<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin' || !isset($_SESSION['user_id'])) {
    header("Location: ../../Login/login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$admin_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';
$show_password_form = isset($_GET['changepass']);
$security_verified = false;

$stmt = $conn->prepare("SELECT * FROM admin WHERE a_id = ?");
$stmt->bind_param("s", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone_no = $_POST['phone_no'];
    $address = $_POST['address'];
    $dept = $_POST['dept'];
    $qlfn = $_POST['qlfn'];
    $alt_no = !empty($_POST['alt_no']) ? $_POST['alt_no'] : null;
    $alt_eml = !empty($_POST['alt_eml']) ? $_POST['alt_eml'] : null;

    $upd = $conn->prepare("UPDATE admin SET first_name = ?, last_name = ?, email = ?, phone_no = ?, address = ?, dept = ?, qlfn = ?, alt_no = ?, alt_eml = ? WHERE a_id = ?");
    $upd->bind_param("ssssssssss", $first_name, $last_name, $email, $phone_no, $address, $dept, $qlfn, $alt_no, $alt_eml, $admin_id);

    if ($upd->execute()) {
        $success_msg = "Profile updated successfully!";
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
    } else {
        $error_msg = "Error updating profile: " . $conn->error;
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify_security'])) {
        $security_answer = trim($_POST['security_answer']);
        if (!empty($admin['sqr_ans']) && strtolower($admin['sqr_ans']) === strtolower($security_answer)) {
            $security_verified = true;
            $show_password_form = true;
        } else {
            $error_msg = "Security answer is incorrect!";
            $show_password_form = true;
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($admin['password'] === $current_password) {
            if ($new_password === $confirm_password) {
                $pwStmt = $conn->prepare("UPDATE admin SET password = ? WHERE a_id = ?");
                $pwStmt->bind_param("ss", $new_password, $admin_id);
                if ($pwStmt->execute()) {
                    $success_msg = "Password changed successfully!";
                    $show_password_form = false;
                    $security_verified = false;
                    $stmt->execute();
                    $admin = $stmt->get_result()->fetch_assoc();
                } else {
                    $error_msg = "Error updating password.";
                    $show_password_form = true;
                    $security_verified = true;
                }
            } else {
                $error_msg = "New passwords don't match!";
                $show_password_form = true;
                $security_verified = true;
            }
        } else {
            $error_msg = "Current password is incorrect!";
            $show_password_form = true;
            $security_verified = true;
        }
    }
}

if (empty($admin['sqr_qns'])) {
    $security_verified = true;
}

// Get counts for sidebar
$pendingStudents = $conn->query("SELECT COUNT(*) as count FROM student WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$pendingFaculty = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE approval_status = 'Pending'")->fetch_assoc()['count'];
$notificationCount = $conn->query("SELECT COUNT(*) as count FROM notification WHERE expdt > NOW()")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | CollegeBuzz</title>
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

        .profile-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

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
            justify-content: center;
            margin-bottom: 10px;
        }

        .profile-actions .btn {
            width: 100%;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .detail-item {
            margin-bottom: 15px;
        }

        .detail-label {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 6px;
        }

        .detail-value {
            padding: 10px;
            background: #f8fafc;
            border-radius: 6px;
            border-left: 3px solid var(--primary);
        }

        .profile-form {
            background: #f8fafc;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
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
            box-sizing: border-box;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .security-question {
            background: #fef9c3;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #f59e0b;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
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

        <main class="main-content">
            <header class="main-header">
                <h2>Admin Profile</h2>
            </header>

            <?php if($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>

            <?php if($error_msg): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <?php if(!isset($_GET['edit']) && !$show_password_form): ?>
                <div class="profile-container">
                    <div class="profile-view">
                        <div class="profile-sidebar">
                            <div class="profile-photo">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <h3><?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) ?></h3>
                            <p><?= htmlspecialchars($admin['a_id']) ?></p>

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
                            <div>
                                <h3>Personal Information</h3>
                                <div class="detail-item">
                                    <div class="detail-label">First Name</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['first_name']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Last Name</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['last_name']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Email</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['email']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Phone</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['phone_no']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Address</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['address']) ?></div>
                                </div>
                            </div>

                            <div>
                                <h3>Administrative Details</h3>
                                <div class="detail-item">
                                    <div class="detail-label">Admin ID</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['a_id']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Department</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['dept']) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Qualification</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['qlfn'] ?? 'N/A') ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Alternate Email</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['alt_eml'] ?? 'N/A') ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Alternate Phone</div>
                                    <div class="detail-value"><?= htmlspecialchars($admin['alt_no'] ?? 'N/A') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['edit']) && !$show_password_form): ?>
                <div class="profile-container">
                    <form method="POST" action="profile.php">
                        <h3>Edit Profile</h3>
                        <div class="profile-form">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($admin['first_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($admin['last_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone_no">Phone Number</label>
                                <input type="tel" id="phone_no" name="phone_no" value="<?= htmlspecialchars($admin['phone_no']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="dept">Department</label>
                                <input type="text" id="dept" name="dept" value="<?= htmlspecialchars($admin['dept']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="qlfn">Qualification</label>
                                <input type="text" id="qlfn" name="qlfn" value="<?= htmlspecialchars($admin['qlfn'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="alt_eml">Alternate Email</label>
                                <input type="email" id="alt_eml" name="alt_eml" value="<?= htmlspecialchars($admin['alt_eml'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="alt_no">Alternate Phone</label>
                                <input type="tel" id="alt_no" name="alt_no" value="<?= htmlspecialchars($admin['alt_no'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" rows="3"><?= htmlspecialchars($admin['address']) ?></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">Cancel</button>
                                <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if($show_password_form): ?>
                <div class="profile-container">
                    <?php if(!$security_verified): ?>
                        <form method="POST" action="profile.php?changepass=1">
                            <h3>Verify Security Question</h3>
                            <div class="profile-form">
                                <div class="security-question">
                                    <p><strong>Security Question:</strong> <?= htmlspecialchars($admin['sqr_qns']) ?></p>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
