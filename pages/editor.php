<?php
/**
 * RedLab - Visual Network Editor
 * Editori kryesor: Topology + Attack Mode + Defend Mode
 * Faqe e veçantë, pa sidebar, fullscreen
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

startSession();
requireLogin();

$user = getCurrentUser();
$pageTitle = 'Network Editor';
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/editor.css">
</head>
<body class="editor-page mode-design" id="editorBody">

<!-- ============================================
     EDITOR TOP BAR
     ============================================ -->
<header class="editor-topbar">
    <!-- Left: Back, Logo & Project Title -->
    <div class="topbar-section topbar-left">
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="editor-back" title="Kthehu te Dashboard">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="editor-logo">
            <i class="fas fa-flask"></i>
            <span>RedLab</span>
        </div>
        <div class="editor-divider"></div>
        <div class="project-name" contenteditable="true" spellcheck="false" id="projectName" title="Kliko për të ndryshuar emrin">Projekt i ri</div>
    </div>

    <!-- Center: Mode Switcher (Design / Attack / Defend) -->
    <div class="topbar-section topbar-center">
        <div class="mode-switcher" id="modeSwitcher">
            <button type="button" class="mode-btn active" data-mode="design" title="Dizajno topologjinë (Tasti 1)">
                <i class="fas fa-draw-polygon"></i>
                <span>Design</span>
            </button>
            <button type="button" class="mode-btn mode-btn-attack" data-mode="attack" title="Simulo sulme (Tasti 2)">
                <i class="fas fa-skull-crossbones"></i>
                <span>Attack Mode</span>
            </button>
            <button type="button" class="mode-btn mode-btn-defend" data-mode="defend" title="Konfiguro mbrojtje (Tasti 3)">
                <i class="fas fa-shield-alt"></i>
                <span>Defend Mode</span>
            </button>
            <div class="mode-indicator" id="modeIndicator"></div>
        </div>
    </div>

    <!-- Right: Stats & Actions -->
    <div class="topbar-section topbar-right">
        <div class="canvas-stats" id="canvasStats">
            <span title="Pajisje"><i class="fas fa-microchip"></i> <b id="statDevices">0</b></span>
            <span title="Lidhje"><i class="fas fa-link"></i> <b id="statLinks">0</b></span>
        </div>
        <div class="editor-divider"></div>
        <button type="button" class="topbar-btn btn-save" id="btnSave" title="Ruaj projektin">
            <i class="fas fa-save"></i>
            <span>Ruaj</span>
        </button>
    </div>
</header>

<!-- ============================================
     EDITOR WORKSPACE
     ============================================ -->
<div class="editor-workspace">

    <!-- ========== LEFT PANEL ========== -->
    <aside class="editor-panel panel-left" id="panelLeft">

        <!-- ==== DESIGN MODE PANEL ==== -->
        <div class="panel-content panel-design" data-panel="design">
            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-shapes"></i> Pajisjet
                </div>
                <div class="device-grid">
                    <?php
                    $deviceIcons = [
                        'router'   => ['icon' => 'fas fa-route',        'label' => 'Router'],
                        'switch'   => ['icon' => 'fas fa-exchange-alt', 'label' => 'Switch'],
                        'pc'       => ['icon' => 'fas fa-desktop',      'label' => 'PC'],
                        'server'   => ['icon' => 'fas fa-server',       'label' => 'Server'],
                        'firewall' => ['icon' => 'fas fa-fire',         'label' => 'Firewall'],
                    ];
                    foreach ($deviceIcons as $type => $info):
                    ?>
                        <div class="device-tile" draggable="true" data-type="<?= $type ?>">
                            <i class="<?= $info['icon'] ?>"></i>
                            <span><?= $info['label'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-tools"></i> Vegla
                </div>
                <div class="tool-buttons">
                    <button type="button" class="tool-btn" id="toolSelect" data-tool="select" title="Zgjidh & Lëviz">
                        <i class="fas fa-mouse-pointer"></i>
                        <span>Zgjidh</span>
                    </button>
                    <button type="button" class="tool-btn" id="toolConnect" data-tool="connect" title="Lidh pajisje">
                        <i class="fas fa-link"></i>
                        <span>Lidh</span>
                    </button>
                    <button type="button" class="tool-btn" id="toolDelete" data-tool="delete" title="Fshi pajisje">
                        <i class="fas fa-eraser"></i>
                        <span>Fshi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==== ATTACK MODE PANEL (Red & Black) ==== -->
        <div class="panel-content panel-attack" data-panel="attack" style="display:none;">
            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-crosshairs"></i> Sulmet
                </div>
                <div class="attack-list">
                    <?php
                    $attacks = [
                        'ping_flood'  => ['label' => 'Ping Flood',    'icon' => 'fas fa-water',         'desc' => 'ICMP flood attack'],
                        'port_scan'   => ['label' => 'Port Scan',     'icon' => 'fas fa-search-plus',   'desc' => 'Skano portat e hapura'],
                        'syn_flood'   => ['label' => 'SYN Flood',     'icon' => 'fas fa-bolt',          'desc' => 'TCP SYN flood'],
                        'dns_spoof'   => ['label' => 'DNS Spoofing',  'icon' => 'fas fa-globe',         'desc' => 'Manipulo DNS'],
                        'arp_spoof'   => ['label' => 'ARP Spoofing',  'icon' => 'fas fa-network-wired', 'desc' => 'Manipulo tabelën ARP'],
                        'mitm'        => ['label' => 'MITM',          'icon' => 'fas fa-user-secret',   'desc' => 'Man-in-the-Middle'],
                        'brute_force' => ['label' => 'Brute Force',   'icon' => 'fas fa-hammer',        'desc' => 'Provo fjalëkalime'],
                    ];
                    foreach ($attacks as $key => $atk):
                    ?>
                        <div class="attack-item" data-attack="<?= $key ?>">
                            <div class="attack-item-icon"><i class="<?= $atk['icon'] ?>"></i></div>
                            <div class="attack-item-info">
                                <strong><?= $atk['label'] ?></strong>
                                <small><?= $atk['desc'] ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-sliders-h"></i> Konfigurimi
                </div>
                <div class="attack-config" id="attackConfig">
                    <div class="config-placeholder">
                        <i class="fas fa-hand-pointer"></i>
                        <p>Zgjidh sulmin, pastaj kliko pajisjen burim dhe objektiv në canvas</p>
                    </div>
                    <form id="attackForm" style="display:none;">
                        <div class="mini-field">
                            <label>Sulmi</label>
                            <input type="text" id="atkType" readonly>
                        </div>
                        <div class="mini-field">
                            <label>Burim</label>
                            <input type="text" id="atkSource" placeholder="Kliko pajisjen..." readonly>
                        </div>
                        <div class="mini-field">
                            <label>Objektiv</label>
                            <input type="text" id="atkTarget" placeholder="Kliko pajisjen..." readonly>
                        </div>
                        <div class="mini-field">
                            <label>Ashpërsia</label>
                            <select id="atkSeverity">
                                <option value="low">E ulët</option>
                                <option value="medium" selected>Mesatare</option>
                                <option value="high">E lartë</option>
                                <option value="critical">Kritike</option>
                            </select>
                        </div>
                        <button type="button" class="launch-btn" id="btnLaunchAttack">
                            <i class="fas fa-play"></i> Lësho Sulmin
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ==== DEFEND MODE PANEL (Blue & Black) ==== -->
        <div class="panel-content panel-defend" data-panel="defend" style="display:none;">
            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-shield-alt"></i> Mbrojtjet
                </div>
                <div class="defense-list">
                    <?php
                    $defenses = [
                        'firewall'   => ['label' => 'Firewall',   'icon' => 'fas fa-fire',     'desc' => 'Rregulla trafiku'],
                        'ids'        => ['label' => 'IDS',        'icon' => 'fas fa-search',   'desc' => 'Detektim ndërhyrjesh'],
                        'ips'        => ['label' => 'IPS',        'icon' => 'fas fa-ban',      'desc' => 'Parandalim ndërhyrjesh'],
                        'acl'        => ['label' => 'ACL',        'icon' => 'fas fa-list-alt', 'desc' => 'Lista e kontrollit'],
                        'encryption' => ['label' => 'Encryption', 'icon' => 'fas fa-key',      'desc' => 'Kriptim i trafikut'],
                    ];
                    foreach ($defenses as $key => $def):
                    ?>
                        <div class="defense-item" data-defense="<?= $key ?>">
                            <div class="defense-item-left">
                                <div class="defense-item-icon"><i class="<?= $def['icon'] ?>"></i></div>
                                <div class="defense-item-info">
                                    <strong><?= $def['label'] ?></strong>
                                    <small><?= $def['desc'] ?></small>
                                </div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" data-defense="<?= $key ?>">
                                <span class="switch-slider"></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-table"></i> Rregullat Aktive
                </div>
                <div class="rules-mini" id="rulesContainer">
                    <div class="config-placeholder">
                        <i class="fas fa-toggle-off"></i>
                        <p>Aktivizo një mekanizëm mbrojtjeje</p>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- ========== CANVAS CENTER ========== -->
    <main class="editor-canvas-area">
        <!-- Canvas Toolbar -->
        <div class="canvas-toolbar">
            <div class="toolbar-left">
                <button type="button" class="canvas-tool-btn" id="btnZoomOut" title="Zvogëlo"><i class="fas fa-minus"></i></button>
                <span class="zoom-label" id="zoomLabel">100%</span>
                <button type="button" class="canvas-tool-btn" id="btnZoomIn" title="Zmadho"><i class="fas fa-plus"></i></button>
                <button type="button" class="canvas-tool-btn" id="btnFitView" title="Rivendos Zoom (100%)"><i class="fas fa-expand"></i></button>
                <div class="toolbar-sep"></div>
                <span class="canvas-mode-badge" id="canvasModeBadge">
                    <i class="fas fa-circle"></i> <span>DESIGN MODE</span>
                </span>
            </div>
            <div class="toolbar-right">
                <button type="button" class="canvas-tool-btn active" id="btnGrid" title="Shfaq/Fshih Grid"><i class="fas fa-th"></i></button>
                <button type="button" class="canvas-tool-btn danger" id="btnClearAll" title="Pastro gjithçka"><i class="fas fa-trash-alt"></i></button>
            </div>
        </div>

        <!-- The Canvas -->
        <div class="topology-canvas" id="topologyCanvas">
            <div class="canvas-stage" id="canvasStage">
                <svg class="connections-layer" id="connectionsLayer"></svg>
                <div class="devices-layer" id="devicesLayer">
                    <div class="canvas-empty" id="canvasEmpty">
                        <div class="canvas-empty-icon">
                            <i class="fas fa-draw-polygon"></i>
                        </div>
                        <h3>Fillo të ndërtosh rrjetin</h3>
                        <p>Zvarrit pajisje nga paneli majtas në canvas</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- ========== RIGHT PANEL (Properties & Terminal) ========== -->
    <aside class="editor-panel panel-right" id="panelRight">
        <!-- Properties: Empty state -->
        <div class="panel-content props-empty" id="propsEmpty">
            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-info-circle"></i> Vetitë
                </div>
                <div class="config-placeholder">
                    <i class="fas fa-mouse-pointer"></i>
                    <p>Zgjidh një pajisje në canvas</p>
                </div>
            </div>
        </div>

        <!-- Properties: Device selected -->
        <div class="panel-content props-device" id="propsDevice" style="display:none;">
            <div class="panel-section">
                <div class="panel-section-title">
                    <i class="fas fa-cog"></i> Vetitë e Pajisjes
                </div>
                <div class="prop-device-header" id="propDeviceHeader">
                    <div class="prop-device-icon" id="propDevIcon"><i class="fas fa-desktop"></i></div>
                    <div>
                        <div class="prop-device-type" id="propDevType">PC</div>
                        <div class="prop-device-id" id="propDevId">#dev_001</div>
                    </div>
                </div>
                <div class="prop-fields">
                    <div class="mini-field">
                        <label>Emri</label>
                        <input type="text" id="propName" placeholder="p.sh. Router_1">
                    </div>
                    <div class="mini-field">
                        <label>IP Adresa</label>
                        <input type="text" id="propIP" placeholder="192.168.1.1">
                    </div>
                    <div class="mini-field">
                        <label>Subnet Mask</label>
                        <input type="text" id="propSubnet" placeholder="255.255.255.0">
                    </div>
                    <div class="mini-field">
                        <label>MAC Adresa</label>
                        <input type="text" id="propMAC" placeholder="AA:BB:CC:DD:EE:FF">
                    </div>
                    <div class="mini-field">
                        <label>Gateway</label>
                        <input type="text" id="propGateway" placeholder="192.168.1.1">
                    </div>
                </div>
            </div>
        </div>

        <!-- Terminal Log -->
        <div class="panel-terminal">
            <div class="panel-section-title terminal-title">
                <span><i class="fas fa-terminal"></i> Log</span>
                <button type="button" class="clear-log-btn" id="btnClearLog" title="Pastro log"><i class="fas fa-times"></i></button>
            </div>
            <div class="terminal-output" id="terminalLog"></div>
        </div>
    </aside>

</div>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script src="<?= BASE_URL ?>/assets/js/editor.js"></script>
</body>
</html>
