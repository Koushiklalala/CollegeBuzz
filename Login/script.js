document.addEventListener('DOMContentLoaded', function() {
    // Modal elements
    const loginModal = document.getElementById('loginModal');
    const registerModal = document.getElementById('registerModal');
    const contactModal = document.getElementById('contactModal');
    const forgotModal = document.getElementById('forgotModal');
    
    // Form elements
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const forgotForm = document.getElementById('forgotForm');
    
    // Button elements
    const loginBtn = document.getElementById('loginBtn');
    const registerBtn = document.getElementById('registerBtn');
    const contactBtn = document.getElementById('contactBtn');
    const mainLoginBtn = document.getElementById('mainLoginBtn');
    const forgotPassword = document.getElementById('forgotPassword');
    
    // Close buttons
    const closeButtons = document.querySelectorAll('.close');
    
    // Show login modal
    function showLoginModal() {
        loginModal.style.display = 'flex';
    }
    
    // Show register modal
    function showRegisterModal() {
        registerModal.style.display = 'flex';
        document.getElementById('regUserType').value = '';
        document.getElementById('studentFields').style.display = 'none';
        document.getElementById('facultyFields').style.display = 'none';
        document.getElementById('adminFields').style.display = 'none';
    }
    
    function showContactModal() {
        contactModal.style.display = 'flex';
    }
    
    function showForgotModal() {
        forgotModal.style.display = 'flex';
        loginModal.style.display = 'none';
    }
    
    function closeModal(modal) {
        modal.style.display = 'none';
        
        // Reset forms when closing modals
        if (modal === loginModal) {
            loginForm.reset();
        } else if (modal === registerModal) {
            registerForm.reset();
            document.getElementById('studentFields').style.display = 'none';
            document.getElementById('facultyFields').style.display = 'none';
            document.getElementById('adminFields').style.display = 'none';
        } else if (modal === forgotModal) {
            forgotForm.reset();
            document.getElementById('securityQuestion').innerHTML = '';
            document.getElementById('securityAnswerGroup').style.display = 'none';
            document.getElementById('newPasswordGroup').style.display = 'none';
            document.getElementById('securityAnswer').required = false;
            document.getElementById('newPassword').required = false;
        }
    }
    
    if (loginBtn) loginBtn.addEventListener('click', showLoginModal);
    if (registerBtn) registerBtn.addEventListener('click', showRegisterModal);
    if (contactBtn) contactBtn.addEventListener('click', showContactModal);
    if (mainLoginBtn) mainLoginBtn.addEventListener('click', showLoginModal);
    if (forgotPassword) forgotPassword.addEventListener('click', showForgotModal);
    
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            closeModal(modal);
        });
    });
    
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            closeModal(event.target);
        }
    });
    
    let adminHintClicks = 0;
    const adminHint = document.getElementById('adminHint');
    
    if (adminHint) {
        adminHint.addEventListener('click', function() {
            adminHintClicks++;
            if (adminHintClicks >= 3) {
                const adminOption = document.querySelector('#userType option[value="admin"]');
                adminOption.style.display = 'block';
                adminHint.textContent = 'Admin option unlocked!';
                setTimeout(() => {
                    adminHint.textContent = '(Hint: Click here 3 times for admin login)';
                    adminOption.style.display = 'none';
                    adminHintClicks = 0;
                }, 3000);
            }
        });
    }

    const regUserType = document.getElementById('regUserType');
    if (regUserType) {
        regUserType.addEventListener('change', function() {
            const studentFields = document.getElementById('studentFields');
            const facultyFields = document.getElementById('facultyFields');
            const adminFields = document.getElementById('adminFields');
            
            studentFields.style.display = 'none';
            facultyFields.style.display = 'none';
            adminFields.style.display = 'none';
            
            if (this.value === 'student') {
                studentFields.style.display = 'block';
            } else if (this.value === 'faculty') {
                facultyFields.style.display = 'block';
            } else if (this.value === 'admin') {
                adminFields.style.display = 'block';
            }
        });
    }

    const forgotUserId = document.getElementById('forgotUserId');
    const securityQuestion = document.getElementById('securityQuestion');
    const securityAnswerGroup = document.getElementById('securityAnswerGroup');
    const newPasswordGroup = document.getElementById('newPasswordGroup');
    const securityAnswerInput = document.getElementById('securityAnswer');
    const newPasswordInput = document.getElementById('newPassword');

    function fetchSecurityQuestion(userId) {
        if (!userId) return;
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'valid.php', true);
        xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.status == 200) {
                const text = this.responseText.trim();
                if (text.includes("not found") || text.includes("No security question")) {
                    securityQuestion.innerHTML = '<p style="color:red;">' + text + '</p>';
                    securityAnswerGroup.style.display = 'none';
                    newPasswordGroup.style.display = 'none';
                    securityAnswerInput.required = false;
                    newPasswordInput.required = false;
                } else {
                    securityQuestion.innerHTML = '<p>Security Question: ' + text + '</p>';
                    securityAnswerGroup.style.display = 'block';
                    newPasswordGroup.style.display = 'block';
                    securityAnswerInput.required = true;
                    newPasswordInput.required = true;
                }
            }
        };
        xhr.send('forgot=true&userId=' + encodeURIComponent(userId));
    }

    if (forgotUserId) {
        forgotUserId.addEventListener('blur', function() {
            fetchSecurityQuestion(this.value.trim());
        });
    }

    if (forgotForm) {
        forgotForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (securityAnswerGroup.style.display === 'none') {
                fetchSecurityQuestion(forgotUserId.value.trim());
                return;
            }
            const formData = new FormData(this);
            formData.append("forgot", "true");

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'valid.php', true);
            xhr.onload = function() {
                if (this.status == 200) {
                    alert(this.responseText);
                    if (this.responseText.includes("updated")) {
                        closeModal(forgotModal);
                        showLoginModal();
                    }
                }
            };
            xhr.send(formData);
        });
    }

    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'valid.php', true);
            xhr.onload = function() {
                if (this.status == 200) {
                    const response = this.responseText.trim();
                    console.log("Server response:", response);
                    if (response === "admin") {
                        window.location.href = "../dashboard/admin/admin_dashboard.php";
                    } else if (response === "faculty") {
                        window.location.href = "../dashboard/faculty/faculty_dashboard.php";
                    } else if (response === "student") {
                        window.location.href = "../dashboard/student/student_dashboard.php";
                    } else {
                        alert(response);
                    }
                }
            };
            xhr.send(formData);
        });
    }

    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'valid.php', true);
            xhr.onload = function() {
                if (this.status == 200) {
                    alert(this.responseText);
                    if (this.responseText.includes("successful")) {
                        closeModal(registerModal);
                        showLoginModal();
                    }
                }
            };
            xhr.send(formData);
        });
    }
});

let adminHintRegClicks = 0;
const adminHintReg = document.getElementById('adminHintReg');
const adminOption = document.getElementById('adminOption');

if (adminHintReg && adminOption) {
    adminHintReg.addEventListener('click', function() {
        adminHintRegClicks++;
        if (adminHintRegClicks >= 3) {
            adminOption.style.display = 'block';
            adminHintReg.textContent = 'Admin option unlocked!';
            setTimeout(() => {
                adminHintReg.textContent = '(Click here 3 times for admin registration)';
                adminOption.style.display = 'none';
                adminHintRegClicks = 0;
            }, 3000);
        }
    });
}