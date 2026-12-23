<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About CollegeBuzz</title>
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
    <main>
        <div class="about-container">
            <h1>About CollegeBuzz</h1>

            <div class="about-card">
                <h2>Our Mission</h2>
                <p>CollegeBuzz aims to revolutionize academic communication by providing a centralized platform for students, faculty, and administrators to interact seamlessly.</p>
            </div>

            <div class="about-card">
                <h2>Key Objectives</h2>
                <ul>
                    <li>Digitize traditional notice boards</li>
                    <li>Provide real-time updates and notifications</li>
                    <li>Offer structured role-based access</li>
                    <li>Simplify college communication processes</li>
                </ul>
            </div>

            <div class="about-card">
                <h2>Development Team</h2>
                <p>CollegeBuzz is developed by a dedicated team of software engineers and educational technology specialists committed to improving academic experiences.</p>
            </div>

            <div class="about-card">
                <h2>Contact Information</h2>
                <p><strong>Address:</strong> 3rd floor, Maya Complex, Mantri Square, 3rd Main Road, Rajaji Nagar, Bangalore, Karnataka, India - 560010</p>
                <p><strong>Email:</strong> collegebuzzdev@gmail.com</p>
                <p><strong>Mobile:</strong> 1234567890 / 0987654321</p>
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