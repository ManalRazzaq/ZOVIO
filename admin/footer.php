    </main>

    <footer style="padding: 14px 28px; border-top: 1px solid var(--border); background: var(--bg-surface);">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span style="font-size:0.75rem; color: var(--text-muted);">
                ZOVIO Management Suite &bull; &copy; <?= date('Y') ?>
            </span>
            <span style="font-size:0.75rem; color: var(--text-muted);">
                <i class="bi bi-shield-check me-1" style="color: var(--red);"></i>Secure Admin Session
            </span>
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Mobile sidebar toggle
    var toggleBtn    = document.getElementById('toggleSidebarBtn');
    var sidebar      = document.getElementById('adminSidebar');
    var overlay      = document.getElementById('sidebarOverlay');

    function openSidebar()  { sidebar.classList.add('show'); }
    function closeSidebar() { sidebar.classList.remove('show'); }

    if (toggleBtn) toggleBtn.addEventListener('click', function() {
        sidebar.classList.contains('show') ? closeSidebar() : openSidebar();
    });
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // ── Sidebar Ticker Live Data ──────────────────────────
    function loadTickerStats() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'api/ticker-stats.php', true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState !== 4 || xhr.status !== 200) return;
            try {
                var d = JSON.parse(xhr.responseText);
                if (!d.success) return;

                function setTk(id, val) {
                    var el = document.getElementById(id);
                    if (el) el.textContent = val;
                }

                setTk('tk-orders',       d.total_orders);
                setTk('tk-pending',      d.pending_orders);
                setTk('tk-revenue',      d.revenue_formatted);
                setTk('tk-reservations', d.total_reservations);
                setTk('tk-rating',       d.avg_rating);
                setTk('tk-ai',           d.total_ai_chats);

                // Duplicate track for seamless loop
                var track = document.getElementById('sidebarTicker');
                if (track && !track.dataset.duped) {
                    track.dataset.duped = '1';
                    track.innerHTML += track.innerHTML;
                    // Re-query IDs after duplication — only first set matters
                }
            } catch(e) {}
        };
        xhr.send();
    }

    loadTickerStats();
    // Refresh every 60 seconds
    setInterval(loadTickerStats, 60000);
</script>
</body>
</html>
