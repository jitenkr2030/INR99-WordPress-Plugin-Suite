/**
 * INR99 White-Label Launcher
 *
 * Frontend JavaScript
 *
 * @package INR99\WhiteLabelLauncher
 */

(function() {
    'use strict';

    /**
     * INR99 White-Label Launcher Frontend
     */
    const INR99WhiteLabelLauncher = {

        /**
         * Initialize the frontend functionality
         */
        init: function() {
            this.initForm();
            this.initLogoUpload();
            this.initColorPicker();
            this.initProvisioning();
        },

        /**
         * Initialize form submission
         */
        initForm: function() {
            const form = document.getElementById('inr99-wl-registration-form');
            if (!form) {
                return;
            }

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitForm(form);
            });

            // Real-time validation
            const inputs = form.querySelectorAll('input[required]');
            inputs.forEach(input => {
                input.addEventListener('blur', () => {
                    this.validateField(input);
                });
                input.addEventListener('input', () => {
                    this.clearFieldError(input);
                });
            });
        },

        /**
         * Validate a form field
         *
         * @param {HTMLElement} input - Input element to validate
         * @returns {boolean} True if valid
         */
        validateField: function(input) {
            const name = input.name;
            const value = input.value.trim();
            const errorEl = input.parentElement.querySelector('.inr99-wl-error') ||
                           form.querySelector('.inr99-wl-error[data-field="' + name + '"]');

            let isValid = true;
            let message = '';

            if (!value) {
                isValid = false;
                message = INR99WhiteLabelLauncher.i18n.requiredField;
            } else if (name === 'admin_email' && !this.isValidEmail(value)) {
                isValid = false;
                message = INR99WhiteLabelLauncher.i18n.invalidEmail;
            } else if (name === 'subdomain' && !/^[a-z0-9-]+$/.test(value)) {
                isValid = false;
                message = 'Subdomain can only contain lowercase letters, numbers, and hyphens.';
            }

            if (!isValid) {
                input.classList.add('error');
                if (errorEl) {
                    errorEl.textContent = message;
                }
            } else {
                input.classList.remove('error');
                if (errorEl) {
                    errorEl.textContent = '';
                }
            }

            return isValid;
        },

        /**
         * Clear field error
         *
         * @param {HTMLElement} input - Input element
         */
        clearFieldError: function(input) {
            input.classList.remove('error');
            const errorEl = input.parentElement.querySelector('.inr99-wl-error') ||
                           form.querySelector('.inr99-wl-error[data-field="' + input.name + '"]');
            if (errorEl) {
                errorEl.textContent = '';
            }
        },

        /**
         * Check if email is valid
         *
         * @param {string} email - Email to check
         * @returns {boolean} True if valid email
         */
        isValidEmail: function(email) {
            const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return regex.test(email);
        },

        /**
         * Submit registration form
         *
         * @param {HTMLElement} form - Form element
         */
        submitForm: function(form) {
            const submitBtn = document.getElementById('inr99-wl-submit');
            const messageEl = document.getElementById('inr99-wl-message');

            // Validate all required fields
            const requiredInputs = form.querySelectorAll('input[required]');
            let isFormValid = true;
            requiredInputs.forEach(input => {
                if (!this.validateField(input)) {
                    isFormValid = false;
                }
            });

            if (!isFormValid) {
                return;
            }

            // Prepare form data
            const formData = new FormData(form);
            formData.append('action', 'inr99_wl_register');
            formData.append('nonce', inr99WL.nonce);

            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = inr99WL.i18n.submitting;
            messageEl.className = 'inr99-wl-message';
            messageEl.textContent = '';

            // Submit via AJAX
            fetch(inr99WL.ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageEl.className = 'inr99-wl-message success';
                    messageEl.textContent = data.data.message || inr99WL.i18n.success;

                    // Switch to provisioning view
                    this.showProvisioningState(data.data.institute_id);
                } else {
                    messageEl.className = 'inr99-wl-message error';

                    if (data.data && data.data.errors) {
                        // Show field-specific errors
                        const errors = data.data.errors;
                        for (const field in errors) {
                            if (errors.hasOwnProperty(field)) {
                                const errorEl = form.querySelector('.inr99-wl-error[data-field="' + field + '"]');
                                if (errorEl) {
                                    errorEl.textContent = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
                                }
                            }
                        }
                        messageEl.textContent = data.data.message || inr99WL.i18n.error;
                    } else {
                        messageEl.textContent = data.data && data.data.message ? data.data.message : inr99WL.i18n.error;
                    }
                }
            })
            .catch(error => {
                console.error('Registration error:', error);
                messageEl.className = 'inr99-wl-message error';
                messageEl.textContent = inr99WL.i18n.error;
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Launch Platform';
            });
        },

        /**
         * Show provisioning state
         *
         * @param {string} instituteId - Institute ID
         */
        showProvisioningState: function(instituteId) {
            const container = document.querySelector('.inr99-wl-container');
            if (!container) {
                location.reload();
                return;
            }

            // Replace form with provisioning view
            const provisioningEl = document.createElement('div');
            provisioningEl.id = 'inr99-wl-provisioning';
            provisioningEl.dataset.instituteId = instituteId;
            provisioningEl.innerHTML = this.getProvisioningHTML();

            container.innerHTML = '';
            container.appendChild(provisioningEl);

            // Start polling for status
            this.startProvisioningPolling(instituteId);
        },

        /**
         * Get provisioning HTML
         *
         * @returns {string} HTML string
         */
        getProvisioningHTML: function() {
            return `
                <div class="inr99-wl-header">
                    <h2>${inr99WL.i18n.provisioningTitle || 'Setting Up Your Academy'}</h2>
                    <p>${inr99WL.i18n.provisioningText}</p>
                </div>
                <div class="inr99-wl-provisioning">
                    <div class="inr99-wl-progress">
                        <div class="inr99-wl-progress-bar">
                            <div class="inr99-wl-progress-fill"></div>
                        </div>
                        <div class="inr99-wl-progress-text">
                            <span class="inr99-wl-progress-message"></span>
                        </div>
                    </div>
                    <div class="inr99-wl-spinner">
                        <div class="inr99-wl-spinner-circle"></div>
                    </div>
                </div>
                <div class="inr99-wl-message" id="inr99-wl-message"></div>
            `;
        },

        /**
         * Start polling for provisioning status
         *
         * @param {string} instituteId - Institute ID
         */
        startProvisioningPolling: function(instituteId) {
            const pollInterval = 5000; // 5 seconds
            const maxAttempts = 60; // 5 minutes max
            let attempts = 0;

            const checkStatus = () => {
                attempts++;

                const formData = new FormData();
                formData.append('action', 'inr99_wl_check_status');
                formData.append('nonce', inr99WL.nonce);

                fetch(inr99WL.ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const status = data.data.status;

                        if (status === 'active') {
                            // Show success state
                            this.showSuccessState(data.data.dashboard_url);
                        } else if (status === 'failed') {
                            // Show failed state
                            this.showFailedState();
                        } else if (attempts < maxAttempts) {
                            // Continue polling
                            setTimeout(checkStatus, pollInterval);
                        } else {
                            // Max attempts reached
                            this.showFailedState();
                        }
                    } else if (attempts < maxAttempts) {
                        setTimeout(checkStatus, pollInterval);
                    } else {
                        this.showFailedState();
                    }
                })
                .catch(() => {
                    if (attempts < maxAttempts) {
                        setTimeout(checkStatus, pollInterval);
                    } else {
                        this.showFailedState();
                    }
                });
            };

            setTimeout(checkStatus, 2000); // Start after 2 seconds
        },

        /**
         * Show success state
         *
         * @param {string} dashboardUrl - Dashboard URL
         */
        showSuccessState: function(dashboardUrl) {
            const container = document.querySelector('.inr99-wl-container');
            if (!container) {
                location.reload();
                return;
            }

            const url = new URL(dashboardUrl);
            const domain = url.hostname;

            container.innerHTML = `
                <div class="inr99-wl-success">
                    <div class="inr99-wl-success-icon">
                        <svg width="64" height="64" viewBox="0 0 64 64" fill="currentColor">
                            <path d="M32 4C16.536 4 4 16.536 4 32s12.536 28 28 28 28-12.536 28-28S47.464 4 32 4zm-4 42L14 32l4.24-4.24 9.76 9.76 18.24-18.24L46 32l-18 14z"/>
                        </svg>
                    </div>
                    <h2>Your Academy is Live!</h2>
                    <p>Congratulations! Your white-label academy has been successfully provisioned.</p>
                    <div class="inr99-wl-dashboard-link">
                        <a href="${dashboardUrl}" class="button button-primary button-large" target="_blank">
                            Go to Control Panel
                        </a>
                    </div>
                    <div class="inr99-wl-additional-info">
                        <p class="inr99-wl-url">
                            <strong>Your Academy URL:</strong>
                            <a href="${dashboardUrl}" target="_blank">${domain}</a>
                        </p>
                    </div>
                </div>
            `;
        },

        /**
         * Show failed state
         */
        showFailedState: function() {
            const container = document.querySelector('.inr99-wl-container');
            if (!container) {
                location.reload();
                return;
            }

            container.innerHTML = `
                <div class="inr99-wl-header">
                    <h2>Registration Failed</h2>
                    <p>There was a problem setting up your white-label academy.</p>
                </div>
                <div class="inr99-wl-failed">
                    <div class="inr99-wl-failed-icon">
                        <svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">
                            <path d="M24 4C12.96 4 4 12.96 4 24s8.96 20 20 20 20-8.96 20-20S35.04 4 24 4zm4 29h-8v-8h8v8zm0-12h-8V13h8v8z"/>
                        </svg>
                    </div>
                    <p>Please try again or contact support if the problem persists.</p>
                </div>
            `;
        },

        /**
         * Initialize logo upload functionality
         */
        initLogoUpload: function() {
            const fileInput = document.getElementById('inr99-wl-logo');
            const logoPreview = document.getElementById('inr99-wl-logo-preview');
            const logoData = document.getElementById('inr99-wl-logo-data');
            const removeBtn = document.querySelector('.inr99-wl-remove-logo');

            if (!fileInput || !logoPreview) {
                return;
            }

            fileInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (!file) {
                    return;
                }

                // Validate file type
                const allowedTypes = ['image/png', 'image/jpeg', 'image/svg+xml'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Please upload a PNG, JPG, or SVG file.');
                    fileInput.value = '';
                    return;
                }

                // Validate file size (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Please upload a file smaller than 2MB.');
                    fileInput.value = '';
                    return;
                }

                // Read file as data URL
                const reader = new FileReader();
                reader.onload = (event) => {
                    const dataUrl = event.target.result;

                    // Update preview
                    logoPreview.innerHTML = `<img src="${dataUrl}" alt="Logo preview">`;
                    logoData.value = dataUrl;

                    // Show remove button
                    if (removeBtn) {
                        removeBtn.style.display = 'inline-block';
                    }
                };
                reader.readAsDataURL(file);
            });

            // Click on preview to trigger file input
            logoPreview.addEventListener('click', () => {
                fileInput.click();
            });

            // Remove logo
            if (removeBtn) {
                removeBtn.addEventListener('click', () => {
                    fileInput.value = '';
                    logoData.value = '';
                    logoPreview.innerHTML = `
                        <span class="inr99-wl-logo-placeholder">
                            <svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">
                                <path d="M24 4C12.96 4 4 12.96 4 24s8.96 20 20 20 20-8.96 20-20S35.04 4 24 4zm0 30c-5.52 0-10-4.48-10-10s4.48-10 10-10 10 4.48 10 10-4.48 10-10 10zm0-18c-4.41 0-8 3.59-8 8s3.59 8 8 8 8-3.59 8-8-3.59-8-8-8z"/>
                            </svg>
                            <span>Upload logo (PNG, JPG, SVG)</span>
                        </span>
                    `;
                    removeBtn.style.display = 'none';
                });
            }
        },

        /**
         * Initialize color picker synchronization
         */
        initColorPicker: function() {
            const colorInput = document.getElementById('inr99-wl-brand-color');
            const colorText = document.getElementById('inr99-wl-brand-color-text');

            if (!colorInput || !colorText) {
                return;
            }

            colorInput.addEventListener('input', () => {
                colorText.value = colorInput.value;
            });

            colorText.addEventListener('input', () => {
                if (/^#[0-9A-Fa-f]{6}$/.test(colorText.value)) {
                    colorInput.value = colorText.value;
                }
            });
        },

        /**
         * Initialize provisioning status check on page load
         */
        initProvisioning: function() {
            const provisioningEl = document.getElementById('inr99-wl-provisioning');
            if (!provisioningEl) {
                return;
            }

            const instituteId = provisioningEl.dataset.instituteId;
            if (instituteId) {
                this.startProvisioningPolling(instituteId);
            }
        },

        /**
         * Internationalized strings
         */
        i18n: {
            requiredField: 'This field is required.',
            invalidEmail: 'Please enter a valid email address.',
            provisioningText: 'Provisioning your white-label academy... This may take a few moments.',
            error: 'An error occurred. Please try again.',
        }
    };

    /**
     * Initialize on DOM ready
     */
    document.addEventListener('DOMContentLoaded', function() {
        INR99WhiteLabelLauncher.init();
    });

    /**
     * Make available globally
     */
    window.INR99WhiteLabelLauncher = INR99WhiteLabelLauncher;

})();
