<?php

session_start();

if (!isset($_SESSION['userID'])) {
    header('Location: loginPage.php');
    exit();
}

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

    <body class="sb-page d-flex flex-column min-vh-100">

        <?php $activePage = 'scoreboard'; require __DIR__ . '/../components/navBar.php'; ?>

        <!-- Body -->
        <main class="flex-grow-1 py-5">
            <div class="container">

                <h1 class="sb-title text-center">SCOREBOARD</h1>

                <!-- Toggle Overall & Per Event -->
                <div class="d-flex justify-content-center mb-4">
                    <div class="sb-toggle btn-group" role="group" aria-label="Scoreboard view">
                        <button type="button" class="btn active" id="tabOverall" aria-pressed="true">Overall</button>
                        <button type="button" class="btn" id="tabEvent" aria-pressed="false">Per Event</button>
                    </div>
                </div>

                <!-- Per Event -->
                <section id="eventPanel" class="d-none mb-4" aria-label="Event info">
                    <div class="sb-select-wrap mb-3">
                        <label for="eventSelect" class="visually-hidden">
                            Select event
                        </label>

                        <select id="eventSelect" class="form-select sb-select" data-bs-theme="dark"></select>
                    </div>

                    <div class="sb-card sb-ev-banner">
                        <div class="sb-ev-poster-wrap">
                            <img id="evPoster" src="" alt="" class="sb-ev-poster">
                            <div id="evPosterFallback" class="sb-ev-poster-fallback d-none">EVENT POSTER</div>
                        </div>

                        <div class="sb-ev-main">
                            <span id="evStatus" class="sb-status"></span>
                            <h2 id="evName" class="sb-ev-title mt-2 mb-1"></h2>
                            <p id="evDates" class="sb-ev-dates mb-3"></p>

                            <div class="sb-ev-actions d-flex flex-wrap gap-3">
                                <a id="evDetailsBtn" href="#" class="sb-btn sb-btn-gradient" target="_blank" rel="noopener noreferrer">
                                    <span>View Details</span>

                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <line x1="10" y1="14" x2="21" y2="3"></line>
                                    </svg>
                                </a>
                                <a id="evWriteupBtn" href="#" class="sb-btn sb-btn-outline">
                                    <span>View Write Up</span>

                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color: #f97316;">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                        <polyline points="10 9 9 9 8 9"></polyline>
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <div class="sb-ev-stats">
                            <div>
                                <div class="sb-stat" id="evTeams">0</div>
                                <div class="sb-stat-label">TEAMS</div>
                            </div>

                            <div>
                                <div class="sb-stat" id="evChallenges">0</div>
                                <div class="sb-stat-label">CHALLENGES</div>
                            </div>

                            <div>
                                <div class="sb-stat" id="evDuration">-</div>
                                <div class="sb-stat-label">DURATION</div>
                            </div>

                            <div>
                                <div class="sb-stat" id="evWinner">-</div>
                                <div class="sb-stat-label" id="evWinnerLabel">WINNER</div>
                            </div>
                        </div>
                    </div>

                    <div id="evPodiumWrap" class="sb-podium-card mt-4 d-none" aria-label="Final standings">
                        <div class="text-center mb-4">
                            <h3 class="sb-podium-title mb-1">
                                <i class="bi bi-trophy-fill me-2"></i>
                                <span id="evPodiumHeading">Final standings</span>
                            </h3>

                            <p id="evFreezeText" class="sb-podium-subtitle mb-9"></p>
                        </div>

                        <div id="evPodiumGrid" class="sb-podium-grid"></div>
                    </div>
                </section>

                <!--Chart -->
                <section class="mb-4" aria-label="Score progression">
                    <h2 class="sb-heading text-center">
                        <i class="bi bi-trophy"></i>
                        <span id="chartHeading">Top 10 Players</span>
                    </h2>

                    <div class="sb-card sb-chart-card">
                        <div class="sb-chart-wrap">
                            <canvas id="scoreChart" role="img" aria-label="Line chart of the top 10 score progression"></canvas>
                        </div>
                    </div>
                </section>

                <!-- Table -->
                <section aria-label="Ranking">
                    <div class="sb-table-wrap">
                        <div class="table-responsive">
                            <table class="table table-borderless table-hover align-middle sb-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" class="sb-place">Place</th>
                                        <th scope="col" id="nameHeading">Players</th>
                                        <th scope="col" class="text-end">Score</th>
                                    </tr>
                                </thead>

                                <tbody id="rankBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <p id="emptyMsg" class="text-center text-white mt-3 d-none">No scores yet.</p>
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
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
        <script>
            const nf = new Intl.NumberFormat('en-US');
            const $ = (id) => document.getElementById(id);
            let chart = null;

            Chart.defaults.color = '#cbd5e1';
            Chart.defaults.font.family = "'Inter', system-ui, sans-serif";

            function renderPodium(ev) {
                const wrap = $('evPodiumWrap');
                const grid = $('evPodiumGrid');
                const heading = $('evPodiumHeading');
                const freezeEl = $('evFreezeText');
                const top3 = (ev.teams || []).slice(0, 3);

                if (!top3.length) {
                    wrap.classList.add('d-none');
                    grid.replaceChildren();
                    return;
                }

                const live = ev.status === 'live';
                heading.textContent = live ? 'Current standings' : 'Final standings';
                freezeEl.textContent = ev.freezeText
                    ? ev.freezeText
                    : (ev.endedText ? `Scores frozen on ${ev.endedText.replace(/^Ended\s+/i, '')}` : '');

                // Urutan podium: [rank 2, rank 1, rank 3]
                const order = [1, 0, 2]
                    .map((idx) => ({ team: top3[idx], rank: idx + 1 }))
                    .filter((item) => Boolean(item.team));

                grid.replaceChildren();

                order.forEach(({ team, rank }) => {
                    const slot = document.createElement('div');
                    slot.className = 'sb-podium-slot' + (rank === 1 ? ' sb-podium-slot--first' : rank === 3 ? ' sb-podium-slot--third' : '');

                    const badge = document.createElement('div');
                    badge.className = `sb-podium-rank sb-podium-rank--${rank}`;
                    badge.textContent = String(rank);

                    const nameEl = document.createElement('div');
                    nameEl.className = 'sb-podium-team';
                    nameEl.style.color = team.color || '#22d3ee';
                    nameEl.textContent = team.name;

                    const scoreEl = document.createElement('div');
                    scoreEl.className = 'sb-podium-score';
                    scoreEl.textContent = nf.format(team.score ?? 0);

                    const solvedEl = document.createElement('div');
                    solvedEl.className = 'sb-podium-solved';
                    const solvedCount = typeof team.solved === 'number'
                        ? team.solved
                        : Math.max(1, Math.min(ev.challenges || 0, Math.round(((team.score ?? 0) / Math.max(1, top3[0].score || 1)) * (ev.challenges || 0))));
                    solvedEl.textContent = ev.challenges
                        ? `${solvedCount} / ${ev.challenges} solved`
                        : `${solvedCount} solved`;

                    const step = document.createElement('div');
                    step.className = 'sb-podium-step';
                    step.setAttribute('aria-hidden', 'true');

                    slot.append(badge, nameEl, scoreEl, solvedEl, step);
                    grid.appendChild(slot);
                });

                wrap.classList.remove('d-none');
            }

            function renderChart(view) {
                const datasets = view.teams.filter((t) => Array.isArray(t.history)).map((t) => ({
                    label: t.name,
                    data: t.history,
                    borderColor: t.color,
                    backgroundColor: t.color,
                    borderWidth: 3,
                    tension: 0,
                    pointRadius: 0,
                    pointHoverRadius: 5
                }));

                if (chart) chart.destroy();

                chart = new Chart($('scoreChart'), {
                    type: 'line',
                    data: {labels: view.labels, datasets: datasets},
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {mode: 'index', intersect: false},
                        
                        plugins: {
                            legend: {display: false},
                            tooltip: {
                                itemSort: (a, b) => b.parsed.y - a.parsed.y,
                                backgroundColor: '#0f172a',
                                borderColor: 'rgba(255,255,255,0.15)',
                                borderWidth: 1
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, border: { color: 'rgba(255,255,255,0.35)' } },
                            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.12)' }, border: { display: false } }
                        }
                    }   
                });
            }

            function renderTable(view) {
                const body = $('rankBody');
                body.replaceChildren();

                view.teams.forEach((t, i) => {
                    const tr = document.createElement('tr');
                    if (i < 3) tr.className = 'sb-top';

                    const place = document.createElement('td');
                    place.className = 'sb-place';
                    if (i < 3) {
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-award medal medal-' + (i + 1);
                        icon.setAttribute('aria-hidden', 'true');
                        const sr = document.createElement('span');
                        sr.className = 'visually-hidden';
                        sr.textContent = i + 1;
                        place.append(icon, sr);
                    } else {
                        place.textContent = i + 1;
                    }

                    const name = document.createElement('td');
                    name.className = 'sb-team';
                    name.style.color = t.color;
                    name.textContent = t.name;

                    const score = document.createElement('td');
                    score.className = 'sb-score text-end';
                    score.textContent = nf.format(t.score);

                    tr.append(place, name, score);
                    body.appendChild(tr);
                });
            }

            function render(view) {
                const empty = view.teams.length === 0;
                // per event ranks teams, overall ranks individual players
                const byTeam = view.mode === 'teams';
                $('chartHeading').textContent = byTeam ? 'Top 10 Teams' : 'Top 10 Players';
                $('nameHeading').textContent = byTeam ? 'Teams' : 'Players';
                $('emptyMsg').classList.toggle('d-none', !empty);
                renderChart(view);
                renderTable(view);
            }

            const evPoster = $('evPoster');
            const evPosterFallback = $('evPosterFallback');

            evPoster.addEventListener('error', () => {
                evPoster.classList.add('d-none');
                evPosterFallback.classList.remove('d-none');
            });

            function renderEventInfo(ev) {
                const live = ev.status === 'live';
                const badge = $('evStatus');
                badge.innerHTML = live
                    ? '<i class="bi bi-broadcast me-1"></i>LIVE'
                    : ev.status === 'upcoming'
                        ? '<i class="bi bi-clock me-1"></i>UPCOMING'
                        : '<i class="bi bi-check2 me-1"></i>FINISHED';
                badge.className = 'sb-status ' + (live ? 'sb-status-live' : 'sb-status-done');

                if (ev.poster) {
                    evPoster.classList.remove('d-none');
                    evPosterFallback.classList.add('d-none');
                    evPoster.src = ev.poster;
                    evPoster.alt = `${ev.name} poster`;
                } else {
                    evPoster.classList.add('d-none');
                    evPosterFallback.classList.remove('d-none');
                }

                $('evName').textContent = ev.name;
                $('evDates').textContent = ev.endedText
                    ? `${ev.dateRange} · ${ev.endedText}`
                    : ev.dateRange;

                $('evDetailsBtn').href = ev.detailsUrl || '#';
                $('evWriteupBtn').href = ev.writeupUrl || '#';

                $('evTeams').textContent = nf.format(ev.teamCount);
                $('evChallenges').textContent = ev.challenges;
                $('evDuration').textContent = ev.duration || '-';

                const first = ev.teams[0];
                $('evWinner').textContent = first ? first.name : '-';
                $('evWinner').style.color = first ? first.color : '#a78bfa';
                $('evWinnerLabel').textContent = live ? 'LEADER' : 'WINNER';

                renderPodium(ev);
            }

            // data from api
            const API_BASE = 'http://localhost:8000/api';
            const COLORS = ['#22d3ee', '#a78bfa', '#34d399', '#f472b6', '#fbbf24',
                            '#60a5fa', '#fb7185', '#a3e635', '#d8b4fe', '#fb923c'];
            const eventCache = new Map();
            let overallView = null;
            let requestSeq = 0;

            async function api(path) {
                const res = await fetch(`${API_BASE}${path}`, { headers: { Accept: 'application/json' } });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
                return data;
            }

            function safeUrl(url) {
                if (typeof url !== 'string' || url.trim() === '') return '';
                try {
                    const u = new URL(url, window.location.href);
                    return (u.protocol === 'http:' || u.protocol === 'https:') ? u.href : '';
                } catch {
                    return '';
                }
            }

            function posterUrl(image) {
                if (typeof image !== 'string' || image.trim() === '') return '';
                if (!/[\/:]/.test(image)) return `../assets/${encodeURIComponent(image)}`;
                return safeUrl(image);
            }

            function toDate(s) {
                return s ? new Date(s.replace(' ', 'T')) : null;
            }

            // rows are players ({user_id, username}) overall and teams ({team_id, name}) per event
            function toView(res) {
                const byTeam = res.mode === 'teams';
                const idOf = (r) => (byTeam ? r.team_id : r.user_id);
                const history = new Map((res.chart?.series || []).map((s) => [idOf(s), s.history]));
                return {
                    mode: byTeam ? 'teams' : 'players',
                    labels: res.chart?.labels || [],
                    teams: (res.data || []).map((r, i) => ({
                        id: idOf(r),
                        name: byTeam ? r.name : r.username,
                        score: r.score,
                        solved: r.solved,
                        color: COLORS[i % COLORS.length],
                        history: history.get(idOf(r)),
                    })),
                };
            }

            function toEventView(res) {
                const e = res.event;
                const start = toDate(e.starts_at);
                const end = toDate(e.ends_at);
                const dFmt = { weekday: 'short', day: 'numeric', month: 'short' };
                const days = start && end ? Math.max(1, Math.round((end - start) / 86400000)) : null;

                return {
                    ...toView(res),
                    id: e.id,
                    name: e.name,
                    status: e.status,
                    dateRange: start && end
                        ? `${start.toLocaleDateString('en-GB', dFmt)} – ${end.toLocaleDateString('en-GB', { ...dFmt, year: 'numeric' })}`
                        : (start ? `Starts ${start.toLocaleDateString('en-GB', { ...dFmt, year: 'numeric' })}` : ''),
                    endedText: e.status === 'finished' && end
                        ? `Ended ${end.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })}, ${end.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })}`
                        : '',
                    duration: days ? `${days} day${days > 1 ? 's' : ''}` : '-',
                    poster: posterUrl(e.image),
                    detailsUrl: `eventPage.php?id=${encodeURIComponent(e.id)}`,
                    writeupUrl: 'writeupPage.php?id=${encodeURIComponent(e.id)}',
                    challenges: e.challenges,
                    teamCount: e.teams ?? 0,
                };
            }

            function showError(msg) {
                $('loadError').textContent = msg;
                $('loadError').classList.toggle('d-none', !msg);
            }

            function errorText(err) {
                return err instanceof TypeError ? 'Cannot reach the server' : err.message;
            }

            async function loadEventList() {
                const select = $('eventSelect');
                const events = [];
                for (let page = 1; ; page++) {
                    const res = await api(`/events?sort=year&page=${page}`);
                    events.push(...res.data);
                    if (events.length >= res.total || res.data.length === 0) break;
                }
                select.replaceChildren(...events.map((ev) => {
                    const opt = document.createElement('option');
                    opt.value = String(ev.id);
                    opt.textContent = ev.name;
                    return opt;
                }));
                $('tabEvent').disabled = events.length === 0;
            }

            async function showEvent(id) {
                const seq = ++requestSeq;
                showError('');
                if (!id) {
                    render({ mode: 'teams', labels: [], teams: [] });
                    return;
                }
                try {
                    if (!eventCache.has(id)) {
                        eventCache.set(id, toEventView(await api(`/events/${encodeURIComponent(id)}/scoreboard`)));
                    }
                    if (seq !== requestSeq) return;
                    const ev = eventCache.get(id);
                    renderEventInfo(ev);
                    render(ev);
                } catch (err) {
                    if (seq !== requestSeq) return;
                    showError(errorText(err));
                    render({ mode: 'teams', labels: [], teams: [] });
                }
            }

            async function showOverall() {
                const seq = ++requestSeq;
                showError('');
                try {
                    if (!overallView) overallView = toView(await api('/scoreboard'));
                    if (seq !== requestSeq) return;
                    render(overallView);
                } catch (err) {
                    if (seq !== requestSeq) return;
                    showError(errorText(err));
                    render({ labels: [], teams: [] });
                }
            }

            function setTab(tab) {
                const isEvent = tab === 'event';
                $('tabOverall').classList.toggle('active', !isEvent);
                $('tabEvent').classList.toggle('active', isEvent);
                $('tabOverall').setAttribute('aria-pressed', String(!isEvent));
                $('tabEvent').setAttribute('aria-pressed', String(isEvent));
                $('eventPanel').classList.toggle('d-none', !isEvent);

                if (isEvent) {
                    showEvent($('eventSelect').value);
                } else {
                    showOverall();
                }
            }

            $('tabOverall').addEventListener('click', () => setTab('overall'));
            $('tabEvent').addEventListener('click', () => setTab('event'));
            $('eventSelect').addEventListener('change', (e) => showEvent(e.target.value));

            setTab('overall');
            loadEventList().catch(() => { $('tabEvent').disabled = true; });
        </script>
    </body>
</html>