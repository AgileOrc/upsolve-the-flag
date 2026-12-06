<?php

session_start();

if (!isset($_SESSION['userID'])) {
    header('Location: loginPage.php');
    exit();
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$wuId    = filter_input(INPUT_GET, 'w', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$eventId) {
    header('Location: dashboardPage.php');
    exit();
}

// keys = API category values, labels = what the UI shows
$categories = ['all' => 'All', 'web' => 'Web', 'crypto' => 'Crypto', 'forensics' => 'Forensics', 'pwn' => 'PWN', 'rev' => 'Reverse', 'misc' => 'Misc'];
?>
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Write Ups | Upsolve the Flag</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel='stylesheet' href='../assets/style.css'>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body class="d-flex flex-column min-vh-100">

    <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>

    <main class="wu-page container flex-grow-1 py-4" style="max-width: 1000px;">

        <p id="wuError" class="auth-error d-none" role="alert"></p>

        <?php if ($wuId): ?>

            <!-- ========== DETAIL ========== -->
            <a class="wu-back d-inline-flex align-items-center gap-2 mb-3" href="writeupPage.php?id=<?= (int)$eventId ?>">
                <i class="bi bi-chevron-left"></i> Back to write ups
            </a>

            <article class="wu-card wu-post" id="wuPost">
                <span class="wu-tag" id="wuTag"></span><span class="wu-pts" id="wuPts"></span>
                <h2 id="wuTitle"><span class="pf-skeleton" style="width: 280px;"></span></h2>
                <div class="wu-meta"><span id="wuAuthor"></span><span id="wuTime"></span><span id="wuChallenge"></span></div>

                <h3>Overview</h3>
                <div class="wu-md" id="wuOverview"></div>

                <h3>Solve script</h3>
                <pre class="wu-script" id="wuScript"></pre>

                <h3>Flag</h3>
                <div class="wu-flag" id="wuFlag"></div>
                <p class="wu-muted small mt-2 mb-0 d-none" id="wuFlagHint">Solve this challenge to reveal the flag.</p>

                <div class="text-end mt-3 d-none" id="wuOwnerActions">
                    <button type="button" class="btn btn-outline-danger btn-sm" id="wuDelete">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </article>

            <section class="wu-card wu-comments mt-4" aria-labelledby="commentTitle">
                <h3 id="commentTitle">Comments</h3>

                <div id="commentFeedback" class="auth-error mb-3 d-none" role="alert"></div>

                <form class="d-flex gap-3" id="commentForm">
                    <label for="comment" class="visually-hidden">Write a comment</label>
                    <input class="wu-input" id="comment" name="comment" type="text" maxlength="1000" placeholder="Write a comments" autocomplete="off" required>
                    <button type="submit" class="btn wu-btn wu-btn-primary px-4" id="commentBtn">Post</button>
                </form>

                <div id="commentList"></div>
                <p class="text-secondary text-center small mt-4 mb-0 d-none" id="commentEmpty">No comments yet. Be the first one!</p>
            </section>

        <?php else: ?>

            <!-- LIST -->
            <a class="wu-back d-inline-flex align-items-center gap-2 mb-3" href="dashboardPage.php">
                <i class="bi bi-chevron-left"></i> Back to dashboard
            </a>

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <h1 class="h3 fw-bold mb-1">Write Ups</h1>
                    <p class="small mb-0" id="wuEventName">&nbsp;</p>
                </div>
                <a href="createWriteupPage.php?id=<?= (int)$eventId ?>" class="btn wu-btn wu-btn-primary">
                    <i class="bi bi-plus-lg"></i> Create Write Up
                </a>
            </div>

            <div class="row g-3 mt-1 mb-3">
                <div class="col-12 col-lg">
                    <label class="wu-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="wuSearch" maxlength="100" placeholder="Find Write Ups...." aria-label="Cari write up">
                    </label>
                </div>
                <div class="col-12 col-lg-auto">
                    <select id="wuSort" class="form-select wu-select" aria-label="Urutkan write up">
                        <option value="popularity">Sort by popularity</option>
                        <option value="newest">Sort by newest</option>
                    </select>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter kategori">
                <?php foreach ($categories as $key => $label): ?>
                    <button type="button" class="wu-chip<?= $key === 'all' ? ' is-on' : '' ?>" data-cat="<?= $h($key) ?>"><?= $h($label) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-column gap-3" id="wuList"></div>

            <p id="wuLoading" class="text-center wu-muted py-5">Loading write ups...</p>
            <p id="wuEmpty" class="text-center wu-muted py-5 d-none">
                No write up match. Try another keyword or category.
            </p>
            <div class="text-center mt-3">
                <button type="button" id="wuMore" class="btn wu-btn d-none">Load more</button>
            </div>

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

    <script>
    const WU = {
        API_BASE: 'http://localhost:8000/api',
        EVENT_ID: <?= (int)$eventId ?>,
        WRITEUP_ID: <?= $wuId ? (int)$wuId : 'null' ?>,
        LABELS: <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    };

    async function wuApi(path, options = {}) {
        const res = await fetch(`${WU.API_BASE}${path}`, {
            credentials: 'include',
            ...options,
            headers: { Accept: 'application/json', ...(options.headers || {}) },
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            window.location.href = 'loginPage.php';
            throw new Error('Please sign in again');
        }
        if (!res.ok) {
            const err = new Error(data.error || `Request failed (${res.status})`);
            err.status = res.status;
            throw err;
        }
        return data;
    }

    function wuErrorText(err) {
        return err instanceof TypeError ? 'Cannot reach the server' : err.message;
    }

    function wuShowError(err) {
        const box = document.getElementById('wuError');
        box.textContent = wuErrorText(err);
        box.classList.remove('d-none');
    }

    function wuEl(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    // "2026-12-04 10:00:00" -> "2 days ago"
    function wuTimeAgo(value) {
        const d = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return '';
        const sec = Math.max(0, Math.round((Date.now() - d.getTime()) / 1000));
        const units = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];
        for (const [name, size] of units) {
            const n = Math.floor(sec / size);
            if (n >= 1) return `${n} ${name}${n > 1 ? 's' : ''} ago`;
        }
        return 'just now';
    }
    </script>

    <?php if (!$wuId): ?>
        <script>
        (function () {
            const list = document.getElementById('wuList');
            const q = document.getElementById('wuSearch');
            const sort = document.getElementById('wuSort');
            const chips = document.querySelectorAll('.wu-chip');
            const empty = document.getElementById('wuEmpty');
            const loading = document.getElementById('wuLoading');
            const more = document.getElementById('wuMore');
            let cat = 'all';
            let page = 1;
            let seq = 0;
            let debounce = null;

            function renderItem(w) {
                const a = wuEl('a', 'wu-card');
                a.href = `writeupPage.php?id=${WU.EVENT_ID}&w=${encodeURIComponent(w.id)}`;
                const meta = wuEl('div', 'wu-meta');
                meta.append(
                    wuEl('span', '', w.author),
                    wuEl('span', '', wuTimeAgo(w.created_at)),
                    wuEl('span', '', `${w.comment_count} Comments`),
                );
                a.append(wuEl('span', 'wu-tag', WU.LABELS[w.category] || w.category), wuEl('p', 'wu-title', w.title), meta);
                return a;
            }

            async function load(reset) {
                const mySeq = ++seq;
                if (reset) page = 1;
                const params = new URLSearchParams({ sort: sort.value, page: String(page) });
                const term = q.value.trim();
                if (term) params.set('search', term);
                if (cat !== 'all') params.set('category', cat);

                loading.classList.toggle('d-none', !reset);
                more.disabled = true;
                try {
                    const res = await wuApi(`/events/${WU.EVENT_ID}/writeups?${params}`);
                    if (mySeq !== seq) return;
                    document.getElementById('wuEventName').textContent = res.event.name;
                    document.title = `Write Ups - ${res.event.name} | Upsolve the Flag`;
                    const nodes = res.data.map(renderItem);
                    if (reset) list.replaceChildren(...nodes); else list.append(...nodes);
                    empty.classList.toggle('d-none', list.children.length > 0);
                    more.classList.toggle('d-none', res.page * res.per_page >= res.total);
                } catch (err) {
                    if (mySeq !== seq) return;
                    if (err.status === 404) {
                        window.location.href = 'dashboardPage.php';
                        return;
                    }
                    wuShowError(err);
                } finally {
                    if (mySeq === seq) {
                        loading.classList.add('d-none');
                        more.disabled = false;
                    }
                }
            }

            chips.forEach(btn => btn.addEventListener('click', () => {
                chips.forEach(c => c.classList.remove('is-on'));
                btn.classList.add('is-on');
                cat = btn.dataset.cat;
                load(true);
            }));
            q.addEventListener('input', () => {
                clearTimeout(debounce);
                debounce = setTimeout(() => load(true), 300);
            });
            sort.addEventListener('change', () => load(true));
            more.addEventListener('click', () => { page++; load(false); });
            load(true);
        })();
        </script>
    <?php else: ?>
        <script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js"></script>
        <script>
        (function () {
            const $ = id => document.getElementById(id);

            // overview is markdown written in createWriteupPage; always sanitize before inserting as HTML
            function renderMarkdown(box, text) {
                box.textContent = text;
                if (!window.marked || !window.DOMPurify) return;
                box.innerHTML = DOMPurify.sanitize(marked.parse(text, { breaks: true }));
                box.classList.add('is-rendered');
            }
            const form = $('commentForm');
            const input = $('comment');
            const listEl = $('commentList');
            const feedback = $('commentFeedback');
            let parentId = null;
            let mention = '';

            function showFeedback(msg) {
                feedback.textContent = msg;
                feedback.classList.toggle('d-none', !msg);
            }

            function renderComment(c, topId, isReply) {
                const row = wuEl('div', 'd-flex gap-2 ' + (isReply ? 'mt-3' : 'mt-4'));
                const avatar = wuEl('div', 'wu-avatar');
                avatar.setAttribute('aria-hidden', 'true');
                avatar.appendChild(wuEl('i', 'bi bi-person-fill'));

                const body = wuEl('div', isReply ? '' : 'flex-grow-1');
                const name = wuEl('div', 'wu-cname', c.author + ' ');
                name.appendChild(wuEl('span', '', wuTimeAgo(c.created_at)));

                const actions = wuEl('div', 'd-flex gap-3');
                const reply = wuEl('button', 'wu-reply', 'Reply');
                reply.type = 'button';
                reply.addEventListener('click', () => {
                    mention = `@${c.author}`;
                    parentId = topId;
                    input.value = `${mention} `;
                    input.focus();
                });
                actions.appendChild(reply);

                if (c.is_mine) {
                    const del = wuEl('button', 'wu-reply', 'Delete');
                    del.type = 'button';
                    del.addEventListener('click', async () => {
                        if (!window.confirm('Delete this comment? Replies to it will be removed too.')) return;
                        del.disabled = true;
                        try {
                            await wuApi(`/comments/${encodeURIComponent(c.id)}`, { method: 'DELETE' });
                            await loadComments();
                        } catch (err) {
                            showFeedback(wuErrorText(err));
                            del.disabled = false;
                        }
                    });
                    actions.appendChild(del);
                }

                body.append(name, wuEl('div', 'wu-ctext', c.body), actions);
                (c.replies || []).forEach(r => body.appendChild(renderComment(r, topId, true)));
                row.append(avatar, body);
                return row;
            }

            async function loadComments() {
                const res = await wuApi(`/writeups/${WU.WRITEUP_ID}/comments`);
                listEl.replaceChildren(...res.data.map(c => renderComment(c, c.id, false)));
                $('commentEmpty').classList.toggle('d-none', res.data.length > 0);
            }

            input.addEventListener('input', () => {
                if (!input.value.startsWith(mention)) { parentId = null; mention = ''; }
            });

            form.addEventListener('submit', async e => {
                e.preventDefault();
                const text = input.value.trim();
                if (!text) return;
                if (text.length > 1000) { showFeedback('Comment is max 1000 characters.'); return; }

                $('commentBtn').disabled = true;
                showFeedback('');
                try {
                    await wuApi(`/writeups/${WU.WRITEUP_ID}/comments`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(parentId ? { body: text, parent_id: parentId } : { body: text }),
                    });
                    form.reset();
                    parentId = null;
                    mention = '';
                    await loadComments();
                } catch (err) {
                    showFeedback(wuErrorText(err));
                } finally {
                    $('commentBtn').disabled = false;
                }
            });

            async function load() {
                try {
                    const w = await wuApi(`/writeups/${WU.WRITEUP_ID}`);
                    // keep the URL honest: a write-up from another event goes back to its own list
                    if (w.event.id !== WU.EVENT_ID) {
                        window.location.replace(`writeupPage.php?id=${w.event.id}&w=${w.id}`);
                        return;
                    }
                    document.title = `${w.title} | Write Ups | Upsolve the Flag`;
                    $('wuTag').textContent = WU.LABELS[w.category] || w.category;
                    $('wuPts').textContent = `${w.points} Pts`;
                    $('wuTitle').textContent = w.title;
                    $('wuAuthor').textContent = w.author;
                    $('wuTime').textContent = wuTimeAgo(w.created_at);
                    $('wuChallenge').textContent = w.challenge.name;
                    renderMarkdown($('wuOverview'), w.overview);
                    $('wuScript').textContent = w.solve_script;
                    $('wuFlag').textContent = w.flag;
                    $('wuFlagHint').classList.toggle('d-none', w.flag_revealed);
                    $('wuOwnerActions').classList.toggle('d-none', !w.is_author);
                    await loadComments();
                } catch (err) {
                    if (err.status === 404) {
                        window.location.href = `writeupPage.php?id=${WU.EVENT_ID}`;
                        return;
                    }
                    $('wuTitle').textContent = '';
                    wuShowError(err);
                }
            }

            $('wuDelete').addEventListener('click', async () => {
                if (!window.confirm('Are you sure you want to delete this write up?')) return;
                $('wuDelete').disabled = true;
                try {
                    await wuApi(`/writeups/${WU.WRITEUP_ID}`, { method: 'DELETE' });
                    window.location.href = `writeupPage.php?id=${WU.EVENT_ID}`;
                } catch (err) {
                    wuShowError(err);
                    $('wuDelete').disabled = false;
                }
            });

            load();
        })();
        </script>
    <?php endif; ?>

</body>

</html>
