// VitaDrop - Global JS Utilities

// Toggle Donor Availability Status
function toggleDonorStatus(checkbox) {
    const status = checkbox.checked ? 'available' : 'not_available';
    const label = document.getElementById('statusLabel');
    const badge = document.getElementById('statusBadge');

    fetch('toggle_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ status })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (label) label.textContent = checkbox.checked ? 'I am Available to Donate' : 'Not Available Right Now';
            if (badge) {
                badge.textContent = checkbox.checked ? 'Available' : 'Not Available';
                badge.className = 'badge ' + (checkbox.checked ? 'badge-available' : 'badge-not-available');
            }
            showToast(checkbox.checked ? '🟢 Status set to Available!' : '🔴 Status set to Not Available', 'success');
        }
    })
    .catch(() => showToast('❌ Update failed, please try again', 'error'));
}

// Show Toast Notification
function showToast(message, type = 'success') {
    const existing = document.getElementById('toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'toast';
    toast.style.cssText = `
        position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
        background: ${type === 'success' ? '#10b981' : '#ef4444'};
        color: white; padding: 12px 24px; border-radius: 30px;
        font-family: Poppins, sans-serif; font-size: 14px; font-weight: 500;
        z-index: 9999; box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        animation: slideDown 0.3s ease;
        white-space: nowrap;
    `;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// Respond to Blood Request (Accept/Decline)
function respondRequest(requestId, response) {
    const btn = event.target;
    btn.disabled = true;
    btn.textContent = 'Sending...';

    fetch('respond_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: requestId, response })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const card = document.getElementById('request-' + requestId);
            if (response === 'accepted') {
                card.innerHTML = `
                    <div style="text-align:center;padding:16px;">
                        <div style="font-size:32px;">✅</div>
                        <div style="font-weight:600;color:#10b981;margin-top:8px;">Accepted! The receiver will contact you.</div>
                        <div style="font-size:13px;color:#6b7280;margin-top:4px;">Phone: ${data.phone}</div>
                    </div>`;
            } else {
                card.style.opacity = '0.5';
                card.querySelector('.request-actions').innerHTML = '<span style="color:#9ca3af;font-size:13px;">Declined</span>';
            }
            showToast(data.message, 'success');
        } else {
            showToast(data.message || 'An error occurred', 'error');
            btn.disabled = false;
            btn.textContent = response === 'accepted' ? '✅ Accept' : '❌ Decline';
        }
    });
}

// Mark all notifications as read
function markAllRead() {
    fetch('notifications.php?mark_read=1')
    .then(() => {
        document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
        const badge = document.querySelector('.notif-badge');
        if (badge) badge.remove();
        showToast('All notifications read', 'success');
    });
}

// Confirm before form submission
function confirmSubmit(message) {
    return confirm(message || 'Are you sure you want to submit?');
}

// Auto-hide alerts after 4 seconds
document.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
});

// Style for toast animation
const style = document.createElement('style');
style.textContent = '@keyframes slideDown { from { opacity: 0; top: 0px; } to { opacity: 1; top: 20px; } }';
document.head.appendChild(style);
