/**
 * Frontend JavaScript
 *
 * Handles all interactive functionality for the INR99 PPTX to Video Converter
 * frontend interface including file upload, progress tracking, and AJAX requests.
 *
 * @package INR99\PPTXConverter\Shortcodes\Assets
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Wait for document ready.
    $(document).ready(function() {

        /* =====================================================================
           File Upload Functionality
           ===================================================================== */

        var $uploadForm = $('#inr99-pptx-upload-form');
        var $fileInput = $('#inr99-pptx-file-input');
        var $fileDropZone = $('#file-drop-zone');
        var $filePreview = $('#file-preview');
        var $removeFile = $('#remove-file');
        var $fileName = $('#file-name');
        var $fileSize = $('#file-size');
        var $submitButton = $('#inr99-pptx-submit');
        var $uploadProgress = $('#upload-progress');
        var $uploadResult = $('#upload-result');

        // File selection via input.
        $fileInput.on('change', function(e) {
            if (this.files && this.files[0]) {
                handleFileSelect(this.files[0]);
            }
        });

        // File removal.
        $removeFile.on('click', function(e) {
            e.preventDefault();
            clearFileSelection();
        });

        // Drag and drop functionality.
        $fileDropZone.on('dragover', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('drag-over');
        });

        $fileDropZone.on('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
        });

        $fileDropZone.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');

            var files = e.originalEvent.dataTransfer.files;
            if (files && files[0]) {
                handleFileSelect(files[0]);
            }
        });

        /**
         * Handle file selection.
         *
         * @param {File} file - The selected file.
         */
        function handleFileSelect(file) {
            // Validate file type.
            var allowedExtensions = ['pptx', 'ppt'];
            var fileExtension = file.name.split('.').pop().toLowerCase();

            if (allowedExtensions.indexOf(fileExtension) === -1) {
                showResult('error', inr99PptxFrontend.i18n.invalid_file, '');
                return;
            }

            // Validate file size (50MB limit).
            var maxSize = 50 * 1024 * 1024; // 50MB in bytes.
            if (file.size > maxSize) {
                showResult('error', inr99PptxFrontend.i18n.file_too_large, '');
                return;
            }

            // Display file preview.
            $fileDropZone.hide();
            $filePreview.show();
            $fileName.text(file.name);
            $fileSize.text(formatFileSize(file.size));

            // Hide any previous results.
            $uploadResult.hide();
        }

        /**
         * Clear file selection.
         */
        function clearFileSelection() {
            $fileInput.val('');
            $fileDropZone.show();
            $filePreview.hide();
            $fileName.text('');
            $fileSize.text('');
        }

        /**
         * Format file size to human readable string.
         *
         * @param {number} bytes - File size in bytes.
         * @return {string} Formatted file size.
         */
        function formatFileSize(bytes) {
            if (bytes === 0) {
                return '0 Bytes';
            }

            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));

            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Form submission.
        $uploadForm.on('submit', function(e) {
            e.preventDefault();

            if (!$fileInput[0].files || !$fileInput[0].files[0]) {
                showResult('error', inr99PptxFrontend.i18n.select_file, '');
                return;
            }

            // Show progress indicator.
            $submitButton.prop('disabled', true);
            $submitButton.find('.button-text').hide();
            $submitButton.find('.button-loader').show();
            $uploadProgress.show();
            $uploadResult.hide();

            // Update progress display.
            updateProgress(0, inr99PptxFrontend.i18n.upload_progress);

            // Prepare form data.
            var formData = new FormData();
            formData.append('action', 'inr99_pptx_upload');
            formData.append('inr99_pptx_nonce', inr99PptxFrontend.nonce);
            formData.append('inr99_pptx_file', $fileInput[0].files[0]);
            formData.append('quality', $('#inr99-pptx-quality').val() || '1080p');

            // Upload file via AJAX.
            $.ajax({
                url: inr99PptxFrontend.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            var percentComplete = Math.round((e.loaded / e.total) * 100);
                            updateProgress(percentComplete, inr99PptxFrontend.i18n.upload_progress);
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    if (response.success) {
                        var jobId = response.data.job_id;
                        updateProgress(100, inr99PptxFrontend.i18n.processing);

                        // Start polling for job status.
                        pollJobStatus(jobId);
                    } else {
                        showResult('error', response.data.message || inr99PptxFrontend.i18n.error, '');
                        resetSubmitButton();
                    }
                },
                error: function() {
                    showResult('error', inr99PptxFrontend.i18n.error, '');
                    resetSubmitButton();
                }
            });
        });

        /**
         * Poll job status for conversion progress.
         *
         * @param {number} jobId - The job ID to poll.
         */
        function pollJobStatus(jobId) {
            var maxAttempts = 120; // Poll for maximum 10 minutes (120 * 5 seconds).
            var attempts = 0;
            var pollInterval = setInterval(function() {
                attempts++;

                $.ajax({
                    url: inr99PptxFrontend.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'inr99_pptx_check_status',
                        nonce: inr99PptxFrontend.nonce,
                        job_id: jobId
                    },
                    success: function(response) {
                        if (response.success) {
                            var data = response.data;

                            if (data.status === 'completed') {
                                clearInterval(pollInterval);
                                showResult('success', inr99PptxFrontend.i18n.complete, '', data.video_url);
                                clearFileSelection();
                            } else if (data.status === 'failed') {
                                clearInterval(pollInterval);
                                showResult('error', inr99PptxFrontend.i18n.failed, data.error || '');
                                resetSubmitButton();
                            } else if (data.status === 'processing') {
                                updateProgress(data.progress, inr99PptxFrontend.i18n.processing);
                            }
                        }

                        // Stop polling if max attempts reached.
                        if (attempts >= maxAttempts) {
                            clearInterval(pollInterval);
                            showResult('error', inr99PptxFrontend.i18n.error, 'Timeout waiting for conversion');
                            resetSubmitButton();
                        }
                    },
                    error: function() {
                        // Continue polling on network errors.
                    }
                });
            }, 5000); // Poll every 5 seconds.
        }

        /**
         * Update progress display.
         *
         * @param {number} percent - Progress percentage.
         * @param {string} message - Progress message.
         */
        function updateProgress(percent, message) {
            $uploadProgress.find('.progress-status').text(message);
            $uploadProgress.find('.progress-percent').text(percent + '%');
            $uploadProgress.find('.progress-bar-fill').css('width', percent + '%');
            $uploadProgress.find('.progress-message').text('');
        }

        /**
         * Show upload result.
         *
         * @param {string} type - Result type (success or error).
         * @param {string} title - Result title.
         * @param {string} message - Result message.
         * @param {string} videoUrl - Video URL for successful downloads.
         */
        function showResult(type, title, message, videoUrl) {
            $uploadProgress.hide();

            if (type === 'success') {
                $uploadResult.find('.result-icon.success').show();
                $uploadResult.find('.result-icon.error').hide();
                $uploadResult.find('.result-download').attr('href', videoUrl || '#').show();
                $uploadResult.find('.result-retry').hide();
            } else {
                $uploadResult.find('.result-icon.success').hide();
                $uploadResult.find('.result-icon.error').show();
                $uploadResult.find('.result-download').hide();
                $uploadResult.find('.result-retry').show();
            }

            $uploadResult.find('.result-title').text(title);
            $uploadResult.find('.result-message').text(message);
            $uploadResult.show();

            // Scroll to result.
            $uploadResult[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        /**
         * Reset submit button to initial state.
         */
        function resetSubmitButton() {
            $submitButton.prop('disabled', false);
            $submitButton.find('.button-text').show();
            $submitButton.find('.button-loader').hide();
        }

        /* =====================================================================
           Gallery Functionality
           ===================================================================== */

        // Retry failed job.
        $(document).on('click', '.retry-btn', function(e) {
            e.preventDefault();

            var $button = $(this);
            var jobId = $button.data('job-id');

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxFrontend.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_retry_job',
                    nonce: inr99PptxFrontend.nonce,
                    job_id: jobId
                },
                success: function(response) {
                    if (response.success) {
                        showToast(inr99PptxFrontend.i18n.success, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showToast(response.data.message || inr99PptxFrontend.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxFrontend.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        // Delete job button.
        $(document).on('click', '.delete-btn', function(e) {
            e.preventDefault();

            var $button = $(this);
            var jobId = $button.data('job-id');

            if (!confirm('Are you sure you want to delete this job?')) {
                return;
            }

            $button.prop('disabled', true).addClass('loading');

            $.ajax({
                url: inr99PptxFrontend.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_pptx_delete_job',
                    nonce: inr99PptxFrontend.nonce,
                    job_id: jobId
                },
                success: function(response) {
                    if (response.success) {
                        showToast(inr99PptxFrontend.i18n.success, 'success');
                        $button.closest('.gallery-item, tr').fadeOut(300, function() {
                            $(this).remove();
                        });
                    } else {
                        showToast(response.data.message || inr99PptxFrontend.i18n.error, 'error');
                    }
                },
                error: function() {
                    showToast(inr99PptxFrontend.i18n.error, 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).removeClass('loading');
                }
            });
        });

        /* =====================================================================
           Upload Link Handler
           ===================================================================== */

        $('.upload-link').on('click', function(e) {
            e.preventDefault();

            var uploadPage = $(this).closest('.inr99-pptx-gallery-wrapper').data('upload-page');
            if (uploadPage) {
                window.location.href = uploadPage;
            } else {
                // Find upload form on page and scroll to it.
                var $uploadForm = $('#inr99-pptx-upload-form');
                if ($uploadForm.length) {
                    $uploadForm[0].scrollIntoView({ behavior: 'smooth' });
                }
            }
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
           Gallery Auto-refresh
           ===================================================================== */

        // Auto-refresh processing jobs every 10 seconds.
        function startAutoRefresh() {
            setInterval(function() {
                $('.status-processing .progress-text').each(function() {
                    var $item = $(this).closest('.gallery-item, tr');
                    var jobId = $item.data('job-id');

                    if (jobId) {
                        $.ajax({
                            url: inr99PptxFrontend.ajax_url,
                            type: 'POST',
                            data: {
                                action: 'inr99_pptx_refresh_status',
                                nonce: inr99PptxFrontend.nonce,
                                job_id: jobId
                            },
                            success: function(response) {
                                if (response.success && response.data.status !== 'processing') {
                                    location.reload();
                                } else if (response.success) {
                                    $item.find('.progress-text').text(response.data.progress + '%');
                                    $item.find('.status-badge').text('Processing (' + response.data.progress + '%)');
                                }
                            }
                        });
                    }
                });
            }, 10000);
        }

        // Start auto-refresh if there are processing jobs.
        if ($('.status-processing').length > 0) {
            startAutoRefresh();
        }

        /* =====================================================================
           Quality Selection Enhancement
           ===================================================================== */

        $('#inr99-pptx-quality').on('change', function() {
            var selectedQuality = $(this).val();
            var isPro = $(this).find('option[value="1440p"], option[value="2160p"]').length > 0;

            if (!isPro && (selectedQuality === '1440p' || selectedQuality === '2160p')) {
                showToast('Higher quality options require a Pro license', 'warning');
            }
        });

        /* =====================================================================
           Form Validation Enhancement
         ===================================================================== */

        // Add visual feedback for file validation.
        $fileInput.on('invalid', function(e) {
            var file = this.files[0];
            if (file) {
                var fileExtension = file.name.split('.').pop().toLowerCase();
                if (['pptx', 'ppt'].indexOf(fileExtension) === -1) {
                    this.setCustomValidity(inr99PptxFrontend.i18n.invalid_file);
                } else if (file.size > 50 * 1024 * 1024) {
                    this.setCustomValidity(inr99PptxFrontend.i18n.file_too_large);
                }
            }
        });

    }); // End document ready.

})(jQuery);
