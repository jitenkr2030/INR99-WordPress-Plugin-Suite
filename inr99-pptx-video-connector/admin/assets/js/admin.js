/**
 * Admin JavaScript
 *
 * Handles all interactive functionality for the INR99 PPTX to Video Converter
 * plugin admin interface including AJAX requests, modals, and form validation.
 *
 * @package INR99\PPTXConverter\Admin\Assets
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Wait for document ready.
    $(document).ready(function() {

        /* =====================================================================
           License Management
           ===================================================================== */

        /**
         * Check license status via AJAX.
         */
        $('#inr99-pptx-check-license').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var $result = $('#license-check-result');

            // Show loading state.
            $button.prop('disabled', true).addClass('loading');
            $result.html('<span class="inr99-pptx-spinner"></span> ' + inr99PptxAdmin.i18n.checking_license);

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_check_license',
                    nonce: inr99PptxAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $result.html('<span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span> ' + inr99PptxAdmin.i18n.license_valid);
                        showToast(inr99PptxAdmin.i18n.license_valid, 'success');
                    } else {
                        $result.html('<span class="dashicons dashicons-warning" style="color: #dc3232;"></span> ' + inr99PptxAdmin.i18n.license_invalid);
                        showToast(response.data.message || inr99PptxAdmin.i18n.license_invalid, 'error');
                    }
                },
                error: function() {
                    $result.html('<span class="dashicons dashicons-warning" style="color: #dc3232;"></span> ' + inr99PptxAdmin.i18n.error);
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /**
         * Check license from dashboard.
         */
        $('#inr99-pptx-check-license-dash').on('click', function(e) {
            e.preventDefault();

            var $button = $(this);
            var originalText = $button.html();

            $button.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> ' + inr99PptxAdmin.i18n.checking_license);

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_check_license',
                    nonce: inr99PptxAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showToast(inr99PptxAdmin.i18n.license_valid, 'success');
                        // Reload page to update license status display.
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast(response.data.message || inr99PptxAdmin.i18n.license_invalid, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).html(originalText);
                }
            });
        });

        /* =====================================================================
           Job Management
           ===================================================================== */

        /**
         * Clear completed jobs.
         */
        $('#inr99-pptx-clear-jobs').on('click', function(e) {
            e.preventDefault();

            if (!confirm(inr99PptxAdmin.i18n.confirm_clear_jobs)) {
                return;
            }

            var $button = $(this);
            var $result = $('#job-clear-result');

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_clear_jobs',
                    nonce: inr99PptxAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.data.message, 'success');
                        // Reload page to update job list.
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showToast(response.data.message || inr99PptxAdmin.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /**
         * Reset monthly quota.
         */
        $('#inr99-pptx-reset-quota').on('click', function(e) {
            e.preventDefault();

            if (!confirm(inr99PptxAdmin.i18n.confirm_reset_quota)) {
                return;
            }

            var $button = $(this);
            var $result = $('#quota-reset-result');

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_reset_quota',
                    nonce: inr99PptxAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showToast(response.data.message, 'success');
                        // Reload page to update usage display.
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast(response.data.message || inr99PptxAdmin.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /**
         * Retry failed job.
         */
        $(document).on('click', '.inr99-pptx-retry-job', function(e) {
            e.preventDefault();

            var $button = $(this);
            var jobId = $button.data('job-id');

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_retry_job',
                    nonce: inr99PptxAdmin.nonce,
                    job_id: jobId
                },
                success: function(response) {
                    if (response.success) {
                        showToast(inr99PptxAdmin.i18n.success, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast(response.data.message || inr99PptxAdmin.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /**
         * Delete job.
         */
        $(document).on('click', '.inr99-pptx-delete-job', function(e) {
            e.preventDefault();

            var $button = $(this);
            var jobId = $button.data('job-id');

            if (!confirm(inr99PptxAdmin.i18n.confirm_clear_jobs)) {
                return;
            }

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_delete_job',
                    nonce: inr99PptxAdmin.nonce,
                    job_id: jobId
                },
                success: function(response) {
                    if (response.success) {
                        showToast(inr99PptxAdmin.i18n.success, 'success');
                        // Remove row from table.
                        $button.closest('tr').fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        showToast(response.data.message || inr99PptxAdmin.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxAdmin.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /* =====================================================================
           Bulk Actions
           ===================================================================== */

        /**
         * Select all checkboxes.
         */
        $('#select-all').on('change', function() {
            var isChecked = $(this).prop('checked');
            $('input[name="inr99_pptx_job_ids[]"]').prop('checked', isChecked);
        });

        /**
         * Update select all when individual checkboxes change.
         */
        $('input[name="inr99_pptx_job_ids[]"]').on('change', function() {
            var totalCheckboxes = $('input[name="inr99_pptx_job_ids[]"]').length;
            var checkedCheckboxes = $('input[name="inr99_pptx_job_ids[]"]:checked').length;

            $('#select-all').prop('checked', totalCheckboxes === checkedCheckboxes);
        });

        /* =====================================================================
           Modal Handling
           ===================================================================== */

        /**
         * Open error details modal.
         */
        $(document).on('click', '.inr99-pptx-view-error', function(e) {
            e.preventDefault();

            var errorMessage = $(this).data('error');
            $('#inr99-pptx-error-content').text(errorMessage);
            $('#inr99-pptx-error-modal').fadeIn(200);
        });

        /**
         * Close modal on button click.
         */
        $('.modal-close').on('click', function() {
            $(this).closest('.inr99-pptx-modal').fadeOut(200);
        });

        /**
         * Close modal on backdrop click.
         */
        $('.inr99-pptx-modal').on('click', function(e) {
            if ($(e.target).hasClass('inr99-pptx-modal')) {
                $(this).fadeOut(200);
            }
        });

        /**
         * Close modal on Escape key.
         */
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                $('.inr99-pptx-modal').fadeOut(200);
            }
        });

        /* =====================================================================
           Form Validation
           ===================================================================== */

        /**
         * Validate license form.
         */
        $('form').on('submit', function(e) {
            var $licenseKey = $('#inr99_pptx_license_key');
            var $licenseEmail = $('#inr99_pptx_license_email');

            // Check if both fields are being filled.
            if ($licenseKey.length && $licenseEmail.length) {
                var keyValue = $licenseKey.val().trim();
                var emailValue = $licenseEmail.val().trim();

                // If one is filled but not the other, show warning.
                if ((keyValue && !emailValue) || (!keyValue && emailValue)) {
                    // Don't prevent submission, just show toast warning.
                    showToast('Please fill in both license key and email for validation.', 'warning');
                }
            }
        });

        /* =====================================================================
           Progress Bar Animation
           ===================================================================== */

        /**
         * Animate progress bars on page load.
         */
        $('.progress-fill').each(function() {
            var $this = $(this);
            var targetWidth = $this.css('width');
            $this.css('width', '0%').animate({
                width: targetWidth
            }, 500);
        });

        /* =====================================================================
           Toast Notification System
           ===================================================================== */

        /**
         * Show toast notification.
         *
         * @param {string} message - The message to display.
         * @param {string} type - The type of toast (success, error, info, warning).
         */
        function showToast(message, type) {
            type = type || 'info';

            var $toast = $('<div class="inr99-pptx-toast ' + type + '">' + message + '</div>');
            $('body').append($toast);

            // Auto-remove after 4 seconds.
            setTimeout(function() {
                $toast.addClass('slide-out');
                setTimeout(function() {
                    $toast.remove();
                }, 300);
            }, 4000);
        }

        /* =====================================================================
           File Size Formatting
           ===================================================================== */

        /**
         * Format bytes to human readable string.
         *
         * @param {number} bytes - The number of bytes.
         * @param {number} decimals - Number of decimal places.
         * @return {string} Formatted file size.
         */
        function formatBytes(bytes, decimals) {
            if (bytes === 0) {
                return '0 Bytes';
            }

            var k = 1024;
            var dm = decimals || 2;
            var sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));

            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        /* =====================================================================
           Debounce Function
           ===================================================================== */

        /**
         * Debounce function for input events.
         *
         * @param {function} func - The function to debounce.
         * @param {number} wait - The debounce delay in milliseconds.
         * @return {function} The debounced function.
         */
        function debounce(func, wait) {
            var timeout;
            return function() {
                var context = this;
                var args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(function() {
                    func.apply(context, args);
                }, wait);
            };
        }

        /* =====================================================================
           Auto-refresh Jobs Table
           ===================================================================== */

        // Auto-refresh processing jobs every 30 seconds.
        var refreshInterval = null;

        function startAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }

            refreshInterval = setInterval(function() {
                // Only refresh if on jobs page and there are processing jobs.
                if ($('.status-processing').length > 0) {
                    $.ajax({
                        url: inr99PptxAdmin.ajax_url,
                        type: 'POST',
                        data: {
                            action: 'inr99_pptx_refresh_jobs',
                            nonce: inr99PptxAdmin.nonce,
                            status: 'processing'
                        },
                        success: function(response) {
                            if (response.success && response.data.html) {
                                // Update only the processing rows.
                                $('.status-processing').each(function(index) {
                                    if (response.data.rows[index]) {
                                        $(this).replaceWith(response.data.rows[index]);
                                    }
                                });
                            }
                        }
                    });
                }
            }, 30000); // Every 30 seconds.
        }

        // Start auto-refresh if on jobs page with processing jobs.
        if ($('.status-processing').length > 0) {
            startAutoRefresh();
        }

        /* =====================================================================
           Table Row Actions
           ===================================================================== */

        /**
         * Highlight row on hover for better UX.
         */
        $('table.widefat tbody tr').hover(
            function() {
                $(this).css('background-color', '#f8f9fa');
            },
            function() {
                $(this).css('background-color', '');
            }
        );

        /* =====================================================================
           Copy to Clipboard
           ===================================================================== */

        /**
         * Copy shortcode to clipboard when clicked.
         */
        $('.shortcode-item code').on('click', function() {
            var text = $(this).text();
            navigator.clipboard.writeText(text).then(function() {
                showToast('Shortcode copied to clipboard!', 'success');
            }).catch(function() {
                // Fallback for older browsers.
                var textArea = document.createElement('textarea');
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Shortcode copied to clipboard!', 'success');
            });
        });

    }); // End document ready.

})(jQuery);
