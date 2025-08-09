/**
 * Aaban HMS - Appointments Management
 * Handles all client-side functionality for the appointments page
 */

// Global variables
let currentPage = 1;
let currentSearchTerm = '';
let currentAppointmentId = null;

// DOM Elements
const appointmentsTableBody = document.getElementById('appointmentsTableBody');
const searchInput = document.getElementById('searchInput');
const pagination = document.getElementById('pagination');
const noAppointments = document.getElementById('noAppointments');
const appointmentForm = document.getElementById('appointmentForm');
const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

// Initialize the page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadAppointments();
});

/**
 * Set up event listeners for the page
 */
function setupEventListeners() {
    // Search functionality with debounce
    let searchTimeout;
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentSearchTerm = this.value.trim();
            currentPage = 1; // Reset to first page on new search
            loadAppointments();
        }, 500);
    });
    
    // Doctor specialization display
    const doctorSelect = document.getElementById('doctor_id');
    if (doctorSelect) {
        doctorSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const specialization = selectedOption.getAttribute('data-specialization');
            document.getElementById('doctorSpecialization').textContent = specialization || '';
        });
    }
    
    // Form submission
    if (appointmentForm) {
        appointmentForm.addEventListener('submit', handleFormSubmit);
    }
    
    // Delete confirmation
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleDeleteAppointment);
    }
    
    // Initialize date picker with min date as today
    const today = new Date().toISOString().split('T')[0];
    const dateInput = document.getElementById('appointment_date');
    if (dateInput) {
        dateInput.min = today;
    }
}

/**
 * Toggle the add appointment form visibility
 */
function toggleAddAppointmentForm() {
    const form = document.getElementById('addAppointmentForm');
    const isVisible = form.style.display === 'block';
    
    if (isVisible) {
        form.style.display = 'none';
    } else {
        // Reset form and show
        if (appointmentForm) {
            appointmentForm.reset();
            // Reset validation
            const invalidInputs = appointmentForm.querySelectorAll('.is-invalid');
            invalidInputs.forEach(input => input.classList.remove('is-invalid'));
            
            // Reset doctor specialization display
            document.getElementById('doctorSpecialization').textContent = '';
        }
        form.style.display = 'block';
        
        // Scroll to form
        window.scrollTo({
            top: form.offsetTop - 20,
            behavior: 'smooth'
        });
    }
}

/**
 * Load appointments from the server
 */
function loadAppointments() {
    showLoadingState();
    
    // Build the URL with query parameters
    const url = new URL('api/get_appointments.php', window.location.origin);
    url.searchParams.append('page', currentPage);
    if (currentSearchTerm) {
        url.searchParams.append('search', currentSearchTerm);
    }
    
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                renderAppointments(data);
                renderPagination(data);
            } else {
                showErrorState(data.message || 'Failed to load appointments');
            }
        })
        .catch(error => {
            console.error('Error loading appointments:', error);
            showErrorState('Failed to load appointments. Please try again.');
        });
}

/**
 * Render the appointments table
 */
function renderAppointments(data) {
    const appointments = data.appointments || [];
    
    if (appointments.length === 0) {
        showNoAppointments();
        return;
    }
    
    let html = '';
    const startIndex = (currentPage - 1) * 10;
    
    appointments.forEach((appt, index) => {
        const date = new Date(appt.appointment_date + 'T' + appt.appointment_time);
        const formattedDate = date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
        const formattedTime = date.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: true 
        });
        
        html += `
            <tr class="appointment-row">
                <td>${startIndex + index + 1}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-patient">
                            ${appt.patient_name.charAt(0).toUpperCase()}
                        </div>
                        <span>${escapeHtml(appt.patient_name)}</span>
                    </div>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-sm avatar-doctor">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <span>${escapeHtml(appt.doctor_name)}</span>
                    </div>
                </td>
                <td>
                    <div>${formattedDate}</div>
                    <small class="text-muted">${formattedTime}</small>
                </td>
                <td>
                    <span class="status-badge status-${appt.status}">
                        ${formatStatus(appt.status)}
                    </span>
                </td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                onclick="viewAppointment(${appt.id})" 
                                data-toggle="tooltip" 
                                title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" 
                                onclick="editAppointment(${appt.id})" 
                                data-toggle="tooltip" 
                                title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                onclick="confirmDelete(${appt.id})" 
                                data-toggle="tooltip" 
                                title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    appointmentsTableBody.innerHTML = html;
    
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // Hide loading state and show table
    appointmentsTableBody.style.display = '';
    if (noAppointments) noAppointments.style.display = 'none';
}

/**
 * Render pagination controls
 */
function renderPagination(data) {
    const totalPages = data.total_pages || 1;
    
    if (totalPages <= 1) {
        pagination.innerHTML = '';
        return;
    }
    
    let html = '';
    const maxPages = 5; // Maximum number of page links to show
    let startPage = Math.max(1, currentPage - Math.floor(maxPages / 2));
    let endPage = Math.min(totalPages, startPage + maxPages - 1);
    
    if (endPage - startPage + 1 < maxPages) {
        startPage = Math.max(1, endPage - maxPages + 1);
    }
    
    // Previous button
    html += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="goToPage(${currentPage - 1})" aria-label="Previous">
                <span aria-hidden="true">&laquo;</span>
                <span class="sr-only">Previous</span>
            </a>
        </li>
    `;
    
    // First page
    if (startPage > 1) {
        html += `
            <li class="page-item">
                <a class="page-link" href="#" onclick="goToPage(1)">1</a>
            </li>
        `;
        if (startPage > 2) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    // Page numbers
    for (let i = startPage; i <= endPage; i++) {
        html += `
            <li class="page-item ${i === currentPage ? 'active' : ''}">
                <a class="page-link" href="#" onclick="goToPage(${i})">${i}</a>
            </li>
        `;
    }
    
    // Last page
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        html += `
            <li class="page-item">
                <a class="page-link" href="#" onclick="goToPage(${totalPages})">${totalPages}</a>
            </li>
        `;
    }
    
    // Next button
    html += `
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="goToPage(${currentPage + 1})" aria-label="Next">
                <span aria-hidden="true">&raquo;</span>
                <span class="sr-only">Next</span>
            </a>
        </li>
    `;
    
    pagination.innerHTML = html;
}

/**
 * Navigate to a specific page
 */
function goToPage(page) {
    if (page < 1 || page > (pagination.dataset.totalPages || 1)) return;
    currentPage = page;
    loadAppointments();
    
    // Scroll to top of the table
    window.scrollTo({
        top: document.querySelector('.card').offsetTop - 20,
        behavior: 'smooth'
    });
}

/**
 * Handle form submission
 */
function handleFormSubmit(e) {
    e.preventDefault();
    
    // Validate form
    if (!validateForm()) {
        return;
    }
    
    // Get form data
    const formData = new FormData(appointmentForm);
    
    // Show loading state
    const submitBtn = appointmentForm.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    // Send data to server
    fetch('api/save_appointment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Show success message
            showAlert('success', 'Appointment scheduled successfully!');
            
            // Hide form and reset
            toggleAddAppointmentForm();
            
            // Reload appointments
            loadAppointments();
        } else {
            // Show validation errors
            showFormErrors(data.errors || {});
            
            // Show error message
            showAlert('danger', data.message || 'Failed to save appointment. Please check the form for errors.');
        }
    })
    .catch(error => {
        console.error('Error saving appointment:', error);
        showAlert('danger', 'An error occurred while saving the appointment. Please try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    });
}

/**
 * Validate the appointment form
 */
function validateForm() {
    let isValid = true;
    const form = document.getElementById('appointmentForm');
    
    // Reset previous validation
    const invalidInputs = form.querySelectorAll('.is-invalid');
    invalidInputs.forEach(input => input.classList.remove('is-invalid'));
    
    // Check required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        }
    });
    
    // Validate date is not in the past
    const dateInput = form.querySelector('#appointment_date');
    if (dateInput && dateInput.value) {
        const selectedDate = new Date(dateInput.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate < today) {
            dateInput.classList.add('is-invalid');
            const feedback = dateInput.nextElementSibling || dateInput.parentElement.nextElementSibling;
            if (feedback && feedback.classList.contains('invalid-feedback')) {
                feedback.textContent = 'Appointment date cannot be in the past';
            }
            isValid = false;
        }
    }
    
    return isValid;
}

/**
 * Show form validation errors
 */
function showFormErrors(errors) {
    for (const [field, message] of Object.entries(errors)) {
        const input = document.getElementById(field);
        if (input) {
            input.classList.add('is-invalid');
            const feedback = input.nextElementSibling || input.parentElement.nextElementSibling;
            if (feedback && feedback.classList.contains('invalid-feedback')) {
                feedback.textContent = message;
            }
        }
    }
}

/**
 * Show appointment details in a modal
 */
function viewAppointment(id) {
    fetch(`api/get_appointment.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.appointment) {
                renderAppointmentModal(data.appointment);
            } else {
                showAlert('danger', data.message || 'Failed to load appointment details.');
            }
        })
        .catch(error => {
            console.error('Error loading appointment:', error);
            showAlert('danger', 'An error occurred while loading the appointment details.');
        });
}

/**
 * Render appointment details in the modal
 */
function renderAppointmentModal(appt) {
    const modal = document.getElementById('appointmentModal');
    const modalBody = document.getElementById('appointmentModalBody');
    const saveBtn = document.getElementById('saveAppointmentBtn');
    
    // Format dates and times
    const date = new Date(appt.appointment_date + 'T' + appt.appointment_time);
    const formattedDate = date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        weekday: 'long'
    });
    const formattedTime = date.toLocaleTimeString('en-US', { 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true 
    });
    
    // Create HTML for the modal content
    let html = `
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="detail-item">
                    <i class="fas fa-user-injured text-primary mr-2"></i>
                    <div>
                        <strong>Patient</strong>
                        <div class="d-flex align-items-center mt-1">
                            <div class="avatar avatar-patient mr-2">
                                ${appt.patient_name.charAt(0).toUpperCase()}
                            </div>
                            <span>${escapeHtml(appt.patient_name)}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item">
                    <i class="fas fa-user-md text-primary mr-2"></i>
                    <div>
                        <strong>Doctor</strong>
                        <div class="d-flex align-items-center mt-1">
                            <div class="avatar avatar-sm avatar-doctor mr-2">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div>
                                <div>${escapeHtml(appt.doctor_name)}</div>
                                <small class="text-muted">${escapeHtml(appt.specialization)}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="detail-item">
                    <i class="far fa-calendar-alt text-primary mr-2"></i>
                    <div>
                        <strong>Date & Time</strong>
                        <div class="mt-1">
                            <div>${formattedDate}</div>
                            <div class="text-muted">${formattedTime}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="detail-item">
                    <i class="fas fa-info-circle text-primary mr-2"></i>
                    <div>
                        <strong>Status</strong>
                        <div class="mt-1">
                            <span class="status-badge status-${appt.status}">
                                ${formatStatus(appt.status)}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add reason if available
    if (appt.reason) {
        html += `
            <div class="detail-item mb-3">
                <i class="fas fa-comment-medical text-primary mr-2"></i>
                <div>
                    <strong>Reason for Visit</strong>
                    <div class="mt-1">${escapeHtml(appt.reason)}</div>
                </div>
            </div>
        `;
    }
    
    // Add notes if available
    if (appt.notes) {
        html += `
            <div class="detail-item">
                <i class="fas fa-sticky-note text-primary mr-2"></i>
                <div>
                    <strong>Notes</strong>
                    <div class="mt-1 p-2 bg-light rounded">
                        ${escapeHtml(appt.notes).replace(/\n/g, '<br>')}
                    </div>
                </div>
            </div>
        `;
    }
    
    // Set modal content
    modalBody.innerHTML = html;
    
    // Update modal title and buttons
    document.getElementById('appointmentModalLabel').textContent = 'Appointment Details';
    saveBtn.style.display = 'none';
    
    // Show the modal
    $(modal).modal('show');
}

/**
 * Edit an appointment
 */
function editAppointment(id) {
    // For now, redirect to edit_appointment.php
    window.location.href = `edit_appointment.php?id=${id}`;
}

/**
 * Confirm appointment deletion
 */
function confirmDelete(id) {
    currentAppointmentId = id;
    $('#deleteModal').modal('show');
}

/**
 * Handle appointment deletion
 */
function handleDeleteAppointment() {
    if (!currentAppointmentId) return;
    
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    const originalBtnText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    
    // Send delete request
    fetch('api/delete_appointment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `id=${currentAppointmentId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal
            $('#deleteModal').modal('hide');
            
            // Show success message
            showAlert('success', 'Appointment cancelled successfully!');
            
            // Reload appointments
            loadAppointments();
        } else {
            showAlert('danger', data.message || 'Failed to cancel appointment.');
        }
    })
    .catch(error => {
        console.error('Error deleting appointment:', error);
        showAlert('danger', 'An error occurred while cancelling the appointment.');
    })
    .finally(() => {
        // Reset button state
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalBtnText;
    });
}

/**
 * Show loading state
 */
function showLoadingState() {
    appointmentsTableBody.innerHTML = `
        <tr>
            <td colspan="6" class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="mt-2">Loading appointments...</p>
            </td>
        </tr>
    `;
    
    appointmentsTableBody.style.display = '';
    if (noAppointments) noAppointments.style.display = 'none';
}

/**
 * Show error state
 */
function showErrorState(message) {
    appointmentsTableBody.innerHTML = `
        <tr>
            <td colspan="6" class="text-center text-danger py-4">
                <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                <p>${message || 'Failed to load appointments'}</p>
                <button class="btn btn-primary" onclick="loadAppointments()">
                    <i class="fas fa-sync"></i> Retry
                </button>
            </td>
        </tr>
    `;
    
    appointmentsTableBody.style.display = '';
    if (noAppointments) noAppointments.style.display = 'none';
}

/**
 * Show no appointments state
 */
function showNoAppointments() {
    appointmentsTableBody.style.display = 'none';
    if (noAppointments) noAppointments.style.display = 'block';
    pagination.innerHTML = '';
}

/**
 * Show alert message
 */
function showAlert(type, message) {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    `;
    
    // Create alert container if it doesn't exist
    let alertContainer = document.querySelector('.alert-container');
    if (!alertContainer) {
        alertContainer = document.createElement('div');
        alertContainer.className = 'alert-container';
        document.querySelector('.main-content').insertBefore(alertContainer, document.querySelector('.main-content').firstChild);
    }
    
    // Add new alert
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = alertHtml.trim();
    alertContainer.appendChild(tempDiv.firstChild);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) {
            $(alert).fadeOut(400, function() {
                this.remove();
            });
        }
        
        // Remove container if no more alerts
        if (alertContainer.children.length === 0) {
            alertContainer.remove();
        }
    }, 5000);
}

/**
 * Format status for display
 */
function formatStatus(status) {
    if (!status) return '';
    return status
        .split('_')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(unsafe) {
    if (unsafe === null || unsafe === undefined) return '';
    return String(unsafe)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Make functions available globally
window.loadAppointments = loadAppointments;
window.goToPage = goToPage;
window.viewAppointment = viewAppointment;
window.editAppointment = editAppointment;
window.confirmDelete = confirmDelete;
window.toggleAddAppointmentForm = toggleAddAppointmentForm;
