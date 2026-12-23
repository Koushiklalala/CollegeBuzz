document.addEventListener('DOMContentLoaded', function() {
    // Initialize sidebar navigation active state
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.parentElement.classList.add('active');
        }
    });

    // Profile Panel Toggle - Enhanced with loading state
    document.getElementById('profileBtn')?.addEventListener('click', function(e) {
        e.preventDefault();
        const panel = document.getElementById('profilePanel');
        panel.classList.toggle('active');
        
        if(panel.classList.contains('active')) {
            panel.innerHTML = '<div class="loading">Loading profile...</div>';
            fetch('profile.php')
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.text();
                })
                .then(data => {
                    panel.innerHTML = data;
                    initProfileEvents();
                })
                .catch(error => {
                    panel.innerHTML = `<div class="alert error">Failed to load profile: ${error.message}</div>`;
                    console.error('Profile load error:', error);
                });
        }
    });

    // Student approval/rejection functions
    window.approveStudent = function(studentId) {
        if (confirm(`Approve student ${studentId}?`)) {
            fetch('approve.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ studentId })
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showAlert(`Student ${studentId} approved!`, 'success');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    throw new Error(data.message || 'Unknown error');
                }
            })
            .catch(error => {
                showAlert(`Error: ${error.message}`, 'error');
            });
        }
    };

    window.rejectStudent = function(studentId) {
        if (confirm(`Reject student ${studentId}?`)) {
            fetch('reject.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ studentId })
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showAlert(`Student ${studentId} rejected!`, 'success');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    throw new Error(data.message || 'Unknown error');
                }
            })
            .catch(error => {
                showAlert(`Error: ${error.message}`, 'error');
            });
        }
    };
});

function refreshActivities() {
    fetch('get_activities.php')
        .then(response => response.json())
        .then(data => {
            const activityList = document.querySelector('.activity-list');
            activityList.innerHTML = '';
            
            if (data.length > 0) {
                data.forEach(activity => {
                    const activityItem = document.createElement('div');
                    activityItem.className = 'activity-item';
                    activityItem.innerHTML = `
                        <div class="activity-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="activity-content">
                            <p><strong>${activity.title}</strong> - ${activity.description.substring(0, 50)}...</p>
                            <small>Posted by ${activity.faculty_name} on ${new Date(activity.timestamp).toLocaleString()}</small>
                        </div>
                    `;
                    activityList.appendChild(activityItem);
                });
            } else {
                activityList.innerHTML = `
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="activity-content">
                            <p>No recent activities found</p>
                        </div>
                    </div>
                `;
            }
        })
        .catch(error => console.error('Error fetching activities:', error));
}

// Refresh activities every 30 seconds
setInterval(refreshActivities, 30000);

function initProfileEvents() {
    // Edit Profile Button
    document.getElementById('editProfileBtn')?.addEventListener('click', function() {
        document.getElementById('profileView').style.display = 'none';
        document.getElementById('editForm').style.display = 'block';
        document.getElementById('passwordForm').style.display = 'none';
        clearAlerts();
    });
    
    // Change Password Button
    document.getElementById('changePasswordBtn')?.addEventListener('click', function() {
        document.getElementById('profileView').style.display = 'none';
        document.getElementById('editForm').style.display = 'none';
        document.getElementById('passwordForm').style.display = 'block';
        clearAlerts();
    });
    
    // Cancel Edit Button
    document.getElementById('cancelEditBtn')?.addEventListener('click', function() {
        document.getElementById('profileView').style.display = 'block';
        document.getElementById('editForm').style.display = 'none';
        clearAlerts();
    });
    
    // Cancel Password Button
    document.getElementById('cancelPasswordBtn')?.addEventListener('click', function() {
        document.getElementById('profileView').style.display = 'block';
        document.getElementById('passwordForm').style.display = 'none';
        clearAlerts();
    });
    
    // Close Profile Button
    document.getElementById('closeProfile')?.addEventListener('click', function() {
        document.getElementById('profilePanel').classList.remove('active');
    });
    
    // Initialize form submissions with enhanced error handling
    initFormSubmissions();
}

function initFormSubmissions() {
    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitProfileForm(this);
        });
    }
    
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitPasswordForm(this);
        });
    }
}

function submitProfileForm(form) {
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    clearAlerts();
    
    fetch('profile.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.text();
    })
    .then(html => {
        // Show server response
        document.getElementById('profileAlerts').innerHTML = html;
        
        // Check for success message in response
        if (html.includes('success')) {
            // Refresh profile data
            refreshProfileData();
            
            // Return to view mode
            document.getElementById('profileView').style.display = 'block';
            document.getElementById('editForm').style.display = 'none';
        }
    })
    .catch(error => {
        showAlert(`Error: ${error.message}`, 'error');
        console.error('Profile update error:', error);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    });
}

function submitPasswordForm(form) {
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    clearAlerts();
    
    fetch('profile.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.text();
    })
    .then(html => {
        document.getElementById('profileAlerts').innerHTML = html;
        
        if (html.includes('success')) {
            // Return to view mode
            document.getElementById('profileView').style.display = 'block';
            document.getElementById('passwordForm').style.display = 'none';
            
            // Clear password fields
            form.reset();
        }
    })
    .catch(error => {
        showAlert(`Error: ${error.message}`, 'error');
        console.error('Password change error:', error);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    });
}

function refreshProfileData() {
    const panel = document.getElementById('profilePanel');
    if (panel.classList.contains('active')) {
        fetch('profile.php')
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.text();
            })
            .then(data => {
                panel.innerHTML = data;
                initProfileEvents();
            })
            .catch(error => {
                console.error('Profile refresh error:', error);
            });
    }
}

function showAlert(message, type = 'success') {
    const alertDiv = document.getElementById('profileAlerts') || document.body;
    alertDiv.innerHTML = `
        <div class="alert ${type}">
            <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
            ${message}
        </div>
    `;
    
    setTimeout(() => {
        alertDiv.innerHTML = '';
    }, 5000);
}

function clearAlerts() {
    const alertDiv = document.getElementById('profileAlerts');
    if (alertDiv) alertDiv.innerHTML = '';
}