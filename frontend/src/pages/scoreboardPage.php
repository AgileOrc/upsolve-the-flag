<?php

session_start();

// if (!isset($_SESSION['userID'])) {
//     header('Location: loginPage.php');
//     exit();
// }

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}


//DATA DUMMY
$teams = [
    1  => ['name' => 'CyberPhantom', 'color' => '#22d3ee'],
    2  => ['name' => 'RootAccess',   'color' => '#a78bfa'],
    3  => ['name' => 'NullPointer',  'color' => '#34d399'],
    4  => ['name' => 'ByteForce',    'color' => '#f472b6'],
    5  => ['name' => 'ZeroTrace',    'color' => '#fbbf24'],
    6  => ['name' => 'PacketStorm',  'color' => '#60a5fa'],
    7  => ['name' => 'ShadowRoot',   'color' => '#fb7185'],
    8  => ['name' => 'HexHunters',   'color' => '#a3e635'],
    9  => ['name' => 'Bitwise',      'color' => '#d8b4fe'],
    10 => ['name' => 'DarkTrace',    'color' => '#fb923c'],
];

$overallLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'];
$overallHistories = [
    1  => [0, 780, 1220, 1000, 1800, 2380, 2380, 2510, 2730, 3390, 3587],
    2  => [0, 510, 450, 1200, 1700, 1550, 2270, 2440, 2890, 3040, 3421],
    3  => [0, 370, 870, 1080, 1700, 1330, 1910, 2300, 2830, 3100, 3276],
    4  => [0, 200, 600, 810, 1190, 1320, 1600, 2050, 2270, 2750, 3149],
    5  => [0, 640, 1040, 1300, 2050, 2510, 2770, 2700, 2170, 2510, 2963],
    6  => [0, 1190, 1530, 2050, 2330, 2570, 2330, 1980, 1780, 1970, 2817],
    7  => [0, 280, 280, 280, 740, 2050, 1730, 2240, 1960, 2110, 2694],
    8  => [0, 330, 960, 1380, 1950, 2230, 2520, 2780, 2840, 2370, 2438],
    9  => [0, 130, 205, 485, 485, 900, 1290, 1290, 1550, 1720, 2176],
    10 => [0, 70, 80, 80, 80, 80, 810, 1460, 1690, 1530, 1853],
];

$eventRows = [
    [
        'id'         => 3,
        'name'       => 'COMPFEST 18',
        'start'      => '2026-08-29',
        'end'        => '2026-09-05',
        'endedText'  => 'Ended 5 Sep, 23:59 WIB',
        'duration'   => '7 days',
        'poster'     => '../assets/compfest18.png',
        'detailsUrl' => 'eventDetailPage.php?id=3',
        'writeupUrl' => 'writeupPage.php?event_id=3',
        'status'     => 'finished',
        'challenges' => 24,
        'teamCount'  => 128,
        'topScore'   => 2940,
    ],
    [
        'id'         => 2,
        'name'       => 'Hacktrace Independence Day Competition 2025',
        'start'      => '2025-08-15',
        'end'        => '2025-08-22',
        'endedText'  => 'Ended 22 Aug, 23:59 WIB',
        'duration'   => '7 days',
        'poster'     => '../assets/hidc2025.png',
        'detailsUrl' => 'eventDetailPage.php?id=2',
        'writeupUrl' => 'writeupPage.php?event_id=2',
        'status'     => 'finished',
        'challenges' => 20,
        'teamCount'  => 96,
        'topScore'   => 2600,
    ],
    [
        'id'         => 1,
        'name'       => 'Hacktrace Independence Day Competition 2024',
        'start'      => '2024-06-08',
        'end'        => '2024-06-15',
        'endedText'  => 'Ended 15 Jun, 23:59 WIB',
        'duration'   => '7 days',
        'poster'     => '../assets/hidc2024.png',
        'detailsUrl' => 'eventDetailPage.php?id=1',
        'writeupUrl' => 'writeupPage.php?event_id=1',
        'status'     => 'finished',
        'challenges' => 18,
        'teamCount'  => 72,
        'topScore'   => 2200,
    ],
];

function dummyHistories(array $teamIds, int $seed, int $points, int $topScore): array
{
    mt_srand($seed);
    shuffle($teamIds);
    $result = [];
    foreach ($teamIds as $rank => $id) {
        $target  = (int) round($topScore * (1 - $rank * 0.07));
        $weights = [];
        for ($i = 1; $i < $points; $i++) {
            $weights[] = mt_rand(5, 20);
        }
        $sum     = array_sum($weights);
        $history = [0];
        $running = 0;
        foreach ($weights as $w) {
            $running += $w;
            $history[] = (int) round($target * $running / $sum);
        }
        $result[$id] = $history;
    }
    return $result;
}

function buildRows(array $teams, array $histories, int $limit = 10): array
{
    $rows = [];
    foreach ($histories as $teamId => $history) {
        if (!isset($teams[$teamId]) || !$history) {
            continue;
        }
        $rows[] = [
            'id'      => $teamId,
            'name'    => $teams[$teamId]['name'],
            'color'   => $teams[$teamId]['color'],
            'history' => $history,
            'score'   => end($history),
        ];
    }
    usort($rows, fn($a, $b) => $b['score'] <=> $a['score']);
    return array_slice($rows, 0, $limit);
}

function dayLabels(string $start, string $end): array
{
    $labels = [];
    $period = new DatePeriod(
        new DateTime($start),
        new DateInterval('P1D'),
        (new DateTime($end))->modify('+1 day')
    );
    foreach ($period as $day) {
        $labels[] = $day->format('j M');
    }
    return $labels;
}

$events = [];
foreach ($eventRows as $ev) {
    $labels    = dayLabels($ev['start'], $ev['end']);
    $histories = dummyHistories(array_keys($teams), $ev['id'], count($labels), $ev['topScore']);
    
    $startDt   = new DateTime($ev['start']);
    $endDt     = new DateTime($ev['end']);
    $dateRange = $startDt->format('D j M') . ' – ' . $endDt->format('D j M Y');

    $events[]  = [
        'id'         => $ev['id'],
        'name'       => $ev['name'],
        'status'     => $ev['status'],
        'dateRange'  => $dateRange,
        'endedText'  => $ev['endedText'] ?? '',
        'duration'   => $ev['duration'] ?? '',
        'poster'     => $ev['poster'] ?? '',
        'detailsUrl' => $ev['detailsUrl'] ?? '#',
        'writeupUrl' => $ev['writeupUrl'] ?? '#',
        'challenges' => $ev['challenges'],
        'teamCount'  => $ev['teamCount'],
        'labels'     => $labels,
        'teams'      => buildRows($teams, $histories),
    ];
}

$payload = [
    'overall' => [
        'labels' => $overallLabels,
        'teams'  => buildRows($teams, $overallHistories),
    ],
    'events' => $events,
];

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
                            <a class="nav-link sb-link sb-nav-dashboard" href="dashboardPage.php">
                                <i class="bi bi-grid"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link sb-link sb-nav-scoreboard active" href="scoreboardPage.php" aria-current="page">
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

        <!-- Body -->
        <main class="flex-grow-1 py-5">
            <div class="container sb-container">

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

                        <select id="eventSelect" class="form-select sb-select" data-bs-theme="dark">
                            <?php foreach ($events as $ev): ?>
                                <option value="<?= (int) $ev['id'] ?>"><?= e($ev['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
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
                        <span>Top 10 Teams</span>
                    </h2>

                    <div class="sb-card sb-chart-card">
                        <div class="sb-chart-wrap">
                            <canvas id="scoreChart" role="img" aria-label="Line chart of the top 10 teams' score progression"></canvas>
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
                                        <th scope="col">Teams</th>
                                        <th scope="col" class="text-end">Score</th>
                                    </tr>
                                </thead>

                                <tbody id="rankBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <p id="emptyMsg" class="text-center text-white mt-3 d-none">No scores yet.</p>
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
            const SB = <?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

            const nf = new Intl.NumberFormat('en-US');
            const $ = (id) => document.getElementById(id);
            let chart = null;

            Chart.defaults.color = '#cbd5e1';
            Chart.defaults.font.family = "'Inter', system-ui, sans-serif";

            const profileTrigger = $('profileTrigger');
            const profileMenu = $('profileDropdownMenu');
            const profileWrap = $('profileDropdownWrap');

            function setProfileMenuOpen(open) {
                profileMenu.hidden = !open;
                profileMenu.classList.toggle('is-open', open);
                profileTrigger.setAttribute('aria-expanded', String(open));
            }

            profileTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                setProfileMenuOpen(profileMenu.hidden);
            });

            document.addEventListener('click', (e) => {
                if (!profileWrap.contains(e.target)) {
                    setProfileMenuOpen(false);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    setProfileMenuOpen(false);
                }
            });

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
                const datasets = view.teams.map((t) => ({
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

            function showEvent(id) {
                const ev = SB.events.find((x) => x.id === Number(id));
                if (!ev) {
                    render({ labels: [], teams: [] });
                    return;
                }
                renderEventInfo(ev);
                render(ev);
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
                    render(SB.overall);
                }
            }

            $('tabOverall').addEventListener('click', () => setTab('overall'));
            $('tabEvent').addEventListener('click', () => setTab('event'));
            $('eventSelect').addEventListener('change', (e) => showEvent(e.target.value));

            setTab('overall');
        </script>
    </body>
</html>