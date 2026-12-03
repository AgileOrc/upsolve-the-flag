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
        <title>My Profile | Upsolve the Flag</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel='stylesheet' href='../assets/style.css'>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    </head>

    <body class="pf-page d-flex flex-column min-vh-100">

        <?php $activePage = 'profile'; require __DIR__ . '/../components/navBar.php'; ?>

        <main class="flex-grow-1 py-5">
            <div class="container pf-container">

                <p id="loadError" class="auth-error d-none" role="alert"></p>

                <!-- Header: avatar, name, email, logout -->
                <section class="pf-header" aria-label="Profile">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <i class="bi bi-person-circle pf-avatar" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <h1 id="pfUsername" class="pf-name">
                                <span class="pf-skeleton" style="width: 140px;"></span>
                            </h1>
                            <p id="pfEmail" class="pf-email mb-0">
                                <span class="pf-skeleton" style="width: 180px;"></span>
                            </p>
                        </div>
                    </div>

                    <button type="button" id="pfLogout" class="pf-logout">Sign Out</button>
                </section>

                <!-- Stats -->
                <section class="pf-stats" aria-label="Statistics">
                    <div class="pf-stat">
                        <div class="pf-stat-label">Rank</div>
                        <div id="pfRank" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div class="pf-stat-label">Points</div>
                        <div id="pfPoints" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div id="pfCat1Label" class="pf-stat-label">Most solved</div>
                        <div id="pfCat1" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div id="pfCat2Label" class="pf-stat-label">Most solved</div>
                        <div id="pfCat2" class="pf-stat-value">-</div>
                    </div>
                </section>

                <!-- Account settings (dropdown) -->
                <section class="pf-settings" id="pfSettingsAccordion" aria-labelledby="pfSettingsTitle">
                    <h2 id="pfSettingsTitle" class="pf-settings-title">Account Setting</h2>

                    <div id="settingFeedback" class="d-none mt-3"></div>

                    <!-- 1. Account Information -->
                    <div class="pf-setting-item">
                        <button
                            type="button"
                            class="pf-setting"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseAccountInfo"
                            aria-expanded="false"
                            aria-controls="collapseAccountInfo"
                        >
                            <div>
                                <div class="pf-setting-title">Account Information</div>
                                <div class="pf-setting-desc">Manage your personal account details</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>

                        <div id="collapseAccountInfo" class="collapse" data-bs-parent="#pfSettingsAccordion">
                            <form id="formAccountInfo" class="pf-form" novalidate>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="inputUsername" class="form-label pf-label">Username</label>
                                        <input type="text" class="form-control pf-input" id="inputUsername" name="username" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="inputEmail" class="form-label pf-label">Email</label>
                                        <input type="email" class="form-control pf-input" id="inputEmail" name="email" required>
                                    </div>
                                </div>
                                <div class="pf-actions">
                                    <button type="submit" class="pf-btn" id="btnSaveAccountInfo">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- 2. Change Password -->
                    <div class="pf-setting-item">
                        <button
                            type="button"
                            class="pf-setting"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseChangePassword"
                            aria-expanded="false"
                            aria-controls="collapseChangePassword"
                        >
                            <div>
                                <div class="pf-setting-title">Change Password</div>
                                <div class="pf-setting-desc">Update your password regularly</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>

                        <div id="collapseChangePassword" class="collapse" data-bs-parent="#pfSettingsAccordion">
                            <form id="formChangePassword" class="pf-form" novalidate>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="currentPassword" class="form-label pf-label">Current Password</label>
                                        <input type="password" class="form-control pf-input" id="currentPassword" name="current_password" autocomplete="current-password" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="newPassword" class="form-label pf-label">New Password</label>
                                        <input type="password" class="form-control pf-input" id="newPassword" name="new_password" autocomplete="new-password" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="confirmPassword" class="form-label pf-label">Confirm New Password</label>
                                        <input type="password" class="form-control pf-input" id="confirmPassword" name="confirm_password" autocomplete="new-password" required>
                                    </div>
                                </div>
                                <div class="pf-actions">
                                    <button type="submit" class="pf-btn" id="btnUpdatePassword">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- 3. Notification Settings -->
                    <div class="pf-setting-item">
                        <button
                            type="button"
                            class="pf-setting"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseNotifications"
                            aria-expanded="false"
                            aria-controls="collapseNotifications"
                        >
                            <div>
                                <div class="pf-setting-title">Notification Settings</div>
                                <div class="pf-setting-desc">Manage email and app notifications</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>

                        <div id="collapseNotifications" class="collapse" data-bs-parent="#pfSettingsAccordion">
                            <form id="formNotifications" class="pf-form" novalidate>
                                <div class="pf-switches">
                                    <div class="form-check form-switch pf-switch">
                                        <label class="form-check-label pf-label mb-0" for="notifEvents">New CTF Events Alert</label>
                                        <input class="form-check-input" type="checkbox" role="switch" id="notifEvents" name="notify_events">
                                    </div>
                                    <div class="form-check form-switch pf-switch">
                                        <label class="form-check-label pf-label mb-0" for="notifRank">Weekly Rank Summary Email</label>
                                        <input class="form-check-input" type="checkbox" role="switch" id="notifRank" name="notify_rank_summary">
                                    </div>
                                    <div class="form-check form-switch pf-switch">
                                        <label class="form-check-label pf-label mb-0" for="notifWriteups">New Writeups Alert</label>
                                        <input class="form-check-input" type="checkbox" role="switch" id="notifWriteups" name="notify_writeups">
                                    </div>
                                </div>
                                <div class="pf-actions">
                                    <button type="submit" class="pf-btn" id="btnSaveNotifications">Save Preferences</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- 4. Delete Account -->
                    <div class="pf-setting-item">
                        <button
                            type="button"
                            class="pf-setting pf-setting-danger"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseDeleteAccount"
                            aria-expanded="false"
                            aria-controls="collapseDeleteAccount"
                        >
                            <div>
                                <div class="pf-setting-title">Delete Account</div>
                                <div class="pf-setting-desc">Permanently delete your account and data</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>

                        <div id="collapseDeleteAccount" class="collapse" data-bs-parent="#pfSettingsAccordion">
                            <form id="formDeleteAccount" class="pf-form" novalidate>
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-5">
                                        <label for="deleteConfirmPassword" class="form-label pf-label">Confirm Password</label>
                                        <input
                                            type="password"
                                            class="form-control pf-input"
                                            id="deleteConfirmPassword"
                                            name="password"
                                            placeholder="Enter your password to confirm"
                                            autocomplete="current-password"
                                            required
                                        >
                                    </div>
                                    <div class="col-md-7">
                                        <div class="pf-actions mt-0">
                                            <button type="submit" class="pf-btn pf-btn-danger" id="btnDeleteAccount">Delete Account</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>
            </div>
        </main>

        <footer class="py-2 mt-auto border-top border-secondary border-opacity-25" style="background-color: #1E293B;">
            <div class="container">
                <p class="text-secondary small mb-0">
                    &copy; 2026 Upsolve the Flag. All rights reserved.
                </p>
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            const API_BASE = 'http://localhost:8000/api';
            const $ = (id) => document.getElementById(id);

            const CATEGORY_NAMES = {
                web: 'Web', pwn: 'Pwn', crypto: 'Crypto',
                rev: 'Reverse', forensics: 'Forensics', misc: 'Misc',
            };

            function showError(msg) {
                $('loadError').textContent = msg;
                $('loadError').classList.remove('d-none');
            }

            function showFeedback(msg, isError = false) {
                const box = $('settingFeedback');
                box.textContent = msg;
                box.className = isError ? 'auth-error mt-3 mb-0' : 'auth-success mt-3 mb-0';
                box.classList.remove('d-none');
            }

            function renderProfile(p) {
                $('pfUsername').textContent = p.username;
                $('pfEmail').textContent = p.email;
                $('pfRank').textContent = p.rank ? `#${p.rank}` : '-';
                $('pfPoints').textContent = p.points !== undefined && p.points !== null
                    ? Number(p.points).toLocaleString()
                    : '-';

                if ($('inputUsername')) $('inputUsername').value = p.username ?? '';
                if ($('inputEmail')) $('inputEmail').value = p.email ?? '';

                if (p.notifications) {
                    if ($('notifEvents')) $('notifEvents').checked = Boolean(p.notifications.notify_events);
                    if ($('notifRank')) $('notifRank').checked = Boolean(p.notifications.notify_rank_summary);
                    if ($('notifWriteups')) $('notifWriteups').checked = Boolean(p.notifications.notify_writeups);
                }

                const top = Object.keys(CATEGORY_NAMES)
                    .map((key) => ({ key, count: p.solves_by_category?.[key] ?? 0 }))
                    .sort((a, b) => b.count - a.count)
                    .slice(0, 2);

                top.forEach((cat, i) => {
                    $(`pfCat${i + 1}Label`).textContent = `Most solved ${CATEGORY_NAMES[cat.key]}`;
                    $(`pfCat${i + 1}`).textContent = String(cat.count);
                });
            }

            async function loadProfile() {
                try {
                    const res = await fetch(`${API_BASE}/profile`, {
                        credentials: 'include',
                        headers: { Accept: 'application/json' },
                    });
                    if (res.status === 401) {
                        throw new Error('Your session has expired. Please sign out and sign in again.');
                    }
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Failed to load profile');
                    renderProfile(data);
                } catch (err) {
                    $('pfUsername').textContent = '';
                    $('pfEmail').textContent = '';
                    showError(err instanceof TypeError ? 'Cannot reach the server' : err.message);
                }
            }

            // 1. Update Account Information
            $('formAccountInfo').addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = $('btnSaveAccountInfo');
                btn.disabled = true;
                try {
                    const res = await fetch(`${API_BASE}/profile`, {
                        method: 'PATCH',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({
                            username: $('inputUsername').value.trim(),
                            email: $('inputEmail').value.trim(),
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Failed to update account info');
                    $('pfUsername').textContent = $('inputUsername').value.trim();
                    $('pfEmail').textContent = $('inputEmail').value.trim();
                    showFeedback(data.message || 'Account information updated.');
                } catch (err) {
                    showFeedback(err instanceof TypeError ? 'Cannot reach the server' : err.message, true);
                } finally {
                    btn.disabled = false;
                }
            });

            // 2. Change Password
            $('formChangePassword').addEventListener('submit', async (e) => {
                e.preventDefault();
                const currentPassword = $('currentPassword').value;
                const newPassword = $('newPassword').value;
                const confirmPassword = $('confirmPassword').value;

                if (!currentPassword || !newPassword || !confirmPassword) {
                    showFeedback('Please fill in all password fields.', true);
                    return;
                }
                if (newPassword !== confirmPassword) {
                    showFeedback('New password and confirmation do not match.', true);
                    return;
                }

                const btn = $('btnUpdatePassword');
                btn.disabled = true;
                try {
                    const res = await fetch(`${API_BASE}/profile/password`, {
                        method: 'PATCH',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({
                            current_password: currentPassword,
                            new_password: newPassword,
                            confirm_password: confirmPassword,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Failed to update password');
                    $('formChangePassword').reset();
                    showFeedback(data.message || 'Password updated successfully.');
                } catch (err) {
                    showFeedback(err instanceof TypeError ? 'Cannot reach the server' : err.message, true);
                } finally {
                    btn.disabled = false;
                }
            });

            // 3. Notification Settings
            $('formNotifications').addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = $('btnSaveNotifications');
                btn.disabled = true;
                try {
                    const res = await fetch(`${API_BASE}/profile/notifications`, {
                        method: 'PATCH',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({
                            notify_events: $('notifEvents').checked,
                            notify_rank_summary: $('notifRank').checked,
                            notify_writeups: $('notifWriteups').checked,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Failed to save preferences');
                    showFeedback(data.message || 'Notification preferences saved.');
                } catch (err) {
                    showFeedback(err instanceof TypeError ? 'Cannot reach the server' : err.message, true);
                } finally {
                    btn.disabled = false;
                }
            });

            // 4. Delete Account
            $('formDeleteAccount').addEventListener('submit', async (e) => {
                e.preventDefault();
                const password = $('deleteConfirmPassword').value;
                if (!password) {
                    showFeedback('Please enter your password to delete your account.', true);
                    return;
                }
                if (!window.confirm('Are you sure you want to permanently delete your account?')) {
                    return;
                }

                const btn = $('btnDeleteAccount');
                btn.disabled = true;
                try {
                    const res = await fetch(`${API_BASE}/profile`, {
                        method: 'DELETE',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({ password }),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Failed to delete account');
                    window.location.href = 'loginPage.php';
                } catch (err) {
                    showFeedback(err instanceof TypeError ? 'Cannot reach the server' : err.message, true);
                    btn.disabled = false;
                }
            });

            // logout
            $('pfLogout').addEventListener('click', async () => {
                $('pfLogout').disabled = true;
                try {
                    await fetch(`${API_BASE}/logout`, { method: 'POST', credentials: 'include' });
                } finally {
                    window.location.href = 'loginPage.php';
                }
            });

            loadProfile();
        </script>
    </body>
</html>
