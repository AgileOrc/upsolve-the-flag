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

<body class="d-flex flex-column min-vh-100">

    <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>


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
                <select id="dbSortPop" class="form-select db-select" aria-label="Sort by popularity">
                    <option value="">Sort by popularity</option>
                    <option value="desc">Most players</option>
                    <option value="asc">Fewest players</option>
                </select>
            </div>
            <div class="col-6 col-lg-auto">
                <select id="dbSortYear" class="form-select db-select" aria-label="Sort by year">
                    <option value="">Sort by year</option>
                    <option value="desc">Newest first</option>
                    <option value="asc">Oldest first</option>
                </select>
            </div>
        </div>

        <!-- Event cards -->
        <div class="row g-4" id="dbList">
            <p id="dbLoading" class="text-center db-muted py-5 mb-0">Loading events...</p>
        </div>

        <p id="dbEmpty" class="text-center db-muted py-5 d-none">No events match. Try another keyword.</p>
        <p id="dbError" class="auth-error d-none" role="alert"></p>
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
        const API_BASE = 'http://localhost:8000/api';
        const list = document.getElementById('dbList');
        const q = document.getElementById('dbSearch');
        const sortPop = document.getElementById('dbSortPop');
        const sortYear = document.getElementById('dbSortYear');
        const empty = document.getElementById('dbEmpty');
        const errorBox = document.getElementById('dbError');
        let items = [];

        async function api(path) {
            const res = await fetch(`${API_BASE}${path}`, { credentials: 'include', headers: { Accept: 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.error || `Request failed (${res.status})`);
            return data;
        }

        function formatDate(value) {
            if (!value) return '-';
            const d = new Date(String(value).replace(' ', 'T'));
            if (Number.isNaN(d.getTime())) return String(value);
            return d.toLocaleString('en-GB', {
                weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit',
            });
        }

        function el(tag, className, text) {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function icon(name) {
            return el('i', `bi bi-${name}`);
        }

        function dateRow(kind, label, value) {
            const row = el('div', 'db-row');
            const ico = el('span', `db-ico db-ico-${kind}`);
            ico.appendChild(icon(kind === 'start' ? 'calendar-check' : 'calendar-x'));
            const text = el('div');
            text.append(el('strong', '', label), el('small', '', formatDate(value)));
            row.append(ico, text);
            return row;
        }

        function renderCard(e, index) {
            const id = Number(e.id);
            const players = Number(e.players_joined) || 0;
            const year = e.starts_at ? new Date(String(e.starts_at).replace(' ', 'T')).getFullYear() : 0;

            const col = el('div', 'col-12 col-md-6 col-xl-4 db-item');
            col.dataset.index = String(index);
            col.dataset.name = String(e.name).toLowerCase();
            col.dataset.players = String(players);
            col.dataset.year = String(year || 0);

            const card = el('article', 'db-card');

            const thumb = el('div', 'db-thumb');
            if (e.image) {
                const img = el('img');
                img.src = '../assets/' + encodeURIComponent(e.image);
                img.alt = e.name;
                thumb.appendChild(img);
            }
            const badge = el('span', 'db-players');
            badge.append(icon('people'), ` ${players} players joined`);
            thumb.appendChild(badge);

            const actions = el('div', 'db-actions');
            const details = el('a', 'btn db-btn db-btn-primary', 'View Details ');
            details.href = `eventPage.php?id=${id}`;
            details.appendChild(icon('box-arrow-up-right'));
            const writeups = el('a', 'btn db-btn db-btn-outline', 'View Write Up ');
            writeups.href = `writeupPage.php?id=${id}`;
            writeups.appendChild(icon('file-earmark-text'));
            actions.append(details, writeups);

            card.append(thumb, el('h2', 'db-title', e.name), dateRow('start', 'Starts', e.starts_at), dateRow('end', 'Ends', e.ends_at), actions);
            col.appendChild(card);
            return col;
        }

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

        async function loadEvents() {
            const events = [];
            for (let page = 1; page <= 50; page++) {
                const res = await api(`/events?sort=year&page=${page}`);
                events.push(...res.data);
                if (events.length >= res.total || res.data.length === 0) break;
            }
            return events;
        }

        loadEvents()
            .then(events => {
                list.replaceChildren();
                items = events.map(renderCard);
                items.forEach(item => list.appendChild(item));
                apply();
            })
            .catch(err => {
                list.replaceChildren();
                errorBox.textContent = err instanceof TypeError ? 'Cannot reach the server' : err.message;
                errorBox.classList.remove('d-none');
            });

        q.addEventListener('input', apply);
        sortPop.addEventListener('change', () => { if (sortPop.value) sortYear.value = ''; apply(); });
        sortYear.addEventListener('change', () => { if (sortYear.value) sortPop.value = ''; apply(); });
    })();
    </script>
</body>
</html>