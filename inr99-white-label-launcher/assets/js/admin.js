/**
 * INR99 White-Label Launcher
 *
 * Admin JavaScript
 *
 * @package INR99\WhiteLabelLauncher
 */

(function($) {
    'use strict';

    /**
     * Admin Functions
     */
    const INR99WhiteLabelAdmin = {

        /**
         * Initialize admin functionality
         */
        init: function() {
            this.initConnectionTest();
            this.initResetRegistration();
        },

        /**
         * Initialize connection test
         */
        initConnectionTest: function() {
            const testBtn = $('#inr99-wl-test-connection');
            const resultSpan = $('#inr99-wl-test-result');

            if (!testBtn.length) {
                return;
            }

            testBtn.on('click', function() {
                const btn = $(this);
                const originalText = btn.text();

                btn.text(inr99WLAdmin.i18n.testing);
                btn.prop('disabled', true);
                resultSpan.removeClass('success error').text('');

                // Make AJAX call to test connection
                $.ajax({
                    url: inr99WLAdmin.ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'inr99_wl_test_connection',
                        nonce: inr99WLAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            resultSpan.addClass('success').text(inr99WLAdmin.i18n.success);
                        } else {
                            resultSpan.addClass('error').text(inr99WLAdmin.i18n.error + ' ' + response.data.message);
                        }
                    },
                    error: function() {
                        resultSpan.addClass('error').text(inr99WLAdmin.i18n.error);
                    },
                    complete: function() {
                        btn.text(originalText);
                        btn.prop('disabled', false);
                    }
                });
            });
        },

        /**
         * Initialize reset registration
         */
        initResetRegistration: function() {
            const resetBtn = $('#inr99-wl-reset-registration');

            if (!resetBtn.length) {
                return;
            }

            resetBtn.on('click', function() {
                if (!confirm(inr99WLAdmin.i18n.confirmReset)) {
                    return;
                }

                const btn = $(this);

                $.ajax({
                    url: inr99WLAdmin.ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'inr99_wl_reset_registration',
                        nonce: inr99WLAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            // Reload page to show fresh state
                            location.reload();
                        } else {
                            alert(response.data.message || inr99WLAdmin.i18n.error);
                        }
                    },
                    error: function() {
                        alert(inr99WLAdmin.i18n.error);
                    }
                });
            });
        }
    };

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        INR99WhiteLabelAdmin.init();
    });

})(jQuery);
