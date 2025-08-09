// Main JavaScript file for Aadan Hospital Management System

// Document ready function
document.addEventListener('DOMContentLoaded', function() {
    // Initialize any tooltips
    initializeTooltips();
    
    // Initialize any date pickers
    initializeDatePickers();
    
    // Initialize form validations
    initializeFormValidations();
});

// Tooltip initialization
function initializeTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(tooltip => {
        tooltip.addEventListener('mouseover', function(e) {
            const tooltipText = this.getAttribute('data-tooltip');
            const tooltipEl = document.createElement('div');
            tooltipEl.className = 'tooltip';
            tooltipEl.textContent = tooltipText;
            document.body.appendChild(tooltipEl);
            
            const rect = this.getBoundingClientRect();
            tooltipEl.style.top = rect.bottom + 5 + 'px';
            tooltipEl.style.left = rect.left + 'px';
        });
        
        tooltip.addEventListener('mouseout', function() {
            const tooltips = document.querySelectorAll('.tooltip');
            tooltips.forEach(t => t.remove());
        });
    });
}

// Date picker initialization
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        // Set max date to today for date of birth
        if (input.id === 'date_of_birth') {
            input.max = new Date().toISOString().split('T')[0];
        }
    });
}

// Form validation
function initializeFormValidations() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Add error message if it doesn't exist
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'error-message';
                        errorMsg.textContent = 'This field is required';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                } else {
                    field.classList.remove('error');
                    const errorMsg = field.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('error-message')) {
                        errorMsg.remove();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

// Search functionality
function handleSearch(event) {
    const searchInput = event.target;
    const searchTerm = searchInput.value.toLowerCase();
    const table = document.querySelector('table');
    
    if (table) {
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }
}

// Delete confirmation
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Status badge colors
function getStatusColor(status) {
    const colors = {
        'scheduled': '#3498db',
        'completed': '#2ecc71',
        'cancelled': '#e74c3c',
        'pending': '#f1c40f'
    };
    return colors[status.toLowerCase()] || '#95a5a6';
}

// Format date
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}

// Format time
function formatTime(timeString) {
    return new Date(`2000-01-01T${timeString}`).toLocaleTimeString(undefined, {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Show notification
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Handle form submission success
function handleFormSuccess(response) {
    if (response.success) {
        showNotification(response.message || 'Operation completed successfully');
        if (response.redirect) {
            setTimeout(() => {
                window.location.href = response.redirect;
            }, 1000);
        }
    } else {
        showNotification(response.message || 'An error occurred', 'error');
    }
}

// Handle form submission error
function handleFormError(error) {
    showNotification('An error occurred. Please try again.', 'error');
    console.error('Form submission error:', error);
} 