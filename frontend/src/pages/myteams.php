<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['userID']) || !filter_var($_SESSION['userID'], FILTER_VALIDATE_INT)) {
    header('Location: loginPage.php');
    exit();
}

// form limits shown in the UI; the API (TeamsController) is what actually enforces them
const MAX_MEMBERS = 5;
const NAME_MIN = 3;
const NAME_MAX = 32;
const DESC_MAX = 255;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Teams - Upsolve the Flag</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="teams-page d-flex flex-column min-vh-100">
<?php $activePage = 'teams'; require __DIR__ . '/../components/navBar.php'; ?>

<main class="container tm-wrap flex-grow-1 py-4">
    <div id="tmAlert" class="alert alert-dismissible fade show d-none" role="alert">
        <span id="tmAlertText"></span>
        <button type="button" class="btn-close" aria-label="Close" id="tmAlertClose"></button>
    </div>

    <p id="tmLoading" class="text-center tm-muted py-5 mb-0">Loading your team...</p>

    <!-- No team yet -->
    <section class="tm-card tm-empty d-none" id="tmEmpty">
        <div class="tm-empty-icon"><i class="bi bi-people"></i></div>
        <h1 class="tm-heading fs-4 mb-3">My Teams</h1>
        <p class="tm-muted mb-4">You haven't joined any team yet. Create your own team or join one with an invite code to compete together in events.</p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <button class="btn tm-btn-primary px-4" data-bs-toggle="modal" data-bs-target="#createTeamModal">
                <i class="bi bi-plus-lg me-1"></i> Create Team
            </button>
            <button class="btn tm-btn-dark px-4" data-bs-toggle="modal" data-bs-target="#joinTeamModal">
                Join Team
            </button>
        </div>
    </section>

    <!-- Team view -->
    <div class="d-none" id="tmTeam">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h1 class="tm-heading mb-1">My Teams</h1>
                <p class="tm-subtitle mb-0">Manage your team, members and invite code.</p>
            </div>
            <button class="btn tm-btn-dark" type="button" disabled title="You can only be in one team">
                Join Team
            </button>
        </div>

        <section class="tm-card tm-team-banner mb-4">
            <div class="tm-avatar" id="tmInitials"></div>
            <div class="flex-grow-1">
                <h2 class="text-white fs-5 fw-bold mb-1" id="tmName"></h2>
                <div class="tm-muted small" id="tmMeta"></div>
                <p class="tm-muted small mb-0 mt-1 d-none" id="tmDescription" style="white-space: pre-line;"></p>
            </div>
            <!-- only the captain gets the invite code from the API -->
            <div class="tm-code-wrap d-none captain-only">
                <small class="tm-muted d-block mb-1">Invite code</small>
                <div class="tm-code">
                    <span id="inviteCode"></span>
                    <button type="button" class="btn btn-sm text-info p-0 ms-2" id="copyInvite" aria-label="Copy invite code"><i class="bi bi-copy"></i></button>
                </div>
            </div>
            <button class="btn tm-btn-primary d-none captain-only" data-bs-toggle="modal" data-bs-target="#editTeamModal">Edit Team</button>
        </section>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Team Rank</small><strong id="tmRank">-</strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Total Score</small><strong id="tmScore">0</strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Members</small><strong id="tmMemberStat"></strong></div></div>
            <div class="col-6 col-lg-3"><div class="tm-card tm-stat"><small>Most Solved Category</small><strong id="tmCategory">-</strong></div></div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <section class="tm-card tm-section">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="tm-section-title mb-0">Members</h2>
                        <span class="tm-muted small" id="tmMemberCount"></span>
                    </div>
                    <div class="tm-member tm-muted small fw-semibold">
                        <span>Member</span><span class="tm-member-solves">Solves</span><span class="tm-member-points">Points</span><span>Action</span>
                    </div>
                    <div id="tmMembers"></div>
                </section>
            </div>

            <div class="col-12 col-lg-5">
                <section class="tm-card tm-section mb-4">
                    <h2 class="tm-section-title">Event History</h2>
                    <div id="tmEvents"></div>
                </section>

                <section class="tm-card tm-section tm-settings">
                    <h2 class="tm-section-title mb-2">Team Settings</h2>
                    <button type="button" class="w-100 d-none captain-only" data-bs-toggle="modal" data-bs-target="#editTeamModal">
                        <span class="fw-semibold">Edit Team Info</span><small>Change team name and description</small>
                    </button>
                    <button class="w-100 d-none captain-only" type="button" id="tmRegenerate">
                        <span class="fw-semibold">Regenerate Invite Code</span><small>The old code will stop working</small>
                    </button>
                    <button class="w-100 danger d-none captain-only" type="button" id="tmDisband">
                        <span class="fw-semibold">Disband Team</span><small>Captain only. This cannot be undone</small>
                    </button>
                    <button class="w-100 danger d-none member-only" type="button" id="tmLeave">
                        <span class="fw-semibold">Leave Team</span><small>You will lose access to this team's score</small>
                    </button>
                </section>
            </div>
        </div>
    </div>
</main>

<footer class="teams-footer py-2 mt-auto border-top border-secondary border-opacity-25">
    <div class="container"><p class="text-secondary small mb-0">&copy; 2026 Upsolve the Flag. All rights reserved.</p></div>
</footer>

<!-- Create Team Modal -->
<div class="modal fade tm-modal" id="createTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="createTeamForm">
                <div class="modal-header border-secondary border-opacity-25">
                    <div><h2 class="modal-title fs-5 fw-bold">Create Team</h2><p class="tm-muted small mb-0">You will become the captain of this team.</p></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label for="team_name" class="form-label">Team name</label><input class="form-control" id="team_name" name="name" minlength="<?= NAME_MIN ?>" maxlength="<?= NAME_MAX ?>" required placeholder="e.g. RootAccess"></div>
                    <div><label for="description" class="form-label">Description (optional)</label><textarea class="form-control" id="description" name="description" maxlength="<?= DESC_MAX ?>" rows="3" placeholder="Tell others about your team"></textarea></div>
                    <p class="text-danger small mt-3 mb-0 d-none modal-error" role="alert"></p>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary px-4">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Join Team Modal -->
<div class="modal fade tm-modal" id="joinTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="joinTeamForm">
                <div class="modal-header border-secondary border-opacity-25">
                    <div><h2 class="modal-title fs-5 fw-bold">Join Team</h2><p class="tm-muted small mb-0">Ask your team captain for the invite code.</p></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="invite_code" class="form-label">Invite Code</label>
                    <input class="form-control text-uppercase" id="invite_code" name="invite_code" maxlength="12" required placeholder="UPS-XXXXXXXX" autocomplete="off">
                    <div class="tm-muted small mt-3 p-3 rounded tm-info-note">A team can have up to <?= MAX_MEMBERS ?> members. You can only be in one team at a time.</div>
                    <p class="text-danger small mt-3 mb-0 d-none modal-error" role="alert"></p>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary px-4">Join Team</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Team Modal (captain only) -->
<div class="modal fade tm-modal" id="editTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editTeamForm">
                <div class="modal-header border-secondary border-opacity-25">
                    <h2 class="modal-title fs-5 fw-bold">Edit Team</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label for="edit_team_name" class="form-label">Team name</label><input class="form-control" id="edit_team_name" name="name" minlength="<?= NAME_MIN ?>" maxlength="<?= NAME_MAX ?>" required></div>
                    <div><label for="edit_description" class="form-label">Description</label><textarea class="form-control" id="edit_description" name="description" maxlength="<?= DESC_MAX ?>" rows="3"></textarea></div>
                    <p class="text-danger small mt-3 mb-0 d-none modal-error" role="alert"></p>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn tm-btn-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tm-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const API_BASE = 'http://localhost:8000/api';
    const CATEGORY_LABELS = { web: 'Web', pwn: 'Pwn', crypto: 'Crypto', rev: 'Reverse', forensics: 'Forensics', misc: 'Misc' };
    const $ = id => document.getElementById(id);
    let team = null;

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

    function send(path, method, body) {
        return api(path, {
            method,
            headers: body ? { 'Content-Type': 'application/json' } : {},
            body: body ? JSON.stringify(body) : undefined,
        });
    }

    function errorText(err) {
        return err instanceof TypeError ? 'Cannot reach the server' : err.message;
    }

    function showAlert(message, type = 'success') {
        $('tmAlertText').textContent = message;
        $('tmAlert').className = `alert alert-${type} alert-dismissible fade show`;
    }
    $('tmAlertClose').addEventListener('click', () => $('tmAlert').classList.add('d-none'));

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function formatDate(value, options) {
        if (!value) return null;
        const d = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(d.getTime()) ? null : d.toLocaleDateString('en-GB', options);
    }

    function renderMember(m) {
        const row = el('div', 'tm-member');
        const who = el('div');
        who.append(el('div', 'tm-member-name', m.username), el('div', 'tm-member-meta', m.role === 'captain' ? 'Captain' : 'Member'));

        const action = el('div');
        if (team.is_captain && m.role !== 'captain') {
            const kick = el('button', 'btn btn-sm btn-outline-danger', 'Kick');
            kick.type = 'button';
            kick.addEventListener('click', () => runAction(
                `Remove ${m.username} from the team?`,
                () => send(`/teams/me/members/${encodeURIComponent(m.id)}`, 'DELETE'),
                'Member removed from the team.',
                kick,
            ));
            action.appendChild(kick);
        } else {
            action.appendChild(el('span', 'tm-muted small', '—'));
        }

        row.append(
            who,
            el('span', 'tm-member-solves', String(m.solves)),
            el('span', 'tm-member-points tm-points', m.points.toLocaleString()),
            action,
        );
        return row;
    }

    function renderEvent(e) {
        const row = el('div', 'tm-event');
        const left = el('div');
        left.append(
            el('div', 'text-white fw-semibold small', e.name),
            el('div', 'tm-muted small', formatDate(e.starts_at, { day: '2-digit', month: 'short', year: 'numeric' }) || 'Date unavailable'),
        );
        const right = el('div', 'text-end');
        right.append(
            el('div', 'text-info fw-bold', `${e.points.toLocaleString()} pts`),
            el('div', 'tm-muted small', `${e.solves} solves` + (e.rank ? ` · #${e.rank}` : '')),
        );
        row.append(left, right);
        return row;
    }

    function render(data) {
        team = data;
        $('tmLoading').classList.add('d-none');
        $('tmEmpty').classList.toggle('d-none', team !== null);
        $('tmTeam').classList.toggle('d-none', team === null);
        if (!team) return;

        const members = `${team.member_count} / ${team.max_members}`;
        const created = formatDate(team.created_at, { month: 'short', year: 'numeric' });
        $('tmInitials').textContent = team.initials;
        $('tmName').textContent = team.name;
        $('tmMeta').textContent = `Team captain: ${team.captain.username} · ${team.member_count} of ${team.max_members} members` + (created ? ` · Created ${created}` : '');
        $('tmDescription').textContent = team.description || '';
        $('tmDescription').classList.toggle('d-none', !team.description);

        document.querySelectorAll('.captain-only').forEach(n => n.classList.toggle('d-none', !team.is_captain));
        document.querySelectorAll('.member-only').forEach(n => n.classList.toggle('d-none', team.is_captain));
        $('inviteCode').textContent = team.invite_code || '';

        $('tmRank').textContent = team.rank ? `#${team.rank}` : '-';
        $('tmScore').textContent = team.total_score.toLocaleString();
        $('tmMemberStat').textContent = members;
        $('tmMemberCount').textContent = members;
        $('tmCategory').textContent = team.most_solved_category ? (CATEGORY_LABELS[team.most_solved_category] || team.most_solved_category) : '-';

        $('tmMembers').replaceChildren(...team.members.map(renderMember));
        $('tmEvents').replaceChildren(...(team.event_history.length
            ? team.event_history.map(renderEvent)
            : [el('p', 'tm-muted small mb-0', 'No event activity yet.')]));
    }

    async function load() {
        try {
            render((await api('/teams/me')).team);
        } catch (err) {
            $('tmLoading').classList.add('d-none');
            showAlert(errorText(err), 'danger');
        }
    }

    // confirm -> call -> reload team -> flash message
    async function runAction(question, call, success, button) {
        if (question && !window.confirm(question)) return;
        if (button) button.disabled = true;
        try {
            await call();
            await load();
            showAlert(success);
        } catch (err) {
            showAlert(errorText(err), 'danger');
        } finally {
            if (button) button.disabled = false;
        }
    }

    // modal forms: errors stay inside the modal, success closes it
    function bindModalForm(formId, modalId, buildRequest, success) {
        const form = $(formId);
        const errorBox = form.querySelector('.modal-error');
        const submit = form.querySelector('button[type="submit"]');
        $(modalId).addEventListener('show.bs.modal', () => errorBox.classList.add('d-none'));

        form.addEventListener('submit', async e => {
            e.preventDefault();
            errorBox.classList.add('d-none');
            submit.disabled = true;
            try {
                const res = await buildRequest(new FormData(form));
                bootstrap.Modal.getOrCreateInstance($(modalId)).hide();
                form.reset();
                render(res.team);
                showAlert(success);
            } catch (err) {
                errorBox.textContent = errorText(err);
                errorBox.classList.remove('d-none');
            } finally {
                submit.disabled = false;
            }
        });
    }

    bindModalForm('createTeamForm', 'createTeamModal',
        fd => send('/teams', 'POST', { name: fd.get('name').trim(), description: fd.get('description') }),
        'Team created successfully.');
    bindModalForm('joinTeamForm', 'joinTeamModal',
        fd => send('/teams/join', 'POST', { invite_code: fd.get('invite_code') }),
        'You joined the team.');
    bindModalForm('editTeamForm', 'editTeamModal',
        fd => send('/teams/me', 'PUT', { name: fd.get('name').trim(), description: fd.get('description') }),
        'Team information updated.');

    $('editTeamModal').addEventListener('show.bs.modal', () => {
        $('edit_team_name').value = team ? team.name : '';
        $('edit_description').value = team && team.description ? team.description : '';
    });

    $('tmRegenerate').addEventListener('click', e => runAction(
        'Regenerate invite code? The old code will stop working.',
        () => send('/teams/me/invite-code', 'POST'),
        'Invite code regenerated. The old code no longer works.',
        e.currentTarget,
    ));
    $('tmDisband').addEventListener('click', e => runAction(
        'Disband this team permanently? This cannot be undone.',
        () => send('/teams/me', 'DELETE'),
        'Team disbanded.',
        e.currentTarget,
    ));
    $('tmLeave').addEventListener('click', e => runAction(
        'Leave this team? You will lose access to its score.',
        () => send('/teams/me/leave', 'POST'),
        'You left the team.',
        e.currentTarget,
    ));

    $('copyInvite').addEventListener('click', async () => {
        const inviteCode = $('inviteCode');
        const icon = $('copyInvite').querySelector('i');
        try {
            await navigator.clipboard.writeText(inviteCode.textContent.trim());
            icon.className = 'bi bi-check-lg';
            setTimeout(() => { icon.className = 'bi bi-copy'; }, 1500);
        } catch (err) {
            // Clipboard API needs https or localhost; fall back to selecting the text.
            const range = document.createRange();
            range.selectNodeContents(inviteCode);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        }
    });

    load();
})();
</script>
</body>
</html>
