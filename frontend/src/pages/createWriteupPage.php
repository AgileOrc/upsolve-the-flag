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

//dummy data
$events = [
    1 => 'Hacktrace Independence Day Competition 2024',
    2 => 'Hacktrace Independence Day Competition 2025',
    3 => 'COMPFEST 18',
];

$challenges = [
    1 => [
        101 => ['name' => 'Secret Login', 'category' => 'Web', 'points' => 500],
        102 => ['name' => 'Caesar\'s Cousin', 'category' => 'Crypto', 'points' => 200],
        103 => ['name' => 'Hidden Packet', 'category' => 'Forensic', 'points' => 400],
    ],
    2 => [
        201 => ['name' => 'Buffer Party', 'category' => 'PWN', 'points' => 450],
        202 => ['name' => 'Crack Me', 'category' => 'Reverse', 'points' => 300],
    ],
    3 => [
        301 => ['name' => 'Cookie Monster', 'category' => 'Web', 'points' => 250],
        302 => ['name' => 'Weak RSA', 'category' => 'Crypto', 'points' => 350],
    ],
];

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$eventId || !isset($events[$eventId])) {
    $eventId = null;
}

$backUrl = $eventId ? 'writeupPage.php?id=' . (int)$eventId : 'dashboardPage.php';

$old = [
    'event'     => (int)$eventId,
    'challenge' => 0,
    'title'     => '',
    'content'   => '',
];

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

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['event']     = filter_input(INPUT_POST, 'event', FILTER_VALIDATE_INT) ?: 0;
    $old['challenge'] = filter_input(INPUT_POST, 'challenge', FILTER_VALIDATE_INT) ?: 0;
    $old['title']     = trim((string)($_POST['title'] ?? ''));

    $old['content']   = trim(str_replace("\r\n", "\n", (string)($_POST['content'] ?? '')));

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        $flash = 'Invalid session. Reload the page and try again.';
    } elseif (!isset($events[$old['event']])) {
        $flash = 'Please select an event first.';
    } elseif (!isset($challenges[$old['event']][$old['challenge']])) {
        $flash = 'Choose the challenge that matches the event.';
    } elseif ($old['title'] === '' || mb_strlen($old['title']) > 100) {
        $flash = 'The title must be filled in and must not exceed 100 characters.';
    } elseif ($old['content'] === '' || mb_strlen($old['content']) > 20000) {
        $flash = 'The write-up content must be filled in and must not exceed 20,000 characters.';
    } else {
        $challenge = $challenges[$old['event']][$old['challenge']];

        $_SESSION['wu_posts'][$old['event']][] = [
            'challengeId' => $old['challenge'],
            'category'    => $challenge['category'],
            'points'      => $challenge['points'],
            'title'       => $old['title'],
            'author'      => 'You',
            'content'     => $old['content'],
            'ts'          => time(),
            'comments'    => [],
        ];

        header('Location: writeupPage.php?id=' . (int)$old['event']);
        exit();
    }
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

            <form class="cw-card" method="POST" action="createWriteupPage.php<?= $eventId ? '?id=' . (int)$eventId : '' ?>">
                <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">

                <?php if ($flash): ?>
                    <div class='auth-error mb-3' role="alert">
                        <i class='bi bi-exclamation-triangle-fill me-1'></i><?= $h($flash) ?>
                    </div>
                <?php endif; ?>

                <div class="cw-selects">
                    <div class="cw-select-wrap">
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        <label for="cwEvent" class="visually-hidden">Event</label>
                        <select id="cwEvent" name="event" class="cw-field cw-select" required>
                            <option value="">Select event</option>
                            <?php foreach ($events as $eid => $name): ?>
                                <option value="<?= (int)$eid ?>"<?= $old['event'] === $eid ? ' selected' : '' ?>><?= $h($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="cw-select-wrap">
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        <label for="cwChallenge" class="visually-hidden">Challenge</label>
                        <select id="cwChallenge" name="challenge" class="cw-field cw-select" required>
                            <option value="">Select challenge</option>
                            <?php foreach ($challenges[$old['event']] ?? [] as $cid => $c): ?>
                                <option value="<?= (int)$cid ?>"<?= $old['challenge'] === $cid ? ' selected' : '' ?>><?= $h($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <label for="cwTitle" class="visually-hidden">Write up title</label>
                <input class="cw-field mt-4" id="cwTitle" name="title" type="text" maxlength="100"
                    placeholder="Write up title" value="<?= $h($old['title']) ?>" required>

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
                        <label for="cwContent" class="visually-hidden">Isi write up</label>
                        <textarea class="cw-input" id="cwContent" name="content" maxlength="20000"
                            placeholder="Write in markdown..." required><?= "\n" . $h($old['content']) ?></textarea>
                        <div class="cw-preview" id="cwPreview" aria-label="Preview"></div>
                    </div>
                </div>

                <p class="small text-secondary mt-2 mb-0" id="cwUploadStatus" role="status"></p>

                <div class="d-flex justify-content-end gap-3 mt-4">
                    <a href="<?= $h($backUrl) ?>" class="cw-btn cw-btn-cancel">Cancel</a>
                    <button type="submit" class="cw-btn cw-btn-publish">Publish</button>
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
                const challenges = <?= json_encode($challenges, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                const eventSel = document.getElementById('cwEvent');
                const challengeSel = document.getElementById('cwChallenge');
                const input = document.getElementById('cwContent');
                const preview = document.getElementById('cwPreview');

                eventSel.addEventListener('change', () => {
                    challengeSel.length = 1;
                    Object.entries(challenges[eventSel.value] || {}).forEach(([id, c]) => {
                        challengeSel.add(new Option(c.name, id));
                    });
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
            })();
        </script>

    </body>
</html>