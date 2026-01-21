/**
 * INR99 LMS Connector - Frontend JavaScript
 */

(function($) {
    'use strict';

    // Wait for DOM ready
    $(document).ready(function() {
        INR99Frontend.init();
    });

    const INR99Frontend = {
        init: function() {
            this.bindEvents();
            this.initLoginForms();
            this.initRegisterForms();
            this.initCourseSearch();
            this.initLoadMore();
            this.initModals();
        },

        bindEvents: function() {
            // Global form validation
            this.initFormValidation();
            
            // Certificate view buttons
            $(document).on('click', '.view-certificate', this.openCertificateModal.bind(this));
            
            // Login/Register toggle
            $(document).on('click', '.inr99-toggle-auth', this.toggleAuthForm.bind(this));
            
            // Password strength meter
            $(document).on('input', '.inr99-password-strength', this.checkPasswordStrength.bind(this));
            
            // Course filter
            $(document).on('input', '.inr99-course-filter', this.filterCourses.bind(this));
            
            // Wishlist toggle
            $(document).on('click', '.inr99-wishlist-btn', this.toggleWishlist.bind(this));
            
            // Share buttons
            $(document).on('click', '.inr99-share-btn', this.shareCourse.bind(this));
        },

        initFormValidation: function() {
            // Add novalidate to forms for custom validation
            $('form.inr99-form').attr('novalidate', true);
            
            // Custom validation messages
            $('form.inr99-form').on('submit', function(e) {
                var $form = $(this);
                var isValid = true;
                
                // Check required fields
                $form.find('[required]').each(function() {
                    var $field = $(this);
                    if (!$field.val().trim()) {
                        isValid = false;
                        $field.addClass('error');
                        
                        // Add error message if not exists
                        if (!$field.next('.inr99-error-message').length) {
                            $field.after(
                                $('<div>').addClass('inr99-error-message')
                                    .text(inr99Lms.i18n.fieldRequired)
                            );
                        }
                    } else {
                        $field.removeClass('error');
                        $field.next('.inr99-error-message').remove();
                    }
                });
                
                // Validate email format
                $form.find('input[type="email"]').each(function() {
                    var $field = $(this);
                    var email = $field.val().trim();
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    
                    if (email && !emailRegex.test(email)) {
                        isValid = false;
                        $field.addClass('error');
                        
                        if (!$field.next('.inr99-error-message').length) {
                            $field.after(
                                $('<div>').addClass('inr99-error-message')
                                    .text(inr99Lms.i18n.invalidEmail)
                            );
                        }
                    }
                });
                
                // Validate password minimum length
                $form.find('input[type="password"]').each(function() {
                    var $field = $(this);
                    if ($field.attr('name') === 'password' && $field.val().length < 8) {
                        isValid = false;
                        $field.addClass('error');
                        
                        if (!$field.next('.inr99-error-message').length) {
                            $field.after(
                                $('<div>').addClass('inr99-error-message')
                                    .text(inr99Lms.i18n.passwordMinLength)
                            );
                        }
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    
                    // Scroll to first error
                    var $firstError = $form.find('.error').first();
                    if ($firstError.length) {
                        $('html, body').animate({
                            scrollTop: $firstError.offset().top - 100
                        }, 300);
                    }
                }
            });
            
            // Remove error on input
            $('form.inr99-form').on('input', '.error', function() {
                $(this).removeClass('error');
                $(this).next('.inr99-error-message').remove();
            });
        },

        initLoginForms: function() {
            $('.inr99-login-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $submitBtn = $form.find('button[type="submit"]');
                var $messageContainer = $form.find('.inr99-form-messages');
                
                $submitBtn.prop('disabled', true).addClass('loading');
                $messageContainer.empty();
                
                var formData = $form.serialize();
                
                $.ajax({
                    url: inr99Lms.ajaxUrl,
                    method: 'POST',
                    data: formData + '&action=inr99_login&nonce=' + inr99Lms.nonce,
                    success: function(response) {
                        if (response.success) {
                            // Show success message
                            $messageContainer.html(
                                $('<div>').addClass('inr99-message inr99-message-success')
                                    .text(response.data.message || inr99Lms.i18n.loginSuccess)
                            );
                            
                            // Redirect or reload
                            if (response.data.redirect) {
                                setTimeout(function() {
                                    window.location.href = response.data.redirect;
                                }, 1000);
                            } else {
                                setTimeout(function() {
                                    window.location.reload();
                                }, 1000);
                            }
                        } else {
                            $messageContainer.html(
                                $('<div>').addClass('inr99-message inr99-message-error')
                                    .text(response.data.message || inr99Lms.i18n.loginFailed)
                            );
                        }
                    },
                    error: function() {
                        $messageContainer.html(
                            $('<div>').addClass('inr99-message inr99-message-error')
                                .text(inr99Lms.i18n.errorOccurred)
                        );
                    },
                    complete: function() {
                        $submitBtn.prop('disabled', false).removeClass('loading');
                    }
                });
            });
        },

        initRegisterForms: function() {
            $('.inr99-register-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $submitBtn = $form.find('button[type="submit"]');
                var $messageContainer = $form.find('.inr99-form-messages');
                
                // Validate password match
                var password = $form.find('input[name="password"]').val();
                var confirmPassword = $form.find('input[name="confirm_password"]').val();
                
                if (password !== confirmPassword) {
                    $messageContainer.html(
                        $('<div>').addClass('inr99-message inr99-message-error')
                            .text(inr99Lms.i18n.passwordsNotMatch)
                    );
                    return;
                }
                
                $submitBtn.prop('disabled', true).addClass('loading');
                $messageContainer.empty();
                
                var formData = $form.serialize();
                
                $.ajax({
                    url: inr99Lms.ajaxUrl,
                    method: 'POST',
                    data: formData + '&action=inr99_register&nonce=' + inr99Lms.nonce,
                    success: function(response) {
                        if (response.success) {
                            $messageContainer.html(
                                $('<div>').addClass('inr99-message inr99-message-success')
                                    .text(response.data.message || inr99Lms.i18n.registrationSuccess)
                            );
                            
                            // Redirect to login or dashboard
                            if (response.data.redirect) {
                                setTimeout(function() {
                                    window.location.href = response.data.redirect;
                                }, 2000);
                            }
                        } else {
                            $messageContainer.html(
                                $('<div>').addClass('inr99-message inr99-message-error')
                                    .text(response.data.message || inr99Lms.i18n.registrationFailed)
                            );
                        }
                    },
                    error: function() {
                        $messageContainer.html(
                            $('<div>').addClass('inr99-message inr99-message-error')
                                .text(inr99Lms.i18n.errorOccurred)
                        );
                    },
                    complete: function() {
                        $submitBtn.prop('disabled', false).removeClass('loading');
                    }
                });
            });
        },

        initCourseSearch: function() {
            var searchTimeout = null;
            
            $('.inr99-course-search').on('input', function() {
                var $input = $(this);
                var query = $input.val().trim();
                var $results = $input.closest('.inr99-search-wrapper').find('.inr99-search-results');
                var $container = $input.closest('.inr99-courses-container');
                
                // Clear previous timeout
                clearTimeout(searchTimeout);
                
                // Clear results if empty
                if (query.length < 2) {
                    $results.empty().hide();
                    $container.find('.inr99-courses-grid, .inr99-courses-list').show();
                    return;
                }
                
                // Debounce search
                searchTimeout = setTimeout(function() {
                    $.ajax({
                        url: inr99Lms.ajaxUrl,
                        method: 'GET',
                        data: {
                            action: 'inr99_search_courses',
                            nonce: inr99Lms.nonce,
                            query: query
                        },
                        success: function(response) {
                            if (response.success && response.data.length) {
                                // Show search results
                                var html = '';
                                response.data.forEach(function(course) {
                                    html += INR99Frontend.renderSearchResult(course);
                                });
                                $results.html(html).show();
                                $container.find('.inr99-courses-grid, .inr99-courses-list').hide();
                            } else {
                                $results.html(
                                    $('<div>').addClass('inr99-search-no-results')
                                        .text(inr99Lms.i18n.noResultsFound)
                                ).show();
                            }
                        }
                    });
                }, 300);
            });
            
            // Close search results when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.inr99-search-wrapper').length) {
                    $('.inr99-search-results').hide();
                }
            });
        },

        renderSearchResult: function(course) {
            return `
                <a href="${course.permalink}" class="inr99-search-result-item">
                    ${course.thumbnail ? `<img src="${course.thumbnail}" alt="${course.title}">` : ''}
                    <div class="inr99-search-result-info">
                        <h4>${course.title}</h4>
                        <span>${course.price || inr99Lms.i18n.free}</span>
                    </div>
                </a>
            `;
        },

        initLoadMore: function() {
            $('.inr99-load-more').on('click', function(e) {
                e.preventDefault();
                
                var $button = $(this);
                var page = parseInt($button.data('page') || 1);
                var maxPages = parseInt($button.data('max-pages') || 1);
                var $container = $($button.data('container'));
                var filterData = $button.data('filter') || {};
                
                if (page >= maxPages) {
                    $button.hide();
                    return;
                }
                
                $button.prop('disabled', true).addClass('loading');
                
                $.ajax({
                    url: inr99Lms.ajaxUrl,
                    method: 'GET',
                    data: {
                        action: 'inr99_load_more_courses',
                        nonce: inr99Lms.nonce,
                        page: page + 1,
                        ...filterData
                    },
                    success: function(response) {
                        if (response.success && response.data.html) {
                            $container.append(response.data.html);
                            $button.data('page', page + 1);
                            
                            if (page + 1 >= maxPages) {
                                $button.hide();
                            }
                        }
                    },
                    error: function() {
                        alert(inr99Lms.i18n.errorOccurred);
                    },
                    complete: function() {
                        $button.prop('disabled', false).removeClass('loading');
                    }
                });
            });
        },

        initModals: function() {
            // Close modal on backdrop click
            $(document).on('click', '.inr99-modal-backdrop', function() {
                $(this).closest('.inr99-modal').removeClass('active');
            });
            
            // Close modal on escape key
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $('.inr99-modal.active').removeClass('active');
                }
            });
            
            // Close button
            $(document).on('click', '.inr99-modal-close', function() {
                $(this).closest('.inr99-modal').removeClass('active');
            });
        },

        openCertificateModal: function(e) {
            e.preventDefault();
            
            var $button = $(e.target);
            var certificateId = $button.data('certificate-id');
            var certificateTitle = $button.data('certificate-title');
            var certificateUrl = $button.data('certificate-url');
            
            var modalHtml = `
                <div class="inr99-modal inr99-certificate-modal active">
                    <div class="inr99-modal-backdrop"></div>
                    <div class="inr99-modal-content">
                        <button class="inr99-modal-close">&times;</button>
                        <h3>${certificateTitle}</h3>
                        <div class="inr99-certificate-preview">
                            <iframe src="${certificateUrl}" frameborder="0" width="100%" height="500"></iframe>
                        </div>
                        <div class="inr99-modal-actions">
                            <a href="${certificateUrl}" target="_blank" class="inr99-btn inr99-btn-primary">
                                ${inr99Lms.i18n.viewFullscreen}
                            </a>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
        },

        toggleAuthForm: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var targetForm = $button.data('target');
            
            $('.inr99-auth-form').hide();
            $(targetForm).show();
            
            // Update toggle links
            $('.inr99-toggle-auth').show();
            $button.hide();
        },

        checkPasswordStrength: function(e) {
            var $input = $(e.target);
            var password = $input.val();
            var $meter = $input.closest('.inr99-form-group').find('.inr99-password-meter');
            var $strengthText = $input.closest('.inr99-form-group').find('.inr99-strength-text');
            
            var strength = 0;
            
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            var classes = ['weak', 'fair', 'good', 'strong'];
            var texts = [inr99Lms.i18n.passwordWeak, inr99Lms.i18n.passwordFair, inr99Lms.i18n.passwordGood, inr99Lms.i18n.passwordStrong];
            
            var level = Math.min(strength - 1, 3);
            if (password.length === 0) level = -1;
            
            $meter.removeClass('weak fair good strong');
            if (level >= 0) {
                $meter.addClass(classes[level]);
                $strengthText.text(texts[level]).show();
            } else {
                $strengthText.hide();
            }
        },

        filterCourses: function(e) {
            var $input = $(this);
            var query = $input.val().toLowerCase();
            
            $('.inr99-course-card, .inr99-course-list-item').each(function() {
                var $card = $(this);
                var title = $card.find('.inr99-course-title').text().toLowerCase();
                var excerpt = $card.find('.inr99-course-excerpt').text().toLowerCase();
                
                if (title.indexOf(query) !== -1 || excerpt.indexOf(query) !== -1) {
                    $card.show();
                } else {
                    $card.hide();
                }
            });
        },

        toggleWishlist: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var courseId = $button.data('course-id');
            
            $.ajax({
                url: inr99Lms.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_toggle_wishlist',
                    nonce: inr99Lms.nonce,
                    course_id: courseId
                },
                success: function(response) {
                    if (response.success) {
                        $button.toggleClass('active');
                        $button.find('svg').toggleClass('filled');
                    } else if (response.data.require_login) {
                        window.location.href = inr99Lms.loginUrl;
                    }
                }
            });
        },

        shareCourse: function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var platform = $button.data('platform');
            var url = encodeURIComponent(window.location.href);
            var title = encodeURIComponent(document.title);
            
            var shareUrls = {
                facebook: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
                twitter: `https://twitter.com/intent/tweet?url=${url}&text=${title}`,
                linkedin: `https://www.linkedin.com/sharing/share-offsite/?url=${url}`,
                whatsapp: `https://wa.me/?text=${title}%20${url}`,
                email: `mailto:?subject=${title}&body=${url}`
            };
            
            if (shareUrls[platform]) {
                window.open(shareUrls[platform], '_blank', 'width=600,height=400');
            }
        }
    };

})(jQuery);
