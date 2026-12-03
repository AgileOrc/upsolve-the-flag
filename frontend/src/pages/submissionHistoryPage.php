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

<body class="sh-page d-flex flex-column min-vh-100">

    <?php $activePage = 'history'; require __DIR__ . '/../components/navBar.php'; ?>

    <!-- Body -->
    <main class="flex-grow-1 py-5">
        <div class="container">

            <!-- Statistics -->
            <section class="sh-stats-card mx-auto mb-5" aria-label="Submission History statistics">
                <h2 class="sh-stats-title">
                    Flag Submitted Statistics
                </h2>

                <div class="row align-items-center g-4">
                    <div class="col-md-5 d-flex justify-content-center">
                        <div class="sh-ring">
                            <svg viewBox="0 0 120 120" aria-hidden="true">
                                <circle class="sh-ring-track" cx="60" cy="60" r="54"></circle>
                                <circle class="sh-ring-value" id="ringValue" cx="60" cy="60" r="54" pathLength="100" stroke-dasharray="0 100"></circle>
                            </svg>

                            <div class="sh-ring-text">
                                <div class="sh-ring-number" id="totalSolved">0</div>
                                <div class="sh-ring-label">Solve</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7" id="difficultyList"></div>
                </div>
            </section>

            <!-- History -->
            <section class="sh-history-card" aria-label="Submission history">
                <h1 class="sh-title">SUBMISSION HISTORY</h1>
                <div id="historyList" class="sh-list"></div>

                <div class="text-center mt-4">
                    <button type="button" id="loadMoreBtn" class="btn btn-outline-light d-none">Load more</button>
                </div>

                <p id="emptyMsg" class="text-center text-white mt-3 d-none">
                    No submissions yet.
                </p>

                <p id="loadError" class="text-center text-danger mt-3 d-none" role="alert"></p>
            </section>
        </div>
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
            const nf = new Intl.NumberFormat('en-US');
            const $ = (id) => document.getElementById(id);

            const API_BASE = 'http://localhost:8000/api';
            const DIFFICULTIES = ['easy', 'medium', 'hard'];
            const PAGE_SIZE = 20;
            let offset = 0;

            async function api(path) {
                const res = await fetch(`${API_BASE}${path}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'include'
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
                return data;
            }

            function el(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function percent(value, total) {
                return total > 0 ? Math.min(100, (value / total) * 100) : 0;
            }

            function toDate(s) {
                return s ? new Date(s.replace(' ', 'T')) : null;
            }

            function timeAgo(date) {
                if (!date || Number.isNaN(date.getTime())) return '-';
                const mins = Math.max(0, Math.floor((Date.now() - date) / 60000));
                if (mins < 1) return 'just now';
                if (mins < 60) return `${mins} min${mins > 1 ? 's' : ''} ago`;
                const hours = Math.floor(mins / 60);
                if (hours < 24) return `${hours} hour${hours > 1 ? 's' : ''} ago`;
                const days = Math.floor(hours / 24);
                if (days < 30) return `${days} day${days > 1 ? 's' : ''} ago`;
                return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
            }

            function toView(res) {
                const diff = res.stats?.by_difficulty || {};
                const levels = DIFFICULTIES.map((key) => ({
                    key,
                    label: key.charAt(0).toUpperCase() + key.slice(1),
                    solved: diff[key]?.solved ?? 0,
                    total: diff[key]?.total ?? 0,
                    beats: diff[key]?.beats_percent
                }));

                return {
                    solved: res.stats?.total_solved ?? levels.reduce((sum, l) => sum + l.solved, 0),
                    levels,
                    items: (res.data || []).map((r) => ({
                        challenge: r.challenge_name,
                        event: r.event_name,
                        category: r.category,
                        correct: Boolean(r.is_correct),
                        points: r.points ?? 0,
                        submittedAt: toDate(r.submitted_at)
                    })),
                    total: res.pagination?.total ?? 0
                };
            }

            function renderStats(view) {
                $('totalSolved').textContent = nf.format(view.solved);

                const total = view.levels.reduce((sum, l) => sum + l.total, 0);
                $('ringValue').setAttribute('stroke-dasharray', `${percent(view.solved, total)} 100`);

                $('difficultyList').replaceChildren(...view.levels.map((level) => {
                    const row = el('div', `sh-diff sh-diff--${level.key}`);
                    const head = el('div', 'sh-diff-head');

                    const count = el('span', 'sh-diff-count', nf.format(level.solved));
                    count.appendChild(el('span', 'sh-diff-total', `/${nf.format(level.total)}`));

                    head.append(
                        el('span', 'sh-diff-label', level.label),
                        count,
                        el('span', 'sh-diff-beats', typeof level.beats === 'number' ? `Beats ${level.beats}%` : '-')
                    );

                    const bar = el('div', 'sh-diff-bar');
                    const fill = el('div', 'sh-diff-fill');
                    fill.style.width = `${percent(level.solved, level.total)}%`;
                    bar.appendChild(fill);

                    row.append(head, bar);
                    return row;
                }));
            }

            function renderHistory(view) {
                $('historyList').append(...view.items.map((item) => {
                    const card = el('article', 'sh-item');

                    const info = el('div', 'sh-item-info');
                    info.append(
                        el('h2', 'sh-item-name', item.challenge),
                        el('p', 'sh-item-event', item.event),
                        el('span', 'sh-item-category', item.category)
                    );

                    const result = el('div', 'sh-item-result');
                    result.append(
                        el('span', `sh-badge ${item.correct ? 'sh-badge-solved' : 'sh-badge-wrong'}`, item.correct ? 'Solved' : 'Wrong Answer'),
                        el('span', 'sh-item-points', `+${nf.format(item.points)} POINTS`)
                    );

                    card.append(info, result, el('span', 'sh-item-time', timeAgo(item.submittedAt)));
                    return card;
                }));
            }

            function showError(msg) {
                $('loadError').textContent = msg;
                $('loadError').classList.toggle('d-none', !msg);
            }

            function errorText(err) {
                return err instanceof TypeError ? 'Cannot reach the server' : err.message;
            }

            async function loadHistory() {
                const button = $('loadMoreBtn');
                button.disabled = true;
                showError('');
                try {
                    const view = toView(await api(`/submissions?limit=${PAGE_SIZE}&offset=${offset}`));
                    if (offset === 0) renderStats(view);
                    renderHistory(view);
                    offset += view.items.length;
                    $('emptyMsg').classList.toggle('d-none', offset > 0);
                    button.classList.toggle('d-none', view.items.length === 0 || offset >= view.total);
                } catch (err) {
                    showError(errorText(err));
                    if (offset === 0) renderStats(toView({}));
                } finally {
                    button.disabled = false;
                }
            }

            $('loadMoreBtn').addEventListener('click', loadHistory);
            loadHistory();
        </script>
    
</body>
</html>