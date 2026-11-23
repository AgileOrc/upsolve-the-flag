<?php

session_start();

// if (!isset($_SESSION['userID'])) {
//     header('Location: loginPage.php');
//     exit();
// }


?>


<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Upsolve the Flag</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel='stylesheet' href='../assets/style.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="d-flex flex-column min-vh-100">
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
                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-dashboard active" href="dashboardPage.php" aria-current="page">
                                <i class="bi bi-grid"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-scoreboard" href="scoreboardPage.php">
                                <i class="bi bi-graph-up"></i>
                                <span>Scoreboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-history" href="submissionHistoryPage.php">
                                <i class="bi bi-clock-history"></i> 
                                <span>Submission History</span>
                            </a>
                        </li>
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

                            <a href="logoutPage.php" class="sb-profile-item sb-profile-signout" role="menuitem">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Sign Out</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <?php
    
    $events = [
        ['id' => 1, 'name' => 'Hacktrace Independence Day Competition 2024', 'img' => 'Hacktrace Independence Day Competition 2024.png', 'players' => 272, 'year' => 2024, 'start' => 'Mon, 08 Jun 2024, 09:00 GMT+07:00', 'end' => 'Mon, 15 Jun 2024, 09:00 GMT+07:00'],
        ['id' => 2, 'name' => 'Hacktrace Independence Day Competition 2025', 'img' => 'Hacktrace Independence Day Competition 2025.png', 'players' => 272, 'year' => 2025, 'start' => 'Fri, 15 Aug 2025, 08:00 GMT+07:00', 'end' => 'Sun, 22 Aug 2025, 08:00 GMT+07:00'],
        ['id' => 3, 'name' => 'COMPFEST 18', 'img' => 'COMPFEST 18.png', 'players' => 272, 'year' => 2026, 'start' => 'Sat, 29 Aug 2026, 23:59 WIB', 'end' => 'Sat, 5 Sep 2026, 23:59 WIB'],
    ];
    $h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    ?>

    <main class="db-page container flex-grow-1 py-4">
        <!-- Toolbar -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg">
                <label class="db-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="dbSearch" placeholder="Find events name..." aria-label="Cari nama event">
                </label>
            </div>
            <div class="col-6 col-lg-auto">
                <select id="dbSortPop" class="form-select db-select" aria-label="Urutkan berdasarkan popularitas">
                    <option value="">Sort by popularity</option>
                    <option value="desc">Most players</option>
                    <option value="asc">Fewest players</option>
                </select>
            </div>
            <div class="col-6 col-lg-auto">
                <select id="dbSortYear" class="form-select db-select" aria-label="Urutkan berdasarkan tahun">
                    <option value="">Sort by year</option>
                    <option value="desc">Newest first</option>
                    <option value="asc">Oldest first</option>
                </select>
            </div>
        </div>

        <!-- Event cards -->
        <div class="row g-4" id="dbList">
            <?php foreach ($events as $i => $e): ?>
                <div class="col-12 col-md-6 col-xl-4 db-item"
                     data-index="<?= $i ?>"
                     data-name="<?= $h(strtolower($e['name'])) ?>"
                     data-players="<?= (int)$e['players'] ?>"
                     data-year="<?= (int)$e['year'] ?>">
                    <article class="db-card">
                        <div class="db-thumb">
                            <img src="../assets/<?= rawurlencode($e['img']) ?>" alt="<?= $h($e['name']) ?>">
                            <span class="db-players"><i class="bi bi-people"></i> <?= (int)$e['players'] ?> players joined</span>
                        </div>

                        <h2 class="db-title"><?= $h($e['name']) ?></h2>

                        <div class="db-row">
                            <span class="db-ico db-ico-start"><i class="bi bi-calendar-check"></i></span>
                            <div><strong>Starts</strong><small><?= $h($e['start']) ?></small></div>
                        </div>
                        <div class="db-row">
                            <span class="db-ico db-ico-end"><i class="bi bi-calendar-x"></i></span>
                            <div><strong>Ends</strong><small><?= $h($e['end']) ?></small></div>
                        </div>

                        <div class="db-actions">
                            <a href="eventPage.php?id=<?= (int)$e['id'] ?>" class="btn db-btn db-btn-primary">
                                View Details <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                            <a href="writeupPage.php?id=<?= (int)$e['id'] ?>" class="btn db-btn db-btn-outline">
                                View Write Up <i class="bi bi-file-earmark-text"></i>
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <p id="dbEmpty" class="text-center db-muted py-5 d-none">Tidak ada event yang cocok. Coba kata kunci lain.</p>
    </main>

    <!-- Footer -->
    <footer class="py-2 mt-auto border-top border-secondary border-opacity-25" style="background-color: #1E293B;">
        <div class="container">
            <p class="text-secondary small mb-0">
                &copy; 2026 Upsolve the Flag. All rights reserved.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
     <script>
    (function () {
        const list = document.getElementById('dbList');
        const items = Array.from(list.querySelectorAll('.db-item'));
        const q = document.getElementById('dbSearch');
        const sortPop = document.getElementById('dbSortPop');
        const sortYear = document.getElementById('dbSortYear');
        const empty = document.getElementById('dbEmpty');

        function apply() {
            const term = q.value.trim().toLowerCase();
            let shown = 0;
            items.forEach(el => {
                const ok = el.dataset.name.includes(term);
                el.classList.toggle('d-none', !ok);
                if (ok) shown++;
            });

            const sorted = items.slice();
            if (sortYear.value) {
                sorted.sort((a, b) => sortYear.value === 'asc' ? a.dataset.year - b.dataset.year : b.dataset.year - a.dataset.year);
            } else if (sortPop.value) {
                sorted.sort((a, b) => sortPop.value === 'asc' ? a.dataset.players - b.dataset.players : b.dataset.players - a.dataset.players);
            } else {
                sorted.sort((a, b) => a.dataset.index - b.dataset.index);
            }
            sorted.forEach(el => list.appendChild(el));
            empty.classList.toggle('d-none', shown > 0);
        }

        q.addEventListener('input', apply);
        sortPop.addEventListener('change', () => { if (sortPop.value) sortYear.value = ''; apply(); });
        sortYear.addEventListener('change', () => { if (sortYear.value) sortPop.value = ''; apply(); });
    })();
    </script>
</body>
</html>