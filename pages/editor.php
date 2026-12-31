<?php
/**
 * RedLab - Visual Network Editor
 * Editori kryesor: Design + Attack Mode + Defend Mode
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
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/editor.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/workspace.css?v=<?= filemtime(__DIR__ . '/../assets/css/workspace.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/editor-layout.css?v=<?= filemtime(__DIR__ . '/../assets/css/editor-layout.css') ?>">
</head>
<body class="editor-page mode-design" id="editorBody" data-base-url="<?= BASE_URL ?>" data-csrf="<?= htmlspecialchars(redlabCsrfToken()) ?>">

<!-- Top Bar -->
<header class="editor-topbar">
    <div class="topbar-section topbar-left">
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="editor-back" title="Kthehu te Dashboard">
            <i class="fas fa-arrow-left"></i>
        </a>
        <a href="<?= BASE_URL ?>/" class="editor-logo" aria-label="RedLab, faqja kryesore">
            <i class="fas fa-flask" aria-hidden="true"></i>
            <span><?= APP_NAME ?></span>
        </a>
        <div class="editor-divider"></div>
        <div class="project-name" contenteditable="true" spellcheck="false" id="projectName" data-no-translate title="Kliko për të ndryshuar emrin"><?= htmlspecialchars(redlabTranslate('Projekt i ri')) ?></div>
    </div>

    <div class="topbar-section topbar-center">
        <div class="mode-switcher" id="modeSwitcher">
            <button type="button" class="mode-btn active" data-mode="design" title="Dizajno topologjinë (Tasti 1)">
                <i class="fas fa-draw-polygon"></i>
                <span>Design</span>
            </button>
            <button type="button" class="mode-btn" data-mode="attack" title="Simulo sulme (Tasti 2)">
                <i class="fas fa-skull-crossbones"></i>
                <span>Attack Mode</span>
            </button>
            <button type="button" class="mode-btn" data-mode="defend" title="Konfiguro mbrojtje (Tasti 3)">
                <i class="fas fa-shield-alt"></i>
                <span>Defend Mode</span>
            </button>
            <div class="mode-indicator" id="modeIndicator"></div>
        </div>
    </div>

    <div class="topbar-section topbar-right">
        <div class="canvas-stats" id="canvasStats">
            <span title="Pajisje"><i class="fas fa-microchip"></i> <b id="statDevices">0</b></span>
            <span title="Lidhje"><i class="fas fa-link"></i> <b id="statLinks">0</b></span>
        </div>
        <div class="editor-divider"></div>
        <a class="topbar-btn projects-link" aria-label="Projektet" title="Projektet" href="<?= BASE_URL ?>/pages/projects.php"><i class="fas fa-folder-open" aria-hidden="true"></i><span>Projektet</span></a>
        <button type="button" class="topbar-btn btn-save" id="btnSave" aria-label="Ruaj" title="Ruaj projektin">
            <i class="fas fa-save"></i>
            <span>Ruaj</span>
        </button>
    </div>
</header>

<!-- Workspace -->
<div id="saveStatus" class="save-status" role="status" hidden></div>
<div class="editor-workspace">

    <!-- Left Panel -->
    <aside class="editor-panel panel-left" id="panelLeft">

        <!-- Design Panel -->
        <div class="panel-content" data-panel="design">
            <div class="palette-tabs" role="tablist" aria-label="Paneli i laboratorit">
                <button type="button" id="devicesTab" role="tab" aria-selected="true" aria-controls="devicesPane"><i class="fas fa-layer-group" aria-hidden="true"></i> Pajisjet</button>
                <button type="button" id="labTab" role="tab" aria-selected="false" aria-controls="labPane" tabindex="-1"><i class="fas fa-flask" aria-hidden="true"></i> Laboratori</button>
            </div>
            <div id="devicesPane" role="tabpanel" aria-labelledby="devicesTab">
            <div class="panel-section">
                
                <div class="device-groups">
                    <?php
                    $groups = [
                        'router'=>['Routers','fas fa-route'], 'switch'=>['Switches','fas fa-exchange-alt'],
                        'pc'=>['PC','fas fa-desktop'], 'laptop'=>['Laptopë','fas fa-laptop'],
                        'server'=>['Serverë','fas fa-server'], 'accesspoint'=>['Access Points','fas fa-wifi'],
                        'firewall'=>['Firewall','fas fa-fire']
                    ];
                    foreach ($groups as $groupType => [$groupLabel,$groupIcon]):
                        $modelsInGroup = array_filter(DEVICE_MODELS, static fn($spec) => $spec['type'] === $groupType);
                        if (!$modelsInGroup) continue;
                    ?>
                    <details class="device-group" <?= $groupType==='router' ? 'open' : '' ?>>
                        <summary><img class="device-group-image" src="<?= BASE_URL ?>/assets/img/devices/<?= rawurlencode(array_key_first($modelsInGroup)) ?>.svg" alt="" draggable="false"><span><?= htmlspecialchars($groupLabel) ?></span><small><?= count($modelsInGroup) ?></small><i class="fas fa-chevron-down group-chevron" aria-hidden="true"></i></summary>
                        <div class="device-grid">
                        <?php foreach ($modelsInGroup as $model => $spec): $info=DEVICE_TYPES[$groupType]; ?>
                            <div class="device-tile" draggable="true" role="button" tabindex="0" data-type="<?= htmlspecialchars($groupType) ?>" data-model="<?= htmlspecialchars($model) ?>">
                                <img class="device-illustration" src="<?= BASE_URL ?>/assets/img/devices/<?= rawurlencode($model) ?>.svg" alt="" draggable="false"><span><?= htmlspecialchars($spec['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </details>
                    <?php endforeach; ?>
                </div>
            </div>

            </div>
            <div id="labPane" role="tabpanel" aria-labelledby="labTab" hidden>
                <div class="panel-section lab-section">
                    
                    <div class="lab-actions">
                    <?php foreach ([
                        ['guidedLab','fas fa-route','Ushtrimi i parë','Provo ping-un dhe firewall-in hap pas hapi'],
                        ['testPolicy','fas fa-shield-halved','Firewall','Testo politikën'],
                        ['secureLan','fas fa-network-wired','LAN + Firewall','Krijo rrjet të mbrojtur'],
                        ['virtualPing','fas fa-envelope','Virtual Ping','Testo lidhjen mes pajisjeve'],
                        ['sampleLan','fas fa-diagram-project','Krijo LAN shembull','Shto një rrjet shembull'],
                        ['validateNetwork','fas fa-clipboard-check','Kontrollo IP / VLAN','Gjej probleme në konfigurim'],
                        ['autoLayout','fas fa-border-all','Auto Layout','Rendit pajisjet në canvas'],
                        ['manageConnections','fas fa-ethernet','Menaxho portet','Ndrysho portet dhe lidhjet']
                    ] as [$id,$icon,$label,$description]): ?>
                        <button type="button" class="lab-action" id="<?= $id ?>">
                            <span class="lab-action-icon"><i class="<?= $icon ?>" aria-hidden="true"></i></span>
                            <span class="lab-action-copy"><strong><?= htmlspecialchars($label) ?></strong><small><?= htmlspecialchars($description) ?></small></span>
                            <i class="fas fa-chevron-right lab-action-arrow" aria-hidden="true"></i>
                        </button>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- Attack Mode Panel -->
        <div class="panel-content" data-panel="attack" style="display:none;">
            <div class="panel-section">
                <p class="virtual-mode-note">Simulim mësimor në topologjinë virtuale.</p>
                <div class="panel-section-title">Skenarët virtualë</div>
                <div class="attack-list" id="attackList"></div>
            </div>


        </div>

        <!-- Defend Mode Panel -->
        <div class="panel-content" data-panel="defend" style="display:none;">
            <div class="panel-section">
                <p class="virtual-mode-note">Simulim mësimor në topologjinë virtuale.</p>
                <div class="panel-section-title">Kontrollet e mbrojtjes</div>
                <select id="controlScope" aria-label="Defense scope"></select>
                <label class="defense-search"><i class="fas fa-search" aria-hidden="true"></i><input id="defenseSearch" type="search" placeholder="Kërko kontrolle" aria-label="Kërko kontrolle"></label>
                <div class="defense-list defense-groups">
                <?php $langIndex=redlabLanguage()==='en' ? 1 : 0;
                foreach (DEFENSE_CATALOG['categories'] as $category): ?>
                    <details class="defense-group scenario-group" <?= $category['id']==='network' ? 'open' : '' ?>>
                        <summary><i class="<?= htmlspecialchars($category['icon']) ?>" aria-hidden="true"></i><span><?= htmlspecialchars($category[$langIndex?'en':'sq']) ?></span><small class="defense-group-count"></small><i class="fas fa-chevron-down scenario-chevron" aria-hidden="true"></i></summary>
                        <div class="defense-group-items">
                        <?php foreach (DEFENSE_CATALOG['controls'] as $def): if ($def['category']!==$category['id']) continue;
                            $mode=$def['mode']==='legacy' ? ($def['id']==='ids' ? 'detect' : 'block') : $def['mode']; ?>
                            <div class="defense-item" data-defense="<?= htmlspecialchars($def['id']) ?>" data-search="<?= htmlspecialchars($def['sq'].' '.$def['en'].' '.implode(' ',$def['description'])) ?>">
                                <div class="defense-item-info">
                                    <strong><?= htmlspecialchars($def[$langIndex?'en':'sq']) ?></strong>
                                    <small><?= htmlspecialchars($def['description'][$langIndex]) ?></small>
                                    <span class="defense-kind"><?= htmlspecialchars(['block'=>'Parandalim','detect'=>'Zbulim','mitigate'=>'Zbutje'][$mode]) ?></span>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" data-defense="<?= htmlspecialchars($def['id']) ?>" aria-label="<?= htmlspecialchars($def[$langIndex?'en':'sq']) ?>">
                                    <span class="switch-slider"></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
                </div>
                <p id="defenseNoResults" hidden>Nuk u gjetën kontrolle.</p>
            </div>
        </div>
    </aside>

    <!-- Canvas Center -->
    <main class="editor-canvas-area">
        <div class="canvas-toolbar">
            <div class="toolbar-left">
                <button type="button" class="canvas-tool-btn" id="btnZoomOut" title="Zvogëlo"><i class="fas fa-minus"></i></button>
                <span class="zoom-label" id="zoomLabel">100%</span>
                <button type="button" class="canvas-tool-btn" id="btnZoomIn" title="Zmadho"><i class="fas fa-plus"></i></button>
                <button type="button" class="canvas-tool-btn" id="btnFitView" title="Rivendos Zoom (100%)"><i class="fas fa-expand"></i></button>
                <div class="toolbar-sep"></div>
                <span class="canvas-mode-badge" id="canvasModeBadge">
                    <i class="fas fa-circle"></i> <span>Design</span>
                </span>
            </div>
            <div class="toolbar-right">
                <div class="canvas-edit-tools" id="canvasEditTools" role="group" aria-label="Veglat">
                    <button type="button" class="tool-btn" id="toolSelect" data-tool="select" title="Zgjidh dhe lëviz" aria-label="Zgjidh"><i class="fas fa-mouse-pointer" aria-hidden="true"></i><span>Zgjidh</span></button>
                    <button type="button" class="tool-btn" id="toolConnect" data-tool="connect" title="Lidh pajisje" aria-label="Lidh"><i class="fas fa-link" aria-hidden="true"></i><span>Lidh</span></button>
                    <button type="button" class="tool-btn" id="toolDelete" data-tool="delete" title="Fshi pajisje" aria-label="Fshi"><i class="fas fa-eraser" aria-hidden="true"></i><span>Fshi</span></button>
                    <button type="button" class="tool-btn" id="toolPing" data-tool="ping" title="Virtual Ping" aria-label="Virtual Ping" aria-pressed="false"><i class="fas fa-envelope" aria-hidden="true"></i><span>Ping</span></button>
                </div>
                <div class="toolbar-sep"></div>
                <div class="history-tools" role="group" aria-label="Historia e ndryshimeve">
                    <button type="button" class="canvas-tool-btn" id="undoEdit" title="Undo" aria-label="Undo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-2"/></svg><span>Undo</span></button>
                    <button type="button" class="canvas-tool-btn" id="redoEdit" title="Redo" aria-label="Redo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 14 5-5-5-5M20 9H10a6 6 0 0 0 0 12h2"/></svg><span>Redo</span></button>
                </div>
                <details class="toolbar-files" id="toolbarFiles">
                    <summary aria-label="Skedarët"><i class="fas fa-file-code" aria-hidden="true"></i><span>Skedarët</span><i class="fas fa-chevron-down files-chevron" aria-hidden="true"></i></summary>
                    <div class="files-menu">
                        <button type="button" id="exportProject"><i class="fas fa-download" aria-hidden="true"></i> Eksporto JSON</button>
                        <button type="button" id="importProject"><i class="fas fa-upload" aria-hidden="true"></i> Importo JSON</button>
                        <button type="button" id="exportReport"><i class="fas fa-file-alt" aria-hidden="true"></i> Raport</button>
                    </div>
                </details>
                <button type="button" class="canvas-tool-btn active" id="btnGrid" title="Shfaq/Fshih Grid"><i class="fas fa-th"></i></button>
                <button type="button" class="canvas-tool-btn danger" id="btnClearAll" title="Pastro gjithçka"><i class="fas fa-trash-alt"></i></button>
            </div>
        </div>

        <section class="guided-lab-bar" id="guidedLabBar" hidden aria-labelledby="guidedLabTitle">
            <div class="guided-lab-copy">
                <strong id="guidedLabTitle">Ushtrimi i parë</strong>
                <p id="guidedLabStep" role="status"></p>
            </div>
            <div class="guided-lab-actions">
                <button type="button" class="topbar-btn" id="guidedLabAction"></button>
                <button type="button" class="clear-log-btn" id="guidedLabClose" aria-label="Mbyll udhëzuesin" title="Mbyll udhëzuesin"><i class="fas fa-xmark" aria-hidden="true"></i></button>
            </div>
        </section>
        <div class="canvas-ping-status" id="canvasPingStatus" role="status" hidden></div>
        <div class="topology-canvas" id="topologyCanvas">
            <div class="canvas-stage" id="canvasStage">
                <svg class="connections-layer" id="connectionsLayer"></svg>
                <div class="devices-layer" id="devicesLayer">
                    <div class="canvas-empty" id="canvasEmpty">
                        <div class="canvas-empty-icon">
                            <i class="fas fa-draw-polygon"></i>
                        </div>
                        <h3>Fillo të ndërtosh rrjetin</h3>
                        <p>Hap një kategori dhe zvarrit një pajisje në canvas</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Right Panel -->
    <aside class="editor-panel panel-right" id="panelRight">
        <div class="properties-pane" id="propertiesPane">
        <div class="panel-content props-empty" id="propsEmpty">
            <div class="panel-section">
                <div class="panel-section-title">Vetitë</div>
                <div class="config-placeholder">
                    <i class="fas fa-mouse-pointer"></i>
                    <p>Zgjidh një pajisje në canvas për ta konfiguruar.</p>
                </div>
            </div>
        </div>

        <div class="panel-content props-device" id="propsDevice" style="display:none;">
            <div class="panel-section">
                <div class="panel-section-title">Vetitë e Pajisjes</div>
                <div class="prop-device-header" id="propDeviceHeader">
                    <div class="prop-device-icon" id="propDevIcon"><i class="fas fa-desktop"></i></div>
                    <div>
                        <div class="prop-device-type" id="propDevType">PC</div>
                        <div class="prop-device-id" id="propDevId">#dev_001</div>
                    </div>
                </div>
                <div class="workspace-actions">
                    <button type="button" id="powerDevice"></button>
                    <small id="deviceConsoleStatus" hidden></small>
                    <button type="button" id="editPolicy" hidden>Firewall · Rules</button>
                </div>
                <div class="prop-fields">
                    <div class="mini-field">
                        <label>Emri</label>
                        <input type="text" id="propName" placeholder="p.sh. Router_1">
                    </div>
                    <div class="mini-field">
                        <label for="propModel">Modeli</label><select id="propModel"></select>
                    </div>
                    <div class="mini-field" id="wifiFields" hidden>
                        <label><input type="checkbox" id="propWifi"> Wi-Fi aktiv</label>
                        <label for="propSsid">SSID</label><input id="propSsid" value="RedLab-WiFi">
                        <label for="propRange">Rrezja virtuale (px)</label><input id="propRange" type="number" min="40" max="1000">
                    </div>
                    <div class="mini-field" id="portVlanFields" hidden>
                        <label for="propPortVlans">VLAN për portet</label>
                        <input id="propPortVlans" placeholder="1:10, 2:20">
                        <small>Port:VLAN. Portet e tjera përdorin VLAN bazë.</small>
                    </div>
                    <div class="mini-field" id="interfaceFields" hidden>
                        <label for="propInterfaces">Ndërfaqe shtesë të routerit</label>
                        <textarea id="propInterfaces" rows="3" placeholder="2,192.168.2.1,255.255.255.0,20"></textarea>
                        <small>Një rresht për port: port,IP,maskë,VLAN.</small>
                    </div>
                    <div class="mini-field" data-network-address>
                        <label>IP Adresa</label>
                        <input type="text" id="propIP" placeholder="192.168.1.1">
                    </div>
                    <div class="mini-field" data-network-address>
                        <label>Subnet Mask</label>
                        <input type="text" id="propSubnet" placeholder="255.255.255.0">
                    </div>
                    <div class="mini-field" data-network-address>
                        <label>MAC Adresa</label>
                        <input type="text" id="propMAC" placeholder="AA:BB:CC:DD:EE:FF">
                    </div>
                    <div class="mini-field">
                        <label for="propVlan">VLAN</label>
                        <input type="number" min="1" max="4094" id="propVlan" value="1">
                    </div>
                    <div class="mini-field">
                        <label for="propPorts">Numri i porteve</label>
                        <input type="number" min="1" max="48" id="propPorts" value="8">
                    </div>
                    <div class="mini-field" id="serviceFields" hidden>
                        <label for="propServices">Shërbimet virtuale</label>
                        <textarea id="propServices" rows="4" placeholder="tcp,80,HTTP&#10;udp,53,DNS"></textarea>
                        <small>Një rresht: protokoll,port,emër. Fshi rreshtin për ta mbyllur portin.</small>
                        <label for="propPortRules">Rregullat e porteve</label>
                        <textarea id="propPortRules" rows="3" placeholder="tcp,22,filter&#10;any,*,allow"></textarea>
                        <small>Protokoll,port,allow/filter/reject. Rregulli i parë që përputhet zbatohet.</small>
                    </div>
                    <div class="mini-field" data-network-address>
                        <label>Gateway</label>
                        <input type="text" id="propGateway" placeholder="192.168.1.1">
                    </div>
                </div>
            </div>
        </div>

        </div>
        <div class="attack-config-pane" id="defenseConfigPane" hidden>
            <div class="panel-section">
                <div class="panel-section-title">Mbrojtjet aktive</div>
                <p class="scenario-disclaimer">Kontrollet ndikojnë në skenarët virtualë të laboratorit.</p>
                <div class="rules-mini" id="rulesContainer"></div>
            </div>
        </div>
        <div class="attack-config-pane" id="attackConfigPane" hidden>
            <div class="panel-section">
                <div class="panel-section-title">Konfigurimi</div>
                <p class="scenario-disclaimer">Skenarët përdorin modelin virtual të laboratorit.</p>
                <div class="attack-config" id="attackConfig">
                    <div class="config-placeholder">
                        <i class="fas fa-hand-pointer"></i>
                        <p>Zgjidh një skenar, pastaj cakto burimin dhe objektivin.</p>
                    </div>
                    <form id="attackForm" style="display:none;" onsubmit="return false">
                        <div class="mini-field">
                            <label>Sulmi</label>
                            <input type="text" id="atkType" readonly>
                        </div>
                        <div class="mini-field">
                            <label>Burimi</label>
                            <select id="atkSource" aria-label="Burimi"></select>
                        </div>
                        <div class="mini-field">
                            <label>Objektivi</label>
                            <select id="atkTarget" aria-label="Objektivi"></select>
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
                        <div class="scenario-note" id="scenarioNote"></div>
                        <div class="scenario-result" id="scenarioResult" role="status" hidden></div>
                        <button type="button" class="launch-btn" id="btnLaunchAttack" disabled>
                            <i class="fas fa-play"></i> Nis simulimin
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </aside>

    <section class="panel-terminal" id="editorConsole" aria-label="Konsola">
        <div class="console-resize" id="consoleResize" role="separator" tabindex="0" aria-label="Madhësia e konsolës" aria-orientation="horizontal" aria-valuemin="180" aria-valuemax="600" aria-valuenow="280"></div>
        <div class="panel-section-title terminal-title">
            <span><i class="fas fa-terminal" aria-hidden="true"></i> Konsola</span>
            <div class="console-actions"><button type="button" id="flowHistory">Trafiku virtual</button>
                <button type="button" class="clear-log-btn" id="btnClearLog" title="Pastro log" aria-label="Pastro log"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
                <button type="button" class="clear-log-btn" id="btnMaxConsole" title="Zmadho konsolën" aria-label="Zmadho konsolën" aria-pressed="false"><i class="fas fa-expand" aria-hidden="true"></i></button>
            </div>
        </div>
        <div class="terminal-output" id="terminalLog" role="log" aria-live="polite"></div>
        <form class="device-console-form" id="deviceConsoleForm" autocomplete="off">
            <label id="deviceConsolePrompt" for="deviceConsoleInput">RedLab&gt;</label>
            <input id="deviceConsoleInput" type="text" spellcheck="false" autocapitalize="off" maxlength="8192"
                   aria-label="Komanda e konsolës" placeholder="help">
            <button type="submit" class="clear-log-btn" aria-label="Ekzekuto komandën" title="Ekzekuto komandën"><i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        </form>
    </section>
</div>

<script type="application/json" id="defenseCatalog"><?= json_encode(DEFENSE_CATALOG, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script type="application/json" id="deviceModels"><?= json_encode(DEVICE_MODELS, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<script src="<?= BASE_URL ?>/assets/js/network-model.js?v=<?= filemtime(__DIR__ . '/../assets/js/network-model.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/scenario-model.js?v=<?= filemtime(__DIR__ . '/../assets/js/scenario-model.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script src="<?= BASE_URL ?>/assets/js/editor-device-cli.js?v=<?= filemtime(__DIR__ . '/../assets/js/editor-device-cli.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/editor.js?v=<?= filemtime(__DIR__ . '/../assets/js/editor.js') ?>"></script>
</body>
</html>
