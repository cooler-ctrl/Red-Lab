<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Network panel | RedLab</title>
    <link rel="icon" href="<?= APP_ICON ?>">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/editor.css">
    <script defer src="../assets/js/editor.js"></script>
</head>
<body class="panel">
<header>
    <img src="<?= APP_ICON ?>" width="32" height="32" alt="">
    <strong>RedLab</strong>
    <nav aria-label="Main">
        <a href="#dashboard" aria-current="page">Dashboard</a>
        <a href="#mission">Mission</a>
        <a href="#academy">Academy</a>
    </nav>
    <span><?= htmlspecialchars($_SESSION['username']) ?></span>
    <a href="../auth/logout.php">Sign out</a>
</header>
<main>
    <h1 aria-live="polite">Network panel</h1>
    <div id="editor">
        <p>Choose a device to add it. Drag to move it, or select two devices to connect them.</p>
        <div class="workspace">
            <details open>
                <summary>Devices</summary>
                <div id="palette">
                    <button><svg viewBox="0 0 24 24"><path d="M5 14V4m14 10V4M2 14h20v6H2zM6 17h1m3 0h1"/></svg>Router</button>
                    <button><svg viewBox="0 0 24 24"><path d="M2 8h20v9H2zM6 12v1m4-1v1m4-1v1m4-1v1"/></svg>Switch</button>
                    <button><svg viewBox="0 0 24 24"><path d="M2 4h20v13H2zM12 17v4m-5 0h10"/></svg>PC</button>
                    <button><svg viewBox="0 0 24 24"><path d="M4 3h16v8H4zM4 13h16v8H4zM8 7h1m-1 10h1"/></svg>Server</button>
                </div>
            </details>
            <div id="scroll">
                <div id="board">
                    <svg id="links" aria-hidden="true"></svg>
                </div>
            </div>
        </div>
        <footer>
            <span id="status" role="status"></span>
            <span>Changes reset on refresh</span>
            <button id="clear">Clear panel</button>
        </footer>
    </div>
</main>
</body>
</html>
