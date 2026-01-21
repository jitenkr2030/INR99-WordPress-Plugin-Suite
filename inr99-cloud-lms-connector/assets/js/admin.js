/**
 * INR99 LMS Connector - Admin JavaScript
 */

(function($) {
    'use strict';

    // Wait for DOM ready
    $(document).ready(function() {
        INR99Admin.init();
    });

    const INR99Admin = {
        init: function() {
            this.bindEvents();
            this.initColorPickers();
            this.initTabs();
        },

        bindEvents: function() {
            // Test connection button
            $('#inr99-test-connection').on('click', this.testConnection.bind(this));
            
            // Clear cache button
            $('#inr99-clear-cache').on('click', this.clearCache.bind(this));
            
            // Sync buttons
            $('#inr99-sync-courses').on('click', this.syncCourses.bind(this));
            $('#inr99-sync-instructors').on('click', this.syncInstructors.bind(this));
            
            // Clear logs button
            $(document).on('click', '#inr99-clear-logs', this.clearLogs.bind(this));
            
            // Refresh logs button
            $(document).on('click', '#inr99-refresh-logs', this.refreshLogs.bind(this));
            
            // Copy buttons
            $(document).on('click', '.copy-shortcode', this.copyShortcode.bind(this));
            
            // Settings page clear cache
            $('#inr99-clear-cache-btn').on('click', this.clearCacheFromOverview.bind(this));
        },

        initColorPickers: function() {
            // Color picker for primary color
            $('#inr99_primary_color').wpColorPicker({
                change: function(event, ui) {
                    $(':root').css('--inr99-primary', ui.color.toString());
                }
            });

            // Color picker for secondary color
            $('#inr99_secondary_color').wpColorPicker({
                change: function(event, ui) {
                    $(':root').css('--inr99-secondary', ui.color.toString());
                }
            });
        },

        initTabs: function() {
            // Smooth scroll for nav tabs
            $('.inr99-nav-tab').on('click', function(e) {
                e.preventDefault();
                var targetId = $(this).attr('href');
                $(targetId).get(0).scrollIntoView({ behavior: 'smooth' });
                
                // Update active tab
                $('.inr99-nav-tab').removeClass('active');
                $(this).addClass('active');
            });
        },

        testConnection: function(e) {
            e.preventDefault();
            
            var $button = $(e.target);
            var $result = $('#inr99-connection-result');
            
            $button.prop('disabled', true).text(inr99Admin.strings.testing);
            $result.html('');
            
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_test_connection',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $result.html('<span style="color: #10b981;">✓ ' + inr99Admin.strings.success + '</span>');
                    } else {
                        $result.html('<span style="color: #ef4444;">✕ ' + inr99Admin.strings.error + ' ' + response.data.message + '</span>');
                    }
                },
                error: function(xhr, status, error) {
                    $result.html('<span style="color: #ef4444;">✕ ' + inr99Admin.strings.error + ' ' + error + '</span>');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Test Connection');
                }
            });
        },

        clearCache: function(e) {
            e.preventDefault();
            
            if (!confirm(inr99Lms.i18n.confirmClearCache)) {
                return;
            }
            
            var $button = $(e.target);
            $button.prop('disabled', true).text(inr99Admin.strings.clearing);
            
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_clear_cache',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert(inr99Admin.strings.cleared + ' ' + response.data.count + ' items.');
                    } else {
                        alert(inr99Admin.strings.error + ' ' + response.data.message);
                    }
                },
                error: function() {
                    alert(inr99Lms.i18n.errorOccurred);
                },
                complete: function() {
                    $button.prop('disabled', false).text('Clear All Cached Data');
                }
            });
        },

        clearCacheFromOverview: function(e) {
            e.preventDefault();
            
            if (!confirm(inr99Lms.i18n.confirmClearCache)) {
                return;
            }
            
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_clear_cache',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert(inr99Admin.strings.cleared);
                    }
                }
            });
        },

        syncCourses: function(e) {
            e.preventDefault();
            
            var $button = $(e.target);
            var $progress = $('#inr99-sync-progress');
            var $log = $('#inr99-sync-log');
            var $logList = $('#inr99-sync-log-list');
            
            $button.prop('disabled', true);
            $progress.show();
            $log.show();
            $logList.empty();
            
            this.addLogEntry($logList, 'info', 'Starting course sync...');
            
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_sync_courses',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        INR99Admin.addLogEntry($logList, 'success', response.data.message);
                    } else {
                        INR99Admin.addLogEntry($logList, 'error', response.data.message);
                    }
                },
                error: function(xhr, status, error) {
                    INR99Admin.addLogEntry($logList, 'error', 'AJAX Error: ' + error);
                },
                complete: function() {
                    $button.prop('disabled', false);
                    $progress.hide();
                }
            });
        },

        syncInstructors: function(e) {
            e.preventDefault();
            
            var $button = $(e.target);
            
            $button.prop('disabled', true).text(inr99Admin.strings.syncing);
            
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_sync_instructors',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                    } else {
                        alert(inr99Admin.strings.error + ' ' + response.data.message);
                    }
                },
                error: function() {
                    alert(inr99Lms.i18n.errorOccurred);
                },
                complete: function() {
                    $button.prop('disabled', false).text('Sync Instructors');
                }
            });
        },

        addLogEntry: function($logList, type, message) {
            var timestamp = new Date().toLocaleTimeString();
            var icon = type === 'success' ? '✓' : (type === 'error' ? '✕' : 'ℹ');
            var cssClass = 'inr99-log-' + type;
            
            $logList.append(
                $('<li>').addClass(cssClass).html(
                    '<span class="inr99-log-time">' + timestamp + '</span> ' +
                    '<span class="inr99-log-icon">' + icon + '</span> ' +
                    '<span class="inr99-log-message">' + message + '</span>'
                )
            );
            
            // Auto-scroll to bottom
            $logList.scrollTop($logList[0].scrollHeight);
        },

        clearLogs: function(e) {
            e.preventDefault();
            
            if (!confirm(inr99Lms.i18n.confirmClearLogs)) {
                return;
            }
            
            // In a real implementation, this would call an AJAX endpoint
            $('.inr99-logs-table tbody').empty();
            $('.inr99-no-logs').show();
        },

        refreshLogs: function(e) {
            e.preventDefault();
            location.reload();
        },

        copyShortcode: function(e) {
            var shortcode = $(e.target).data('shortcode');
            
            navigator.clipboard.writeText(shortcode).then(function() {
                var $button = $(e.target);
                var originalText = $button.text();
                
                $button.text('Copied!');
                setTimeout(function() {
                    $button.text(originalText);
                }, 2000);
            });
        }
    };

})(jQuery);
