/* ==========================================================================
   WALL MART ERP / POS - GLOBAL MOBILE RESPONSIVE ENHANCEMENTS JS
   - Auto-detects custom POS bottom bars & virtual keyboard
   - Wraps unwrapped content tables in .mobile-auto-table-wrap for touch scroll
   - Swipe-left-to-close gesture on Off-Canvas Mobile Drawer
   - Clear button support for Drawer Quick Search
   ========================================================================== */
(function () {
    'use strict';

    function detectCustomMobileBars() {
        if (
            document.querySelector('.m-bottom-app-bar') ||
            document.querySelector('.mobile-pos-bottom-bar')
        ) {
            document.body.classList.add('has-custom-mobile-bar');
        }
    }

    function enhanceMobileTables(root) {
        var container = root || document.querySelector('.app-page-body') || document.body;
        if (!container) return;

        var tables = container.querySelectorAll('table');
        tables.forEach(function (table) {
            // Skip tables already inside responsive or dedicated scroll wrappers
            if (
                table.closest('.table-responsive') ||
                table.closest('.rprod-table-wrap') ||
                table.closest('.sale-table-wrap') ||
                table.closest('.dataTables_scrollBody') ||
                table.closest('.dataTables_scrollHead') ||
                table.closest('.flatpickr-calendar') ||
                table.closest('.no-auto-wrap') ||
                table.classList.contains('no-auto-wrap')
            ) {
                return;
            }

            // Skip hidden print-only blocks
            var parent = table.parentElement;
            if (!parent) return;

            var wrapper = document.createElement('div');
            wrapper.className = 'table-responsive mobile-auto-table-wrap';
            parent.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        });

        updateScrollIndicators(container);
    }

    function updateScrollIndicators(root) {
        var scope = root || document;
        var wraps = scope.querySelectorAll('.table-responsive, .mobile-auto-table-wrap');
        wraps.forEach(function (wrap) {
            var checkScroll = function () {
                var canScroll = wrap.scrollWidth > wrap.clientWidth + 4;
                if (canScroll) {
                    wrap.classList.add('has-x-scroll');
                    var atEnd = wrap.scrollLeft + wrap.clientWidth >= wrap.scrollWidth - 4;
                    wrap.classList.toggle('is-scrolled-end', atEnd);
                } else {
                    wrap.classList.remove('has-x-scroll', 'is-scrolled-end');
                }
            };
            checkScroll();
            if (!wrap.dataset.scrollBound) {
                wrap.dataset.scrollBound = '1';
                wrap.addEventListener('scroll', checkScroll, { passive: true });
            }
        });
    }

    function initDrawerSwipeClose() {
        var drawer = document.getElementById('mobileOffCanvasSidebar');
        var backdrop = document.getElementById('mobileNavBackdrop');
        if (!drawer) return;

        var startX = 0;
        var startY = 0;
        var tracking = false;

        drawer.addEventListener('touchstart', function (e) {
            if (!drawer.classList.contains('is-open') || e.touches.length !== 1) return;
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            tracking = true;
        }, { passive: true });

        drawer.addEventListener('touchend', function (e) {
            if (!tracking || !e.changedTouches || !e.changedTouches.length) return;
            tracking = false;
            var dx = e.changedTouches[0].clientX - startX;
            var dy = Math.abs(e.changedTouches[0].clientY - startY);
            if (dx < -65 && dy < 60) {
                drawer.classList.remove('is-open');
                if (backdrop) backdrop.classList.remove('is-open');
                document.body.classList.remove('mobile-drawer-open');
            }
        }, { passive: true });
    }

    function initDrawerSearchClear() {
        var searchInput = document.getElementById('mDrawerMenuSearch');
        var clearBtn = document.getElementById('mDrawerSearchClear');
        if (!searchInput || !clearBtn) return;

        var syncClearVisibility = function () {
            clearBtn.style.display = searchInput.value.length > 0 ? 'flex' : 'none';
        };

        searchInput.addEventListener('input', syncClearVisibility);
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            syncClearVisibility();
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
            searchInput.focus();
        });
    }

    function initKeyboardDetection() {
        if (!window.visualViewport) return;
        var baselineHeight = window.visualViewport.height;

        window.visualViewport.addEventListener('resize', function () {
            var currentHeight = window.visualViewport.height;
            var active = document.activeElement;
            var isInputFocused = active && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName);

            if (isInputFocused && baselineHeight - currentHeight > 140) {
                document.body.classList.add('keyboard-open');
            } else {
                document.body.classList.remove('keyboard-open');
                if (currentHeight > baselineHeight) {
                    baselineHeight = currentHeight;
                }
            }
        });

        document.addEventListener('focusout', function () {
            setTimeout(function () {
                var active = document.activeElement;
                if (!active || !/^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName)) {
                    document.body.classList.remove('keyboard-open');
                }
            }, 120);
        });
    }

    window.enhanceMobileTables = enhanceMobileTables;

    document.addEventListener('DOMContentLoaded', function () {
        detectCustomMobileBars();
        enhanceMobileTables();
        initDrawerSwipeClose();
        initDrawerSearchClear();
        initKeyboardDetection();

        if (typeof window.jQuery !== 'undefined') {
            var $ = window.jQuery;
            $(document).on('draw.dt shown.bs.modal shown.bs.tab', function () {
                enhanceMobileTables();
            });
        }
    });

    window.addEventListener('resize', function () {
        updateScrollIndicators();
    }, { passive: true });
})();
