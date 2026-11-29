<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? htmlspecialchars($title) . ' — ' : '' ?>Dashboard Ekonomi Daerah <?= htmlspecialchars($nama_wilayah ?? 'Kabupaten Banyuwangi') ?></title>
    <link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg') ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= base_url('assets/img/favicon-48.png') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('assets/img/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/img/favicon-192.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/favicon-192.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=' . (file_exists(FCPATH . 'assets/css/style.css') ? filemtime(FCPATH . 'assets/css/style.css') : time())) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
    <script>
        const BASE_URL = '<?= rtrim(base_url(), '/') ?>';
        const SITE_URL = '<?= rtrim(site_url(), '/') ?>';
        window.__ACTIVE_REGION_CODE__ = <?= json_encode($active_kode_wilayah ?? '35.10') ?>;
        window.__ACTIVE_REGION_NAME__ = <?= json_encode($nama_wilayah ?? 'Kabupaten Banyuwangi') ?>;

        function confirmLogout(event, targetUrl) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            const destination = targetUrl || `${SITE_URL}/logout`;
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Konfirmasi Keluar',
                    html: 'Apakah Anda yakin ingin keluar dari sistem <strong>Dashboard Ekonomi Daerah</strong>?',
                    icon: 'question',
                    showCancelButton: true,
                    showDenyButton: false,
                    showCloseButton: false,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Keluar',
                    cancelButtonText: 'Tidak',
                    reverseButtons: false,
                    focusCancel: false
                }).then(result => {
                    if (result && result.isConfirmed) {
                        window.location.href = destination;
                    }
                });
            } else {
                if (confirm('Apakah Anda yakin ingin keluar dari sistem Dashboard Ekonomi Daerah?')) {
                    window.location.href = destination;
                }
            }
            return false;
        }
        window.confirmLogout = confirmLogout;
    </script>
</head>
<body>
<div id="app-progress-bar" class="app-progress-bar"></div>

<div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-head">
            <a href="<?= site_url() ?>" class="logo" title="Dashboard Ekonomi Daerah">
                <img src="<?= base_url('assets/img/logo_white.png') ?>" alt="Dashboard Ekonomi Daerah" class="logo-icon">
                <div class="logo-text">
                    <strong>Dashboard</strong>
                    <small>Ekonomi Daerah</small>
                </div>
            </a>
        </div>

        <div class="region-chip" title="Wilayah Aktif: <?= htmlspecialchars($nama_wilayah ?? 'Kabupaten Banyuwangi') ?>">
            <span class="crest crest-logo">
                <img src="<?= get_logo_pemda_url($active_kode_wilayah ?? $nama_wilayah ?? '35.10') ?>" alt="Logo <?= htmlspecialchars($nama_wilayah ?? 'Kabupaten Banyuwangi') ?>" class="region-crest-img">
            </span>
            <div>
                <small>Wilayah aktif</small>
                <strong><?= htmlspecialchars($nama_wilayah ?? 'Kab. Banyuwangi') ?></strong>
            </div>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
        </div>

        <nav>
            <div class="nav-label"><?= !empty($is_admin) ? 'PENGELOLAAN SISTEM' : 'PUBLIC DASHBOARD' ?></div>
            
            <?php if (!empty($is_admin)): ?>
                <?php
                $uLevel = (int)($user['level'] ?? 1);
                $allowedMenusByLevel = array(
                    1 => array('admin', 'database', 'input', 'validation', 'catalog', 'ews_admin', 'forecast_admin', 'users'),
                    2 => array('admin', 'database', 'validation', 'catalog', 'ews_admin', 'forecast_admin'),
                    3 => array('admin', 'database', 'input', 'validation', 'catalog'),
                    4 => array('admin', 'database', 'validation', 'catalog', 'ews_admin')
                );
                $allowedList = $allowedMenusByLevel[$uLevel] ?? $allowedMenusByLevel[1];
                ?>

                <!-- Dashboard Admin -->
                <?php if (in_array('admin', $allowedList)): ?>
                    <a href="<?= site_url('admin') ?>" class="nav-item <?= ($active_page === 'admin') ? 'active' : '' ?>" title="Dashboard Admin">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Dashboard Admin</span>
                    </a>
                <?php endif; ?>

                <!-- Database Ekonomi with Submenu (Import Data & Validasi Data) -->
                <?php if (in_array('database', $allowedList)): ?>
                    <?php 
                    $isDbGroup = in_array($active_page, array('database', 'input', 'validation'));
                    $hasDbSubmenus = in_array('input', $allowedList) || in_array('validation', $allowedList);
                    ?>
                    <div class="nav-group <?= $isDbGroup ? 'has-active' : '' ?>">
                        <a href="<?= site_url('database') ?>" class="nav-item <?= ($active_page === 'database') ? 'active' : '' ?>" title="Database Ekonomi">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/></svg>
                            <span>Database Ekonomi</span>
                            <?php if ($hasDbSubmenus): ?>
                                <svg class="nav-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                            <?php endif; ?>
                        </a>
                        <?php if ($hasDbSubmenus): ?>
                            <div class="nav-submenu">
                                <?php if (in_array('input', $allowedList)): ?>
                                    <a href="<?= site_url('input') ?>" class="nav-sub-item <?= ($active_page === 'input') ? 'active' : '' ?>" title="Import Data CSV">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></svg>
                                        <span>Import Data CSV</span>
                                    </a>
                                <?php endif; ?>
                                <?php if (in_array('validation', $allowedList)): ?>
                                    <a href="<?= site_url('validation') ?>" class="nav-sub-item <?= ($active_page === 'validation') ? 'active' : '' ?>" title="Validasi Data">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                                        <span>Validasi Data</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Katalog Indikator -->
                <?php if (in_array('catalog', $allowedList)): ?>
                    <a href="<?= site_url('catalog') ?>" class="nav-item <?= ($active_page === 'catalog') ? 'active' : '' ?>" title="Katalog Indikator">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h9l5 5v15H6V2Z"/><path d="M14 2v6h6M9 13h8M9 17h8"/></svg>
                        <span>Katalog Indikator</span>
                    </a>
                <?php endif; ?>

                <!-- Manajemen EWS -->
                <?php if (in_array('ews_admin', $allowedList)): ?>
                    <a href="<?= site_url('ews_admin') ?>" class="nav-item <?= ($active_page === 'ews_admin') ? 'active' : '' ?>" title="Manajemen EWS">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="M12 8v5M12 17h.01"/></svg>
                        <span>Manajemen EWS</span>
                    </a>
                <?php endif; ?>

                <!-- Konfigurasi Proyeksi -->
                <?php if (in_array('forecast_admin', $allowedList)): ?>
                    <a href="<?= site_url('forecast_admin') ?>" class="nav-item <?= ($active_page === 'forecast_admin') ? 'active' : '' ?>" title="Konfigurasi Proyeksi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17 9 11l4 4 8-9"/><path d="M15 6h6v6"/></svg>
                        <span>Konfigurasi Proyeksi</span>
                    </a>
                <?php endif; ?>

                <!-- Pengguna & Level -->
                <?php if (in_array('users', $allowedList)): ?>
                    <a href="<?= site_url('users') ?>" class="nav-item <?= ($active_page === 'users') ? 'active' : '' ?>" title="Pengguna & Level">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Pengguna & Level</span>
                    </a>
                <?php endif; ?>

            <?php else: ?>
                <!-- PUBLIC MENUS -->
                <a href="<?= site_url('beranda') ?>" class="nav-item <?= ($active_page === 'beranda') ? 'active' : '' ?>" title="Beranda">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Beranda</span>
                </a>

                <!-- Analisis Ekonomi with Submenu (Perbandingan Daerah) -->
                <?php
                $isPerbandinganActive = ($active_page === 'perbandingan_daerah' || $this->uri->segment(1) === 'perbandingan_daerah');
                $isAnalisisGroupActive = ($active_page === 'analisis_ekonomi' || $isPerbandinganActive);
                ?>
                <div class="nav-group <?= $isAnalisisGroupActive ? 'has-active' : '' ?>">
                    <a href="<?= site_url('analisis_ekonomi') ?>" class="nav-item <?= ($active_page === 'analisis_ekonomi' && !$isPerbandinganActive) ? 'active' : '' ?>" title="Analisis Ekonomi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>
                        <span>Analisis Ekonomi</span>
                        <svg class="nav-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                    <div class="nav-submenu">
                        <a href="<?= site_url('perbandingan_daerah') ?>" class="nav-sub-item <?= $isPerbandinganActive ? 'active' : '' ?>" title="Perbandingan Antar Daerah">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Perbandingan Daerah</span>
                        </a>
                    </div>
                </div>

                <a href="<?= site_url('peta_ekonomi') ?>" class="nav-item <?= ($active_page === 'peta_ekonomi') ? 'active' : '' ?>" title="Peta Ekonomi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 6 5-3 8 3 5-3v15l-5 3-8-3-5 3V6Z"/><path d="M8 3v15M16 6v15"/></svg>
                    <span>Peta Ekonomi</span>
                </a>

                <a href="<?= site_url('prospek_ekonomi') ?>" class="nav-item <?= ($active_page === 'prospek_ekonomi') ? 'active' : '' ?>" title="Prospek Ekonomi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17 9 11l4 4 8-9"/><path d="M15 6h6v6"/></svg>
                    <span>Prospek Ekonomi</span>
                </a>

                <a href="<?= site_url('early_warning') ?>" class="nav-item <?= ($active_page === 'early_warning') ? 'active' : '' ?>" title="Early Warning">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="M12 8v5M12 17h.01"/></svg>
                    <span>Early Warning</span>
                </a>

                <a href="<?= site_url('economic_insight') ?>" class="nav-item <?= ($active_page === 'economic_insight') ? 'active' : '' ?>" title="Economic Insight">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M8.5 15a7 7 0 1 1 7 0c-.9.7-1.3 1.5-1.5 2h-4c-.2-.5-.6-1.3-1.5-2Z"/></svg>
                    <span>Economic Insight</span>
                </a>

                <a href="<?= site_url('laporan_ekonomi') ?>" class="nav-item <?= ($active_page === 'laporan_ekonomi') ? 'active' : '' ?>" title="Laporan Ekonomi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h9l5 5v15H6V2Z"/><path d="M14 2v6h6M9 13h8M9 17h8"/></svg>
                    <span>Laporan Ekonomi</span>
                </a>
            <?php endif; ?>

            <!-- TOMBOL AKUN / LOGOUT -->
            <div class="sidebar-auth-group">
                <?php if (!empty($user)): ?>
                    <?php if (empty($is_admin)): ?>
                        <a href="<?= site_url('admin') ?>" class="nav-item nav-switch-item" title="Pengelolaan Sistem">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                            <span>Pengelolaan Sistem</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= site_url('beranda') ?>" class="nav-item nav-switch-item" title="Dashboard Publik">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span>Dashboard Publik</span>
                        </a>
                    <?php endif; ?>

                    <a href="<?= site_url('logout') ?>" class="nav-item logout-nav-item" title="Keluar (Logout)" onclick="return confirmLogout(event, this.href);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Keluar (Logout)</span>
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('akun') ?>" class="nav-item login-nav-item" title="Masuk (Login)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        <span>Masuk (Login)</span>
                    </a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="sidebar-bottom">
            <div class="data-status">
                <span class="pulse"></span>
                <div>
                    <strong>Dashboard</strong>
                    <small>Ekonomi Daerah</small>
                </div>
            </div>
        </div>
    </aside>

    <div class="sidebar-scrim" id="sidebar-scrim"></div>

    <!-- MAIN SHELL -->
    <div class="main-shell">
        <header class="topbar">
            <div class="topbar-title">
                <button class="icon-button btn-sidebar-toggle" id="btn-open-sidebar" aria-label="Buka/Tutup Menu" title="Sembunyikan / Tampilkan Sidebar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div>
                    <small><?= !empty($is_admin) ? ('Pusat Pengelolaan Data &bull; ' . htmlspecialchars($nama_wilayah ?? 'Kabupaten Banyuwangi')) : htmlspecialchars($nama_wilayah ?? 'Kabupaten Banyuwangi') ?></small>
                    <strong><?= isset($title) ? htmlspecialchars($title) : 'Perekonomian Daerah' ?></strong>
                </div>
            </div>

            <div class="header-actions">
                <div class="search">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input id="header-search-input" placeholder="Cari indikator, laporan..." autocomplete="off">
                    <kbd>Enter</kbd>
                </div>

                <?php if (!empty($user)): ?>
                    <?php if (!empty($is_admin)): ?>
                        <a href="<?= site_url('beranda') ?>" class="profile" title="Beralih ke Dashboard Publik">
                            <span class="avatar"><?= strtoupper(substr($user['nama_lengkap'] ?? $user['name'] ?? 'AS', 0, 2)) ?></span>
                            <div>
                                <strong><?= htmlspecialchars($user['nama_lengkap'] ?? $user['name'] ?? 'Administrator') ?></strong>
                                <small><?= htmlspecialchars($user['level_label'] ?? $user['level'] ?? 'Level 1') ?> &bull; Ke Publik</small>
                            </div>
                        </a>
                    <?php else: ?>
                        <a href="<?= site_url('admin') ?>" class="profile" title="Masuk ke Pengelolaan Sistem">
                            <span class="avatar"><?= strtoupper(substr($user['nama_lengkap'] ?? $user['name'] ?? 'US', 0, 2)) ?></span>
                            <div>
                                <strong><?= htmlspecialchars($user['nama_lengkap'] ?? $user['name'] ?? 'Pengguna') ?></strong>
                                <small><?= htmlspecialchars($user['level_label'] ?? ('Level ' . ($user['level'] ?? 3))) ?> &bull; Ke Admin</small>
                            </div>
                        </a>
                    <?php endif; ?>

                    <a href="<?= site_url('logout') ?>" class="button button-danger-outline" title="Keluar dari Sistem" onclick="return confirmLogout(event, this.href);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Keluar</span>
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('akun') ?>" class="button primary" title="Masuk ke Akun">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        <span>Masuk (Login)</span>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <main id="main-content">

