<?php

session_start();

if (!isset($_SESSION['userID'])) {
    header('Location: loginPage.php');
    exit();
}

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$eventId) {
    header('Location: dashboardPage.php');
    exit();
}

$categories = ['all' => 'All', 'web' => 'Web', 'crypto' => 'Crypto', 'forensics' => 'Forensics', 'pwn' => 'Pwn', 'rev' => 'Reverse', 'misc' => 'Misc'];

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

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
                    <h1 class="ev-title" id="evTitle">
                        <span class="pf-skeleton" style="width: 260px;"></span>
                    </h1>

                    <p class="ev-meta mb-0" id="evMeta"></p>
                </div>

                <!-- Points -->
                <div class="text-center ms-auto">
                    <div class="ev-score-label">
                        Your Points
                    </div>

                    <div class="ev-score" id="evScore">0</div>
                </div>
            </div>

            <!-- Filter Category -->
            <div class="d-flex flex-wrap gap-2 mb-4" id="evFilters">
                <?php foreach ($categories as $key => $label): ?>

                    <button type="button" class="ev-filter <?= $key === 'all' ? 'active' : '' ?>" data-filter="<?= $h($key) ?>">
                        <?= $h($label) ?>
                    </button>

                <?php endforeach; ?>
            </div>

            <!-- Challenge Cards -->
            <div class="row g-4" id="evList">
                
        
            </div>
            <p id="evLoading" class="text-center ev-meta py-5">Loading challenges...</p>
            <p id="evEmpty" class="text-center ev-meta py-5 d-none">
                There are no challenges in this category yet.
            </p>
            <p id="evError" class="auth-error d-none" role="alert"></p>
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
                        <p id="evModalAuthorRow">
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
                                <a class="btn btn-outline-secondary text-light" id="evModalFile" rel="noopener">
                                    <i class="bi bi-download"></i> <span></span>
                                </a>

                                <a class="btn btn-outline-secondary text-light" id="evModalInstance" target="_blank" rel="noopener">
                                    <i class="bi bi-box-arrow-up-right"></i> Open instance
                                </a>
                            </div>
                        </div>

                        <form id="evFlagForm" class="d-flex gap-3" method="POST">
                            <input type="text" class="form-control ev-input" name="flag" placeholder="flag{...}" aria-label="Flag" maxlength="256" autocomplete="off" required>
                            <button type="submit" class="btn btn-primary px-4" id="evFlagBtn">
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
            const API_BASE = 'http://localhost:8000/api';
            const EVENT_ID = <?= (int)$eventId ?>;
            const CATEGORY_LABELS = <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            // CSS badge classes use these names (style.css: .ev-cat-*)
            const CATEGORY_CSS = { rev: 'reverse' };

            const list = document.getElementById('evList');
            const filters = Array.from(document.querySelectorAll('.ev-filter'));
            const empty = document.getElementById('evEmpty');
            const loading = document.getElementById('evLoading');
            const errorBox = document.getElementById('evError');
            const modal = document.getElementById('evModal');
            const form = document.getElementById('evFlagForm');
            const msg = document.getElementById('evFlagMsg');
            const flagBtn = document.getElementById('evFlagBtn');
            const $ = id => document.getElementById(id);

            let challenges = [];
            let items = [];
            let activeFilter = 'all';
            let current = null;
            let detailSeq = 0;

            async function api(path, options = {}) {
                const res = await fetch(`${API_BASE}${path}`, {
                    credentials: 'include',
                    ...options,
                    headers: { Accept: 'application/json', ...(options.headers || {}) },
                });
                const data = await res.json().catch(() => ({}));
                if (res.status === 401) {
                    window.location.href = 'loginPage.php';
                    throw new Error('Please sign in again');
                }
                if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
                return data;
            }

            function errorText(err) {
                return err instanceof TypeError ? 'Cannot reach the server' : err.message;
            }

            function formatDate(value) {
                if (!value) return '-';
                const d = new Date(String(value).replace(' ', 'T'));
                if (Number.isNaN(d.getTime())) return String(value);
                return d.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            }

            function label(cat) { return CATEGORY_LABELS[cat] || cat; }
            function cssCat(cat) { return CATEGORY_CSS[cat] || cat; }

            function el(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function renderCard(c) {
                const col = el('div', 'col-12 col-sm-6 col-lg-3 ev-item');
                col.dataset.category = c.category;

                const btn = el('button', 'ev-card' + (c.solved ? ' is-solved' : ''));
                btn.type = 'button';
                btn.dataset.id = String(c.id);
                btn.dataset.bsToggle = 'modal';
                btn.dataset.bsTarget = '#evModal';

                const foot = el('span', 'ev-card-foot');
                foot.append(el('span', 'ev-points', `${c.points} pts`), el('span', 'ev-status', c.solved ? 'Solved' : 'Unsolved'));

                btn.append(
                    el('span', `ev-badge ev-cat-${cssCat(c.category)}`, label(c.category)),
                    el('span', 'ev-name', c.name),
                    foot,
                );
                col.appendChild(btn);
                return col;
            }

            function renderScore() {
                const points = challenges.filter(c => c.solved).reduce((sum, c) => sum + c.points, 0);
                $('evScore').textContent = points.toLocaleString();
            }

            function applyFilter() {
                let shown = 0;
                items.forEach(item => {
                    const ok = activeFilter === 'all' || item.dataset.category === activeFilter;
                    item.classList.toggle('d-none', !ok);
                    if (ok) shown++;
                });
                empty.classList.toggle('d-none', shown > 0);
            }

            function renderList() {
                items = challenges.map(renderCard);
                list.replaceChildren(...items);
                renderScore();
                applyFilter();
            }

            filters.forEach(btn => btn.addEventListener('click', () => {
                activeFilter = btn.dataset.filter;
                filters.forEach(b => b.classList.toggle('active', b === btn));
                applyFilter();
            }));

            function setFlagState(solved) {
                form.querySelector('input[name="flag"]').disabled = solved;
                flagBtn.disabled = solved;
                msg.className = 'small mt-2 mb-0' + (solved ? ' text-success' : '');
                msg.textContent = solved ? 'You already solved this challenge.' : '';
            }

            function fillModal(c) {
                $('evModalCategory').textContent = label(c.category);
                $('evModalCategory').className = 'ev-badge ev-cat-' + cssCat(c.category);
                $('evModalDifficulty').classList.toggle('d-none', !c.difficulty);
                if (c.difficulty) {
                    $('evModalDifficulty').textContent = c.difficulty;
                    $('evModalDifficulty').className = 'ev-badge ev-diff-' + String(c.difficulty).toLowerCase();
                }
                $('evModalAuthorRow').classList.toggle('d-none', !c.author);
                $('evModalAuthor').textContent = c.author || '';
                $('evModalName').textContent = c.name;
                $('evModalPoints').textContent = c.points + ' Pts';
                $('evModalSolves').textContent = c.solve_count;
                $('evModalDesc').textContent = c.description ?? '';

                const hasFile = Boolean(c.has_file);
                $('evModalAttach').classList.toggle('d-none', !hasFile);
                $('evModalFile').classList.toggle('d-none', !hasFile);
                $('evModalInstance').classList.add('d-none');
                if (hasFile) {
                    $('evModalFile').href = `${API_BASE}/challenges/${encodeURIComponent(c.id)}/file`;
                    $('evModalFile').querySelector('span').textContent = c.file_name || 'Download attachment';
                }
            }

            modal.addEventListener('show.bs.modal', e => {
                const id = Number(e.relatedTarget?.dataset.id);
                const base = challenges.find(x => x.id === id);
                if (!base) return;

                current = base;
                form.reset();
                fillModal({ ...base, description: 'Loading...', has_file: false });
                setFlagState(base.solved);

                const seq = ++detailSeq;
                api(`/challenges/${id}`)
                    .then(detail => {
                        if (seq !== detailSeq) return;
                        fillModal({ ...base, ...detail });
                    })
                    .catch(err => {
                        if (seq !== detailSeq) return;
                        $('evModalDesc').textContent = errorText(err);
                    });
            });

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (!current) return;
                const input = form.querySelector('input[name="flag"]');
                const flag = input.value.trim();
                if (!flag) return;

                flagBtn.disabled = true;
                msg.className = 'small mt-2 mb-0';
                msg.textContent = 'Checking...';
                try {
                    const res = await api(`/challenges/${current.id}/submit`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ flag }),
                    });
                    if (res.correct) {
                        if (!current.solved) {
                            current.solved = true;
                            current.solve_count += 1;
                            $('evModalSolves').textContent = current.solve_count;
                            renderList();
                        }
                        setFlagState(true);
                        msg.textContent = res.message || 'Correct flag!';
                    } else {
                        msg.className = 'small mt-2 mb-0 text-danger';
                        msg.textContent = res.message || 'Wrong flag';
                        flagBtn.disabled = false;
                    }
                } catch (err) {
                    msg.className = 'small mt-2 mb-0 text-danger';
                    msg.textContent = errorText(err);
                    flagBtn.disabled = false;
                }
            });

            async function load() {
                try {
                    const [event, res] = await Promise.all([
                        api(`/events/${EVENT_ID}`),
                        api(`/events/${EVENT_ID}/challenges`),
                    ]);
                    document.title = `${event.name} | Upsolve the Flag`;
                    $('evTitle').textContent = event.name;
                    $('evMeta').textContent = `${formatDate(event.starts_at)} - ${formatDate(event.ends_at)} · ${Number(event.players_joined) || 0} players joined`;
                    challenges = res.data;
                    renderList();
                } catch (err) {
                    if (/not found/i.test(err.message)) {
                        window.location.href = 'dashboardPage.php';
                        return;
                    }
                    $('evTitle').textContent = '';
                    errorBox.textContent = errorText(err);
                    errorBox.classList.remove('d-none');
                } finally {
                    loading.classList.add('d-none');
                }
            }

            load();
        })();
        </script>
    </body>
</html>