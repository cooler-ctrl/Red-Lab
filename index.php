<?php
/**
 * RedLab - Public home page
 * This page is intentionally independent of authentication and database access.
 */

require_once __DIR__ . '/config/constants.php';
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — Platformë e Sigurisë Kibernetike</title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
</head>
<body class="public-home">
    <header class="home-topbar">
        <a href="<?= BASE_URL ?>/" class="home-brand" aria-label="RedLab, faqja kryesore">
            <span class="home-brand-mark"><i class="fas fa-flask"></i></span>
            <span><?= APP_NAME ?></span>
        </a>
        <nav class="home-nav" aria-label="Navigimi kryesor">
            <a href="#modulet">Modulet</a>
            <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-sm btn-outline">Hyr</a>
            <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-sm btn-primary">Krijo llogari</a>
        </nav>
    </header>

    <main>
        <section class="home-hero">
            <div class="home-hero-copy">
                <div class="home-eyebrow"><span></span> REDLAB · NETWORK SECURITY LAB</div>
                <h1>Laborator praktik për rrjetet dhe <em>sigurinë.</em></h1>
                <p>Shqyrto skenarë të simuluar, mëso konceptet kryesore dhe ndërto topologji rrjeti në një hapësirë të vetme pune.</p>
                <div class="home-hero-actions">
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary">Hyr në platformë <i class="fas fa-arrow-right"></i></a>
                    <a href="#modulet" class="home-secondary-link">Shiko çfarë përfshihet</a>
                </div>
                <div class="home-notes">
                    <span><i class="fas fa-check"></i> Skenarë edukativë</span>
                    <span><i class="fas fa-check"></i> Progres individual</span>
                </div>
            </div>

            <aside class="home-overview" aria-label="Përmbledhje e platformës">
                <div class="home-overview-header">
                    <div><span class="home-eyebrow">REDLAB · MODULLET</span><h2>Çfarë mund të bësh</h2></div>
                    <span class="home-status"><i></i> EDUKATIVE</span>
                </div>
                <div class="home-overview-line"></div>
                <div class="home-overview-row">
                    <span class="home-overview-icon"><i class="fas fa-crosshairs"></i></span>
                    <span><strong>Mission</strong><small>Analizo skenarë fiktivë</small></span>
                    <span class="home-overview-count">03</span>
                </div>
                <div class="home-overview-row">
                    <span class="home-overview-icon"><i class="fas fa-graduation-cap"></i></span>
                    <span><strong>Academy</strong><small>Mëso konceptet kryesore</small></span>
                    <span class="home-overview-count">03</span>
                </div>
                <div class="home-overview-row">
                    <span class="home-overview-icon"><i class="fas fa-network-wired"></i></span>
                    <span><strong>Network Editor</strong><small>Ndërto topologji rrjeti</small></span>
                    <span class="home-overview-count"><i class="fas fa-arrow-up-right-from-square"></i></span>
                </div>
                <div class="home-overview-foot"><i class="fas fa-circle-info"></i><span>Misionet përdorin vetëm të dhëna dhe skenarë fiktivë.</span></div>
            </aside>
        </section>

        <section class="home-modules" id="modulet">
            <div class="home-section-heading">
                <div><span class="home-eyebrow">MËSIM · SKENARË · TOPOLOGJI</span><h2>Tre mjete në një laborator</h2></div>
                <p>Zgjidh modulin që përputhet me punën që dëshiron të bësh.</p>
            </div>
            <div class="home-module-grid">
                <article class="home-module-card">
                    <span class="home-module-number">SIMULIM</span>
                    <span class="home-module-icon"><i class="fas fa-crosshairs"></i></span>
                    <h3>Mission</h3>
                    <p>Shqyrto tri situata fiktive të cloud-it, sigurisë së rrjetit dhe zbulimit të aktivitetit të dyshimtë.</p>
                    <span class="home-module-meta">3 skenarë · progres i ruajtur</span>
                </article>
                <article class="home-module-card">
                    <span class="home-module-number">KURSE</span>
                    <span class="home-module-icon"><i class="fas fa-graduation-cap"></i></span>
                    <h3>Academy</h3>
                    <p>Ndiq kurse hyrëse për bazat e sigurisë, rrjetet dhe mjediset cloud, me mësime dhe kuiz.</p>
                    <span class="home-module-meta">3 kurse · 6 mësime hyrëse</span>
                </article>
                <article class="home-module-card">
                    <span class="home-module-number">NDËRTIM</span>
                    <span class="home-module-icon"><i class="fas fa-network-wired"></i></span>
                    <h3>Network Editor</h3>
                    <p>Ndërto një rrjet, provo komunikimin dhe krahaso rregullat e mbrojtjes në simulime mësimore.</p>
                    <span class="home-module-meta">Topologji · simulim vizual</span>
                </article>
            </div>
        </section>
    </main>

    <footer class="home-footer"><span>© <?= date('Y') ?> <?= APP_NAME ?></span><nav class="public-links" aria-label="Rreth RedLab">
        <a href="<?= BASE_URL ?>/pages/contact.php">Kontakt</a>
        <a href="<?= BASE_URL ?>/pages/privacy.php">Privatësia</a>
    </nav></footer>
</body>
</html>
