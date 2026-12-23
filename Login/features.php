<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CollegeBuzz Features</title>
    <link rel="stylesheet" href="loginstyle.css">
</head>
<body>
    <!-- Header Section -->
    <header class="blur-background">
        <div class="logo-container">
            <img src="../images/Logo.png" alt="CollegeBuzz Logo" class="logo">
            <h1>CollegeBuzz</h1>
        </div>
        <nav>
            <button onclick="window.location.href='login.php'" class="nav-btn">Back to Home</button>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="scrollable-content">
        <div class="features-container">
            <h1>CollegeBuzz Features</h1>
            
            <div class="feature-card">
                <h2>🔐 Secure Login System</h2>
                <p>A single, user-friendly login interface for students, faculty, and administrators with secure access control and CAPTCHA verification.</p>
            </div>
            
            <div class="feature-card">
                <h2>🧾 Easy Registration Process</h2>
                <p>Students and faculty can register quickly using a simple form.</p>
                <p>Unique user IDs are automatically generated upon registration.</p>
                <p>Registration is subject to approval to ensure authenticity.</p>
            </div>
            
            <div class="feature-card">
                <h2>📢 Real-Time Notifications</h2>
                <p>Faculty and admins can post academic updates, circulars, and event notices.</p>
                <p>Notifications are visible only to relevant users based on department and class.</p>
                <p>Old notifications automatically expire to keep the dashboard clean.</p>
            </div>
            
            <div class="feature-card">
                <h2>💡 Clean & Modern Interface</h2>
                <p>Simple, elegant design with a smooth user experience.</p>
                <p>Background and layout optimized for clarity and focus.</p>
                <p>Login and registration open as pop-up windows without leaving the page.</p>
            </div>
            
            <div class="feature-card">
                <h2>📬 Support & Communication</h2>
                <p>Users can contact support for help with login, registration, or general queries.</p>
                <p>Contact details are clearly provided for assistance.</p>
            </div>
        </div>
    </main>

    <!-- Footer Section -->
    <footer class="blur-background">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Features</h3>
                <a href="features.php">View All Features</a>
            </div>
            <div class="footer-section">
                <h3>About</h3>
                <a href="about.php">About Application</a>
            </div>
            <div class="footer-section">
                <p>© 2025 CollegeBuzz. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>