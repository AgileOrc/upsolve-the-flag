<?php

session_start();

if (!isset($_SESSION['userID'])) {
    header('Location: loginPage.php');
    exit();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$wuId    = filter_input(INPUT_GET, 'w', FILTER_VALIDATE_INT);

//dummy data
$events = [
    1 => 'Hacktrace Independence Day Competition 2024',
    2 => 'Hacktrace Independence Day Competition 2025',
    3 => 'COMPFEST 18',
];

if (!$eventId || !isset($events[$eventId])) {
    header('Location: dashboardPage.php');
    exit();
}
$eventName = $events[$eventId];

$writeups = [
    1 => [
        'category' => 'Web', 
        'points' => 500, 
        'title' => 'Secret login: bypass walkthough',
        'author' => 'Rootaccess', 
        'time' => '2 days ago',
        'overview' => 'Halaman login menyimpan sesuatu yang tidak terlihat. Langkah pertama adalah memahami bagaimana input diproses oleh server.',
        'script' => "CS: \"Boleh saya pinjam KTP asli dan buku tabungannya untuk pengecekan data terlebih dahulu? Serta boleh diinfokan kartu tersebut tertelan di mesin ATM sebelah mana dan sekitar pukul berapa?\"\n(Setelah nasabah menyerahkan dokumen, CS melakukan verifikasi di sistem).",
        'flag' => 'UTF{...}',
        'ts' => strtotime('-2 days'),
        'comments' => [
            ['user' => 'Andika', 'time' => '2 days ago', 'text' => 'Penjelasannya jelas, terima kasih'],
            ['user' => 'Andika', 'time' => '2 days ago', 'text' => 'Penjelasannya jelas, terima kasih'],
        ],
    ],
    2 => [
        'category' => 'Crypto', 
        'points' => 200, 
        'title' => 'Caesar\'s cousin: decoding the cipher',
        'author' => 'Rootaccess', 
        'time' => '3 days ago',
        'overview' => 'Ciphertext terlihat seperti Caesar biasa, tetapi pergeseran hurufnya tidak konstan.',
        'script' => "print('solve script di sini')",
        'ts' => strtotime('-3 days'),
        'flag' => 'UTF{...}',
        'comments' => [],
    ],
    3 => [
        'category' => 'Forensic', 
        'points' => 400, 
        'title' => 'Hidden packet: carving the pcap',
        'author' => 'Rootaccess', 
        'time' => '5 days ago',
        'overview' => 'File pcap berisi satu stream HTTP yang menyembunyikan arsip terenkripsi.',
        'script' => "tshark -r capture.pcap --export-objects http,out/",
        'flag' => 'UTF{...}',
        'ts' => strtotime('-5 days'),
        'comments' => [
            ['user' => 'Sinta', 'time' => '4 days ago', 'text' => 'Trik export objects-nya membantu banget'],
        ],
    ],
];

$ago = function (int $ts): string {
    $diff = time() - $ts;
    if ($diff < 60) return 'just now';
    foreach ([86400 => 'day', 3600 => 'hour', 60 => 'minute'] as $sec => $unit) {
        if ($diff >= $sec) {
            $n = intdiv($diff, $sec);
            return $n . ' ' . $unit . ($n > 1 ? 's' : '') . ' ago';
        }
    }

    return 'just now';
};


$baseId = max(array_keys($writeups)) + 1;

foreach ($_SESSION['wu_posts'][$eventId] ?? [] as $key => $post) {
    $post['time'] = $ago($post['ts']);
    $post['postKey'] = $key;
    $writeups[$baseId + $key] = $post;
}

foreach (array_keys($writeups) as $id) {
    if (isset($_SESSION['wu_comments'][$eventId][$id])) {
        $writeups[$id]['comments'] = $_SESSION['wu_comments'][$eventId][$id];
    }
}

$detail = ($wuId && isset($writeups[$wuId])) ? $writeups[$wuId] : null;

if ($wuId && !$detail) {
    header('Location: writeupPage.php?id=' . (int)$eventId);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'], $detail['postKey'])
    && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    unset($_SESSION['wu_posts'][$eventId][$detail['postKey']]);
    unset($_SESSION['wu_comments'][$eventId][$wuId]);
    header('Location: writeupPage.php?id=' . (int)$eventId);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $detail && isset($_POST['delete_comment'])
    && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    [$i, $j] = array_pad(explode('-', (string)$_POST['delete_comment']), 2, null);
    $comments = $writeups[$wuId]['comments'];

    if ($j === null && ($comments[$i]['user'] ?? '') === 'You') {
        $comments[$i]['deleted'] = true;
        $comments[$i]['text'] = '';
    } elseif ($j !== null && ($comments[$i]['replies'][$j]['user'] ?? '') === 'You') {
        $comments[$i]['replies'][$j]['deleted'] = true;
        $comments[$i]['replies'][$j]['text'] = '';
    }

    $_SESSION['wu_comments'][$eventId][$wuId] = $comments;
    header('Location: writeupPage.php?id=' . (int)$eventId . '&w=' . (int)$wuId);
    exit();
}

$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $detail) {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        $flash = 'Invalid session. Reload the page and try again.';
    } else {
        $text = trim((string)($_POST['comment'] ?? ''));
        if ($text === '' || mb_strlen($text) > 500) {
            $flash = 'Comments must be filled in and no more than 500 characters.';
        } else {
            
            $new = ['user' => 'You', 'time' => 'just now', 'text' => $text];
            $parent = filter_input(INPUT_POST, 'parent', FILTER_VALIDATE_INT);

            if (is_int($parent) && isset($writeups[$wuId]['comments'][$parent])) {
                $writeups[$wuId]['comments'][$parent]['replies'][] = $new;
            } else {
                $writeups[$wuId]['comments'][] = $new;
            }
            $_SESSION['wu_comments'][$eventId][$wuId] = $writeups[$wuId]['comments'];
            header('Location: writeupPage.php?id=' . (int)$eventId . '&w=' . (int)$wuId);
            exit();
        }
    }
}

$categories = ['All', 'Web', 'Crypto', 'Forensic', 'PWN', 'Reverse'];
?>


<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title><?= $detail ? $h($detail['title']) . ' | ' : '' ?>Write Ups | Upsolve the Flag</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel='stylesheet' href='../assets/style.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="d-flex flex-column min-vh-100">

    <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>

    <main class="wu-page container flex-grow-1 py-4" style="max-width: 1000px;">

        <?php if ($detail): ?>

            <!-- ========== DETAIL ========== -->
            <a class="wu-back d-inline-flex align-items-center gap-2 mb-3" href="writeupPage.php?id=<?= (int)$eventId ?>">
                <i class="bi bi-chevron-left"></i> Back to write ups
            </a>

            <article class="wu-card wu-post">
                <span class="wu-tag"><?= $h($detail['category']) ?></span><span class="wu-pts"><?= (int)$detail['points'] ?> Pts</span>
                <h2><?= $h($detail['title']) ?></h2>
                <div class="wu-meta"><span><?= $h($detail['author']) ?></span><span><?= $h($detail['time']) ?></span></div>

                <?php if (isset($detail['content'])): ?>
                    <div class="wu-md mt-3" id="wuContent"><?= $h($detail['content']) ?></div>
                <?php else: ?>
                    <h3>Overview</h3>
                    <p><?= $h($detail['overview']) ?></p>

                    <h3>Solve script</h3>
                    <pre class="wu-script"><?= $h($detail['script']) ?></pre>

                    <h3>Flag</h3>
                    <div class="wu-flag"><?= $h($detail['flag']) ?></div>
                <?php endif; ?>

                <?php if (isset($detail['postKey'])): ?>
                    <form 
                        class="text-end mt-3" 
                        method="POST" 
                        action="writeupPage.php?id=<?= (int)$eventId ?>&w=<?= (int)$wuId ?>"
                        onsubmit="return confirm('Are you sure you want to delete this write up?')"
                    >
                        <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                        <button type="submit" name="delete" value="1" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </form>
                <?php endif; ?>
            </article>

            <section class="wu-card wu-comments mt-4" aria-labelledby="commentTitle">
                <h3 id="commentTitle">Comments</h3>

                <?php if ($flash): ?>
                    <div class='auth-error mb-3' role="alert">
                        <i class='bi bi-exclamation-triangle-fill me-1'></i><?= $h($flash) ?>
                    </div>
                <?php endif; ?>

                <form class="d-flex gap-3" method="POST" action="writeupPage.php?id=<?= (int)$eventId ?>&w=<?= (int)$wuId ?>">
                    <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="parent" id="parentId" value="">
                    <label for="comment" class="visually-hidden">Write a comment</label>
                    <input class="wu-input" id="comment" name="comment" type="text" maxlength="500" placeholder="Write a comments" required>
                    <button type="submit" class="btn wu-btn wu-btn-primary px-4">Post</button>
                </form>

                <?php foreach ($detail['comments'] as $i => $c): ?>
                    <div class="d-flex gap-2 mt-4">
                        <div class="wu-avatar" aria-hidden="true"><i class="bi bi-person-fill"></i></div>
                        <div class="flex-grow-1">
                            <div class="wu-cname"><?= $h($c['user']) ?> <span><?= $h($c['time']) ?></span></div>
                            <?php if (!empty($c['deleted'])): ?>
                                <div class="wu-ctext fst-italic text-secondary"><?= $h($c['user']) ?> has deleted their comment</div>
                            <?php else: ?>
                                <div class="wu-ctext"><?= $h($c['text']) ?></div>
                                <button type="button" class="wu-reply" data-user="<?= $h($c['user']) ?>" data-parent="<?= (int)$i ?>">Reply</button>
                                <?php if ($c['user'] === 'You'): ?>
                                    <form class="d-inline" method="POST" action="writeupPage.php?id=<?= (int)$eventId ?>&w=<?= (int)$wuId ?>"
                                        onsubmit="return confirm('Are you sure you want to delete this comment?')">
                                        <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                                        <button type="submit" name="delete_comment" value="<?= (int)$i ?>"
                                            class="btn btn-link text-danger p-0 ms-3 align-baseline text-decoration-none">Delete</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php foreach ($c['replies'] ?? [] as $j => $r): ?>
                                <div class="d-flex gap-2 mt-3">
                                    <div class="wu-avatar" aria-hidden="true"><i class="bi bi-person-fill"></i></div>
                                    <div>
                                        <div class="wu-cname"><?= $h($r['user']) ?> <span><?= $h($r['time']) ?></span></div>
                                        <?php if (!empty($r['deleted'])): ?>
                                            <div class="wu-ctext fst-italic text-secondary"><?= $h($r['user']) ?> has deleted their comment</div>
                                        <?php else: ?>
                                            <div class="wu-ctext"><?= $h($r['text']) ?></div>
                                            <button type="button" class="wu-reply" data-user="<?= $h($r['user']) ?>" data-parent="<?= (int)$i ?>">Reply</button>
                                            <?php if ($r['user'] === 'You'): ?>
                                                <form class="d-inline" method="POST" action="writeupPage.php?id=<?= (int)$eventId ?>&w=<?= (int)$wuId ?>"
                                                    onsubmit="return confirm('Are you sure you want to delete this comment?')">
                                                    <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                                                    <button type="submit" name="delete_comment" value="<?= (int)$i ?>-<?= (int)$j ?>"
                                                        class="btn btn-link text-danger p-0 ms-3 align-baseline text-decoration-none">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!$detail['comments']): ?>
                    <p class="text-secondary text-center small mt-4 mb-0">No comments yet. Be the first one!</p>
                <?php endif; ?>
            </section>

        <?php else: ?>

            <!-- LIST -->
            <a class="wu-back d-inline-flex align-items-center gap-2 mb-3" href="dashboardPage.php">
                <i class="bi bi-chevron-left"></i> Back to dashboard
            </a>

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="h3 fw-bold mb-1">Write Ups</h1>
                    <p class="small mb-0"><?= $h($eventName) ?></p>
                </div>
                <a href="createWriteupPage.php?id=<?= (int)$eventId ?>" class="btn wu-btn wu-btn-primary">
                    <i class="bi bi-plus-lg"></i> Create Write Up
                </a>
            </div>

            <div class="row g-3 mt-1 mb-3">
                <div class="col-12 col-lg">
                    <label class="wu-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="wuSearch" placeholder="Find Write Ups...." aria-label="Cari write up">
                    </label>
                </div>
                <div class="col-12 col-lg-auto">
                    <select id="wuSort" class="form-select wu-select" aria-label="Urutkan write up">
                        <option value="popular">Sort by popularity</option>
                        <option value="newest">Sort by newest</option>
                    </select>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter kategori">
                <?php foreach ($categories as $i => $cat): ?>
                    <button type="button" class="wu-chip<?= $i === 0 ? ' is-on' : '' ?>" data-cat="<?= $h($cat) ?>"><?= $h($cat) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-column gap-3" id="wuList">

                <?php foreach ($writeups as $wid => $w): ?>
                    <a class="wu-card"
                    href="writeupPage.php?id=<?= (int)$eventId ?>&w=<?= (int)$wid ?>"
                    data-cat="<?= $h($w['category']) ?>"

                    data-title="<?= $h(strtolower($w['title'])) ?>"

                    data-pop="<?= count($w['comments']) ?>"

                    data-ts="<?= (int)$w['ts'] ?>"

                    data-id="<?= (int)$wid ?>">
                        <span class="wu-tag"><?= $h($w['category']) ?></span>
                        <p class="wu-title"><?= $h($w['title']) ?></p>
                        <div class="wu-meta">
                            <span><?= $h($w['author']) ?></span>
                            <span><?= $h($w['time']) ?></span>
                            <span><?= count($w['comments']) ?> Comments</span>
                        </div>
                    </a>
                <?php endforeach; ?>

            </div>

            <p id="wuEmpty" class="text-center wu-muted py-5 d-none">
                No write up match. Try another keyword or category.
            </p>

        <?php endif; ?>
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

    <?php if (!$detail): ?>
        <script>
        (function () {
            const list = document.getElementById('wuList');
            const items = Array.from(list.children);
            const q = document.getElementById('wuSearch');
            const sort = document.getElementById('wuSort');
            const chips = document.querySelectorAll('.wu-chip');
            const empty = document.getElementById('wuEmpty');
            let cat = 'All';

            function apply() {
                const term = q.value.trim().toLowerCase();
                let shown = 0;
                items.forEach(el => {
                    const ok = (cat === 'All' || el.dataset.cat === cat) && el.dataset.title.includes(term);
                    el.classList.toggle('d-none', !ok);
                    if (ok) shown++;
                });

                items.slice().sort((a, b) => {
                    if (sort.value === 'popular') {
                        return Number(b.dataset.pop) - Number(a.dataset.pop);
                    }

                    return Number(b.dataset.ts) - Number(a.dataset.ts);
                }).forEach(el => list.appendChild(el));

                empty.classList.toggle('d-none', shown > 0);
            }

            chips.forEach(btn => btn.addEventListener('click', () => {
                chips.forEach(c => c.classList.remove('is-on'));
                btn.classList.add('is-on');
                cat = btn.dataset.cat;
                apply();
            }));
            q.addEventListener('input', apply);
            sort.addEventListener('change', apply);
            apply();
        })();
        </script>
    <?php endif; ?>

    <?php if (isset($detail['content'])): ?>
        <script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js"></script>
        <script>
            (function () {
                const box = document.getElementById('wuContent');
                if (!window.marked || !window.DOMPurify) return;

                box.innerHTML = DOMPurify.sanitize(marked.parse(box.textContent, { breaks: true }));
                box.classList.add('is-rendered');
            })();
        </script>
    <?php endif; ?>

    <?php if ($detail): ?>
        <script>
            (function () {
                const input = document.getElementById('comment');
                const parent = document.getElementById('parentId');
                let mention = '';

                document.querySelectorAll('.wu-reply').forEach(btn => btn.addEventListener('click', () => {
                    mention = `@${btn.dataset.user}`;
                    parent.value = btn.dataset.parent;
                    input.value = `${mention} `;
                    input.focus();
                }));

                input.addEventListener('input', () => {
                    if (!input.value.startsWith(mention)) parent.value = '';
                });
            })();
        </script>
    <?php endif; ?>

</body>

</html>