            </main>
            <footer class="app-footer no-print" style="padding:18px 24px;border-top:1px solid rgba(255,255,255,0.07);background:rgba(11,19,38,0.5);font-size:12.5px;color:#64748b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>&copy; <?= date('Y') ?> <strong>Sistem Informasi Manajemen UKM Olahraga</strong> &bull; Politeknik Negeri Lampung</div>
                <div>PHP Native &bull; MySQL &bull; Polinela Sport Hub</div>
            </footer>
        </div>
    </div>

    <!-- Script Interaksi Navigasi Mobile & Sidebar -->
    <script>
    (function() {
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const closeBtn  = document.getElementById('sidebarCloseBtn');
        const sidebar   = document.getElementById('appSidebar');
        const backdrop  = document.getElementById('sidebarBackdrop');

        function openSidebar() {
            if (sidebar) sidebar.classList.add('open');
            if (backdrop) backdrop.classList.add('show');
        }

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('show');
        }

        if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (backdrop) backdrop.addEventListener('click', closeSidebar);
    })();
    </script>
</body>
</html>
