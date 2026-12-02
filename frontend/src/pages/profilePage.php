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

                    <button type="button" id="pfLogout" class="pf-logout">Keluar</button>
                </section>

                <!-- Stats -->
                <section class="pf-stats" aria-label="Statistics">
                    <div class="pf-stat">
                        <div class="pf-stat-label">Rank</div>
                        <div id="pfRank" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div id="pfCat1Label" class="pf-stat-label">Most solved</div>
                        <div id="pfCat1" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div id="pfCat2Label" class="pf-stat-label">Most solved</div>
                        <div id="pfCat2" class="pf-stat-value">-</div>
                    </div>
                    <div class="pf-stat">
                        <div id="pfCat3Label" class="pf-stat-label">Most solved</div>
                        <div id="pfCat3" class="pf-stat-value">-</div>
                    </div>
                </section>

                <!-- Account settings -->
                <section class="pf-settings" aria-labelledby="pfSettingsTitle">
                    <h2 id="pfSettingsTitle" class="pf-settings-title">Account Setting</h2>

                    <nav class="pf-settings-list">
                        <a href="accountInfoPage.php" class="pf-setting">
                            <div>
                                <div class="pf-setting-title">Account Information</div>
                                <div class="pf-setting-desc">Manage your personal account details</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>

                        <a href="changePasswordPage.php" class="pf-setting">
                            <div>
                                <div class="pf-setting-title">Change Password</div>
                                <div class="pf-setting-desc">Update your password regularly</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>

                        <a href="notificationSettingsPage.php" class="pf-setting">
                            <div>
                                <div class="pf-setting-title">Notification Settings</div>
                                <div class="pf-setting-desc">Manage email and app notifications</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>

                        <a href="privacySecurityPage.php" class="pf-setting">
                            <div>
                                <div class="pf-setting-title">Privacy &amp; Security</div>
                                <div class="pf-setting-desc">Manage privacy and account security</div>
                            </div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    </nav>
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

            function renderProfile(p) {
                $('pfUsername').textContent = p.username;
                $('pfEmail').textContent = p.email;
                $('pfRank').textContent = p.rank ? `#${p.rank}` : '-';

                const top = Object.keys(CATEGORY_NAMES)
                    .map((key) => ({ key, count: p.solves_by_category?.[key] ?? 0 }))
                    .sort((a, b) => b.count - a.count)
                    .slice(0, 3);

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
