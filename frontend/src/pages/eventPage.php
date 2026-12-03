<?php

session_start();

// if (!isset($_SESSION['userID'])) {
//     header('Location: loginPage.php');
//     exit();
// }

$events = [
    ['id' => 1, 'name' => 'Hacktrace Independence Day Competition 2024', 'img' => 'Hacktrace Independence Day Competition 2024.png', 'players' => 272, 'year' => 2024, 'start' => 'Mon, 08 Jun 2024, 09:00 GMT+07:00', 'end' => 'Mon, 15 Jun 2024, 09:00 GMT+07:00'],
    ['id' => 2, 'name' => 'Hacktrace Independence Day Competition 2025', 'img' => 'Hacktrace Independence Day Competition 2025.png', 'players' => 27, 'year' => 2025, 'start' => 'Fri, 15 Aug 2025, 08:00 GMT+07:00', 'end' => 'Sun, 22 Aug 2025, 08:00 GMT+07:00'],
    ['id' => 3, 'name' => 'COMPFEST 18', 'img' => 'COMPFEST 18.png', 'players' => 2720, 'year' => 2026, 'start' => 'Sat, 29 Aug 2026, 23:59 WIB', 'end' => 'Sat, 5 Sep 2026, 23:59 WIB'],
];

$eventId = (int)($_GET['id'] ?? 0);
$event = array_column($events, null, 'id')[$eventId] ?? null;

if (!$event) {
    header('Location: dashboardPage.php');
    exit();
}

$allChallenges = [
    // Hacktrace 2024
    1 => [
        ['id' => 1, 'name' => 'Secret Login', 'category' => 'Web', 'difficulty' => 'Easy', 'points' => 500, 'solves' => 23, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Halaman login ini menyimpan sesuatu yang tidak seharusnya terlihat. Temukan cara masuk sebagai admin dan ambil flagnya.', 'file' => 'source.zip', 'instance' => '#'],
        ['id' => 2, 'name' => "Caesar's cousin", 'category' => 'Crypto', 'difficulty' => 'Easy', 'points' => 200, 'solves' => 0, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 3, 'name' => 'Hidden packet', 'category' => 'Forensics', 'difficulty' => 'Medium', 'points' => 400, 'solves' => 0, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 4, 'name' => 'Buffer Jump', 'category' => 'Pwn', 'difficulty' => 'Hard', 'points' => 700, 'solves' => 0, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 5, 'name' => 'Crackme 1', 'category' => 'Reverse', 'difficulty' => 'Medium', 'points' => 300, 'solves' => 0, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 6, 'name' => 'Welcome Flag', 'category' => 'Misc', 'difficulty' => 'Easy', 'points' => 50, 'solves' => 0, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 7, 'name' => 'Cookie Monster', 'category' => 'Web', 'difficulty' => 'Easy', 'points' => 250, 'solves' => 0, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
        ['id' => 8, 'name' => 'Easy RSA', 'category' => 'Crypto', 'difficulty' => 'Easy', 'points' => 300, 'solves' => 0, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Deskripsi challenge.', 'file' => null, 'instance' => null],
    ],

    // Hacktrace 2025
    2 => [
        ['id' => 9, 'name' => 'SQL Playground', 'category' => 'Web', 'difficulty' => 'Medium', 'points' => 300, 'solves' => 11, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Form pencarian ini terlalu percaya sama input pengguna. Cari data yang disembunyikan.', 'file' => null, 'instance' => '#'],
        ['id' => 10, 'name' => 'XOR Party', 'category' => 'Crypto', 'difficulty' => 'Easy', 'points' => 150, 'solves' => 19, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Pesan ini dienkripsi dengan XOR memakai key yang pendek.', 'file' => 'cipher.txt', 'instance' => null],
        ['id' => 11, 'name' => 'Deleted Memories', 'category' => 'Forensics', 'difficulty' => 'Medium', 'points' => 350, 'solves' => 7, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Ada file yang sudah dihapus dari disk image ini. Pulihkan isinya.', 'file' => 'disk.zip', 'instance' => null],
        ['id' => 12, 'name' => 'Format Fun', 'category' => 'Pwn', 'difficulty' => 'Hard', 'points' => 600, 'solves' => 2, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Program ini mencetak input kamu apa adanya. Manfaatkan itu.', 'file' => 'format.zip', 'instance' => '#'],
        ['id' => 13, 'name' => 'Sanity Check', 'category' => 'Misc', 'difficulty' => 'Easy', 'points' => 50, 'solves' => 27, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Baca peraturan lomba dengan teliti.', 'file' => null, 'instance' => null],
    ],

    // COMPFEST 18
    3 => [
        ['id' => 14, 'name' => 'Token Trouble', 'category' => 'Web', 'difficulty' => 'Medium', 'points' => 400, 'solves' => 184, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Sistem login ini memakai token yang verifikasinya kurang ketat.', 'file' => 'source.zip', 'instance' => '#'],
        ['id' => 15, 'name' => 'Static Page', 'category' => 'Web', 'difficulty' => 'Easy', 'points' => 100, 'solves' => 1530, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Kelihatannya cuma halaman statis. Yakin?', 'file' => null, 'instance' => '#'],
        ['id' => 16, 'name' => 'Twin Primes', 'category' => 'Crypto', 'difficulty' => 'Medium', 'points' => 450, 'solves' => 96, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Dua bilangan prima yang terlalu berdekatan bisa jadi masalah.', 'file' => 'rsa.zip', 'instance' => null],
        ['id' => 17, 'name' => 'Packet Whisper', 'category' => 'Forensics', 'difficulty' => 'Easy', 'points' => 200, 'solves' => 642, 'solved' => true, 'author' => 'nama_pembuat', 'description' => 'Ada percakapan rahasia di dalam capture jaringan ini.', 'file' => 'capture.zip', 'instance' => null],
        ['id' => 18, 'name' => 'Heap of Trouble', 'category' => 'Pwn', 'difficulty' => 'Hard', 'points' => 800, 'solves' => 8, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Aplikasi catatan ini kurang hati-hati mengelola memori.', 'file' => 'heap.zip', 'instance' => '#'],
        ['id' => 19, 'name' => 'Obfuscated', 'category' => 'Reverse', 'difficulty' => 'Hard', 'points' => 650, 'solves' => 31, 'solved' => false, 'author' => 'nama_pembuat', 'description' => 'Kodenya sengaja dibuat ruwet. Temukan input yang benar.', 'file' => 'binary.zip', 'instance' => null],
    ],
];

$challenges = $allChallenges[$eventId] ?? [];

$categories = ['All', 'Web', 'Crypto', 'Forensics', 'Pwn', 'Reverse', 'Misc'];

$points = array_sum(array_column(array_filter($challenges, fn($c) => $c['solved']), 'points'));

$h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

$date = fn($s) => implode(',', array_slice(explode(',', $s), 0, 2));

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

        <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>

        <main class="ev-page container flex-grow-1 py-4">
            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <!-- Button Back & Title -->
                <div class="d-flex align-items-center gap-3">
                    <a href="dashboardPage.php" class="ev-back" aria-label="Back to dashboard" title="Back to dashboard">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                </div>

                <div>
                    <h1 class="ev-title">
                        <?= $h($event['name']) ?>
                    </h1>

                    <p class="ev-meta mb-0">
                        <?= $h($date($event['start'])) ?> - <?= $h($date($event['end'])) ?>
                        &middot; <?= (int)$event['players'] ?> players joined
                    </p>
                </div>

                <!-- Points -->
                <div class="text-center ms-auto">
                    <div class="ev-score-label">
                        Your Points
                    </div>

                    <div class="ev-score">
                        <?= (int)$points ?>
                    </div>
                </div>
            </div>

            <!-- Filter Category -->
            <div class="d-flex flex-wrap gap-2 mb-4" id="evFilters">
                <?php foreach ($categories as $cat): ?>

                    <button type="button" class="ev-filter <?= $cat === 'All' ? 'active' : '' ?>" data-filter="<?= $h($cat) ?>">
                        <?= $h($cat) ?>
                    </button>

                <?php endforeach; ?>
            </div>

            <!-- Challenge Cards -->
            <div class="row g-4" id="evList">
                
                <?php foreach ($challenges as $c): ?>
                    
                    <div class="col-12 col-sm-6 col-lg-3 ev-item" data-category="<?= $h($c['category']) ?>">
                        <button type="button" class="ev-card <?= $c['solved'] ? 'is-solved' : '' ?>" data-id="<?= (int)$c['id'] ?>" data-bs-toggle="modal" data-bs-target="#evModal">
                            <span class="ev-badge ev-cat-<?= $h(strtolower($c['category'])) ?>">
                                <?= $h($c['category']) ?>
                            </span>

                            <span class="ev-name">
                                <?= $h($c['name']) ?>
                            </span>

                            <span class="ev-card-foot">
                                <span class="ev-points">
                                    <?= (int)$c['points'] ?> pts
                                </span>

                                <span class="ev-status">
                                    <?= $c['solved'] ? 'Solved' : 'Unsolved' ?>
                                </span>
                            </span>
                        </button>
                    </div>
                <?php endforeach; ?>
        
            </div>
            <p id="evEmpty" class="text-center ev-meta py-5 <?= $challenges ? 'd-none' : '' ?>">
                There are no challenges in this category yet.
            </p>
        </main>

        <!-- Pop-up Detail Event -->
        <div class="modal fade" id="evModal" tabindex="-1" aria-labelledby="evModalName" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content ev-modal">
                    <div class="modal-body p-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="ev-badge" id="evModalCategory"></span>
                            <span class="ev-badge" id="evModalDifficulty"></span>

                            <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <h2 class="h4 fw-bold" id="evModalName"></h2>
                        <p>
                            Author: <span id="evModalAuthor"></span>
                        </p>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <div class="ev-stat">
                                    Points
                                    <div class="ev-stat-value ev-points" id="evModalPoints"></div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="ev-stat">
                                    Solves
                                    <div class="ev-stat-value" id="evModalSolves"></div>
                                </div>
                            </div>
                        </div>

                        <div class="ev-label">
                            Description
                        </div>

                        <p id="evModalDesc"></p>

                        <div id="evModalAttach">
                            <div class="ev-label mb-2">
                                Attachments
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a class="btn btn-outline-secondary text-light" id="evModalFile" download>
                                    <i class="bi bi-download"></i> <span></span>
                                </a>

                                <a class="btn btn-outline-secondary text-light" id="evModalInstance" target="_blank" rel="noopener">
                                    <i class="bi bi-box-arrow-up-right"></i> Open instance
                                </a>
                            </div>
                        </div>

                        <form id="evFlagForm" class="d-flex gap-3" method="POST">
                            <input type="text" class="form-control ev-input" name="flag" placeholder="UTF{...}" aria-label="Flag" required>
                            <button type="submit" class="btn btn-primary px-4">
                                Submit
                            </button>
                        </form>

                        <p id="evFlagMsg" class="small mt-2 mb-0"></p>
                    </div>
                </div>
            </div>
        </div>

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
            const challenges = <?= json_encode($challenges, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const items = Array.from(document.querySelectorAll('.ev-item'));
            const filters = Array.from(document.querySelectorAll('.ev-filter'));
            const empty = document.getElementById('evEmpty');
            const modal = document.getElementById('evModal');
            const form = document.getElementById('evFlagForm');
            const msg = document.getElementById('evFlagMsg');
            const $ = id => document.getElementById(id);

            // Filter kategori
            filters.forEach(btn => btn.addEventListener('click', () => {
                const cat = btn.dataset.filter;
                let shown = 0;
                filters.forEach(b => b.classList.toggle('active', b === btn));
                items.forEach(el => {
                    const ok = cat === 'All' || el.dataset.category === cat;
                    el.classList.toggle('d-none', !ok);
                    if (ok) shown++;
                });
                empty.classList.toggle('d-none', shown > 0);
            }));

            // Isi pop up sesuai kartu yang diklik
            modal.addEventListener('show.bs.modal', e => {
                const c = challenges.find(x => x.id === Number(e.relatedTarget.dataset.id));

                $('evModalCategory').textContent = c.category;
                $('evModalCategory').className = 'ev-badge ev-cat-' + c.category.toLowerCase();
                $('evModalDifficulty').textContent = c.difficulty;
                $('evModalDifficulty').className = 'ev-badge ev-diff-' + c.difficulty.toLowerCase();
                $('evModalName').textContent = c.name;
                $('evModalAuthor').textContent = c.author;
                $('evModalPoints').textContent = c.points + ' Pts';
                $('evModalSolves').textContent = c.solves;
                $('evModalDesc').textContent = c.description;

                $('evModalAttach').classList.toggle('d-none', !c.file && !c.instance);
                $('evModalFile').classList.toggle('d-none', !c.file);
                if (c.file) {
                    $('evModalFile').href = '../assets/' + encodeURIComponent(c.file);
                    $('evModalFile').querySelector('span').textContent = c.file;
                }
                $('evModalInstance').classList.toggle('d-none', !c.instance);
                if (c.instance) $('evModalInstance').href = c.instance;

                form.reset();
                msg.textContent = '';
            });

            form.addEventListener('submit', e => {
                e.preventDefault();
                msg.textContent = "Submit flag hasn't connected to the server yet.";
            });
        })();
        </script>
    </body>
</html>