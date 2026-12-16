<?php
$artistSidebarActive = $artistSidebarActive ?? "";
$artistSidebarName = htmlspecialchars(
    (string) ($artistSidebarName ?? "Artist"),
    ENT_QUOTES,
    "UTF-8"
);
$artistSidebarPhoto = trim((string) ($artistSidebarPhoto ?? ""));
?>
<aside class="sidebar">
    <div>
        <div class="sidebar-brand">
            <a href="galeri.html">
                <span class="brand-name">LUMORA</span>
                <span class="brand-subtitle">Galeri Seni • Artist Workspace</span>
            </a>

            <div class="admin-profile">
                <div class="profile-icon">
                    <?php if ($artistSidebarPhoto !== ""): ?>
                        <img src="<?= htmlspecialchars($artistSidebarPhoto, ENT_QUOTES, "UTF-8") ?>" alt="Foto profil artist">
                    <?php else: ?>
                        <span class="material-symbols-outlined">person</span>
                    <?php endif; ?>
                </div>
                <div class="profile-info">
                    <strong><?= $artistSidebarName ?></strong>
                    <span>Artist</span>
                </div>
                <span class="admin-badge">Artist</span>
            </div>
        </div>

        <div class="sidebar-navigation">
            <p class="navigation-title">Navigasi Artist</p>
            <nav>
                <a href="artist/dashboard_artist.php" class="sidebar-link<?= $artistSidebarActive === "dashboard" ? " active" : "" ?>"<?= $artistSidebarActive === "dashboard" ? ' aria-current="page"' : "" ?>>
                    <span class="material-symbols-outlined">person</span>
                    <span>Profil</span>
                </a>
                <a href="artist/tambah_karya.php" class="sidebar-link<?= $artistSidebarActive === "artworks" ? " active" : "" ?>"<?= $artistSidebarActive === "artworks" ? ' aria-current="page"' : "" ?>>
                    <span class="material-symbols-outlined">palette</span>
                    <span>Kelola Karya</span>
                </a>
                <a href="artist/profil.php" class="sidebar-link<?= $artistSidebarActive === "settings" ? " active" : "" ?>"<?= $artistSidebarActive === "settings" ? ' aria-current="page"' : "" ?>>
                    <span class="material-symbols-outlined">manage_accounts</span>
                    <span>Pengaturan Profil</span>
                </a>
            </nav>
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="archive-status">
            <span class="status-dot"></span>
            <span>Arsip Terbuka</span>
            <small>LUMORA</small>
        </div>
        <a href="galeri.html" class="logout-link">
            <span class="material-symbols-outlined">logout</span>
            Keluar ke Galeri Publik
        </a>
    </div>
</aside>