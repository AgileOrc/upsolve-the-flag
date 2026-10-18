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

            <!-- Button Sign In and Register -->
            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="loginPage.php" class="btn-signin">Sign In</a>
                <br>
                <a href="registerPage.php" class="btn-register text-decoration-none">Sign Up</a>
            </div>
        </div>
    </nav>

    <!-- Body -->
    <main class="flex-grow-1">
        <section class="hero">
            <div class="container">
                <div class="row align-items-start">

                    <!-- bagian kiri -->
                    <div class="col-lg-6">
                        <span class="hero-badge">
                            <i class="bi bi-terminal"></i>
                            Capture the Flag Practice Labs
                        </span>

                        <h1 class="hero-title">
                            Unlock the Impossible, <br>
                            <span class="text-gradient">
                                Upsolve the Flag
                            </span>
                        </h1>

                        <p class="hero-description">
                            Sharpen your cybersecurity skills through hands-on CTF challenges. 
                            Explore Web Exploitation, Reverse Engineering, 
                            Cryptography, Forensics, and many more.
                        </p>

                        <a href="loginPage.php" class="btn-explore mt-3">
                            Explore Events
                            <i class="bi bi-arrow-right"></i>
                        </a>

                        <div class="hero-divider"></div>

                        <div class="d-flex justify-content-left gap-5 text-center">
                            <div>
                                <div class="stat-number stat-cyan">
                                    50+
                                </div>

                                <div class="stat-label">
                                    CTF Challenges
                                </div>
                            </div>

                            <div>
                                <div class="stat-number stat-blue">
                                    1,240
                                </div>

                                <div class="stat-label">
                                    Registered User
                                </div>
                            </div>

                            <div>
                                <div class="stat-number stat-orange">
                                    15+
                                </div>

                                <div class="stat-label">
                                    CTF Events
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Bagian Kanan -->
                    <div class="col-lg-6">
                        <div class="terminal-card">
                            
                            <!-- Header -->
                            <div class="terminal-header">
                                <div class="terminal-dots">
                                    <span class="dot-red"></span>
                                    <span class="dot-yellow"></span>
                                    <span class="dot-green"></span>
                                </div>

                                <div class="terminal-title">
                                    terminal@upsolve:~#
                                </div>
                            </div>

                            <!-- Body -->
                            <div class="terminal-body">
                                <p class="t-cmd">$ ./init_ctf_platform.sh</p>
                                
                                <p>[+] Loading security modules...</p>
                                
                                <p>
                                    [+] Connected to server:
                                    <span class="t-green">
                                        secure.upsolve.flag
                                    </span>
                                </p>
                                
                                <p>
                                    [+] Flag format verified:
                                    <span class="t-orange">
                                        FLAG{...}
                                    </span>
                                </p>

                                <div class="terminal-alert">
                                    Latest CTF Alert:
                                    <span>....</span>
                                </div>

                                <a href="loginPage.php" class="btn-arena">
                                    Join Live Arena
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Platform Capabilities -->
        <section class="capabilities">
            <div class="container">
                
                <!-- Judul -->
                <div class="text-center">
                    <h2 class="section-title">
                        Platform Capabilities
                    </h2>

                    <p class="section-subtitle">
                        Everything you need to level up your offensive security skills.
                    </p>
                </div>

                <div class="row g-4">

                    <!-- Diverse... -->
                    <div class="col-md-4">
                        <div class="feature-card">
                            <div class="feature-icon icon-darkblue">
                                <i class="bi bi-flag-fill"></i>
                            </div>
    
                            <h3 class="feature-title">
                                Diverse CTF Categories
                            </h3>
    
                            <p class="feature-description">
                                Explore a wide range of challenge types designed 
                                to sharpen both offensive and analytical security 
                                mindsets.
                            </p>
                        </div>
                    </div>

                    <!-- Community... -->
                    <div class="col-md-4">
                        <div class="feature-card">
                            <div class="feature-icon icon-lightblue">
                                <i class="bi bi-book-fill"></i>
                            </div>

                            <h3 class="feature-title">
                                Community Writeups
                            </h3>

                            <p class="feature-description">
                                Learn from top players with detailed markdown
                                writeups and step-by-step exploit guides.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Scoreboard... -->
                    <div class="col-md-4">
                        <div class="feature-card">
                            <div class="feature-icon icon-orange">
                                <i class="bi bi-trophy-fill"></i>
                            </div>

                            <h3 class="feature-title">
                                Realtime Scoreboard
                            </h3>

                            <p class="feature-description">
                                Compete in tournaments, climb the global
                                rankings, and test your speed against hackers
                                worldwide.
                            </p>
                        </div>
                    </div>

                </div>
            </div>
        </section>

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
</body>
</html>