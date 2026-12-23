<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CollegeBuzz - Login</title>
    <link rel="stylesheet" href="loginstyle.css">
</head>
<body>
    <!-- Header Section -->
    <header>
        <div class="logo-container">
            <img src="../images/Logo.png" alt="CollegeBuzz Logo" class="logo">
            <h1>CollegeBuzz</h1>
        </div>
        <nav>
            <button id="loginBtn">Login</button>
            <button id="registerBtn">Register</button>
            <button id="contactBtn">Contact</button>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <div class="hero">
            <h1>Welcome to CollegeBuzz</h1>
            <p>Your college notification system</p>
            <button id="mainLoginBtn">Login</button>
        </div>
    </main>

    <!-- Footer Section -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>Features</h3>
                <ul>
                    <li><a href="features.php">Features</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>About</h3>
                <ul>
                    <li><a href="about.php">Learn more about CollegeBuzz</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <p>© 2025 CollegeBuzz. All rights reserved. By using this site, you agree to our terms of use and privacy policy. Content and features are subject to change without prior notice.</p>
            </div>
        </div>
    </footer>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Login</h2>
            <form id="loginForm" action="valid.php" method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="userType">User Type:</label>
                    <select id="userType" name="userType" required>
                        <option value="">Select User Type</option>
                        <option value="student">Student</option>
                        <option value="faculty">Faculty</option>
                        <option value="admin" style="display:none;">Admin</option>
                    </select>
                    <p id="adminHint">(Hint: Click here 3 times for admin login)</p>
                </div>
                <div class="form-group">
                    <label for="userId">ID Number:</label>
                    <input type="text" id="userId" name="userId" required>
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="captcha">Captcha: <?php 
                        $num1 = rand(1, 10);
                        $num2 = rand(1, 10);
                        $_SESSION['captcha'] = $num1 + $num2;
                        echo "$num1 + $num2 = ?";
                    ?></label>
                    <input type="text" id="captcha" name="captcha" required>
                </div>
                <button type="submit">Login</button>
                <p><a href="#" id="forgotPassword">Forgot Password?</a></p>
            </form>
        </div>
    </div>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Forgot Password</h2>
            <form id="forgotForm" action="valid.php" method="POST">
                <input type="hidden" name="forgot" value="true">
                <div class="form-group">
                    <label for="forgotUserId">ID Number:</label>
                    <input type="text" id="forgotUserId" name="userId" required>
                </div>
                <div id="securityQuestion"></div>
                <div class="form-group" id="securityAnswerGroup" style="display:none;">
                    <label for="securityAnswer">Answer:</label>
                    <input type="text" id="securityAnswer" name="securityAnswer">
                </div>
                <div class="form-group" id="newPasswordGroup" style="display:none;">
                    <label for="newPassword">New Password:</label>
                    <input type="password" id="newPassword" name="newPassword">
                </div>
                <button type="submit" id="forgotSubmit">Submit</button>
            </form>
        </div>
    </div>

    <!-- Registration Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Register</h2>
            <form id="registerForm" action="valid.php" method="POST" autocomplete="off">
                <input type="hidden" name="register" value="true">
                <div class="form-group">
                    <label for="regUserType">User Type:</label>
                    <select id="regUserType" name="userType" required>
                        <option value="">Select User Type</option>
                        <option value="student">Student</option>
                        <option value="faculty">Faculty</option>
                        <option value="admin" id="adminOption" style="display:none;">Admin</option>
                    </select>
                    <p id="adminHintReg">(Click here 3 times for admin registration)</p>
                </div>
                
                <!-- Common Fields -->
                <div class="form-group">
                    <label for="firstName">First Name:</label>
                    <input type="text" id="firstName" name="firstName" required>
                </div>
                <div class="form-group">
                    <label for="lastName">Last Name:</label>
                    <input type="text" id="lastName" name="lastName" required>
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number:</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="altPhone">Alternate Phone:</label>
                    <input type="tel" id="altPhone" name="altPhone">
                </div>
                <div class="form-group">
                    <label for="altEmail">Alternate Email:</label>
                    <input type="email" id="altEmail" name="altEmail">
                </div>
                <div class="form-group">
                    <label for="address">Address:</label>
                    <textarea id="address" name="address" required></textarea>
                </div>
                <div class="form-group">
                    <label for="dob">Date of Birth:</label>
                    <input type="date" id="dob" name="dob" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender:</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="dept">Department:</label>
                    <select id="dept" name="dept" required>
                        <option value="">Select Department</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Electrical">Electrical</option>
                        <option value="Mechanical">Mechanical</option>
                        <option value="Civil">Civil</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="passwordReg">Password:</label>
                    <input type="password" id="passwordReg" name="password" required>
                </div>
                <div class="form-group">
                    <label for="securityQues">Security Question:</label>
                    <select id="securityQues" name="securityQues" required>
                        <option value="">Select Security Question</option>
                        <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                        <option value="What was your first pet's name?">What was your first pet's name?</option>
                        <option value="What elementary school did you attend?">What elementary school did you attend?</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="securityAns">Security Answer:</label>
                    <input type="text" id="securityAns" name="securityAns" required>
                </div>
                
                <!-- Student Specific Fields -->
                <div id="studentFields" style="display:none;">
                    <div class="form-group">
                        <label for="class">Class:</label>
                        <input type="text" id="class" name="class">
                    </div>
                    <div class="form-group">
                        <label for="section">Section:</label>
                        <input type="text" id="section" name="section">
                    </div>
                    <div class="form-group">
                        <label for="uniId">University ID:</label>
                        <input type="text" id="uniId" name="uniId">
                    </div>
                    <div class="form-group">
                        <label for="course">Course:</label>
                        <input type="text" id="course" name="course">
                    </div>
                </div>
                
                <!-- Faculty Specific Fields -->
                <div id="facultyFields" style="display:none;">
                    <div class="form-group">
                        <label for="designation">Designation:</label>
                        <input type="text" id="designation" name="designation">
                    </div>
                    <div class="form-group">
                        <label for="doj">Date of Joining:</label>
                        <input type="date" id="doj" name="doj">
                    </div>
                    <div class="form-group">
                        <label for="facultyQualification">Qualification:</label>
                        <input type="text" id="facultyQualification" name="facultyQualification">
                    </div>
                </div>

                <!-- Admin Specific Fields -->
                <div id="adminFields" style="display:none;">
                    <div class="form-group">
                        <label for="adminQualification">Qualification:</label>
                        <input type="text" id="adminQualification" name="adminQualification">
                    </div>
                </div>
                
                <button type="submit">Register</button>
            </form>
        </div>
    </div>

    <!-- Contact Modal -->
    <div id="contactModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Contact Us</h2>
            <div class="contact-info">
                <h3>CollegeBuzz Development Team</h3>
                <p>3rd floor, Maya Complex,</p>
                <p>Mantri Square, 3rd Main Road,</p>
                <p>Rajaji Nagar, Bangalore, Karnataka,</p>
                <p>India - 560010.</p>
                <p>Email: collegebuzzdev@gmail.com</p>
                <p>Mobile: 1234567890 / 0987654321</p>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>