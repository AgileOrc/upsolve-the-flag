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

// events and challenges come from the API (see script below); this page only keeps the image upload endpoint
$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$backUrl = $eventId ? 'writeupPage.php?id=' . (int)$eventId : 'dashboardPage.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['upload'])) {
    header('Content-Type: application/json');

    $fail = function (int $code, string $message) {
        http_response_code($code);
        echo json_encode(['error' => $message]);
        exit();
    };

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $fail(403, "Upload failed. The file might be too big or the session isn't valid.");
    }

    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $fail(400, 'Upload failed. Check the file size and try again.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $fail(400, 'Maximum image size is 2 MB.');
    }

    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || !getimagesize($file['tmp_name'])) {
        $fail(400, 'The format must be PNG, JPG, GIF, or WEBP.');
    }

    $dir = __DIR__ . '/../uploads/writeups';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $fail(500, "Can't create an upload folder.");
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        $fail(500, 'Failed to save image.');
    }

    echo json_encode(['url' => '../uploads/writeups/' . $name]);
    exit();
}


$toolbar = [
    'bold'   => ['icon' => 'bi-type-bold',   'label' => 'Bold'],
    'italic' => ['icon' => 'bi-type-italic', 'label' => 'Italic'],
    'code'   => ['icon' => 'bi-code-slash',  'label' => 'Code'],
    'link'   => ['icon' => 'bi-link-45deg',  'label' => 'Link'],
    'image'  => ['icon' => 'bi-image',       'label' => 'Image'],
    'list'   => ['icon' => 'bi-list-ul',     'label' => 'List'],
];
?>


<!DOCTYPE html>
<html lang='en'>
    <head>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1'>
        <title>Create Write Up | Upsolve the Flag</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel='stylesheet' href='../assets/style.css'>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    </head>

    <body class="d-flex flex-column min-vh-100">

        <?php $activePage = 'dashboard'; require __DIR__ . '/../components/navBar.php'; ?>

        <main class="wu-page container flex-grow-1 py-5" style="max-width: 1220px;">

            <h1 class="cw-heading">Create Write Up</h1>

            <form class="cw-card" id="cwForm" novalidate>
                <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">

                <div class='auth-error mb-3 d-none' role="alert" id="cwError"></div>

                <div class="cw-selects">
                    <div class="cw-select-wrap">
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        <label for="cwEvent" class="visually-hidden">Event</label>
                        <select id="cwEvent" name="event" class="cw-field cw-select" required>
                            <option value="">Loading events...</option>
                        </select>
                    </div>

                    <div class="cw-select-wrap">
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        <label for="cwChallenge" class="visually-hidden">Challenge</label>
                        <select id="cwChallenge" name="challenge" class="cw-field cw-select" required>
                            <option value="">Select challenge</option>
                        </select>
                    </div>
                </div>

                <label for="cwTitle" class="visually-hidden">Write up title</label>
                <input class="cw-field mt-4" id="cwTitle" name="title" type="text" maxlength="120"
                    placeholder="Write up title" required>
                <p class="small text-secondary mt-2 mb-0">You can only write up challenges you have already solved.</p>

                <div class="cw-editor mt-4">
                    <div class="cw-toolbar" role="toolbar" aria-label="Format markdown">
                        <?php foreach ($toolbar as $action => $t): ?>
                            <button type="button" class="cw-tool" data-action="<?= $h($action) ?>"
                                title="<?= $h($t['label']) ?>" aria-label="<?= $h($t['label']) ?>">
                                <i class="bi <?= $h($t['icon']) ?>"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <input type="file" id="cwImage" accept="image/png,image/jpeg,image/gif,image/webp" hidden>

                    <div class="cw-panes">
                        <label for="cwContent" class="visually-hidden">Overview</label>
                        <textarea class="cw-input" id="cwContent" name="overview" maxlength="5000"
                            placeholder="Overview: explain your approach in markdown..." required></textarea>
                        <div class="cw-preview" id="cwPreview" aria-label="Preview"></div>
                    </div>
                </div>

                <p class="small text-secondary mt-2 mb-0" id="cwUploadStatus" role="status"></p>

                <label for="cwScript" class="visually-hidden">Solve script</label>
                <textarea class="cw-field cw-input mt-4" id="cwScript" name="solve_script" maxlength="20000" rows="8"
                    spellcheck="false" placeholder="Solve script / exploit" required style="font-family: monospace;"></textarea>

                <label for="cwFlag" class="visually-hidden">Flag</label>
                <input class="cw-field mt-4" id="cwFlag" name="flag" type="text" maxlength="256" autocomplete="off"
                    placeholder="Flag (must match the challenge)" required>

                <div class="d-flex justify-content-end gap-3 mt-4">
                    <a href="<?= $h($backUrl) ?>" class="cw-btn cw-btn-cancel">Cancel</a>
                    <button type="submit" class="cw-btn cw-btn-publish" id="cwPublish">Publish</button>
                </div>
            </form>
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
        <script src="https://cdn.jsdelivr.net/npm/marked@12.0.2/marked.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js"></script>

        <script>
            (function () {
                const API_BASE = 'http://localhost:8000/api';
                const INITIAL_EVENT = <?= $eventId ? (int)$eventId : 'null' ?>;
                const form = document.getElementById('cwForm');
                const errorBox = document.getElementById('cwError');
                const eventSel = document.getElementById('cwEvent');
                const challengeSel = document.getElementById('cwChallenge');
                const input = document.getElementById('cwContent');
                const preview = document.getElementById('cwPreview');
                const publishBtn = document.getElementById('cwPublish');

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

                function showError(err) {
                    errorBox.textContent = err ? (err instanceof TypeError ? 'Cannot reach the server' : (err.message || String(err))) : '';
                    errorBox.classList.toggle('d-none', !err);
                }

                async function loadEvents() {
                    const events = [];
                    for (let page = 1; page <= 50; page++) {
                        const res = await api(`/events?sort=year&page=${page}`);
                        events.push(...res.data);
                        if (events.length >= res.total || res.data.length === 0) break;
                    }
                    eventSel.length = 0;
                    eventSel.add(new Option('Select event', ''));
                    events.forEach(e => eventSel.add(new Option(e.name, String(e.id))));
                    if (INITIAL_EVENT && events.some(e => e.id === INITIAL_EVENT)) {
                        eventSel.value = String(INITIAL_EVENT);
                        await loadChallenges();
                    }
                }

                // only solved challenges can be written up (the API enforces this too)
                async function loadChallenges() {
                    challengeSel.length = 1;
                    if (!eventSel.value) return;
                    const res = await api(`/events/${encodeURIComponent(eventSel.value)}/challenges`);
                    res.data.forEach(c => {
                        const opt = new Option(c.solved ? c.name : `${c.name} (not solved yet)`, String(c.id));
                        opt.disabled = !c.solved;
                        challengeSel.add(opt);
                    });
                }

                eventSel.addEventListener('change', () => {
                    showError(null);
                    loadChallenges().catch(showError);
                });

                form.addEventListener('submit', async e => {
                    e.preventDefault();
                    showError(null);

                    const body = {
                        challenge_id: Number(challengeSel.value),
                        title: document.getElementById('cwTitle').value.trim(),
                        overview: input.value.trim(),
                        solve_script: document.getElementById('cwScript').value,
                        flag: document.getElementById('cwFlag').value.trim(),
                    };
                    if (!eventSel.value) return showError(new Error('Please select an event first.'));
                    if (!body.challenge_id) return showError(new Error('Choose a challenge you have solved.'));
                    if (!body.title || !body.overview || !body.solve_script.trim() || !body.flag) {
                        return showError(new Error('Title, overview, solve script and flag are required.'));
                    }

                    publishBtn.disabled = true;
                    try {
                        const res = await api('/writeups', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(body),
                        });
                        window.location.href = `writeupPage.php?id=${encodeURIComponent(eventSel.value)}&w=${encodeURIComponent(res.id)}`;
                    } catch (err) {
                        showError(err);
                        publishBtn.disabled = false;
                    }
                });

                function render() {
                    const text = input.value;
                    preview.classList.toggle('is-empty', !text.trim());

                    if (!text.trim()) {
                        preview.textContent = 'Preview';
                    } else if (window.marked && window.DOMPurify) {
                        preview.innerHTML = DOMPurify.sanitize(marked.parse(text, { breaks: true }));
                    } else {
                        preview.textContent = text;
                    }
                }

                const formats = {
                    bold:   ['**', '**', 'bold text'],
                    italic: ['*', '*', 'italic text'],
                    code:   ['`', '`', 'code'],
                    link:   ['[', '](https://)', 'link text'],
                };

                function applyFormat(action) {
                    let start = input.selectionStart;
                    let end = input.selectionEnd;
                    let before, after, body;

                    if (action === 'list') {
                        start = input.value.slice(0, start).lastIndexOf('\n') + 1;
                        before = '';
                        after = '';
                        body = (input.value.slice(start, end) || 'list item').replace(/^/gm, '- ');
                    } else {
                        [before, after, body] = formats[action];
                        body = input.value.slice(start, end) || body;

                        if (action === 'code') {
                            const atLineStart = start === 0 || input.value[start - 1] === '\n';
                            const atLineEnd = end === input.value.length || input.value[end] === '\n';
                            const emptyLine = start === end && atLineStart && atLineEnd;

                            if (emptyLine || body.includes('\n')) {
                                before = (atLineStart ? '' : '\n') + '```\n';
                                after = '\n```' + (atLineEnd ? '' : '\n');
                            }
                        }
                    }

                    input.setRangeText(before + body + after, start, end);
                    input.focus();
                    input.setSelectionRange(start + before.length, start + before.length + body.length);
                    render();
                }

                document.querySelectorAll('.cw-tool').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (btn.dataset.action === 'image') {
                            fileInput.click();
                        } else {
                            applyFormat(btn.dataset.action);
                        }
                    });
                });

                const fileInput = document.getElementById('cwImage');
                const status = document.getElementById('cwUploadStatus');
                const csrf = document.querySelector('input[name="csrf"]').value;

                fileInput.addEventListener('change', async () => {
                    const file = fileInput.files[0];
                    fileInput.value = '';
                    if (!file) return;

                    if (file.size > 2 * 1024 * 1024) {
                        status.textContent = 'Maximum image size is 2 MB.';
                        return;
                    }

                    const data = new FormData();
                    data.append('csrf', csrf);
                    data.append('image', file);
                    status.textContent = 'Uploading image...';

                    try {
                        const res = await fetch('createWriteupPage.php?upload=1', { method: 'POST', body: data });
                        const json = await res.json();
                        if (!res.ok) throw new Error(json.error);

                        const alt = file.name.replace(/\.[^.]*$/, '').replace(/[\[\]\r\n]/g, '');
                        input.setRangeText(`![${alt}](${json.url})`, input.selectionStart, input.selectionEnd, 'end');
                        input.focus();
                        status.textContent = '';
                        render();
                    } catch (err) {
                        status.textContent = err.message || 'Upload failed.';
                    }
                });
                input.addEventListener('input', render);
                render();
                loadEvents().catch(showError);
            })();
        </script>

    </body>
</html>