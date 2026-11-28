/**
 * RedLab — Editor JavaScript
 * Unifikon: Topology Design + Attack Mode + Defend Mode
 */

(function () {
    'use strict';

    /* =============================================
       STATE
       ============================================= */
    const state = {
        mode: 'design',           // design | attack | defend
        tool: 'select',           // select | connect | delete
        zoom: 1,
        showGrid: true,
        devices: [],
        connections: [],
        deviceCounter: 0,
        selectedDevice: null,
        connectFrom: null,
        // Attack
        selectedAttack: null,
        attackSource: null,
        attackTarget: null,
        attackRunning: false,
        // Defend
        activeDefenses: new Set(),
    };

    /* =============================================
       DOM REFS
       ============================================= */
    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => document.querySelectorAll(sel);

    const body            = $('#editorBody');
    const topologyCanvas  = $('#topologyCanvas');
    const canvasStage     = $('#canvasStage');
    const devicesLayer    = $('#devicesLayer');
    const svgLayer        = $('#connectionsLayer');
    const canvasEmpty     = $('#canvasEmpty');
    const terminalLog     = $('#terminalLog');
    const canvasModeBadge = $('#canvasModeBadge');
    const zoomLabel       = $('#zoomLabel');

    // Stats
    const statDevices     = $('#statDevices');
    const statLinks       = $('#statLinks');

    // Properties
    const propsEmpty      = $('#propsEmpty');
    const propsDevice     = $('#propsDevice');

    /* =============================================
       ICONS MAP
       ============================================= */
    const DEVICE_ICONS = {
        router:   'fas fa-route',
        switch:   'fas fa-exchange-alt',
        pc:       'fas fa-desktop',
        server:   'fas fa-server',
        firewall: 'fas fa-fire',
    };

    const MODE_LABELS = {
        design: 'DESIGN MODE',
        attack: 'ATTACK MODE',
        defend: 'DEFEND MODE',
    };

    /* =============================================
       INIT
       ============================================= */
    document.addEventListener('DOMContentLoaded', init);

    function init() {
        initModeSwitcher();
        initDeviceDrag();
        initToolButtons();
        initCanvasDrop();
        initAttackPanel();
        initDefendPanel();
        initTopbarButtons();
        initPropertyInputs();
        initShortcuts();

        // Kontrollo parametrin ?mode= nga URL (p.sh. prej Dashboard)
        const urlMode = new URLSearchParams(window.location.search).get('mode');
        if (urlMode && ['design', 'attack', 'defend'].includes(urlMode)) {
            switchMode(urlMode);
        } else {
            positionModeIndicator();
            log('RedLab editor gati. Modaliteti: <b>Design</b>');
        }

        window.addEventListener('resize', positionModeIndicator);
    }

    /* =============================================
       MODE SWITCHER (Design / Attack / Defend)
       ============================================= */
    function initModeSwitcher() {
        $$('.mode-btn').forEach(btn => {
            btn.addEventListener('click', () => switchMode(btn.dataset.mode));
        });
    }

    function switchMode(mode) {
        if (mode === state.mode && body.classList.contains(`mode-${mode}`)) {
            positionModeIndicator();
            return;
        }
        state.mode = mode;

        // Përditëso klasën e body-t për theme (Red+Black në Attack, Blue+Black në Defend)
        body.className = `editor-page mode-${mode}`;

        // Përditëso butonat
        $$('.mode-btn').forEach(b => b.classList.remove('active'));
        $(`.mode-btn[data-mode="${mode}"]`)?.classList.add('active');
        positionModeIndicator();

        // Shfaq panelin përkatës
        $$('.panel-content[data-panel]').forEach(p => {
            p.style.display = p.dataset.panel === mode ? '' : 'none';
        });

        // Përditëso badge-in në canvas
        if (canvasModeBadge) {
            const badgeText = canvasModeBadge.querySelector('span');
            if (badgeText) badgeText.textContent = MODE_LABELS[mode];
        }

        // Reseto selektimet e përkohshme
        deselectAll();
        state.connectFrom = null;
        state.attackSource = null;
        state.attackTarget = null;

        if (mode !== 'design') {
            state.tool = 'select';
            $$('.tool-btn').forEach(b => b.classList.remove('active'));
            devicesLayer.style.cursor = 'default';
        } else {
            $('#toolSelect')?.classList.add('active');
        }

        // Pastro efektet vizuale të sulmit kur ndërrohet mode
        $$('.conn-line').forEach(line => line.classList.remove('attack-active'));
        $$('.topo-node').forEach(n => n.classList.remove('attack-target', 'attack-source'));

        const names = { design: 'Design', attack: 'Attack Mode', defend: 'Defend Mode' };
        log(`Modaliteti ndryshoi: <b>${names[mode]}</b>`);
    }

    function positionModeIndicator() {
        const indicator = $('#modeIndicator');
        const activeBtn = $('.mode-btn.active');
        const switcher = $('#modeSwitcher');
        if (!indicator || !activeBtn || !switcher) return;

        const sRect = switcher.getBoundingClientRect();
        const bRect = activeBtn.getBoundingClientRect();

        indicator.style.left = (bRect.left - sRect.left) + 'px';
        indicator.style.width = bRect.width + 'px';
    }

    /* =============================================
       DEVICE DRAG FROM PALETTE
       ============================================= */
    function initDeviceDrag() {
        $$('.device-tile').forEach(tile => {
            tile.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('device-type', tile.dataset.type);
                e.dataTransfer.effectAllowed = 'copy';
            });
        });
    }

    function initCanvasDrop() {
        devicesLayer.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
        });

        devicesLayer.addEventListener('drop', (e) => {
            e.preventDefault();
            const type = e.dataTransfer.getData('device-type');
            if (!type) return;

            const rect = devicesLayer.getBoundingClientRect();
            const x = (e.clientX - rect.left) / state.zoom - 25;
            const y = (e.clientY - rect.top) / state.zoom - 25;

            addDevice(type, Math.max(10, Math.round(x)), Math.max(10, Math.round(y)));
        });

        devicesLayer.addEventListener('click', (e) => {
            if (e.target === devicesLayer || e.target === canvasEmpty) {
                deselectAll();
            }
        });
    }

    /* =============================================
       ADD DEVICE TO CANVAS
       ============================================= */
    function addDevice(type, x, y) {
        state.deviceCounter++;
        const id = 'dev_' + Date.now() + '_' + Math.random().toString(36).substring(2, 6);
        const name = type.charAt(0).toUpperCase() + type.slice(1) + '_' + state.deviceCounter;

        const data = { id, type, name, x, y, ip: '', subnet: '255.255.255.0', mac: '', gateway: '' };
        state.devices.push(data);

        const el = document.createElement('div');
        el.className = 'topo-node';
        el.id = id;
        el.style.left = x + 'px';
        el.style.top = y + 'px';
        el.innerHTML = `
            <div class="topo-node-body">
                <i class="${DEVICE_ICONS[type] || 'fas fa-cube'}"></i>
            </div>
            <span class="topo-node-label">${name}</span>
        `;

        el.addEventListener('mousedown', (e) => onNodeMouseDown(e, el, data));
        devicesLayer.appendChild(el);

        if (canvasEmpty) canvasEmpty.style.display = 'none';

        updateStats();
        selectDevice(id);
        log(`Pajisja <b>${name}</b> u shtua (${type})`);
    }

    /* =============================================
       NODE INTERACTIONS
       ============================================= */
    function onNodeMouseDown(e, el, data) {
        e.stopPropagation();

        // Attack mode: zgjedh burimin dhe objektivin
        if (state.mode === 'attack' && state.selectedAttack) {
            handleAttackNodeSelect(data);
            return;
        }

        // Delete tool (vetëm në Design)
        if (state.mode === 'design' && state.tool === 'delete') {
            removeDevice(data.id);
            return;
        }

        // Connect tool (vetëm në Design)
        if (state.mode === 'design' && state.tool === 'connect') {
            handleConnect(data.id);
            return;
        }

        // Select + drag
        selectDevice(data.id);
        startDrag(e, el, data);
    }

    function startDrag(e, el, data) {
        e.preventDefault();
        const startX = e.clientX;
        const startY = e.clientY;
        const origX = data.x;
        const origY = data.y;

        function onMove(ev) {
            const dx = (ev.clientX - startX) / state.zoom;
            const dy = (ev.clientY - startY) / state.zoom;
            data.x = Math.max(0, Math.round(origX + dx));
            data.y = Math.max(0, Math.round(origY + dy));
            el.style.left = data.x + 'px';
            el.style.top = data.y + 'px';
            updateConnectionLines();
        }

        function onUp() {
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
        }

        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    }

    /* =============================================
       SELECT / DESELECT
       ============================================= */
    function selectDevice(id) {
        deselectAll();
        const el = document.getElementById(id);
        const data = state.devices.find(d => d.id === id);
        if (!el || !data) return;

        el.classList.add('selected');
        state.selectedDevice = data;

        propsEmpty.style.display = 'none';
        propsDevice.style.display = '';

        const icon = DEVICE_ICONS[data.type] || 'fas fa-question';
        $('#propDevIcon').innerHTML = `<i class="${icon}"></i>`;
        $('#propDevType').textContent = data.type.charAt(0).toUpperCase() + data.type.slice(1);
        $('#propDevId').textContent = '#' + data.id.substring(0, 12);
        $('#propName').value = data.name;
        $('#propIP').value = data.ip;
        $('#propSubnet').value = data.subnet;
        $('#propMAC').value = data.mac;
        $('#propGateway').value = data.gateway;
    }

    function deselectAll() {
        $$('.topo-node').forEach(n => n.classList.remove('selected'));
        state.selectedDevice = null;
        if (propsEmpty) propsEmpty.style.display = '';
        if (propsDevice) propsDevice.style.display = 'none';
    }

    /* =============================================
       CONNECT DEVICES
       ============================================= */
    function handleConnect(id) {
        if (!state.connectFrom) {
            state.connectFrom = id;
            document.getElementById(id)?.classList.add('selected');
            log('Zgjidh pajisjen e dytë për lidhjen...');
        } else if (state.connectFrom !== id) {
            const exists = state.connections.some(c =>
                (c.from === state.connectFrom && c.to === id) ||
                (c.from === id && c.to === state.connectFrom)
            );
            if (!exists) {
                addConnection(state.connectFrom, id);
            } else {
                log('<span class="log-warning">Këto pajisje janë të lidhura tashmë.</span>');
            }
            document.getElementById(state.connectFrom)?.classList.remove('selected');
            state.connectFrom = null;
        }
    }

    function addConnection(fromId, toId) {
        const connId = 'conn_' + Date.now() + '_' + Math.random().toString(36).substring(2, 5);
        state.connections.push({ id: connId, from: fromId, to: toId });
        drawConnection(connId, fromId, toId);
        updateStats();

        const fromDev = state.devices.find(d => d.id === fromId);
        const toDev = state.devices.find(d => d.id === toId);
        log(`Lidhja: <b>${fromDev?.name}</b> ↔ <b>${toDev?.name}</b>`);
    }

    function drawConnection(connId, fromId, toId) {
        const fromEl = document.getElementById(fromId);
        const toEl = document.getElementById(toId);
        if (!fromEl || !toEl) return;

        const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.id = connId;
        line.classList.add('conn-line');
        line.setAttribute('x1', fromEl.offsetLeft + 25);
        line.setAttribute('y1', fromEl.offsetTop + 25);
        line.setAttribute('x2', toEl.offsetLeft + 25);
        line.setAttribute('y2', toEl.offsetTop + 25);

        svgLayer.appendChild(line);
    }

    function updateConnectionLines() {
        state.connections.forEach(conn => {
            const line = document.getElementById(conn.id);
            const fromEl = document.getElementById(conn.from);
            const toEl = document.getElementById(conn.to);
            if (line && fromEl && toEl) {
                line.setAttribute('x1', fromEl.offsetLeft + 25);
                line.setAttribute('y1', fromEl.offsetTop + 25);
                line.setAttribute('x2', toEl.offsetLeft + 25);
                line.setAttribute('y2', toEl.offsetTop + 25);
            }
        });
    }

    /* =============================================
       REMOVE DEVICE
       ============================================= */
    function removeDevice(id) {
        const el = document.getElementById(id);
        const data = state.devices.find(d => d.id === id);
        if (el) el.remove();

        state.devices = state.devices.filter(d => d.id !== id);
        state.connections = state.connections.filter(c => {
            if (c.from === id || c.to === id) {
                document.getElementById(c.id)?.remove();
                return false;
            }
            return true;
        });

        if (state.selectedDevice?.id === id) deselectAll();
        if (state.devices.length === 0 && canvasEmpty) canvasEmpty.style.display = '';

        updateStats();
        log(`Pajisja <b>${data?.name || id}</b> u fshi`);
    }

    /* =============================================
       TOOL BUTTONS
       ============================================= */
    function initToolButtons() {
        $$('.tool-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tool = btn.dataset.tool;
                state.tool = tool;
                state.connectFrom = null;

                $$('.tool-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                devicesLayer.style.cursor =
                    tool === 'connect' ? 'crosshair' :
                    tool === 'delete'  ? 'not-allowed' : 'default';
            });
        });

        $('#toolSelect')?.classList.add('active');
    }

    /* =============================================
       ATTACK MODE LOGIC
       ============================================= */
    function initAttackPanel() {
        $$('.attack-item').forEach(item => {
            item.addEventListener('click', () => {
                $$('.attack-item').forEach(i => i.classList.remove('selected'));
                item.classList.add('selected');
                state.selectedAttack = item.dataset.attack;
                resetAttackTargets();

                const form = $('#attackForm');
                const placeholder = $('#attackConfig .config-placeholder');
                if (form) form.style.display = '';
                if (placeholder) placeholder.style.display = 'none';

                $('#atkType').value = item.querySelector('strong').textContent;
                log(`Sulmi i zgjedhur: <b class="log-attack">${$('#atkType').value}</b>`);
            });
        });

        $('#btnLaunchAttack')?.addEventListener('click', launchAttack);
    }

    function resetAttackTargets() {
        state.attackSource = null;
        state.attackTarget = null;
        if ($('#atkSource')) $('#atkSource').value = '';
        if ($('#atkTarget')) $('#atkTarget').value = '';
        $$('.topo-node').forEach(n => n.classList.remove('attack-source', 'attack-target'));
        $$('.conn-line').forEach(l => l.classList.remove('attack-active'));
    }

    function handleAttackNodeSelect(data) {
        // Nëse të dyja janë zgjedhur, klikimi i ri fillon zgjedhje të re burimi
        if (state.attackSource && state.attackTarget) {
            resetAttackTargets();
        }

        if (!state.attackSource) {
            state.attackSource = data;
            $('#atkSource').value = data.name;
            document.getElementById(data.id)?.classList.add('attack-source');
            log(`Burim i sulmit: <b>${data.name}</b>`);
        } else if (!state.attackTarget && data.id !== state.attackSource.id) {
            state.attackTarget = data;
            $('#atkTarget').value = data.name;
            document.getElementById(data.id)?.classList.add('attack-target');
            log(`Objektiv i sulmit: <b class="log-attack">${data.name}</b>`);

            const conn = state.connections.find(c =>
                (c.from === state.attackSource.id && c.to === data.id) ||
                (c.from === data.id && c.to === state.attackSource.id)
            );
            if (conn) {
                document.getElementById(conn.id)?.classList.add('attack-active');
            }
        }
    }

    function launchAttack() {
        if (state.attackRunning) return;

        if (!state.selectedAttack || !state.attackSource || !state.attackTarget) {
            log('<span class="log-warning">⚠ Zgjidh sulmin, burimin dhe objektivin!</span>');
            return;
        }

        const btn = $('#btnLaunchAttack');
        const severity = $('#atkSeverity').value;
        const atkName = $('#atkType').value;
        const sevLabels = { low: 'E ULËT', medium: 'MESATARE', high: 'E LARTË', critical: 'KRITIKE' };

        state.attackRunning = true;
        if (btn) btn.disabled = true;

        log(`<span class="log-attack">▶ SULM: ${atkName} | ${state.attackSource.name} → ${state.attackTarget.name} (${sevLabels[severity]})</span>`);

        setTimeout(() => log(`<span class="log-attack">  ⚡ Po skanohet objektivi...</span>`), 500);
        setTimeout(() => log(`<span class="log-attack">  ⚡ Po dërgohen paketat simuluese...</span>`), 1200);
        setTimeout(() => {
            const hasDefense = state.activeDefenses.size > 0;
            if (hasDefense) {
                log(`<span class="log-success">  ✓ SULMI U BLLOKUA — ${state.attackTarget.name} mbrohet nga ${Array.from(state.activeDefenses).join(', ').toUpperCase()}</span>`);
            } else {
                log(`<span class="log-error">  ✗ SIMULIM PËRFUNDOI — ${state.attackTarget.name} u prek (asnjë mbrojtje aktive)</span>`);
            }
            state.attackRunning = false;
            if (btn) btn.disabled = false;
        }, 2000);
    }

    /* =============================================
       DEFEND MODE LOGIC
       ============================================= */
    function initDefendPanel() {
        $$('.defense-item input[type="checkbox"]').forEach(toggle => {
            toggle.addEventListener('change', function () {
                const defType = this.dataset.defense;
                const card = this.closest('.defense-item');
                const isActive = this.checked;

                if (isActive) {
                    state.activeDefenses.add(defType);
                    card.classList.add('active');
                    log(`<span class="log-defend">🛡 ${defType.toUpperCase()} — AKTIVIZUAR</span>`);
                } else {
                    state.activeDefenses.delete(defType);
                    card.classList.remove('active');
                    log(`<span class="log-warning">⚠ ${defType.toUpperCase()} — ÇAKTIVIZUAR</span>`);
                }

                updateRulesPanel();

                if (state.selectedDevice) {
                    document.getElementById(state.selectedDevice.id)?.classList.toggle(
                        'has-defense',
                        state.activeDefenses.size > 0
                    );
                }
            });
        });
    }

    function updateRulesPanel() {
        const container = $('#rulesContainer');
        if (!container) return;

        if (state.activeDefenses.size === 0) {
            container.innerHTML = `
                <div class="config-placeholder">
                    <i class="fas fa-toggle-off"></i>
                    <p>Aktivizo një mekanizëm mbrojtjeje</p>
                </div>`;
            return;
        }

        let html = '<table class="rules-mini-table"><thead><tr><th>Rregulla</th><th>Lloji</th><th>Status</th></tr></thead><tbody>';

        const rulesData = {
            firewall:   [['DENY ICMP *',     'deny'],  ['ALLOW TCP 80',  'allow'], ['ALLOW TCP 443', 'allow']],
            ids:        [['Monito trafikun',  'allow'], ['Alert anomali', 'allow']],
            ips:        [['Blloko SYN Flood', 'deny'],  ['Blloko brute',  'deny']],
            acl:        [['Permit 10.0.0/8',  'allow'], ['Deny any any',  'deny']],
            encryption: [['TLS 1.3 aktiv',    'allow'], ['AES-256',       'allow']],
        };

        state.activeDefenses.forEach(def => {
            (rulesData[def] || []).forEach(r => {
                html += `<tr>
                    <td>${r[0]}</td>
                    <td>${def.toUpperCase()}</td>
                    <td><span class="rule-tag ${r[1]}">${r[1].toUpperCase()}</span></td>
                </tr>`;
            });
        });

        html += '</tbody></table>';
        container.innerHTML = html;
    }

    /* =============================================
       TOPBAR & CANVAS TOOLBAR BUTTONS
       ============================================= */
    function initTopbarButtons() {
        // Clear all
        $('#btnClearAll')?.addEventListener('click', () => {
            if (state.devices.length === 0) return;
            if (!confirm('Fshi të gjitha pajisjet dhe lidhjet?')) return;

            $$('.topo-node').forEach(el => el.remove());
            $$('.conn-line').forEach(el => el.remove());
            state.devices = [];
            state.connections = [];
            state.deviceCounter = 0;
            deselectAll();
            resetAttackTargets();
            if (canvasEmpty) canvasEmpty.style.display = '';
            updateStats();
            log('Canvas u pastrua');
        });

        // Save (placeholder për fazën e ardhshme me DB)
        $('#btnSave')?.addEventListener('click', () => {
            const data = {
                project: $('#projectName')?.textContent?.trim() || 'Projekt i ri',
                devices: state.devices,
                connections: state.connections,
                defenses: Array.from(state.activeDefenses),
            };
            console.log('RedLab Save:', data);
            log('<span class="log-success">✓ Projekti u ruajt lokalisht</span>');
            if (typeof showToast === 'function') {
                showToast('Projekti u ruajt!', 'success');
            }
        });

        // Clear log
        $('#btnClearLog')?.addEventListener('click', () => {
            terminalLog.innerHTML = '';
            log('Log u pastrua');
        });

        // Zoom controls
        $('#btnZoomIn')?.addEventListener('click', () => setZoom(state.zoom + 0.1));
        $('#btnZoomOut')?.addEventListener('click', () => setZoom(state.zoom - 0.1));
        $('#btnFitView')?.addEventListener('click', () => setZoom(1));

        // Grid toggle
        $('#btnGrid')?.addEventListener('click', function () {
            state.showGrid = !state.showGrid;
            topologyCanvas?.classList.toggle('no-grid', !state.showGrid);
            this.classList.toggle('active', state.showGrid);
        });
    }

    function setZoom(newZoom) {
        state.zoom = Math.min(1.6, Math.max(0.6, Math.round(newZoom * 10) / 10));
        if (canvasStage) {
            canvasStage.style.transform = `scale(${state.zoom})`;
        }
        if (zoomLabel) {
            zoomLabel.textContent = Math.round(state.zoom * 100) + '%';
        }
    }

    /* =============================================
       PROPERTY INPUTS
       ============================================= */
    function initPropertyInputs() {
        const fields = {
            propName: 'name',
            propIP: 'ip',
            propSubnet: 'subnet',
            propMAC: 'mac',
            propGateway: 'gateway',
        };

        Object.entries(fields).forEach(([elId, key]) => {
            const input = $(`#${elId}`);
            if (!input) return;

            input.addEventListener('input', () => {
                if (!state.selectedDevice) return;
                state.selectedDevice[key] = input.value;

                if (key === 'name') {
                    const label = document.querySelector(`#${state.selectedDevice.id} .topo-node-label`);
                    if (label) label.textContent = input.value || 'Pajisje';
                }
            });
        });
    }

    /* =============================================
       KEYBOARD SHORTCUTS
       ============================================= */
    function initShortcuts() {
        document.addEventListener('keydown', (e) => {
            if (e.target.matches('input, select, textarea, [contenteditable="true"]')) return;

            if (e.key === '1') switchMode('design');
            if (e.key === '2') switchMode('attack');
            if (e.key === '3') switchMode('defend');
            if (e.key === 'Escape') {
                deselectAll();
                state.connectFrom = null;
            }
        });
    }

    /* =============================================
       HELPERS
       ============================================= */
    function updateStats() {
        if (statDevices) statDevices.textContent = state.devices.length;
        if (statLinks)   statLinks.textContent = state.connections.length;
    }

    function log(html) {
        if (!terminalLog) return;
        const time = new Date().toTimeString().substring(0, 8);
        const line = document.createElement('div');
        line.className = 'log-line';
        line.innerHTML = `<span class="log-time">[${time}]</span> <span class="log-text">${html}</span>`;
        terminalLog.appendChild(line);
        terminalLog.scrollTop = terminalLog.scrollHeight;
    }

})();
