/**
 * Contact Form Handler for Arodx Agency
 * Handles form validation, submission, and user feedback
 */

'use strict';

// ===== Contact Form Variables =====
let contactFormHandler = null;

// ===== Initialize Contact Form =====
document.addEventListener('DOMContentLoaded', function() {
    contactFormHandler = new ContactFormHandler();
});

// ===== Contact Form Handler Class =====
class ContactFormHandler {
    constructor() {
        this.form = document.getElementById('contactForm');
        this.submitBtn = document.getElementById('submitBtn');
        this.messagesContainer = document.getElementById('form-messages');
        
        if (this.form) {
            this.init();
        }
    }
    
    init() {
        this.bindEvents();
        this.setupValidation();
        console.log('Contact form handler initialized');
    }
    
    // ===== Bind Form Events =====
    bindEvents() {
        // Form submission
        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleSubmit();
        });
        
        // Real-time validation
        const fields = this.form.querySelectorAll('input, select, textarea');
        fields.forEach(field => {
            field.addEventListener('blur', () => this.validateField(field));
            field.addEventListener('input', () => this.clearFieldError(field));
        });
        
        // Phone number formatting
        const phoneField = this.form.querySelector('#phone');
        if (phoneField) {
            phoneField.addEventListener('input', (e) => {
                e.target.value = this.formatPhoneNumber(e.target.value);
            });
        }
    }
    
    // ===== Setup Form Validation =====
    setupValidation() {
        this.validators = {
            firstName: {
                required: true,
                minLength: 2,
                pattern: /^[a-zA-Z\s'-]+$/,
                message: 'First name must contain only letters, spaces, hyphens, and apostrophes'
            },
            lastName: {
                required: true,
                minLength: 2,
                pattern: /^[a-zA-Z\s'-]+$/,
                message: 'Last name must contain only letters, spaces, hyphens, and apostrophes'
            },
            email: {
                required: true,
                pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                message: 'Please enter a valid email address'
            },
            phone: {
                required: false,
                pattern: /^[\+]?[\s\-\(\)]*([0-9][\s\-\(\)]*){10,}$/,
                message: 'Please enter a valid phone number'
            },
            company: {
                required: false,
                maxLength: 100,
                message: 'Company name must be less than 100 characters'
            },
            service: {
                required: true,
                message: 'Please select a service'
            },
            budget: {
                required: false,
                message: 'Please select a budget range'
            },
            message: {
                required: true,
                minLength: 10,
                maxLength: 5000,
                message: 'Message must be between 10 and 5000 characters'
            },
            privacy: {
                required: true,
                message: 'You must agree to the privacy policy and terms of service'
            }
        };
    }
    
    // ===== Handle Form Submission =====
    async handleSubmit() {
        try {
            // Validate entire form
            if (!this.validateForm()) {
                this.showMessage('error', 'Please correct the errors below and try again.');
                return;
            }
            
            // Show loading state
            this.setLoadingState(true);
            
            // Prepare form data
            const formData = this.getFormData();
            
            // Add security token
            formData.append('_token', this.generateSecurityToken());
            formData.append('_timestamp', Date.now());
            
            // Submit form
            const response = await this.submitForm(formData);
            
            if (response.success) {
                this.handleSuccess(response);
            } else {
                this.handleError(response.message || 'An error occurred while submitting the form.');
            }
            
        } catch (error) {
            console.error('Form submission error:', error);
            this.handleError('Network error. Please check your connection and try again.');
        } finally {
            this.setLoadingState(false);
        }
    }
    
    // ===== Validate Individual Field =====
    validateField(field) {
        const fieldName = field.name;
        const value = field.value.trim();
        const validator = this.validators[fieldName];
        
        if (!validator) return true;
        
        let isValid = true;
        let message = '';
        
        // Required field validation
        if (validator.required && !value) {
            isValid = false;
            message = `${this.getFieldLabel(field)} is required.`;
        }
        
        // Checkbox validation (for privacy policy)
        else if (field.type === 'checkbox' && validator.required && !field.checked) {
            isValid = false;
            message = validator.message;
        }
        
        // Pattern validation
        else if (value && validator.pattern && !validator.pattern.test(value)) {
            isValid = false;
            message = validator.message;
        }
        
        // Length validation
        else if (value && validator.minLength && value.length < validator.minLength) {
            isValid = false;
            message = `${this.getFieldLabel(field)} must be at least ${validator.minLength} characters long.`;
        }
        
        else if (value && validator.maxLength && value.length > validator.maxLength) {
            isValid = false;
            message = `${this.getFieldLabel(field)} must be less than ${validator.maxLength} characters long.`;
        }
        
        // Update field state
        this.updateFieldState(field, isValid, message);
        
        return isValid;
    }
    
    // ===== Validate Entire Form =====
    validateForm() {
        const fields = this.form.querySelectorAll('input, select, textarea');
        let isValid = true;
        
        fields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    // ===== Update Field State =====
    updateFieldState(field, isValid, message) {
        field.classList.remove('is-valid', 'is-invalid');
        field.classList.add(isValid ? 'is-valid' : 'is-invalid');
        
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = message;
        }
    }
    
    // ===== Clear Field Error =====
    clearFieldError(field) {
        field.classList.remove('is-valid', 'is-invalid');
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
        }
    }
    
    // ===== Get Form Data =====
    getFormData() {
        const formData = new FormData(this.form);
        
        // Add additional data
        formData.append('form_type', 'contact');
        formData.append('page_url', window.location.href);
        formData.append('user_agent', navigator.userAgent);
        formData.append('submitted_at', new Date().toISOString());
        
        return formData;
    }
    
    // ===== Submit Form to Server =====
    async submitForm(formData) {
        const response = await fetch('php/contact-handler.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return await response.json();
        } else {
            // Handle non-JSON responses
            const text = await response.text();
            return { success: false, message: 'Invalid server response' };
        }
    }
    
    // ===== Handle Successful Submission =====
    handleSuccess(response) {
        this.showMessage('success', response.message || 'Thank you for your message! We\'ll get back to you soon.');
        
        // Reset form
        this.form.reset();
        this.clearAllFieldStates();
        
        // Track conversion (if analytics available)
        if (typeof gtag !== 'undefined') {
            gtag('event', 'contact_form_submit', {
                'event_category': 'engagement',
                'event_label': 'Contact Form'
            });
        }
        
        // Optional: redirect to thank you page
        if (response.redirect) {
            setTimeout(() => {
                window.location.href = response.redirect;
            }, 2000);
        }
    }
    
    // ===== Handle Form Error =====
    handleError(message) {
        this.showMessage('error', message);
        
        // Track error (if analytics available)
        if (typeof gtag !== 'undefined') {
            gtag('event', 'contact_form_error', {
                'event_category': 'error',
                'event_label': message
            });
        }
    }
    
    // ===== Show Message to User =====
    showMessage(type, message) {
        if (!this.messagesContainer) return;
        
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-triangle';
        
        this.messagesContainer.innerHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="${icon} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        // Scroll to message
        this.messagesContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        
        // Auto-hide success messages after 5 seconds
        if (type === 'success') {
            setTimeout(() => {
                const alert = this.messagesContainer.querySelector('.alert');
                if (alert) {
                    alert.classList.remove('show');
                    setTimeout(() => {
                        this.messagesContainer.innerHTML = '';
                    }, 150);
                }
            }, 5000);
        }
    }
    
    // ===== Set Loading State =====
    setLoadingState(loading) {
        const btnText = this.submitBtn.querySelector('.btn-text');
        const btnLoading = this.submitBtn.querySelector('.btn-loading');
        
        if (loading) {
            btnText.classList.add('d-none');
            btnLoading.classList.remove('d-none');
            this.submitBtn.disabled = true;
            this.form.style.pointerEvents = 'none';
        } else {
            btnText.classList.remove('d-none');
            btnLoading.classList.add('d-none');
            this.submitBtn.disabled = false;
            this.form.style.pointerEvents = 'auto';
        }
    }
    
    // ===== Clear All Field States =====
    clearAllFieldStates() {
        const fields = this.form.querySelectorAll('input, select, textarea');
        fields.forEach(field => {
            this.clearFieldError(field);
        });
    }
    
    // ===== Utility Functions =====
    
    getFieldLabel(field) {
        const label = this.form.querySelector(`label[for="${field.id}"]`);
        return label ? label.textContent.replace('*', '').trim() : field.name;
    }
    
    formatPhoneNumber(phoneNumber) {
        // Remove all non-digits
        const cleaned = phoneNumber.replace(/\D/g, '');
        
        // Format as (XXX) XXX-XXXX for US numbers
        if (cleaned.length >= 10) {
            const match = cleaned.match(/^(\d{3})(\d{3})(\d{4})(.*)$/);
            if (match) {
                return `(${match[1]}) ${match[2]}-${match[3]}`;
            }
        }
        
        return phoneNumber;
    }
    
    generateSecurityToken() {
        // Simple token generation for basic security
        const timestamp = Date.now();
        const random = Math.random().toString(36).substr(2, 9);
        return btoa(timestamp + ':' + random);
    }
}

// ===== Additional Contact Form Utilities =====

// Auto-save form data to localStorage
class FormAutoSaver {
    constructor(formId, saveInterval = 30000) {
        this.form = document.getElementById(formId);
        this.saveKey = `form_autosave_${formId}`;
        this.saveInterval = saveInterval;
        
        if (this.form) {
            this.init();
        }
    }
    
    init() {
        // Load saved data
        this.loadSavedData();
        
        // Auto-save on input
        this.form.addEventListener('input', () => {
            clearTimeout(this.saveTimeout);
            this.saveTimeout = setTimeout(() => {
                this.saveFormData();
            }, 1000);
        });
        
        // Clear saved data on successful submission
        this.form.addEventListener('submit', () => {
            this.clearSavedData();
        });
        
        // Periodic auto-save
        setInterval(() => {
            this.saveFormData();
        }, this.saveInterval);
    }
    
    saveFormData() {
        const formData = {};
        const fields = this.form.querySelectorAll('input, select, textarea');
        
        fields.forEach(field => {
            if (field.name && field.type !== 'password') {
                if (field.type === 'checkbox' || field.type === 'radio') {
                    formData[field.name] = field.checked;
                } else {
                    formData[field.name] = field.value;
                }
            }
        });
        
        localStorage.setItem(this.saveKey, JSON.stringify({
            data: formData,
            timestamp: Date.now()
        }));
    }
    
    loadSavedData() {
        try {
            const saved = localStorage.getItem(this.saveKey);
            if (saved) {
                const { data, timestamp } = JSON.parse(saved);
                
                // Only restore if saved within last hour
                if (Date.now() - timestamp < 3600000) {
                    Object.keys(data).forEach(name => {
                        const field = this.form.querySelector(`[name="${name}"]`);
                        if (field) {
                            if (field.type === 'checkbox' || field.type === 'radio') {
                                field.checked = data[name];
                            } else {
                                field.value = data[name];
                            }
                        }
                    });
                    
                    // Show restoration notice
                    if (window.ArodxAgency) {
                        window.ArodxAgency.showAlert('info', 'Your form data has been restored from a previous session.', 3000);
                    }
                }
            }
        } catch (error) {
            console.warn('Failed to load saved form data:', error);
        }
    }
    
    clearSavedData() {
        localStorage.removeItem(this.saveKey);
    }
}

// ===== Character Counter for Textarea =====
function addCharacterCounter(textareaId, maxLength) {
    const textarea = document.getElementById(textareaId);
    if (!textarea) return;
    
    const counter = document.createElement('small');
    counter.className = 'form-text text-muted character-counter';
    textarea.parentNode.appendChild(counter);
    
    function updateCounter() {
        const remaining = maxLength - textarea.value.length;
        counter.textContent = `${textarea.value.length}/${maxLength} characters`;
        
        if (remaining < 50) {
            counter.className = 'form-text text-warning character-counter';
        } else if (remaining < 0) {
            counter.className = 'form-text text-danger character-counter';
        } else {
            counter.className = 'form-text text-muted character-counter';
        }
    }
    
    textarea.addEventListener('input', updateCounter);
    updateCounter();
}

// ===== Initialize Additional Features =====
document.addEventListener('DOMContentLoaded', function() {
    // Initialize auto-saver
    new FormAutoSaver('contactForm');
    
    // Add character counter to message field
    addCharacterCounter('message', 5000);
    
    // Add service-specific form customization
    const serviceSelect = document.getElementById('service');
    if (serviceSelect) {
        serviceSelect.addEventListener('change', function() {
            customizeFormForService(this.value);
        });
    }
});

// ===== Service-Specific Form Customization =====
function customizeFormForService(serviceType) {
    const messageField = document.getElementById('message');
    if (!messageField) return;
    
    const placeholders = {
        'wordpress-development': 'Please describe your WordPress website requirements, including desired features, design preferences, timeline, and any specific functionality you need.',
        'woocommerce-store': 'Tell us about your e-commerce needs, including product types, payment methods, shipping requirements, and any special functionality you need for your online store.',
        'seo-optimization': 'Describe your current SEO challenges, target keywords, competitor information, and what you hope to achieve with SEO optimization.',
        'website-security': 'Let us know about any security concerns, recent issues, or what type of security measures you\'re looking to implement.',
        'web-hosting': 'Provide details about your hosting requirements, including expected traffic, technical specifications, and any special hosting needs.',
        'website-recovery': 'Please describe the issues you\'re experiencing with your website, when they started, and any error messages you\'ve received.',
        'custom-development': 'Explain your custom development needs, technical requirements, and the goals you want to achieve with your project.',
        'consultation': 'Let us know what topics you\'d like to discuss during your consultation and any specific questions you have.'
    };
    
    if (placeholders[serviceType]) {
        messageField.placeholder = placeholders[serviceType];
        
        // Add a brief animation to draw attention
        messageField.style.borderColor = '#6633FF';
        setTimeout(() => {
            messageField.style.borderColor = '';
        }, 2000);
    }
}

// Export for global use
window.ContactFormHandler = ContactFormHandler;
window.FormAutoSaver = FormAutoSaver;
