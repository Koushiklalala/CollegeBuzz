<?php
session_start();

// Redirect if not logged in as faculty
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'faculty') {
    header("Location: ../../Login/login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Get current faculty data
$faculty_id = $_SESSION['user_id'];
$faculty = $conn->query("SELECT * FROM faculty WHERE f_id = '$faculty_id'")->fetch_assoc();

// Set default empty values for display if NULL
$faculty['alt_no'] = $faculty['alt_no'] ?? '';
$faculty['alt_eml'] = $faculty['alt_eml'] ?? '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Update profile info - preserve existing values if not provided
        $first_name = $conn->real_escape_string($_POST['first_name']);
        $last_name = $conn->real_escape_string($_POST['last_name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone_no = $conn->real_escape_string($_POST['phone_no']);
        $address = $conn->real_escape_string($_POST['address']);
        $alt_no = !empty($_POST['alt_no']) ? $conn->real_escape_string($_POST['alt_no']) : $faculty['alt_no'];
        $alt_eml = !empty($_POST['alt_eml']) ? $conn->real_escape_string($_POST['alt_eml']) : $faculty['alt_eml'];
        
        $sql = "UPDATE faculty SET 
                first_name = '$first_name',
                last_name = '$last_name',
                email = '$email',
                phone_no = '$phone_no',
                address = '$address',
                alt_no = " . (!empty($alt_no) ? "'$alt_no'" : "NULL") . ",
                alt_eml = " . (!empty($alt_eml) ? "'$alt_eml'" : "NULL") . "
                WHERE f_id = '$faculty_id'";
        
        if ($conn->query($sql)) {
            $success = "Profile updated successfully!";
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            // Refresh data
            $faculty = $conn->query("SELECT * FROM faculty WHERE f_id = '$faculty_id'")->fetch_assoc();
            // Set defaults again after refresh
            $faculty['alt_no'] = $faculty['alt_no'] ?? '';
            $faculty['alt_eml'] = $faculty['alt_eml'] ?? '';
        } else {
            $error = "Error updating profile: " . $conn->error;
        }
    }
    elseif (isset($_POST['change_password'])) {
        // Change password (unchanged from previous version)
        $new_password = $conn->real_escape_string($_POST['new_password']);
        $confirm_password = $conn->real_escape_string($_POST['confirm_password']);
        $security_answer = $conn->real_escape_string($_POST['security_answer']);
        
        if ($new_password !== $confirm_password) {
            $error = "Passwords do not match!";
        } 
        elseif (strtolower($security_answer) !== strtolower($faculty['sqr_ans'])) {
            $error = "Incorrect security answer!";
        } 
        else {
            $sql = "UPDATE faculty SET password = '$new_password' WHERE f_id = '$faculty_id'";
            if ($conn->query($sql)) {
                $success = "Password changed successfully!";
            } else {
                $error = "Error changing password: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Faculty Profile</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
        }
        .btn.secondary {
            background: #95a5a6;
        }
        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, 
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .info-row {
            margin-bottom: 10px;
        }
        .label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h1>Faculty Profile</h1>
            <a href="faculty_dashboard.php" class="btn">Back to Dashboard</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- View Mode -->
        <?php if (!isset($_GET['edit']) && !isset($_GET['change_password'])): ?>
            <div class="profile-view">
                <div class="info-row">
                    <span class="label">Faculty ID:</span>
                    <span><?php echo htmlspecialchars($faculty['f_id']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Name:</span>
                    <span><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Email:</span>
                    <span><?php echo htmlspecialchars($faculty['email']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Phone:</span>
                    <span><?php echo htmlspecialchars($faculty['phone_no']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Department:</span>
                    <span><?php echo htmlspecialchars($faculty['dept']); ?></span>
                </div>

                <div style="margin-top: 20px;">
                    <a href="profile.php?edit=1" class="btn">Edit Profile</a>
                    <a href="profile.php?change_password=1" class="btn secondary">Change Password</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Edit Profile Form -->
        <?php if (isset($_GET['edit'])): ?>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($faculty['first_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($faculty['last_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($faculty['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone_no" value="<?php echo htmlspecialchars($faculty['phone_no']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="3"><?php echo htmlspecialchars($faculty['address']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Alternate Email</label>
                    <input type="email" name="alt_eml" value="<?php echo htmlspecialchars($faculty['alt_eml']); ?>">
                </div>
                
                <div class="form-group">
                    <label>Alternate Phone</label>
                    <input type="text" name="alt_no" value="<?php echo htmlspecialchars($faculty['alt_no']); ?>">
                </div>

                <div>
                    <button type="submit" class="btn">Save Changes</button>
                    <a href="profile.php" class="btn secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>

        <!-- Change Password Form -->
        <?php if (isset($_GET['change_password'])): ?>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <label>Security Question: <?php echo htmlspecialchars($faculty['sqr_qns']); ?></label>
                    <input type="text" name="security_answer" required>
                </div>
                
                <div>
                    <button type="submit" class="btn">Change Password</button>
                    <a href="profile.php" class="btn secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>