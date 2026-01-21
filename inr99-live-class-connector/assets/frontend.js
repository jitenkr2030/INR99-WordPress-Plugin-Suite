/**
 * INR99 Live Class Connector
 *
 * Frontend JavaScript
 *
 * @package INR99\LiveClassConnector
 */

(function() {
    'use strict';

    /**
     * INR99 Live Class Connector Frontend
     */
    const INR99LiveClassConnector = {

        /**
         * Initialize the frontend functionality
         */
        init: function() {
            this.initCountdowns();
            this.initRecordingsGrid();
            this.initFilters();
            this.initPagination();
            this.initReminderForm();
            this.initLayoutToggle();
        },

        /**
         * Initialize countdown timers for upcoming sessions
         */
        initCountdowns: function() {
            const countdowns = document.querySelectorAll('.inr99-countdown');

            if (!countdowns.length) {
                return;
            }

            countdowns.forEach(countdown => {
                const startTime = countdown.getAttribute('data-start-time');
                if (!startTime) {
                    return;
                }

                this.updateCountdown(countdown, startTime);
                setInterval(() => {
                    this.updateCountdown(countdown, startTime);
                }, 1000);
            });
        },

        /**
         * Update countdown display
         *
         * @param {HTMLElement} countdown - Countdown element
         * @param {string} startTime - Session start time
         */
        updateCountdown: function(countdown, startTime) {
            const now = Math.floor(Date.now() / 1000);
            const start = Math.floor(new Date(startTime).getTime() / 1000);

            if (now >= start) {
                countdown.textContent = INR99LiveClassConnector.i18n.startingSoon;
                return;
            }

            const diff = start - now;
            const days = Math.floor(diff / 86400);
            const hours = Math.floor((diff % 86400) / 3600);
            const minutes = Math.floor((diff % 3600) / 60);
            const seconds = Math.floor(diff % 60);

            let text = '';
            if (days > 0) {
                text = INR99LiveClassConnector.sprintf(
                    INR99LiveClassConnector.i18n.daysHoursMinutes,
                    days, hours, minutes
                );
            } else if (hours > 0) {
                text = INR99LiveClassConnector.sprintf(
                    INR99LiveClassConnector.i18n.hoursMinutes,
                    hours, minutes
                );
            } else if (minutes > 0) {
                text = INR99LiveClassConnector.sprintf(
                    INR99LiveClassConnector.i18n.minutes,
                    minutes
                );
            } else {
                text = INR99LiveClassConnector.sprintf(
                    INR99LiveClassConnector.i18n.seconds,
                    seconds
                );
            }

            countdown.textContent = text;
        },

        /**
         * Initialize recordings grid functionality
         */
        initRecordingsGrid: function() {
            const containers = document.querySelectorAll('.inr99-recordings-wrapper');

            if (!containers.length) {
                return;
            }

            containers.forEach(container => {
                this.setupInfiniteScroll(container);
            });
        },

        /**
         * Set up infinite scroll for recordings
         *
         * @param {HTMLElement} container - Recordings container
         */
        setupInfiniteScroll: function(container) {
            const trigger = container.querySelector('.inr99-infinite-scroll-trigger');

            if (!trigger) {
                return;
            }

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const offset = trigger.getAttribute('data-offset');
                        const total = trigger.getAttribute('data-total');

                        if (offset && total && parseInt(offset) < parseInt(total)) {
                            this.loadMoreRecordings(container, parseInt(offset));
                        }
                    }
                });
            }, {
                rootMargin: '100px'
            });

            observer.observe(trigger);
        },

        /**
         * Initialize filter functionality
         */
        initFilters: function() {
            this.setupSearchFilters();
            this.setupCategoryFilters();
            this.setupSortFilters();
        },

        /**
         * Set up search filter functionality
         */
        setupSearchFilters: function() {
            const searchInputs = document.querySelectorAll('.inr99-recordings-search-input');
            const searchBtns = document.querySelectorAll('.inr99-recordings-search-btn');

            searchInputs.forEach((input, index) => {
                input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        const btn = searchBtns[index];
                        if (btn) {
                            btn.click();
                        }
                    }
                });
            });

            searchBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const container = btn.closest('.inr99-recordings-wrapper');
                    const input = container.querySelector('.inr99-recordings-search-input');
                    const searchValue = input ? input.value.trim() : '';

                    this.filterRecordings(container, { search: searchValue });
                });
            });
        },

        /**
         * Set up category filter functionality
         */
        setupCategoryFilters: function() {
            const categorySelects = document.querySelectorAll('.inr99-recordings-category-filter');

            categorySelects.forEach(select => {
                select.addEventListener('change', () => {
                    const container = select.closest('.inr99-recordings-wrapper');
                    const categoryValue = select.value;

                    this.filterRecordings(container, { category: categoryValue });
                });
            });
        },

        /**
         * Set up sort filter functionality
         */
        setupSortFilters: function() {
            const sortSelects = document.querySelectorAll('.inr99-recordings-sort-filter');

            sortSelects.forEach(select => {
                select.addEventListener('change', () => {
                    const container = select.closest('.inr99-recordings-wrapper');
                    const sortValue = select.value;

                    let orderby = 'date';
                    let order = 'DESC';

                    switch (sortValue) {
                        case 'date_asc':
                            orderby = 'date';
                            order = 'ASC';
                            break;
                        case 'views_desc':
                            orderby = 'views';
                            order = 'DESC';
                            break;
                        case 'duration_desc':
                            orderby = 'duration';
                            order = 'DESC';
                            break;
                        case 'duration_asc':
                            orderby = 'duration';
                            order = 'ASC';
                            break;
                        case 'title_asc':
                            orderby = 'title';
                            order = 'ASC';
                            break;
                        case 'title_desc':
                            orderby = 'title';
                            order = 'DESC';
                            break;
                        default:
                            orderby = 'date';
                            order = 'DESC';
                    }

                    this.filterRecordings(container, { orderby, order });
                });
            });
        },

        /**
         * Filter recordings based on criteria
         *
         * @param {HTMLElement} container - Recordings container
         * @param {Object} filters - Filter criteria
         */
        filterRecordings: function(container, filters) {
            const currentOffset = 0;
            const nonce = container.getAttribute('data-nonce');
            const limit = container.getAttribute('data-limit') || 12;

            this.fetchRecordings(container, {
                offset: currentOffset,
                limit: parseInt(limit),
                nonce,
                ...filters
            });
        },

        /**
         * Initialize pagination functionality
         */
        initPagination: function() {
            this.setupLoadMoreButtons();
            this.setupNumberedPagination();
        },

        /**
         * Set up load more button functionality
         */
        setupLoadMoreButtons: function() {
            const loadMoreBtns = document.querySelectorAll('.inr99-load-more-btn');

            loadMoreBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const container = btn.closest('.inr99-recordings-wrapper');
                    const offset = btn.getAttribute('data-offset');
                    const nonce = container.getAttribute('data-nonce');
                    const limit = container.getAttribute('data-limit') || 12;
                    const currentFilters = this.getCurrentFilters(container);

                    btn.classList.add('loading');
                    btn.disabled = true;

                    this.fetchRecordings(container, {
                        offset: parseInt(offset),
                        limit: parseInt(limit),
                        nonce,
                        ...currentFilters
                    }).then(() => {
                        btn.classList.remove('loading');
                        btn.disabled = false;
                    });
                });
            });
        },

        /**
         * Set up numbered pagination functionality
         */
        setupNumberedPagination: function() {
            const paginationLinks = document.querySelectorAll('.inr99-pagination-link');

            paginationLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();

                    const btn = e.target.closest('button, a');
                    if (!btn || btn.classList.contains('inr99-pagination-current')) {
                        return;
                    }

                    const container = btn.closest('.inr99-recordings-wrapper');
                    const offset = btn.getAttribute('data-offset');
                    const nonce = container.getAttribute('data-nonce');
                    const limit = container.getAttribute('data-limit') || 12;
                    const currentFilters = this.getCurrentFilters(container);

                    this.fetchRecordings(container, {
                        offset: parseInt(offset),
                        limit: parseInt(limit),
                        nonce,
                        ...currentFilters
                    }).then(() => {
                        container.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                });
            });
        },

        /**
         * Get current filter values from container
         *
         * @param {HTMLElement} container - Recordings container
         * @returns {Object} Current filter values
         */
        getCurrentFilters: function(container) {
            const filters = {};

            const searchInput = container.querySelector('.inr99-recordings-search-input');
            if (searchInput && searchInput.value.trim()) {
                filters.search = searchInput.value.trim();
            }

            const categorySelect = container.querySelector('.inr99-recordings-category-filter');
            if (categorySelect && categorySelect.value) {
                filters.category = categorySelect.value;
            }

            const sortSelect = container.querySelector('.inr99-recordings-sort-filter');
            if (sortSelect && sortSelect.value) {
                const sortValue = sortSelect.value;
                let orderby = 'date';
                let order = 'DESC';

                switch (sortValue) {
                    case 'date_asc':
                        orderby = 'date';
                        order = 'ASC';
                        break;
                    case 'views_desc':
                        orderby = 'views';
                        order = 'DESC';
                        break;
                    case 'duration_desc':
                        orderby = 'duration';
                        order = 'DESC';
                        break;
                    case 'duration_asc':
                        orderby = 'duration';
                        order = 'ASC';
                        break;
                    case 'title_asc':
                        orderby = 'title';
                        order = 'ASC';
                        break;
                    case 'title_desc':
                        orderby = 'title';
                        order = 'DESC';
                        break;
                }

                filters.orderby = orderby;
                filters.order = order;
            }

            return filters;
        },

        /**
         * Fetch recordings from server
         *
         * @param {HTMLElement} container - Recordings container
         * @param {Object} params - Query parameters
         * @returns {Promise} Fetch promise
         */
        fetchRecordings: function(container, params) {
            const endpoint = inr99Frontend.ajaxurl;
            const action = 'inr99_load_recordings';

            const queryParams = new URLSearchParams({
                action: action,
                nonce: params.nonce || '',
                limit: params.limit || 12,
                offset: params.offset || 0,
                orderby: params.orderby || 'date',
                order: params.order || 'DESC'
            });

            if (params.search) {
                queryParams.append('search', params.search);
            }

            if (params.category) {
                queryParams.append('category', params.category);
            }

            return fetch(endpoint + '?' + queryParams.toString(), {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const listContainer = container.querySelector('.inr99-recordings-list');

                    if (params.offset === 0) {
                        listContainer.innerHTML = data.data.html;
                    } else {
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data.data.html;
                        const newItems = tempDiv.querySelectorAll('.inr99-recording-card');
                        newItems.forEach(item => {
                            listContainer.appendChild(item);
                        });
                    }

                    const paginationContainer = container.querySelector('.inr99-recordings-pagination');
                    if (data.data.pagination) {
                        paginationContainer.innerHTML = data.data.pagination;
                    }

                    if (data.data.total) {
                        container.setAttribute('data-total', data.data.total);
                    }

                    this.setupPaginationForNewItems(container);
                } else {
                    console.error('Error loading recordings:', data.data.message);
                }
            })
            .catch(error => {
                console.error('Error fetching recordings:', error);
            });
        },

        /**
         * Set up pagination for newly loaded items
         *
         * @param {HTMLElement} container - Recordings container
         */
        setupPaginationForNewItems: function(container) {
            const loadMoreBtn = container.querySelector('.inr99-load-more-btn');
            if (loadMoreBtn) {
                const offset = loadMoreBtn.getAttribute('data-offset');
                const total = container.getAttribute('data-total');
                const limit = container.getAttribute('data-limit') || 12;

                if (offset && total && parseInt(offset) >= parseInt(total)) {
                    loadMoreBtn.style.display = 'none';
                }
            }

            const infiniteScrollTrigger = container.querySelector('.inr99-infinite-scroll-trigger');
            if (infiniteScrollTrigger) {
                const offset = infiniteScrollTrigger.getAttribute('data-offset');
                const total = infiniteScrollTrigger.getAttribute('data-total');

                if (offset && total) {
                    infiniteScrollTrigger.setAttribute('data-offset', parseInt(offset) + parseInt(container.getAttribute('data-limit')));
                }
            }
        },

        /**
         * Load more recordings (legacy method)
         *
         * @param {HTMLElement} container - Recordings container
         * @param {number} offset - Offset for pagination
         */
        loadMoreRecordings: function(container, offset) {
            const nonce = container.getAttribute('data-nonce');
            const limit = container.getAttribute('data-limit') || 12;
            const currentFilters = this.getCurrentFilters(container);

            this.fetchRecordings(container, {
                offset: offset,
                limit: parseInt(limit),
                nonce,
                ...currentFilters
            });
        },

        /**
         * Initialize reminder form functionality
         */
        initReminderForm: function() {
            const forms = document.querySelectorAll('.inr99-reminder-form');

            forms.forEach(form => {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.saveReminderSettings(form);
                });
            });
        },

        /**
         * Save reminder settings
         *
         * @param {HTMLElement} form - Reminder form
         */
        saveReminderSettings: function(form) {
            const sessionId = form.getAttribute('data-session-id');
            const emailReminder = form.querySelector('input[name="email_reminder"]').checked;
            const browserReminder = form.querySelector('input[name="browser_reminder"]').checked;
            const nonce = inr99Frontend.nonce;

            const endpoint = inr99Frontend.ajaxurl;
            const data = {
                action: 'inr99_save_reminder',
                nonce: nonce,
                session_id: sessionId,
                email_reminder: emailReminder ? 1 : 0,
                browser_reminder: browserReminder ? 1 : 0
            };

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data).toString()
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.showNotification(form.closest('.inr99-reminder-settings'), 'Reminder preferences saved!', 'success');
                } else {
                    this.showNotification(form.closest('.inr99-reminder-settings'), 'Error saving preferences. Please try again.', 'error');
                }
            })
            .catch(error => {
                console.error('Error saving reminder:', error);
                this.showNotification(form.closest('.inr99-reminder-settings'), 'Error saving preferences. Please try again.', 'error');
            });
        },

        /**
         * Initialize layout toggle functionality
         */
        initLayoutToggle: function() {
            const toggleBtns = document.querySelectorAll('.inr99-layout-toggle');

            toggleBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const container = btn.closest('.inr99-recordings-wrapper');
                    const layout = btn.getAttribute('data-layout');
                    const listContainer = container.querySelector('.inr99-recordings-list');

                    // Update toggle buttons
                    toggleBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    // Update list container layout class
                    listContainer.classList.remove('inr99-layout-grid', 'inr99-layout-list');
                    listContainer.classList.add('inr99-layout-' + layout);

                    // Save preference
                    this.saveLayoutPreference(layout);
                });
            });
        },

        /**
         * Save layout preference to localStorage
         *
         * @param {string} layout - Layout type (grid/list)
         */
        saveLayoutPreference: function(layout) {
            try {
                localStorage.setItem('inr99_recordings_layout', layout);
            } catch (e) {
                // localStorage not available
            }
        },

        /**
         * Get layout preference from localStorage
         *
         * @returns {string} Layout type
         */
        getLayoutPreference: function() {
            try {
                return localStorage.getItem('inr99_recordings_layout') || 'grid';
            } catch (e) {
                return 'grid';
            }
        },

        /**
         * Show notification message
         *
         * @param {HTMLElement} container - Container element
         * @param {string} message - Message to display
         * @param {string} type - Message type (success/error)
         */
        showNotification: function(container, message, type) {
            let notification = container.querySelector('.inr99-notification');

            if (!notification) {
                notification = document.createElement('div');
                notification.className = 'inr99-notification';
                notification.style.cssText = 'position: fixed; top: 20px; right: 20px; padding: 12px 24px; border-radius: 8px; z-index: 9999; font-size: 14px; font-weight: 500; animation: inr99-slide-in 0.3s ease;';
                container.appendChild(notification);
            }

            notification.textContent = message;

            if (type === 'success') {
                notification.style.backgroundColor = '#10b981';
                notification.style.color = '#ffffff';
            } else {
                notification.style.backgroundColor = '#ef4444';
                notification.style.color = '#ffffff';
            }

            notification.style.display = 'block';

            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        },

        /**
         * Sprintf-like function
         *
         * @param {string} format - Format string
         * @param {...any} args - Arguments
         * @returns {string} Formatted string
         */
        sprintf: function(format) {
            const args = Array.prototype.slice.call(arguments, 1);
            return format.replace(/%(\d+)\$s/g, function(match, number) {
                return typeof args[number - 1] !== 'undefined' ? args[number - 1] : match;
            });
        },

        /**
         * Internationalized strings
         */
        i18n: {
            startingSoon: 'Starting soon',
            daysHoursMinutes: '%1$d days, %2$d hours, %3$d minutes',
            hoursMinutes: '%1$d hours, %2$d minutes',
            minutes: '%d minutes',
            seconds: '%d seconds'
        }
    };

    /**
     * Initialize on DOM ready
     */
    document.addEventListener('DOMContentLoaded', function() {
        INR99LiveClassConnector.init();
    });

    /**
     * Make available globally
     */
    window.INR99LiveClassConnector = INR99LiveClassConnector;

})();
