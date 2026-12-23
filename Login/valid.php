<?php

// At the very top of valid.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

$userType = "";
$stmt = null;

$conn = new mysqli("localhost", "root", "", "clgbz");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Forgot Password
if (isset($_POST['forgot'])) {
    $userId = $_POST['userId'];
    
    if (isset($_POST['securityAnswer'])) {
        // Verify security answer and update password
        $answer = $_POST['securityAnswer'];
        $newPassword = $_POST['newPassword'];
        
        // Check which table the user belongs to
        $tables = [
            'admin' => 'a_id',
            'faculty' => 'f_id',
            'student' => 's_id'
        ];
        
        $found = false;
        
        foreach ($tables as $table => $idColumn) {
            $sql = "SELECT * FROM $table WHERE $idColumn = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (!empty($user['sqr_ans']) && strtolower($user['sqr_ans']) == strtolower($answer)) {
                    $updateSql = "UPDATE $table SET password = ? WHERE $idColumn = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("ss", $newPassword, $userId);
                    $updateStmt->execute();
                    
                    echo "Password updated successfully. You can now login with your new password.";
                    $found = true;
                    break;
                } else {
                    echo "Security answer is incorrect.";
                    $found = true;
                    break;
                }
            }
        }
        
        if (!$found) {
            echo "User ID not found.";
        }
    } else {
        // Get security question for the user
        $tables = [
            'admin' => 'a_id',
            'faculty' => 'f_id',
            'student' => 's_id'
        ];
        
        $found = false;
        
        foreach ($tables as $table => $idColumn) {
            $sql = "SELECT sqr_qns FROM $table WHERE $idColumn = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (empty($user['sqr_qns'])) {
                    echo "No security question set for this account.";
                } else {
                    echo $user['sqr_qns'];
                }
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            echo "User ID not found.";
        }
    }
    exit();
}

// Handle Registration
if (isset($_POST['register']) && $_POST['register'] == 'true') {
    $userType = $_POST['userType'] ?? '';
    if (!in_array($userType, ['student', 'faculty', 'admin'])) {
        echo "Invalid user type specified.";
        exit();
    }
    
    // Check if admin registration is allowed (max 2 admins)
    if ($userType == 'admin') {
        $adminCount = $conn->query("SELECT COUNT(*) as count FROM admin")->fetch_assoc()['count'];
        if ($adminCount >= 2) {
            echo "Maximum number of admin accounts reached (2).";
            exit();
        }
    }
    
    // Generate unique ID
    $idMap = [
        'student' => ['prefix' => 'S', 'col' => 's_id'],
        'faculty' => ['prefix' => 'F', 'col' => 'f_id'],
        'admin' => ['prefix' => 'A', 'col' => 'a_id']
    ];
    $prefix = $idMap[$userType]['prefix'];
    $idCol = $idMap[$userType]['col'];
    do {
        $id = $prefix . str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
        $dupCheck = $conn->prepare("SELECT 1 FROM $userType WHERE $idCol = ?");
        $dupCheck->bind_param("s", $id);
        $dupCheck->execute();
        $exists = $dupCheck->get_result()->num_rows > 0;
    } while ($exists);
    
    // Common fields
    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $altPhone = !empty($_POST['altPhone']) ? $_POST['altPhone'] : null;
    $altEmail = !empty($_POST['altEmail']) ? $_POST['altEmail'] : null;
    $address = $_POST['address'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $dept = $_POST['dept'];
    $password = $_POST['password'];
    $securityQues = $_POST['securityQues'];
    $securityAns = $_POST['securityAns'];
    
    if ($userType == 'student') {
        // Student registration
        $class = $_POST['class'] ?? '';
        $section = $_POST['section'] ?? '';
        $uniId = $_POST['uniId'] ?? '';
        $course = $_POST['course'] ?? '';
        
        $sql = "INSERT INTO student (s_id, first_name, last_name, password, address, phone_no, email, dob, cls, sec, uni_id, crs, gen, dept, approval_status, alt_no, alt_eml, sqr_qns, sqr_ans) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssssssssss", $id, $firstName, $lastName, $password, $address, $phone, $email, $dob, $class, $section, $uniId, $course, $gender, $dept, $altPhone, $altEmail, $securityQues, $securityAns);
    } elseif ($userType == 'faculty') {
        // Faculty registration
        $designation = $_POST['designation'] ?? '';
        $doj = $_POST['doj'] ?? '';
        $qualification = $_POST['facultyQualification'] ?? ($_POST['qualification'] ?? '');

        $sql = "INSERT INTO faculty (f_id, first_name, last_name, password, address, phone_no, email, dob, dept, desg, doj, qlfn, gen, approval_status, alt_no, alt_eml, sqr_qns, sqr_ans) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssssssss", $id, $firstName, $lastName, $password, $address, $phone, $email, $dob, $dept, $designation, $doj, $qualification, $gender, $altPhone, $altEmail, $securityQues, $securityAns);
    } elseif ($userType == 'admin') {
        // Admin registration
        $qualification = $_POST['adminQualification'] ?? ($_POST['qualification'] ?? '');
        
        $sql = "INSERT INTO admin (a_id, first_name, last_name, password, address, phone_no, email, dob, dept, qlfn, gen, alt_no, alt_eml, sqr_qns, sqr_ans) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssssss", $id, $firstName, $lastName, $password, $address, $phone, $email, $dob, $dept, $qualification, $gender, $altPhone, $altEmail, $securityQues, $securityAns);
    }
    
    if ($stmt) {
        if ($stmt->execute()) {
            echo "Registration successful. Your ID is: $id. " . 
                 ($userType == 'admin' ? "You can now login as admin." : 
                 ($userType == 'faculty' ? "Please wait for admin approval." : 
                 "Please wait for faculty approval."));
        } else {
            echo "Execution error: " . $stmt->error;
        }
    } else {
        echo "Statement preparation failed. SQL error: " . $conn->error;
    }
    exit();
}

// Handle Login
if (isset($_POST['userId'], $_POST['password'], $_POST['userType'], $_POST['captcha'])) {
    // Verify captcha first
    if (!isset($_SESSION['captcha']) || $_POST['captcha'] != $_SESSION['captcha']) {
        die("Invalid captcha");
    }

    $userId = $_POST['userId'];
    $password = $_POST['password'];
    $userType = $_POST['userType'];

    // Validate user type
    $validTypes = ['admin', 'faculty', 'student'];
    if (!in_array($userType, $validTypes)) {
        die("Invalid user type specified");
    }

    // Define table structure
    $tables = [
        'admin' => [
            'id' => 'a_id',
            'columns' => 'a_id, first_name, last_name, password'
        ],
        'faculty' => [
            'id' => 'f_id',
            'columns' => 'f_id, first_name, last_name, password, approval_status'
        ],
        'student' => [
            'id' => 's_id',
            'columns' => 's_id, first_name, last_name, password, approval_status'
        ]
    ];

    try {
        // Main login check - case sensitive comparison for username
        $sql = "SELECT {$tables[$userType]['columns']} 
                FROM $userType 
                WHERE BINARY {$tables[$userType]['id']} = ? 
                AND password = ?";
        
        if ($userType != 'admin') {
            $sql .= " AND approval_status = 'Approved'";
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("ss", $userId, $password);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_type'] = $userType;
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            
            echo $userType;
        } else {
            // For admin, don't check approval status
            if ($userType == 'admin') {
                die("Invalid credentials");
            }
            
            // Check account status if login failed (only for faculty/student)
            $checkSql = "SELECT approval_status FROM $userType WHERE BINARY {$tables[$userType]['id']} = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $userId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows === 1) {
                $status = $checkResult->fetch_assoc()['approval_status'];
                if ($status == 'Pending') {
                    die("Your account is pending approval");
                } elseif ($status == 'Rejected') {
                    die("Your account was rejected");
                }
            }
            die("Invalid credentials");
        }
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
    exit();
}