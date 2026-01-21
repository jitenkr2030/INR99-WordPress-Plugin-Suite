<?php
/**
 * Admin JavaScript for INR99 Licensing Manager
 *
 * Handles AJAX calls for license activation/deactivation.
 *
 * @package INR99\LicensingManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue admin scripts for licensing manager.
 *
 * @since 1.0.0
 */
function inr99_lm_enqueue_admin_scripts() {
	global $pagenow;

	// Only load on our settings page
	if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || 'inr99-licensing' !== $_GET['page'] ) {
		return;
	}

	// Enqueue the script.
	$asset_file = include( INR99_LM_PLUGIN_DIR . 'build/admin.asset.php' );

	// Fallback if build doesn't exist (for development).
	if ( ! $asset_file ) {
		$asset_file = array(
			'dependencies' => array( 'jquery', 'wp-i18n' ),
			'version'      => INR99_LM_VERSION,
		);
	}

	// Register and enqueue script.
	if ( file_exists( INR99_LM_PLUGIN_DIR . 'assets/js/admin.js' ) ) {
		// Development mode - direct file.
	} else {
		// Production mode - use build.
	}
}

/**
 * Enqueue admin scripts using WordPress standards.
 *
 * @since 1.0.0
 */
function inr99_lm_admin_enqueue_scripts( $hook ) {
	// Only load on our settings page.
	if ( 'settings_page_inr99-licensing' !== $hook ) {
		return;
	}

	// Enqueue jQuery if not already loaded.
	if ( ! wp_script_is( 'jquery', 'enqueued' ) ) {
		wp_enqueue_script( 'jquery' );
	}

	// Enqueue our admin script.
	$js_uri = INR99_LM_PLUGIN_URL . 'assets/js/admin.js';
	$version = INR99_LM_VERSION;

	// Add cache buster based on file modification time in development.
	if ( defined( 'INR99_LM_DEV_MODE' ) && INR99_LM_DEV_MODE ) {
		$js_file = INR99_LM_PLUGIN_DIR . 'assets/js/admin.js';
		if ( file_exists( $js_file ) ) {
			$version .= '.' . filemtime( $js_file );
		}
	}

	// Register and enqueue.
	$deps = array( 'jquery' );

	// Add WordPress AJAX script.
	if ( ! wp_script_is( 'inr99-lm-ajax', 'enqueued' ) ) {
		// We will inline the AJAX URL and nonce.
	}

	// Create inline AJAX configuration.
	$ajax_config = array(
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'inr99_lm_license_nonce' ),
		'i18n'     => array(
			'activating'   => __( 'Activating license...', 'inr99-licensing-manager' ),
			'deactivating' => __( 'Deactivating license...', 'inr99-licensing-manager' ),
			'checking'     => __( 'Checking license status...', 'inr99-licensing-manager' ),
			'error'        => __( 'An error occurred. Please try again.', 'inr99-licensing-manager' ),
		),
	);

	// Register script with inline configuration.
	if ( ! wp_script_is( 'inr99-lm-admin', 'registered' ) ) {
		// In production, we would have a build process.
		// For now, we'll register a placeholder.
	}

	// Store config for inline script.
	global $inr99_lm_admin_script_data;
	$inr99_lm_admin_script_data = $ajax_config;

	// Add inline script to footer.
	add_action( 'admin_footer', 'inr99_lm_output_admin_script_data', 5 );
}

/**
 * Output inline script configuration.
 *
 * @since 1.0.0
 */
function inr99_lm_output_admin_script_data() {
	global $inr99_lm_admin_script_data;

	if ( ! $inr99_lm_admin_script_data ) {
		return;
	}

	// Check if our page is being rendered.
	global $pagenow;
	if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || 'inr99-licensing' !== $_GET['page'] ) {
		return;
	}

	?>
	<script type="text/javascript">
	/* <![CDATA[ */
	var INR99LMAdmin = <?php echo wp_json_encode( $inr99_lm_admin_script_data ); ?>;
	/* ]]> */
	</script>
	<?php
}

/**
 * Add inline JavaScript for license management.
 *
 * @since 1.0.0
 */
function inr99_lm_inline_admin_script() {
	global $pagenow;

	// Only load on our settings page.
	if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || 'inr99-licensing' !== $_GET['page'] ) {
		return;
	}

	?>
	<script type="text/javascript">
	(function($) {
		'use strict';

		// Wait for DOM to be ready.
		$(document).ready(function() {
			var $container = $('#inr99-lm-license-container');
			var $status = $('#inr99-lm-license-status');
			var $spinner = $container.find('.spinner');
			var $message = $container.find('.license-message');
			var $licenseKey = $('#inr99_lm_license_key');
			var $activationButton = $('#inr99-lm-activate');
			var $deactivationButton = $('#inr99-lm-deactivate');
			var $refreshButton = $('#inr99-lm-refresh');

			/**
			 * Show status message.
			 *
			 * @param {string} message The message to display.
			 * @param {string} type    The message type: 'success', 'error', 'info'.
			 * @param {boolean} append Whether to append or replace the message.
			 */
			function showStatus(message, type, append) {
				type = type || 'info';
				append = append || false;

				var className = 'notice notice-' + type;
				if (type === 'error') {
					className = 'notice notice-error';
				} else if (type === 'success') {
					className = 'notice notice-success';
				}

				var html = '<div class="' + className + ' inline"><p>' + message + '</p></div>';

				if (append) {
					$message.append(html);
				} else {
					$message.html(html);
				}

				// Auto-dismiss after 10 seconds for non-errors.
				if (type !== 'error') {
					setTimeout(function() {
						$message.fadeOut(function() {
							$(this).empty().show();
						});
					}, 10000);
				}
			}

			/**
			 * Show loading state.
			 *
			 * @param {string} message The loading message.
			 */
			function showLoading(message) {
				message = message || INR99LMAdmin.i18n.checking;
				$spinner.addClass('is-active');
				$status.html('<span class="dashicons dashicons-update spin"></span> ' + message);
				$status.removeClass('status-active status-inactive status-expired status-error');
				$status.addClass('status-loading');
			}

			/**
			 * Hide loading state.
			 */
			function hideLoading() {
				$spinner.removeClass('is-active');
			}

			/**
			 * Update status display.
			 *
			 * @param {object} response The API response.
			 */
			function updateStatusDisplay(response) {
				var statusText = '';
				var statusClass = '';

				if (response.success) {
					if (response.data.license === 'valid') {
						statusText = '<span class="dashicons dashicons-yes-alt" style="color:#46b450;"></span> ' +
							'License Active (' + response.data.tier + ' Tier)';
						statusClass = 'status-active';
					} else if (response.data.license === 'invalid') {
						statusText = '<span class="dashicons dashicons-dismiss" style="color:#dc3232;"></span> ' +
							'License Invalid';
						statusClass = 'status-inactive';
					} else if (response.data.license === 'expired') {
						statusText = '<span class="dashicons dashicons-warning" style="color:#f56e28;"></span> ' +
							'License Expired';
						statusClass = 'status-expired';
					} else {
						statusText = '<span class="dashicons dashicons-question" style="color:#82878c;"></span> ' +
							'License Status Unknown';
						statusClass = 'status-inactive';
					}
				} else {
					statusText = '<span class="dashicons dashicons-dismiss" style="color:#dc3232;"></span> ' +
						'License Error';
					statusClass = 'status-error';
				}

				// Add expiration date if available.
				if (response.data.expires && response.data.expires !== 'lifetime') {
					statusText += ' - Expires: ' + response.data.expires;
				}

				$status.html(statusText);
				$status.removeClass('status-loading');
				$status.addClass(statusClass);
			}

			/**
			 * Toggle button states.
			 *
			 * @param {string} action The current action: 'activate', 'deactivate', 'none'.
			 */
			function toggleButtons(action) {
				$activationButton.prop('disabled', true);
				$deactivationButton.prop('disabled', true);
				$licenseKey.prop('readonly', true);

				if (action === 'activate') {
					$activationButton.show();
					$deactivationButton.hide();
					$activationButton.prop('disabled', false);
					$licenseKey.prop('readonly', false);
				} else if (action === 'deactivate') {
					$activationButton.hide();
					$deactivationButton.show();
					$deactivationButton.prop('disabled', false);
				} else {
					// Default state.
					var isValid = $status.hasClass('status-active');
					if (isValid) {
						$activationButton.hide();
						$deactivationButton.show();
						$deactivationButton.prop('disabled', false);
					} else {
						$activationButton.show();
						$deactivationButton.hide();
						$activationButton.prop('disabled', false);
						$licenseKey.prop('readonly', false);
					}
				}
			}

			/**
			 * Check license status.
			 */
			function checkLicenseStatus() {
				showLoading(INR99LMAdmin.i18n.checking);

				$.ajax({
					url: INR99LMAdmin.ajax_url,
					type: 'POST',
					data: {
						action: 'inr99_lm_check_status',
						nonce: INR99LMAdmin.nonce
					},
					success: function(response) {
						hideLoading();

						if (response.success) {
							updateStatusDisplay(response);
							toggleButtons(response.data.license === 'valid' ? 'deactivate' : 'activate');
							showStatus(response.data.message, 'success');
						} else {
							$status.html('<span class="dashicons dashicons-dismiss" style="color:#dc3232;"></span> ' +
								'Status Check Failed');
							$status.removeClass('status-loading');
							$status.addClass('status-error');
							toggleButtons('activate');
							showStatus(response.data.message || INR99LMAdmin.i18n.error, 'error');
						}
					},
					error: function() {
						hideLoading();
						$status.html('<span class="dashicons dashicons-dismiss" style="color:#dc3232;"></span> ' +
							'Connection Error');
						$status.removeClass('status-loading');
						$status.addClass('status-error');
						toggleButtons('activate');
						showStatus(INR99LMAdmin.i18n.error, 'error');
					}
				});
			}

			/**
			 * Activate license.
			 */
			function activateLicense() {
				var licenseKey = $licenseKey.val();

				if (!licenseKey || licenseKey.length < 8) {
					showStatus('Please enter a valid license key.', 'error');
					return;
				}

				showLoading(INR99LMAdmin.i18n.activating);

				$.ajax({
					url: INR99LMAdmin.ajax_url,
					type: 'POST',
					data: {
						action: 'inr99_lm_activate',
						nonce: INR99LMAdmin.nonce,
						license_key: licenseKey
					},
					success: function(response) {
						hideLoading();

						if (response.success) {
							updateStatusDisplay(response);

							if (response.data.license === 'valid') {
								toggleButtons('deactivate');
								showStatus(response.data.message || 'License activated successfully!', 'success');
							} else {
								toggleButtons('activate');
								showStatus(response.data.message || 'License activation failed.', 'error');
							}
						} else {
							updateStatusDisplay(response);
							toggleButtons('activate');
							showStatus(response.data.message || INR99LMAdmin.i18n.error, 'error');
						}
					},
					error: function() {
						hideLoading();
						showStatus(INR99LMAdmin.i18n.error, 'error');
					}
				});
			}

			/**
			 * Deactivate license.
			 */
			function deactivateLicense() {
				showLoading(INR99LMAdmin.i18n.deactivating);

				$.ajax({
					url: INR99LMAdmin.ajax_url,
					type: 'POST',
					data: {
						action: 'inr99_lm_deactivate',
						nonce: INR99LMAdmin.nonce
					},
					success: function(response) {
						hideLoading();

						if (response.success) {
							$status.html('<span class="dashicons dashicons-dismiss" style="color:#82878c;"></span> ' +
								'License Inactive');
							$status.removeClass('status-active status-loading');
							$status.addClass('status-inactive');
							toggleButtons('activate');
							$licenseKey.val('');
							showStatus(response.data.message || 'License deactivated.', 'info');
						} else {
							showStatus(response.data.message || 'Deactivation failed.', 'error');
						}
					},
					error: function() {
						hideLoading();
						showStatus(INR99LMAdmin.i18n.error, 'error');
					}
				});
			}

			// Event handlers.
			$activationButton.on('click', function(e) {
				e.preventDefault();
				activateLicense();
			});

			$deactivationButton.on('click', function(e) {
				e.preventDefault();

				if (confirm('Are you sure you want to deactivate this license? This may affect your access to premium features.')) {
					deactivateLicense();
				}
			});

			$refreshButton.on('click', function(e) {
				e.preventDefault();
				checkLicenseStatus();
			});

			// Handle Enter key in license key field.
			$licenseKey.on('keypress', function(e) {
				if (e.which === 13) {
					e.preventDefault();
					activateLicense();
				}
			});

			// Check status on page load if license key exists.
			if ($licenseKey.val() && $licenseKey.val().length >= 8) {
				checkLicenseStatus();
			} else {
				// Set initial button state.
				toggleButtons('activate');
			}
		});
	})(jQuery);
	</script>
	<?php
}

// Hook into admin footer for inline script.
add_action( 'admin_footer-settings_page_inr99-licensing', 'inr99_lm_inline_admin_script' );

/**
 * Add spin animation CSS.
 *
 * @since 1.0.0
 */
function inr99_lm_admin_spin_css() {
	global $pagenow;

	// Only load on our settings page.
	if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || 'inr99-licensing' !== $_GET['page'] ) {
		return;
	}

	?>
	<style type="text/css">
		.dashicons.spin {
			animation: dashicons-spin 1s infinite linear;
		}

		@keyframes dashicons-spin {
			0% {
				transform: rotate(0deg);
			}

			100% {
				transform: rotate(360deg);
			}
		}

		.license-message .notice {
			margin: 10px 0;
		}

		#inr99-lm-license-status {
			font-size: 14px;
			padding: 10px;
			background: #f9f9f9;
			border-left: 4px solid #82878c;
			margin: 15px 0;
		}

		#inr99-lm-license-status.status-active {
			background: #ecf7ed;
			border-left-color: #46b450;
		}

		#inr99-lm-license-status.status-inactive {
			background: #fef5f5;
			border-left-color: #dc3232;
		}

		#inr99-lm-license-status.status-expired {
			background: #fff8e6;
			border-left-color: #f56e28;
		}

		#inr99-lm-license-status.status-error {
			background: #fef5f5;
			border-left-color: #dc3232;
		}

		#inr99-lm-license-status.status-loading {
			background: #f0f6fc;
			border-left-color: #2271b1;
		}
	</style>
	<?php
}

add_action( 'admin_head-settings_page_inr99-licensing', 'inr99_lm_admin_spin_css' );
</script>
<script type="text/javascript">
/**
 * INR99 Licensing Manager - Admin JavaScript
 * Handles AJAX operations for license activation, deactivation, and status checks.
 *
 * @package INR99\LicensingManager
 * @version 1.0.0
 */

(function($) {
    'use strict';

    // Admin object containing configuration and i18n strings.
    var Admin = window.INR99LMAdmin || {};

    /**
     * Initialize admin scripts when DOM is ready.
     */
    function init() {
        // Cache DOM elements.
        var $container = $('#inr99-lm-license-container');
        var $status = $('#inr99-lm-license-status');
        var $spinner = $container.find('.spinner');
        var $message = $container.find('.license-message');
        var $licenseKey = $('#inr99_lm_license_key');
        var $activationButton = $('#inr99-lm-activate');
        var $deactivationButton = $('#inr99-lm-deactivate');
        var $refreshButton = $('#inr99-lm-refresh');

        /**
         * Display a status message to the user.
         *
         * @param {string} message - The message to display.
         * @param {string} type    - Message type: 'success', 'error', 'info'.
         */
        function showStatus(message, type) {
            type = type || 'info';

            var className = 'notice notice-' + type;
            if (type === 'error') {
                className = 'notice notice-error';
            } else if (type === 'success') {
                className = 'notice notice-success';
            }

            $message.html(
                $('<div>', { class: className + ' inline' })
                    .append($('<p>').text(message))
            );

            // Auto-dismiss non-error messages.
            if (type !== 'error') {
                setTimeout(function() {
                    $message.fadeOut(function() {
                        $(this).empty().show();
                    });
                }, 10000);
            }
        }

        /**
         * Show loading state with optional custom message.
         *
         * @param {string} message - Loading message to display.
         */
        function showLoading(message) {
            message = message || Admin.i18n.checking;
            $spinner.addClass('is-active');
            $status.html(
                $('<span>', { class: 'dashicons dashicons-update spin' })
            ).append(' ' + message);
            $status.removeClass('status-active status-inactive status-expired status-error');
            $status.addClass('status-loading');
        }

        /**
         * Hide loading spinner.
         */
        function hideLoading() {
            $spinner.removeClass('is-active');
        }

        /**
         * Update the status display based on API response.
         *
         * @param {object} response - AJAX response data.
         */
        function updateStatusDisplay(response) {
            var statusText = '';
            var statusClass = '';

            if (response.success) {
                switch (response.data.license) {
                    case 'valid':
                        statusText = $('<span>', { class: 'dashicons dashicons-yes-alt', style: 'color:#46b450;' });
                        statusText = statusText.add(
                            $('<span>').text('License Active (' + response.data.tier + ' Tier)')
                        );
                        statusClass = 'status-active';
                        break;

                    case 'invalid':
                        statusText = $('<span>', { class: 'dashicons dashicons-dismiss', style: 'color:#dc3232;' });
                        statusText = statusText.add(
                            $('<span>').text('License Invalid')
                        );
                        statusClass = 'status-inactive';
                        break;

                    case 'expired':
                        statusText = $('<span>', { class: 'dashicons dashicons-warning', style: 'color:#f56e28;' });
                        statusText = statusText.add(
                            $('<span>').text('License Expired')
                        );
                        statusClass = 'status-expired';
                        break;

                    default:
                        statusText = $('<span>', { class: 'dashicons dashicons-question', style: 'color:#82878c;' });
                        statusText = statusText.add(
                            $('<span>').text('License Status Unknown')
                        );
                        statusClass = 'status-inactive';
                }
            } else {
                statusText = $('<span>', { class: 'dashicons dashicons-dismiss', style: 'color:#dc3232;' });
                statusText = statusText.add($('<span>').text('License Error'));
                statusClass = 'status-error';
            }

            // Add expiration date if provided and not lifetime.
            if (response.data.expires && response.data.expires !== 'lifetime') {
                statusText = statusText.add($('<span>').text(' - Expires: ' + response.data.expires));
            }

            $status.html(statusText);
            $status.removeClass('status-loading');
            $status.addClass(statusClass);
        }

        /**
         * Toggle button states based on license status.
         *
         * @param {string} status - License status: 'valid', 'invalid', 'expired'.
         */
        function toggleButtons(status) {
            $activationButton.prop('disabled', true);
            $deactivationButton.prop('disabled', true);
            $licenseKey.prop('readonly', true);

            if (status === 'valid') {
                $activationButton.hide();
                $deactivationButton.show();
                $deactivationButton.prop('disabled', false);
            } else {
                $activationButton.show();
                $deactivationButton.hide();
                $activationButton.prop('disabled', false);
                $licenseKey.prop('readonly', false);
            }
        }

        /**
         * Check current license status via AJAX.
         */
        function checkLicenseStatus() {
            showLoading(Admin.i18n.checking);

            $.ajax({
                url: Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_lm_check_status',
                    nonce: Admin.nonce
                },
                success: function(response) {
                    hideLoading();

                    if (response.success) {
                        updateStatusDisplay(response);
                        toggleButtons(response.data.license);
                        showStatus(response.data.message, 'success');
                    } else {
                        $status.html(
                            $('<span>', { class: 'dashicons dashicons-dismiss', style: 'color:#dc3232;' })
                        ).append(' Status Check Failed');
                        $status.removeClass('status-loading');
                        $status.addClass('status-error');
                        toggleButtons('invalid');
                        showStatus(response.data.message || Admin.i18n.error, 'error');
                    }
                },
                error: function() {
                    hideLoading();
                    $status.html(
                        $('<span>', { class: 'dashicons dashicons-dismiss', style: 'color:#dc3232;' })
                    ).append(' Connection Error');
                    $status.removeClass('status-loading');
                    $status.addClass('status-error');
                    toggleButtons('invalid');
                    showStatus(Admin.i18n.error, 'error');
                }
            });
        }

        /**
         * Activate license via AJAX.
         */
        function activateLicense() {
            var licenseKey = $licenseKey.val();

            if (!licenseKey || licenseKey.length < 8) {
                showStatus('Please enter a valid license key (minimum 8 characters).', 'error');
                return;
            }

            showLoading(Admin.i18n.activating);

            $.ajax({
                url: Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_lm_activate',
                    nonce: Admin.nonce,
                    license_key: licenseKey
                },
                success: function(response) {
                    hideLoading();

                    if (response.success) {
                        updateStatusDisplay(response);

                        if (response.data.license === 'valid') {
                            toggleButtons('valid');
                            showStatus(response.data.message || 'License activated successfully!', 'success');
                        } else {
                            toggleButtons('invalid');
                            showStatus(response.data.message || 'License activation failed.', 'error');
                        }
                    } else {
                        updateStatusDisplay(response);
                        toggleButtons('invalid');
                        showStatus(response.data.message || Admin.i18n.error, 'error');
                    }
                },
                error: function() {
                    hideLoading();
                    showStatus(Admin.i18n.error, 'error');
                }
            });
        }

        /**
         * Deactivate license via AJAX.
         */
        function deactivateLicense() {
            showLoading(Admin.i18n.deactivating);

            $.ajax({
                url: Admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'inr99_lm_deactivate',
                    nonce: Admin.nonce
                },
                success: function(response) {
                    hideLoading();

                    if (response.success) {
                        $status.html(
                            $('<span>', { class: 'dashicons dashicons-dismiss', style: 'color:#82878c;' })
                        ).append(' License Inactive');
                        $status.removeClass('status-active status-loading');
                        $status.addClass('status-inactive');
                        toggleButtons('invalid');
                        $licenseKey.val('');
                        showStatus(response.data.message || 'License deactivated.', 'info');
                    } else {
                        showStatus(response.data.message || 'Deactivation failed.', 'error');
                    }
                },
                error: function() {
                    hideLoading();
                    showStatus(Admin.i18n.error, 'error');
                }
            });
        }

        // Event listeners.
        $activationButton.on('click', function(e) {
            e.preventDefault();
            activateLicense();
        });

        $deactivationButton.on('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to deactivate this license? This may affect your access to premium features.')) {
                deactivateLicense();
            }
        });

        $refreshButton.on('click', function(e) {
            e.preventDefault();
            checkLicenseStatus();
        });

        // Handle Enter key in license key input.
        $licenseKey.on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                activateLicense();
            }
        });

        // Initial state check.
        if ($licenseKey.val() && $licenseKey.val().length >= 8) {
            checkLicenseStatus();
        } else {
            toggleButtons('invalid');
        }
    }

    // Initialize when DOM is ready.
    $(document).ready(init);

})(jQuery);
</script>
