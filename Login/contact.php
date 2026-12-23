<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CollegeBuzz - Contact</title>
    <link rel="stylesheet" href="loginstyle.css">
</head>
<body>
    <div class="background"></div>
    
    <header>
        <div class="logo-container">
            <img src="../images/Logo.png" alt="CollegeBuzz Logo" class="logo">
            <h1>CollegeBuzz</h1>
        </div>
        <nav>
            <button onclick="window.location.href='login.php'">Home</button>
            <button onclick="window.location.href='login.php'">Login</button>
            <button onclick="window.location.href='features.php'">Features</button>
        </nav>
    </header>

    <main>
        <div class="hero" style="text-align: left; max-width: 800px;">
            <h2>Contact Us</h2>
            
            <div style="margin-top: 30px;">
                <h3 style="margin-bottom: 15px; color: #4CAF50;">CollegeBuzz Development Team</h3>
                <p style="margin-bottom: 20px; line-height: 1.6;">
                    We're here to help with any questions or issues you might have regarding the CollegeBuzz platform.
                </p>
                
                <div style="background-color: rgba(255, 255, 255, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                    <h4 style="margin-bottom: 10px; color: #4CAF50;">Address</h4>
                    <p style="margin-bottom: 20px; line-height: 1.6;">
                        CollegeBuzz<br>
                        3rd floor, Maya Complex<br>
                        Mantri Square, 3rd Main Road<br>
                        Rajaji Nagar, Bangalore, Karnataka<br>
                        India - 560010
                    </p>
                    
                    <h4 style="margin-bottom: 10px; color: #4CAF50;">Email</h4>
                    <p style="margin-bottom: 20px; line-height: 1.6;">
                        collegebuzzdev@gmail.com
                    </p>
                    
                    <h4 style="margin-bottom: 10px; color: #4CAF50;">Mobile</h4>
                    <p style="margin-bottom: 20px; line-height: 1.6;">
                        1234567890 / 0987654321
                    </p>
                </div>
                
                <p style="margin-bottom: 20px; line-height: 1.6;">
                    For technical support or general inquiries, please don't hesitate to reach out to us via email or phone during our business hours (9:00 AM to 6:00 PM IST, Monday to Friday).
                </p>
            </div>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>Features</h3>
                <p><a href="features.php">Explore what makes CollegeBuzz unique</a></p>
            </div>
            <div class="footer-section">
                <h3>About</h3>
                <p><a href="about.php">Learn about our application</a></p>
            </div>
            <div class="footer-section">
                <h3>Copyright</h3>
                <p>© 2025 CollegeBuzz. All rights reserved. By using this site, you agree to our terms of use and privacy policy. Content and features are subject to change without prior notice.</p>
            </div>
        </div>
    </footer>
</body>
</html>