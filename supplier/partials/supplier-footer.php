                <?php include __DIR__ . '/../../admin/partials/admin-footer.php'; ?>
            </div><!-- .dashboard-content -->
        </main>
    </div><!-- .admin-layout -->

    <script>
    (function() {
        var menuToggle = document.getElementById('menuToggle');
        var sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
        var layout = document.querySelector('.admin-layout');
        var sidebar = document.getElementById('sidebar');

        function setCollapsedPreference(isCollapsed) {
            try {
                localStorage.setItem('supplier_sidebar_collapsed', isCollapsed ? '1' : '0');
                document.cookie = 'supplier_sidebar_collapsed=' + (isCollapsed ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
            } catch(err) {}
        }

        function toggleSidebar(e) {
            if (e) {
                if (typeof e.preventDefault === 'function') e.preventDefault();
                if (typeof e.stopPropagation === 'function') e.stopPropagation();
            }
            if (layout) {
                layout.classList.toggle('sidebar-collapsed');
                if (window.innerWidth >= 992) {
                    var isCollapsed = layout.classList.contains('sidebar-collapsed');
                    setCollapsedPreference(isCollapsed);
                }
            }
        }

        function closeSidebar(e) {
            if (e) {
                if (typeof e.preventDefault === 'function') e.preventDefault();
                if (typeof e.stopPropagation === 'function') e.stopPropagation();
            }
            if (layout) {
                layout.classList.remove('sidebar-collapsed');
                if (window.innerWidth >= 992) {
                    setCollapsedPreference(false);
                }
            }
        }

        // Expose handlers if not already defined
        if (!window.toggleSupplierSidebar) {
            window.toggleSupplierSidebar = toggleSidebar;
        }
        if (!window.closeSupplierSidebar) {
            window.closeSupplierSidebar = closeSidebar;
        }

        // Attach listeners ONLY if inline onclick attributes are missing
        if (menuToggle && !menuToggle.hasAttribute('onclick')) {
            menuToggle.addEventListener('click', toggleSidebar);
        }
        if (sidebarCloseBtn && !sidebarCloseBtn.hasAttribute('onclick')) {
            sidebarCloseBtn.addEventListener('click', closeSidebar);
        }

        // Close when clicking outside sidebar on mobile/tablets (< 992px)
        document.addEventListener('click', function(e) {
            if (layout && layout.classList.contains('sidebar-collapsed') && window.innerWidth < 992) {
                if (sidebar && !sidebar.contains(e.target) && !e.target.closest('#menuToggle') && !e.target.closest('#sidebarCloseBtn')) {
                    layout.classList.remove('sidebar-collapsed');
                }
            }
        });

        // Close on ESC key (mobile drawer only)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && layout && layout.classList.contains('sidebar-collapsed') && window.innerWidth < 992) {
                layout.classList.remove('sidebar-collapsed');
            }
        });

        // On desktop resize, respect the saved preference instead of wiping it
        window.addEventListener('resize', function() {
            if (!layout) return;
            if (window.innerWidth >= 992) {
                var isSaved = localStorage.getItem('supplier_sidebar_collapsed') === '1';
                if (isSaved && !layout.classList.contains('sidebar-collapsed')) {
                    layout.classList.add('sidebar-collapsed');
                } else if (!isSaved && layout.classList.contains('sidebar-collapsed')) {
                    layout.classList.remove('sidebar-collapsed');
                }
            }
        });

        // Preserve sidebar scroll position across navigation
        if (sidebar) {
            try {
                var savedScroll = sessionStorage.getItem('supplier_sidebar_scroll');
                if (savedScroll !== null) {
                    sidebar.scrollTop = parseInt(savedScroll, 10);
                }
                sidebar.querySelectorAll('.nav-item').forEach(function(item) {
                    item.addEventListener('click', function() {
                        sessionStorage.setItem('supplier_sidebar_scroll', sidebar.scrollTop);
                    });
                });
            } catch(err) {}
        }
    })();
    </script>

    <!-- jQuery and DataTables CDN Scripts for Table Search, Filtering & Next/Prev Pagination -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <script>
    (function($) {
        if (!$) return;

        // Suppress DataTables native alert popups for column-count/configuration mismatches
        if ($.fn && $.fn.dataTable) {
            $.fn.dataTable.ext.errMode = 'none';
        }
        if ($.fn && $.fn.DataTable) {
            $.fn.DataTable.ext.errMode = 'none';
        }

        // Universal DataTables Initializer for supplier tables
        $(document).ready(function() {
            $('table.cl-table').each(function() {
                var $tbl = $(this);

                // Skip static or explicitly exempt tables
                if ($tbl.hasClass('no-datatable') || $tbl.hasClass('dataTable')) {
                    return;
                }

                var $theadTh = $tbl.find('thead th');
                var expectedCols = $theadTh.length;
                if (expectedCols === 0) return;

                var $tbody = $tbl.find('tbody');
                if ($tbody.length === 0) return;

                var $tbodyRows = $tbody.find('tr');
                if ($tbodyRows.length === 0) return;

                // If table has ANY colspan or rowspan in tbody (e.g. empty state placeholder message),
                // do NOT initialize DataTables (DataTables tn/18 strictly prohibits tbody colspan/rowspan)
                if ($tbody.find('td[colspan], th[colspan], td[rowspan], th[rowspan]').length > 0) {
                    return;
                }

                // Verify every tbody row has the exact same column count as the thead
                var hasMismatchedCols = false;
                $tbodyRows.each(function() {
                    var cellCount = $(this).children('td, th').length;
                    if (cellCount !== expectedCols) {
                        hasMismatchedCols = true;
                        return false;
                    }
                });

                if (hasMismatchedCols) {
                    console.warn('DataTable skipped: column count mismatch detected on table', $tbl[0]);
                    return;
                }

                try {
                    $tbl.DataTable({
                        pageLength: 10,
                        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                        responsive: true,
                        autoWidth: false,
                        language: {
                            search: '<i class="fas fa-search" style="margin-right:6px; color:var(--cl-gold);"></i>',
                            searchPlaceholder: "Search table records...",
                            lengthMenu: "Show _MENU_ entries",
                            info: "Showing _START_ to _END_ of _TOTAL_ entries",
                            infoEmpty: "Showing 0 to 0 of 0 entries",
                            infoFiltered: "(filtered from _MAX_ total records)",
                            zeroRecords: "No matching records found",
                            paginate: {
                                first: '<i class="fas fa-angle-double-left"></i>',
                                last: '<i class="fas fa-angle-double-right"></i>',
                                previous: '<i class="fas fa-chevron-left"></i> Prev',
                                next: 'Next <i class="fas fa-chevron-right"></i>'
                            }
                        },
                        order: []
                    });
                } catch(err) {
                    console.warn('DataTable init warning:', err);
                }
            });

            // Delegate quick filter buttons click handling
            $(document).on('click', '.table-filter-btn', function(e) {
                e.preventDefault();
                var $btn = $(this);
                var filterVal = $btn.attr('data-filter') || '';
                var $bar = $btn.closest('.supplier-filter-bar');
                $bar.find('.table-filter-btn').removeClass('active');
                $btn.addClass('active');

                // Find associated table
                var $table = $bar.next('.table-responsive').find('table.cl-table');
                if (!$table.length) {
                    $table = $bar.siblings('.table-responsive').find('table.cl-table');
                }
                if (!$table.length) {
                    $table = $('table.cl-table').first();
                }

                if ($table.length && $.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
                    $table.DataTable().search(filterVal).draw();
                }
            });
        });
    })(window.jQuery);
    </script>
</body>
</html>
