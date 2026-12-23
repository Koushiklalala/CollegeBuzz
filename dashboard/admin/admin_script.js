document.addEventListener('DOMContentLoaded', function() {
    // Initialize sidebar navigation active state
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav a').forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.parentElement.classList.add('active');
        }
    });

    // Profile Panel Toggle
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

    // Refresh activities every 30 seconds
    setInterval(refreshActivities, 30000);
});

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
    
    // Initialize form submissions
    initFormSubmissions();
}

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
                    
                    let icon = 'fa-bell';
                    if(activity.type === 'student_approval') icon = 'fa-user-check';
                    if(activity.type === 'faculty_approval') icon = 'fa-user-tie';
                    
                    activityItem.innerHTML = `
                        <div class="activity-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="activity-content">
                            <p>${activity.description}</p>
                            <small>${new Date(activity.timestamp).toLocaleString()}</small>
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

function clearAlerts() {
    const alertDiv = document.getElementById('profileAlerts');
    if (alertDiv) alertDiv.innerHTML = '';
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