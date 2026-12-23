// Profile panel toggle
document.getElementById('profileBtn').addEventListener('click', function() {
    const panel = document.getElementById('profilePanel');
    
    if (panel.classList.contains('active')) {
        panel.classList.remove('active');
    } else {
        // Load profile via AJAX
        if (!panel.innerHTML) {
            fetch('student_profile.php')
                .then(response => response.text())
                .then(data => {
                    panel.innerHTML = data;
                    panel.classList.add('active');
                });
        } else {
            panel.classList.add('active');
        }
    }
});

// Close profile panel when clicking outside
document.addEventListener('click', function(e) {
    const panel = document.getElementById('profilePanel');
    if (!e.target.closest('#profileBtn') && !e.target.closest('.profile-panel')) {
        panel.classList.remove('active');
    }
});