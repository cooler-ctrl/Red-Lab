<?php
/**
 * RedLab - Visual Network Editor
 * Unified workspace: Design + Attack Mode + Defend Mode
 * Standalone fullscreen page without sidebar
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
<html lang="en" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= APP_ICON ?>">
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(ROOT_PATH . '/assets/js/theme.js') ?>"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/editor.css?v=<?= filemtime(ROOT_PATH . '/assets/css/editor.css') ?>">
</head>

<body class="editor-page mode-design" id="editorBody">

    <!-- Top Bar -->
    <header class="editor-topbar">
        <div class="topbar-section topbar-left">
            <a href="<?= BASE_URL ?>/pages/dashboard.php" class="editor-back" title="Back to Dashboard"
                aria-label="Back to Dashboard">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="editor-logo">
                <img src="<?= APP_ICON ?>" alt="<?= APP_NAME ?>" width="20" height="20" class="editor-logo-img">
                <span><?= APP_NAME ?></span>
            </div>
            <div class="editor-divider"></div>
            <div class="project-name" contenteditable="true" spellcheck="false" id="projectName"
                title="Click to rename project">New Project</div>
        </div>

        <div class="topbar-section topbar-center">
            <div class="mode-switcher" id="modeSwitcher">
                <button type="button" class="mode-btn active" data-mode="design" title="Design topology (Key 1)">
                    <i class="fas fa-draw-polygon"></i>
                    <span>Design</span>
                </button>
                <button type="button" class="mode-btn" data-mode="attack" title="Simulate attacks (Key 2)">
                    <i class="fas fa-skull-crossbones"></i>
                    <span>Attack Mode</span>
                </button>
                <button type="button" class="mode-btn" data-mode="defend" title="Configure defenses (Key 3)">
                    <i class="fas fa-shield-alt"></i>
                    <span>Defend Mode</span>
                </button>
                <div class="mode-indicator" id="modeIndicator"></div>
            </div>
        </div>

        <div class="topbar-section topbar-right">
            <div class="canvas-stats" id="canvasStats">
                <span title="Devices"><i class="fas fa-microchip"></i> <b id="statDevices">0</b></span>
                <span title="Links"><i class="fas fa-link"></i> <b id="statLinks">0</b></span>
            </div>
            <div class="editor-divider"></div>
            <button type="button" class="topbar-btn btn-save" id="btnSave" title="Save project">
                <i class="fas fa-save"></i>
                <span>Save</span>
            </button>
        </div>
    </header>

    <!-- Workspace -->
    <div class="editor-workspace">

        <!-- Left Panel -->
        <aside class="editor-panel panel-left" id="panelLeft">

            <!-- Design Panel -->
            <div class="panel-content" data-panel="design">
                <div class="panel-section">
                    <div class="panel-section-title">Devices</div>
                    <div class="device-grid">
                            <?php
                            $deviceIcons = [
                                'router' => ['icon' => 'fas fa-route', 'label' => 'Router'],
                                'switch' => ['icon' => 'fas fa-exchange-alt', 'label' => 'Switch'],
                                'pc' => ['icon' => 'fas fa-desktop', 'label' => 'PC'],
                                'server' => ['icon' => 'fas fa-server', 'label' => 'Server'],
                                'firewall' => ['icon' => 'fas fa-fire', 'label' => 'Firewall'],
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
                    <div class="panel-section-title">Tools</div>
                    <div class="tool-buttons">
                        <button type="button" class="tool-btn" id="toolSelect" data-tool="select"
                            title="Select and move">
                            <i class="fas fa-mouse-pointer"></i>
                            <span>Select</span>
                        </button>
                        <button type="button" class="tool-btn" id="toolConnect" data-tool="connect"
                            title="Connect devices">
                            <i class="fas fa-link"></i>
                            <span>Connect</span>
                        </button>
                        <button type="button" class="tool-btn" id="toolDelete" data-tool="delete" title="Delete device">
                            <i class="fas fa-eraser"></i>
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Attack Mode Panel -->
            <div class="panel-content" data-panel="attack" style="display:none;">
                <div class="panel-section">
                    <div class="panel-section-title">Attacks</div>
                    <div class="attack-list">
                            <?php
                            $attacks = [
                                'ping_flood' => ['label' => 'Ping Flood', 'icon' => 'fas fa-water', 'desc' => 'ICMP flood attack'],
                                'port_scan' => ['label' => 'Port Scan', 'icon' => 'fas fa-search-plus', 'desc' => 'Scan open ports'],
                                'syn_flood' => ['label' => 'SYN Flood', 'icon' => 'fas fa-bolt', 'desc' => 'TCP SYN flood'],
                                'dns_spoof' => ['label' => 'DNS Spoofing', 'icon' => 'fas fa-globe', 'desc' => 'Spoof DNS replies'],
                                'arp_spoof' => ['label' => 'ARP Spoofing', 'icon' => 'fas fa-network-wired', 'desc' => 'Poison ARP cache'],
                                'mitm' => ['label' => 'MITM', 'icon' => 'fas fa-user-secret', 'desc' => 'Man-in-the-Middle'],
                                'brute_force' => ['label' => 'Brute Force', 'icon' => 'fas fa-hammer', 'desc' => 'Test credentials'],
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
                    <div class="panel-section-title">Configuration</div>
                    <div class="attack-config" id="attackConfig">
                        <div class="config-placeholder">
                            <i class="fas fa-hand-pointer"></i>
                            <p>Select an attack, then click a source and target device on the canvas.</p>
                        </div>
                        <form id="attackForm" style="display:none;">
                            <div class="mini-field">
                                <label>Attack</label>
                                <input type="text" id="atkType" readonly>
                            </div>
                            <div class="mini-field">
                                <label>Source</label>
                                <input type="text" id="atkSource" placeholder="Click a device..." readonly>
                            </div>
                            <div class="mini-field">
                                <label>Target</label>
                                <input type="text" id="atkTarget" placeholder="Click a device..." readonly>
                            </div>
                            <div class="mini-field">
                                <label>Severity</label>
                                <select id="atkSeverity">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <button type="button" class="launch-btn" id="btnLaunchAttack">
                                <i class="fas fa-play"></i> Launch Attack
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Defend Mode Panel -->
            <div class="panel-content" data-panel="defend" style="display:none;">
                <div class="panel-section">
                    <div class="panel-section-title">Defenses</div>
                    <div class="defense-list">
                            <?php
                            $defenses = [
                                'firewall' => ['label' => 'Firewall', 'icon' => 'fas fa-fire', 'desc' => 'Traffic filtering rules'],
                                'ids' => ['label' => 'IDS', 'icon' => 'fas fa-search', 'desc' => 'Intrusion detection'],
                                'ips' => ['label' => 'IPS', 'icon' => 'fas fa-ban', 'desc' => 'Intrusion prevention'],
                                'acl' => ['label' => 'ACL', 'icon' => 'fas fa-list-alt', 'desc' => 'Access control list'],
                                'encryption' => ['label' => 'Encryption', 'icon' => 'fas fa-key', 'desc' => 'Traffic encryption'],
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
                    <div class="panel-section-title">Active Rules</div>
                    <div class="rules-mini" id="rulesContainer">
                        <div class="config-placeholder">
                            <i class="fas fa-toggle-off"></i>
                            <p>Enable a defense mechanism.</p>
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Canvas Center -->
        <main class="editor-canvas-area">
            <div class="canvas-toolbar">
                <div class="toolbar-left">
                    <button type="button" class="canvas-tool-btn" id="btnZoomOut" title="Zoom Out"><i
                            class="fas fa-minus"></i></button>
                    <span class="zoom-label" id="zoomLabel">100%</span>
                    <button type="button" class="canvas-tool-btn" id="btnZoomIn" title="Zoom In"><i
                            class="fas fa-plus"></i></button>
                    <button type="button" class="canvas-tool-btn" id="btnFitView" title="Reset Zoom (100%)"><i
                            class="fas fa-expand"></i></button>
                    <div class="toolbar-sep"></div>
                    <span class="canvas-mode-badge" id="canvasModeBadge">
                        <i class="fas fa-circle"></i> <span>Design</span>
                    </span>
                </div>
                <div class="toolbar-right">
                    <button type="button" class="canvas-tool-btn active" id="btnGrid" title="Toggle Grid"><i
                            class="fas fa-th"></i></button>
                    <button type="button" class="canvas-tool-btn danger" id="btnClearAll" title="Clear All"><i
                            class="fas fa-trash-alt"></i></button>
                </div>
            </div>

            <div class="topology-canvas" id="topologyCanvas">
                <div class="canvas-stage" id="canvasStage">
                    <svg class="connections-layer" id="connectionsLayer"></svg>
                    <div class="devices-layer" id="devicesLayer">
                        <div class="canvas-empty" id="canvasEmpty">
                            <div class="canvas-empty-icon">
                                <i class="fas fa-draw-polygon"></i>
                            </div>
                            <h3>Start building your network</h3>
                            <p>Drag devices from the left panel onto the canvas</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Right Panel -->
        <aside class="editor-panel panel-right" id="panelRight">
            <div class="panel-content props-empty" id="propsEmpty">
                <div class="panel-section">
                    <div class="panel-section-title">Properties</div>
                    <div class="config-placeholder">
                        <i class="fas fa-mouse-pointer"></i>
                        <p>Select a device on the canvas to configure it.</p>
                    </div>
                </div>
            </div>

            <div class="panel-content props-device" id="propsDevice" style="display:none;">
                <div class="panel-section">
                    <div class="panel-section-title">Device Properties</div>
                    <div class="prop-device-header" id="propDeviceHeader">
                        <div class="prop-device-icon" id="propDevIcon"><i class="fas fa-desktop"></i></div>
                        <div>
                            <div class="prop-device-type" id="propDevType">PC</div>
                            <div class="prop-device-id" id="propDevId">#dev_001</div>
                        </div>
                    </div>
                    <div class="prop-fields">
                        <div class="mini-field">
                            <label>Name</label>
                            <input type="text" id="propName" placeholder="e.g. Router_1">
                        </div>
                        <div class="mini-field">
                            <label>IP Address</label>
                            <input type="text" id="propIP" placeholder="192.168.1.1">
                        </div>
                        <div class="mini-field">
                            <label>Subnet Mask</label>
                            <input type="text" id="propSubnet" placeholder="255.255.255.0">
                        </div>
                        <div class="mini-field">
                            <label>MAC Address</label>
                            <input type="text" id="propMAC" placeholder="AA:BB:CC:DD:EE:FF">
                        </div>
                        <div class="mini-field">
                            <label>Gateway</label>
                            <input type="text" id="propGateway" placeholder="192.168.1.1">
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel-terminal">
                <div class="panel-section-title terminal-title">
                    <span>Console</span>
                    <button type="button" class="clear-log-btn" id="btnClearLog" title="Clear log"
                        aria-label="Clear log"><i class="fas fa-times"></i></button>
                </div>
                <div class="terminal-output" id="terminalLog"></div>
            </div>
        </aside>

    </div>

    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/editor.js"></script>
</body>

</html>