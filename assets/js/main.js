/**
 * Main JavaScript
 * Market Vendor Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // ===== Sidebar Toggle =====
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar(show) {
        if (window.innerWidth < 992) {
            if (show === undefined) {
                sidebar.classList.toggle('show');
                sidebarOverlay.classList.toggle('show');
            } else if (show) {
                sidebar.classList.add('show');
                sidebarOverlay.classList.add('show');
            } else {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            }
        }
    }

    sidebarToggle?.addEventListener('click', () => toggleSidebar());
    sidebarClose?.addEventListener('click', () => toggleSidebar(false));
    sidebarOverlay?.addEventListener('click', () => toggleSidebar(false));

    // Close sidebar on nav link click (mobile)
    document.querySelectorAll('.sidebar .nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) toggleSidebar(false);
        });
    });

    // ===== Auto-dismiss Alerts =====
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert?.getInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ===== DataTables Initialization =====
    if (typeof $.fn !== 'undefined' && $.fn.DataTable) {
        document.querySelectorAll('.table:not(.no-datatable)').forEach(table => {
            // Only init if not already a DataTable and has more than 10 rows
            if (!table.id && table.querySelectorAll('tbody tr').length > 10) {
                $(table).DataTable({
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    language: {
                        search: '<i class="bi bi-search"></i>',
                        searchPlaceholder: 'Search table...',
                        lengthMenu: '_MENU_ per page',
                        info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                        infoEmpty: 'No entries',
                        infoFiltered: '(filtered from _MAX_)',
                    },
                    dom: '<"row g-2 mb-2"<"col-sm-6"l><"col-sm-6"f>>rt<"row g-2 mt-2"<"col-sm-6"i><"col-sm-6"p>>',
                });
            }
        });
    }

    // ===== Notification Badge Refresh =====
    function refreshNotificationBadge() {
        const baseUrl = window.BASE_URL || '/market-management-system';
        fetch(baseUrl + '/notifications/get_notifications.php?action=count')
            .then(r => r.json())
            .then(data => {
                const badge = document.getElementById('notifBadge');
                if (data.count > 0) {
                    if (!badge) {
                        const btn = document.querySelector('.notification-btn');
                        if (btn) {
                            const span = document.createElement('span');
                            span.id = 'notifBadge';
                            span.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                            span.textContent = data.count;
                            btn.appendChild(span);
                        }
                    } else {
                        badge.textContent = data.count;
                    }
                } else if (badge) {
                    badge.remove();
                }
            })
            .catch(() => {});
    }

    // Refresh notifications every 60 seconds
    refreshNotificationBadge();
    setInterval(refreshNotificationBadge, 60000);

    // ===== Mark All Notifications Read =====
    document.getElementById('markAllRead')?.addEventListener('click', function(e) {
        e.preventDefault();
        const baseUrl = window.BASE_URL || '/market-management-system';
        fetch(baseUrl + '/notifications/get_notifications.php?action=mark_read')
            .then(r => r.json())
            .then(() => {
                const badge = document.getElementById('notifBadge');
                if (badge) badge.remove();
                document.querySelectorAll('#notificationList .dropdown-item').forEach(item => {
                    item.classList.remove('bg-light');
                });
            });
    });

    // ===== Form Validation =====
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            this.classList.add('was-validated');
        });
    });

    // ===== Confirm Dialogs =====
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.getAttribute('data-confirm') || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // ===== Select All Checkbox (for batch operations) =====
    document.getElementById('selectAll')?.addEventListener('change', function() {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
    });

    // ===== Live Search Navigation with Debounce =====
    const ajaxSearchInput = document.querySelector('.search-input');
    let searchTimeout;

    if (ajaxSearchInput) {
        const baseUrl = window.BASE_URL || '/market-management-system';

        // Navigate to search results on Enter key
        ajaxSearchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = this.value.trim();
                if (query.length > 0) {
                    window.location.href = baseUrl + '/search.php?q=' + encodeURIComponent(query);
                }
            }
        });

        // Live quick search dropdown on non-search pages
        if (!window.location.pathname.includes('search.php')) {
            const searchForm = ajaxSearchInput.closest('form');
            const resultsDiv = document.createElement('div');
            resultsDiv.className = 'ajax-search-results position-absolute bg-white shadow-sm rounded border mt-1';
            resultsDiv.style.cssText = 'z-index: 1060; width: 100%; max-height: 350px; overflow-y: auto; display: none; font-size: 13px;';
            searchForm?.style.setProperty('position', 'relative');
            searchForm?.appendChild(resultsDiv);

            ajaxSearchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    resultsDiv.style.display = 'none';
                    return;
                }

                searchTimeout = setTimeout(() => {
                    // Fetch search results via AJAX
                    fetch(baseUrl + '/search.php?q=' + encodeURIComponent(query) + '&ajax=1')
                        .then(r => r.text())
                        .then(html => {
                            // Parse the response to extract vendor/stall names
                            // Simple approach: show mini results popup
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = html;

                            // Extract result count from the page
                            const infoText = tempDiv.querySelector('.text-muted small');
                            const resultCount = infoText ? infoText.textContent.trim() : 'Results found';

                            // Build quick results
                            resultsDiv.innerHTML = '<div class="p-2 border-bottom fw-bold small text-muted">' + resultCount + '</div>' +
                                '<a href="' + baseUrl + '/search.php?q=' + encodeURIComponent(query) + '" class="d-block p-2 text-decoration-none text-primary small hover-bg-light">' +
                                '<i class="bi bi-search me-1"></i> View all results &raquo;</a>';
                            resultsDiv.style.display = 'block';
                        })
                        .catch(() => {});
                }, 500);
            });

            // Hide results when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchForm?.contains(e.target)) {
                    resultsDiv.style.display = 'none';
                }
            });
        }
    }

    console.log('MVMS: System initialized successfully');
});
