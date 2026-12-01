<?php

$activePage = $activePage ?? '';

$navItems = [
    'dashboard'  => ['href' => 'dashboardPage.php',         'icon' => 'bi-grid',          'label' => 'Dashboard',          'class' => 'sb-nav-dashboard'],
    'scoreboard' => ['href' => 'scoreboardPage.php',        'icon' => 'bi-graph-up',      'label' => 'Scoreboard',         'class' => 'sb-nav-scoreboard'],
    'history'    => ['href' => 'submissionHistoryPage.php', 'icon' => 'bi-clock-history', 'label' => 'Submission History', 'class' => 'sb-nav-history'],
];
?>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container">

        <!-- Logo and Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2 text-white text-decoration-none" href="landingPage.php">
            <div class="logo-box">
                <i class="bi bi-flag-fill text"></i>
            </div>

            <div class="d-flex flex-column">
                <div class="brand-title">UPSOLVE</div>
                <div class="brand-subtitle">THE FLAG</div>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list text-white fs-2"></i>
        </button>

        <!-- Menu -->
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto gap-lg-4">
                <?php foreach ($navItems as $key => $item): ?>
                    <?php $isActive = $key === $activePage; ?>
                    <li class="nav-item">
                        <a class="nav-link sb-link <?= $item['class'] ?><?= $isActive ? ' active' : '' ?>" href="<?= $item['href'] ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= $item['icon'] ?>"></i>
                            <span><?= $item['label'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Profile -->
            <div class="sb-profile-wrap position-relative" id="profileDropdownWrap">
                <button
                    type="button"
                    class="sb-profile"
                    id="profileTrigger"
                    aria-label="Profile menu"
                    aria-expanded="false"
                    aria-controls="profileDropdownMenu"
                >
                    <img
                        src="../assets/profile logo.png"
                        alt="Profile"
                        class="sb-profile-icon"
                    >
                </button>

                <div class="sb-profile-menu" id="profileDropdownMenu" role="menu" aria-labelledby="profileTrigger" hidden>
                    <a href="profilePage.php" class="sb-profile-item" role="menuitem">
                        <i class="bi bi-gear"></i>
                        <span>My Profile</span>
                    </a>

                    <a href="teamsPage.php" class="sb-profile-item" role="menuitem">
                        <i class="bi bi-people"></i>
                        <span>My Teams</span>
                    </a>

                    <div class="sb-profile-divider"></div>

                    <button type="button" id="logoutBtn" class="sb-profile-item sb-profile-signout w-100 border-0 bg-transparent" role="menuitem">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Sign Out</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</nav>

<script>
// Profile dropdown open/close
(() => {
    const trigger = document.getElementById('profileTrigger');
    const menu = document.getElementById('profileDropdownMenu');
    const wrap = document.getElementById('profileDropdownWrap');

    function setOpen(open) {
        menu.hidden = !open;
        menu.classList.toggle('is-open', open);
        trigger.setAttribute('aria-expanded', String(open));
    }

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        setOpen(menu.hidden);
    });

    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) setOpen(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setOpen(false);
    });

    // Sign Out -> POST /api/logout (AthnController::logout), then back to login
    document.getElementById('logoutBtn').addEventListener('click', async () => {
        try {
            await fetch('http://localhost:8000/api/logout', {
                method: 'POST',
                credentials: 'include', // send the session cookie
            });
        } finally {
            window.location.href = 'loginPage.php';
        }
    });
})();
</script>
