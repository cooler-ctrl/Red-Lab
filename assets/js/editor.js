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
        tool: 'select',           // select | connect | delete | ping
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

    const body = $('#editorBody');
    const topologyCanvas = $('#topologyCanvas');
    const canvasStage = $('#canvasStage');
    const devicesLayer = $('#devicesLayer');
    const svgLayer = $('#connectionsLayer');
    const canvasEmpty = $('#canvasEmpty');
    const terminalLog = $('#terminalLog');
    const canvasModeBadge = $('#canvasModeBadge');
    const pingStatus = $('#canvasPingStatus');
    let pingSource = null;
    let pingPacket = null;
    let pingMotion = null;
    const zoomLabel = $('#zoomLabel');

    // Stats
    const statDevices = $('#statDevices');
    const statLinks = $('#statLinks');

    // Properties
    const propsEmpty = $('#propsEmpty');
    const propsDevice = $('#propsDevice');

    /* =============================================
       ICONS MAP
       ============================================= */
    const models=JSON.parse(document.querySelector('#deviceModels').textContent);
    const net=window.RedLabNetwork;
    const scenarios=window.RedLabScenarios;
    const defenseCatalog=JSON.parse(document.querySelector('#defenseCatalog').textContent);
    const NODE_CENTER_X=32, NODE_CENTER_Y=28;
    function deviceImage(type,model) {
        const key=models[model]?.type===type?model:Object.keys(models).find(k=>models[k].type===type);
        return document.body.dataset.baseUrl+'/assets/img/devices/'+encodeURIComponent(key||'pc')+'.svg';
    }
    function deviceImageElement(type,model) {
        const img=document.createElement('img');img.className='device-illustration';
        img.src=deviceImage(type,model);img.alt='';img.draggable=false;return img;
    }
    const DEVICE_ICONS = {
        laptop: 'fas fa-laptop', accesspoint: 'fas fa-wifi',
        router: 'fas fa-route',
        switch: 'fas fa-exchange-alt',
        pc: 'fas fa-desktop',
        server: 'fas fa-server',
        firewall: 'fas fa-fire',
    };

    const MODE_LABELS = {
        design: 'Design',
        attack: 'Attack Mode',
        defend: 'Defend Mode',
    };

    /* =============================================
       INIT
       ============================================= */
    document.addEventListener('DOMContentLoaded', init);

    function init() {
        initModeSwitcher();
        initDeviceDrag();
        initPaletteTabs();
        initToolButtons();
        initCanvasDrop();
        initAttackPanel();
        initDefendPanel();
        initTopbarButtons();
        initPropertyInputs();
        initDeviceConsole();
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
        if (window.ResizeObserver) {
            const observer = new ResizeObserver(positionModeIndicator);
            $$('.mode-btn').forEach(button => observer.observe(button));
        }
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
        if (state.tool === 'ping') selectCanvasTool($('#toolSelect'));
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

        const editTools = $('#canvasEditTools');
        if (editTools) editTools.hidden = mode !== 'design';
        $('#propertiesPane').hidden = mode !== 'design';
        $('#attackConfigPane').hidden = mode !== 'attack';
        $('#defenseConfigPane').hidden = mode !== 'defend';
        if(mode==='defend')refreshScope();

        // Përditëso badge-in në canvas
        if (canvasModeBadge) {
            const badgeText = canvasModeBadge.querySelector('span');
            if (badgeText) badgeText.textContent = MODE_LABELS[mode];
        }

        // Reseto selektimet e përkohshme
        deselectAll();
        state.connectFrom = null;
        refreshAttackChoices();
        resetAttackTargets();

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
    function initPaletteTabs() {
        const tabs = [$('#devicesTab'), $('#labTab')];
        const panes = [$('#devicesPane'), $('#labPane')];
        if (tabs.some(t => !t) || panes.some(p => !p)) return;
        function activate(index, focus = false) {
            tabs.forEach((tab, i) => {
                tab.setAttribute('aria-selected', String(i === index));
                tab.tabIndex = i === index ? 0 : -1;
                panes[i].hidden = i !== index;
            });
            if (focus) tabs[index].focus();
        }
        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => activate(i));
            tab.addEventListener('keydown', e => {
                if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
                    e.preventDefault();
                    activate(e.key === 'Home' ? 0 : e.key === 'End' ? 1 : 1 - i, true);
                }
            });
        });
    }

    function initDeviceDrag() {
        $$('.device-group').forEach(group => group.addEventListener('toggle', () => {
            if (group.open) $$('.device-group').forEach(other => { if (other !== group) other.open = false; });
        }));
        $$('.device-tile').forEach(tile => {
            const insert = () => {
                if (state.mode !== 'design') return;
                const rect = devicesLayer.getBoundingClientRect();
                addDevice(tile.dataset.type, Math.max(10, Math.round(rect.width / state.zoom / 2 - NODE_CENTER_X)),
                    Math.max(10, Math.round(rect.height / state.zoom / 2 - NODE_CENTER_Y)), null, tile.dataset.model);
                captureHistory();
            };
            tile.addEventListener('click', insert);
            tile.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); insert(); }
            });
            tile.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('device-type', tile.dataset.type);
                e.dataTransfer.setData('device-model', tile.dataset.model);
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
            const x = (e.clientX - rect.left) / state.zoom - NODE_CENTER_X;
            const y = (e.clientY - rect.top) / state.zoom - NODE_CENTER_Y;

            addDevice(type, Math.max(10, Math.round(x)), Math.max(10, Math.round(y)), null, e.dataTransfer.getData('device-model'));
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
    function addDevice(type, x, y, existing = null, modelId = null) {
        if(!Object.values(models).some(m=>m.type===type)) return;
        const chosen=existing?.model || modelId || Object.keys(models).find(k=>models[k].type===type && models[k].ports===existing?.ports);
        const model=models[chosen]?.type===type?chosen:Object.keys(models).find(k=>models[k].type===type);
        const spec=models[model];
        state.deviceCounter++;
        const id = existing?.id || 'dev_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
        const name = existing?.name || type.charAt(0).toUpperCase() + type.slice(1) + '_' + state.deviceCounter;

        const used = new Set(state.devices.map(d => d.ip));
        let host = type==='router'?1:2; while (used.has('192.168.1.' + host) && host < 254) host++;
        const unaddressed=['switch'].includes(type);
        const data = {id,type,name,x,y,model,ip:unaddressed?'':'192.168.1.'+host,
            subnet:unaddressed?'':'255.255.255.0',mac:'',gateway:!unaddressed&&type!=='router'&&type!=='firewall'?'192.168.1.1':'',
            vlan:1,ports:spec.ports,wifiEnabled:!!spec.wifi,ssid:'RedLab-WiFi',range:spec.range||200,
            portVlans:'',interfaces:'',services:type==='server'?'tcp,22,SSH\ntcp,80,HTTP\ntcp,443,HTTPS':
                ['router','accesspoint'].includes(type)?'tcp,443,HTTPS':'',portRules:'',...existing};
        data.model=model;
        if(existing && existing.wifiEnabled===undefined) data.wifiEnabled=!!spec.wifi;
        if (type==='switch') {data.ip='';data.subnet='';data.mac='';data.gateway='';}
        if (type==='router'&&!existing) {
            for (const d of state.devices) if (['pc','laptop','server'].includes(d.type)&&!d.gateway&&d.vlan===data.vlan) d.gateway=data.ip;
        }
        state.devices.push(data);

        const el = document.createElement('div');
        el.className = 'topo-node';
        el.id = id;
        el.classList.toggle('offline',data.powered===false);
        el.style.left = x + 'px';
        el.style.top = y + 'px';
        const nodeBody=document.createElement('div');nodeBody.className='topo-node-body';
        nodeBody.append(deviceImageElement(type,data.model));el.append(nodeBody);
        const nodeLabel=document.createElement('span');nodeLabel.className='topo-node-label';el.append(nodeLabel);

        el.querySelector('.topo-node-label').textContent = name;
        el.addEventListener('mousedown', (e) => onNodeMouseDown(e, el, data));
        el.addEventListener('click', () => {
            if (state.tool === 'ping') selectPingEndpoint(data);
        });
        el.addEventListener('keydown', (e) => {
            if (state.tool !== 'ping' || !['Enter', ' '].includes(e.key)) return;
            e.preventDefault();
            selectPingEndpoint(data);
        });
        configurePingNode(el);
        devicesLayer.appendChild(el);

        if (canvasEmpty) canvasEmpty.style.display = 'none';

        updateStats();
        if (!existing) {
            selectDevice(id);
            log(`Pajisja <b>${escapeText(name)}</b> u shtua (${type})`);
        }
        return data;
    }

    /* =============================================
       NODE INTERACTIONS
       ============================================= */
    function onNodeMouseDown(e, el, data) {
        e.stopPropagation();
        if (state.tool === 'ping') return;

        // Attack mode: zgjedh burimin dhe objektivin
        if(state.mode==='defend'&&data.type!=='switch'){$('#controlScope').value=data.id;updateRulesPanel();return;}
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
        if (passwordRequest && passwordRequest.device.id !== id) setPasswordRequest(null);
        if (consoleAccess && consoleAccess.device.id !== id) consoleAccess = null;
        deselectAll();
        const el = document.getElementById(id);
        const data = state.devices.find(d => d.id === id);
        if (!el || !data) return;

        el.classList.add('selected');
        state.selectedDevice = data;

        propsEmpty.style.display = 'none';
        propsDevice.style.display = '';

        $('#propDevIcon').replaceChildren(deviceImageElement(data.type,data.model));
        const nodeImage=el.querySelector('.device-illustration');
        if(nodeImage)nodeImage.src=deviceImage(data.type,data.model);
        $('#propDevType').textContent = data.type.charAt(0).toUpperCase() + data.type.slice(1);
        $('#propDevId').textContent = '#' + data.id.substring(0, 12);
        $('#propName').value = data.name;
        $('#editPolicy').hidden=data.type!=='firewall';
        $('#editPolicy').onclick=()=>policyDialog(data);
        $('#powerDevice').textContent=data.powered===false?bilingual('Ndize','Power on'):bilingual('Fike','Power off');
        $('#powerDevice').onclick=()=>{
            updateDeviceConfiguration(data, {powered: data.powered === false});
            captureHistory();
        };
        $$('[data-network-address]').forEach(field => {
            field.hidden = data.type === 'switch';
            field.querySelectorAll('input').forEach(input => input.disabled = data.type === 'switch');
        });
        $('#propIP').value = data.ip;
        $('#propSubnet').value = data.subnet;
        $('#propMAC').value = data.mac;
        $('#propGateway').value = data.gateway;
        $('#propVlan').value = data.vlan || 1;
        $('#propPorts').value = data.ports || 8;
        const picker=$('#propModel'); picker.replaceChildren();
        for (const [key,m] of Object.entries(models)) if(m.type===data.type) picker.add(new Option(m.label,key));
        picker.value=data.model||Object.keys(models).find(k=>models[k].type===data.type);
        const spec=models[picker.value]||{};
        $('#wifiFields').hidden=!spec.wifi;
        $('#propWifi').checked=!!data.wifiEnabled; $('#propSsid').value=data.ssid||'RedLab-WiFi'; $('#propRange').value=data.range||200;
        $('#portVlanFields').hidden=data.type!=='switch'; $('#propPortVlans').value=data.portVlans||'';
        $('#interfaceFields').hidden=!['router','firewall'].includes(data.type); $('#propInterfaces').value=data.interfaces||'';
        $('#propPorts').readOnly=true;
        $('#serviceFields').hidden=data.type==='switch';
        $('#propServices').value=data.services||'';$('#propPortRules').value=data.portRules||'';
        const status = $('#deviceConsoleStatus');
        status.hidden = !data.consolePassword;
        status.textContent = bilingual('Konsola ka fjalëkalim','Console password set');
        refreshConsolePrompt();

    }

    function deselectAll() {
        $$('.topo-node').forEach(n => n.classList.remove('selected'));
        state.selectedDevice = null;
        if (propsEmpty) propsEmpty.style.display = '';
        if (propsDevice) propsDevice.style.display = 'none';
        refreshConsolePrompt();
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
        const portFrom = freePort(fromId), portTo = freePort(toId);
        if (!portFrom || !portTo) { log('<span class="log-warning">Nuk ka porte të lira.</span>'); return; }
        state.connections.push({ id: connId, from: fromId, to: toId, portFrom, portTo, type: 'ethernet' });
        drawConnection(connId, fromId, toId);
        updateStats();

        const fromDev = state.devices.find(d => d.id === fromId);
        const toDev = state.devices.find(d => d.id === toId);
        log(`Lidhja: <b>${escapeText(fromDev?.name)}</b> ↔ <b>${escapeText(toDev?.name)}</b>`);
    }

    function drawConnection(connId, fromId, toId) {
        const fromEl = document.getElementById(fromId);
        const toEl = document.getElementById(toId);
        if (!fromEl || !toEl) return;

        const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.id = connId;
        line.classList.add('conn-line');
        line.setAttribute('x1', fromEl.offsetLeft + NODE_CENTER_X);
        line.setAttribute('y1', fromEl.offsetTop + NODE_CENTER_Y);
        line.setAttribute('x2', toEl.offsetLeft + NODE_CENTER_X);
        line.setAttribute('y2', toEl.offsetTop + NODE_CENTER_Y);

        svgLayer.appendChild(line);
    }

    function updateConnectionLines() {
        refreshWireless();
        state.connections.forEach(conn => {
            const line = document.getElementById(conn.id);
            const fromEl = document.getElementById(conn.from);
            const toEl = document.getElementById(conn.to);
            if (line && fromEl && toEl) {
                line.setAttribute('x1', fromEl.offsetLeft + NODE_CENTER_X);
                line.setAttribute('y1', fromEl.offsetTop + NODE_CENTER_Y);
                line.setAttribute('x2', toEl.offsetLeft + NODE_CENTER_X);
                line.setAttribute('y2', toEl.offsetTop + NODE_CENTER_Y);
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

        if (guidedLab && [guidedLab.source, guidedLab.target, guidedLab.firewall].includes(id)) closeGuidedLab();
        if (state.selectedDevice?.id === id) deselectAll();
        if (state.devices.length === 0 && canvasEmpty) canvasEmpty.style.display = '';

        updateStats();
        log(`Pajisja <b>${escapeText(data?.name || id)}</b> u fshi`);
    }

    /* =============================================
       TOOL BUTTONS
       ============================================= */
    function initToolButtons() {
        $$('.tool-btn').forEach(btn => {
            btn.addEventListener('click', () => selectCanvasTool(btn));
        });
        $('#toolSelect')?.classList.add('active');
    }

    function selectCanvasTool(button) {
        const tool = button.dataset.tool;
        state.tool = tool;
        state.connectFrom = null;
        resetPing();
        $$('.tool-btn').forEach(btn => btn.classList.toggle('active', btn === button));
        $('#toolPing').setAttribute('aria-pressed', String(tool === 'ping'));
        devicesLayer.dataset.tool = tool;
        devicesLayer.style.cursor =
            ['connect', 'ping'].includes(tool) ? 'crosshair' :
                tool === 'delete' ? 'not-allowed' : 'default';
        $$('.topo-node').forEach(configurePingNode);
        if (tool === 'ping') deselectAll();
    }

    function configurePingNode(node) {
        if (state.tool === 'ping') {
            node.tabIndex = 0;
            node.setAttribute('role', 'button');
        } else {
            node.removeAttribute('tabindex');
            node.removeAttribute('role');
        }
    }

    /* =============================================
       ATTACK MODE LOGIC
       ============================================= */
    const scenarioLanguage = () => document.querySelector('meta[name="redlab-language"]')?.content === 'en' ? 1 : 0;
    const scenarioText = pair => pair?.[scenarioLanguage()] || '';
    const scenarioLabel = entry => entry[scenarioLanguage() ? 'en' : 'sq'];
    function initAttackPanel() {
        const list=$('#attackList');
        if(!list || !scenarios)return;
        for(const category of scenarios.categories){
            const entries=scenarios.scenarios.filter(s=>s.category===category.id);
            const group=document.createElement('details');group.className='scenario-group';
            group.open=category.id==='availability';
            const summary=document.createElement('summary');
            const icon=document.createElement('i');icon.className=category.icon;icon.setAttribute('aria-hidden','true');
            const label=document.createElement('span');label.textContent=scenarioLabel(category);
            const count=document.createElement('small');count.textContent=entries.length;
            const arrow=document.createElement('i');arrow.className='fas fa-chevron-down scenario-chevron';arrow.setAttribute('aria-hidden','true');
            summary.append(icon,label,count,arrow);group.append(summary);
            const items=document.createElement('div');items.className='scenario-items';group.append(items);
            for(const entry of entries){
                const item=document.createElement('button');item.type='button';item.className='attack-item scenario-item';
                item.dataset.attack=entry.id;item.setAttribute('aria-pressed','false');
                const name=document.createElement('strong');name.textContent=scenarioLabel(entry);item.append(name);
                item.addEventListener('click',()=>{
                    $$('.scenario-item').forEach(other=>{other.classList.remove('selected');other.setAttribute('aria-pressed','false');});
                    item.classList.add('selected');item.setAttribute('aria-pressed','true');state.selectedAttack=entry.id;
                    refreshAttackChoices();resetAttackTargets();
                    $('#attackForm').style.display='';$('#attackConfig .config-placeholder').style.display='none';
                    $('#atkType').value=scenarioLabel(entry);
                    $('#scenarioNote').textContent=scenarioText(scenarios.requirements[entry.condition]);
                    log('<span class="log-attack">'+escapeText(scenarioLabel(entry))+'</span>');
                });
                items.append(item);
            }
            group.addEventListener('toggle',()=>{
                if(group.open)$$('.scenario-group').forEach(other=>{if(other!==group)other.open=false;});
            });
            list.append(group);
        }
        for(const id of ['atkSource','atkTarget'])$('#'+id).addEventListener('change',syncAttackChoices);
        $('#btnLaunchAttack')?.addEventListener('click',launchAttack);
        refreshAttackChoices();resetAttackTargets();
    }
    function refreshAttackChoices() {
        for(const id of ['atkSource','atkTarget']){
            const select=$('#'+id);if(!select)continue;
            select.replaceChildren(new Option(scenarioText(['Zgjidh pajisjen','Select device']),''));
            for(const d of state.devices.filter(d=>d.type!=='switch'))
                select.add(new Option(d.name+' · '+(d.ip||'—'),d.id));
        }
    }
    function updateAttackSelection() {
        $$('.topo-node').forEach(n=>n.classList.remove('attack-source','attack-target'));
        if(state.attackSource)document.getElementById(state.attackSource.id)?.classList.add('attack-source');
        if(state.attackTarget)document.getElementById(state.attackTarget.id)?.classList.add('attack-target');
        $('#atkSource').value=state.attackSource?.id||'';
        $('#atkTarget').value=state.attackTarget?.id||'';
        $('#btnLaunchAttack').disabled=!state.selectedAttack||!state.attackSource||!state.attackTarget||state.attackSource===state.attackTarget;
        const result=$('#scenarioResult');if(result){result.hidden=true;result.replaceChildren();}
    }
    function syncAttackChoices() {
        const from=$('#atkSource').value,to=$('#atkTarget').value;
        state.attackSource=state.devices.find(d=>d.id===from)||null;
        state.attackTarget=state.devices.find(d=>d.id===to&&d.id!==from)||null;
        updateAttackSelection();
    }
    function resetAttackTargets() {
        state.attackSource=null;state.attackTarget=null;
        if($('#atkSource')&&$('#atkTarget'))updateAttackSelection();
        $$('.conn-line').forEach(l=>l.classList.remove('attack-active'));
    }
    function handleAttackNodeSelect(data) {
        if(data.type==='switch')return;
        if(state.attackSource&&state.attackTarget)resetAttackTargets();
        refreshAttackChoices();
        if(!state.attackSource)state.attackSource=data;
        else if(state.attackSource.id!==data.id)state.attackTarget=data;
        updateAttackSelection();
    }
    function showPortScan(source,target) {
        const scan=net.portScan(state.devices,state.connections,source.id,target.id);
        if(!scan.reachable) {log('<span class="log-warning">'+escapeText(scan.reason)+'</span>');notify(scan.reason);return;}
        const rows=[],counts={OPEN:0,CLOSED:0,FILTERED:0};
        for(const protocol of ['tcp','udp']) for(let port=0;port<=65535;port++){
            const row=scan.get(protocol,port);rows.push(row);counts[row.state]++;
        }
        log('<span class="log-success">[PORT SCAN] '+escapeText(target.name)+' · OPEN '+counts.OPEN+' · CLOSED '+counts.CLOSED+' · FILTERED '+counts.FILTERED+'</span>');
        pendingSimulation.push({kind:'port_scan',message:'Port Scan · '+target.name+' · OPEN '+counts.OPEN,counts,at:new Date().toISOString()});
        if(projectId && savedFingerprint===fingerprint()){
            const item=pendingSimulation.pop();
            requestApi({action:'simulation',id:projectId,result:item}).catch(e=>{pendingSimulation.push(item);notify(e.message);});
        }
        dialog('Port Scan virtual · '+target.name,(content,actions,modal)=>{
            modal.classList.add('port-scan-dialog');
            paragraph(content,'IP '+target.ip+' · OPEN '+counts.OPEN+' · CLOSED '+counts.CLOSED+' · FILTERED '+counts.FILTERED);
            paragraph(content,'Gjendja llogaritet nga shërbimet dhe rregullat e ruajtura në laborator.');
            const proto=selectField(content,'Protokolli',[['all','TCP + UDP'],['tcp','TCP'],['udp','UDP']]);
            const status=selectField(content,'Gjendja',[['all','Të gjitha'],['OPEN','OPEN'],['CLOSED','CLOSED'],['FILTERED','FILTERED']]);
            const label=document.createElement('label');label.textContent='Kërko portin ose shërbimin';
            const search=document.createElement('input');search.type='search';label.append(search);content.append(label);
            const table=document.createElement('table');table.className='port-results';content.append(table);
            const nav=document.createElement('div');nav.className='dialog-actions';content.append(nav);
            const info=document.createElement('span');let page=0,filtered=rows;const size=100;
            const prev=makeButton(nav,'Para',()=>{if(page>0){page--;render();}});
            nav.append(info);
            const next=makeButton(nav,'Pas',()=>{if((page+1)*size<filtered.length){page++;render();}});
            function render(){
                table.replaceChildren();const head=table.createTHead().insertRow();
                for(const title of ['Port','Protokoll','Gjendja','Shërbimi','Arsyeja']){const th=document.createElement('th');th.textContent=title;head.append(th);}
                const body=table.createTBody();
                for(const r of filtered.slice(page*size,(page+1)*size)){
                    const tr=body.insertRow();tr.className='port-'+r.state.toLowerCase();
                    for(const v of [r.port,r.protocol.toUpperCase(),r.state,r.service||'—',window.redlabT?.(r.reason) ?? r.reason])tr.insertCell().textContent=String(v);
                }
                info.textContent=filtered.length?' '+(page+1)+' / '+Math.ceil(filtered.length/size)+' · '+filtered.length+' rezultate':'0 rezultate';
                prev.disabled=page===0;next.disabled=(page+1)*size>=filtered.length;
            }
            function filter(){
                const q=search.value.trim().toLowerCase();page=0;
                filtered=rows.filter(r=>(proto.value==='all'||r.protocol===proto.value)&&(status.value==='all'||r.state===status.value)&&
                    (!q||String(r.port)===q||(r.service||'').toLowerCase().includes(q)));render();
            }
            proto.onchange=filter;status.onchange=filter;search.oninput=filter;render();
            makeButton(actions,'Eksporto CSV',()=>{
                const csv=v=>{let s=String(v??'');if(/^[=+@\-\t\r]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"';};
                const lines=['port,protocol,state,service,reason',...filtered.map(r=>[r.port,r.protocol,r.state,r.service,window.redlabT?.(r.reason) ?? r.reason].map(csv).join(','))];
                const url=URL.createObjectURL(new Blob([lines.join('\n')],{type:'text/csv;charset=utf-8'}));
                const a=document.createElement('a');a.href=url;a.download='redlab-virtual-ports.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
            });
        });
    }

    function launchAttack() {
        if(!state.selectedAttack||!state.attackSource||!state.attackTarget)return;
        const id=state.selectedAttack, source=state.attackSource, target=state.attackTarget;
        const result=scenarios.run(id,state.devices,state.connections,source.id,target.id,new Set([...state.activeDefenses,...(target.controls||[])]),net,$('#atkSeverity').value,defenseCatalog.controls);
        recordFlow(source,target,id,0,result);
        const labels={
            unavailable:['Skenari nuk mund të simulohet','Scenario unavailable'],
            blocked:['U bllokua nga kontrolli virtual','Blocked by virtual control'],
            mitigated:['Ndikimi u zvogëlua','Impact mitigated'],
            detected:['U zbulua nga IDS virtual','Detected by virtual IDS'],
            simulated:['Ndikim i simuluar','Simulated impact']
        };
        const reasons={
            selection:['Zgjidh dy pajisje të ndryshme.','Select two different devices.'],
            route:['Mungon rruga virtuale mes pajisjeve.','No virtual route between devices.'],
            local:['Kërkohet lidhje lokale në të njëjtin VLAN.','Local connectivity in the same VLAN is required.'],
            router:['Objektivi duhet të jetë router.','The target must be a router.'],
            wifi:['Kërkohet pikë aksesi dhe klient Wi-Fi brenda rrezes.','An access point and in-range Wi-Fi client are required.'],
            service:['Shërbimi i kërkuar nuk është aktiv ose është i filtruar.','The required service is inactive or filtered.']
        };
        const out=$('#scenarioResult');out.replaceChildren();out.hidden=false;out.dataset.status=result.status;
        const heading=document.createElement('strong');heading.textContent=scenarioText(labels[result.status]);out.append(heading);
        const detail=document.createElement('p');
        if(result.status==='unavailable')detail.textContent=scenarioText(reasons[result.reason]);
        else if(result.status==='blocked')detail.textContent=result.blockedBy.map(defenseName).join(' · ');
        else detail.textContent=scenarioText(scenarios.impacts[result.impact]);
        out.append(detail);
        if(result.mitigatedBy?.length||result.detectedBy?.length){
            const controls=document.createElement('p');
            controls.textContent=[...(result.mitigatedBy||[]),...(result.detectedBy||[])].map(defenseName).join(' · ');out.append(controls);
        }
        if(result.path.length){
            const route=document.createElement('p');route.className='scenario-path';
            route.textContent=result.path.map(id=>state.devices.find(d=>d.id===id)?.name||id).join(' → ');out.append(route);
        }
        log('<span class="'+(result.status==='blocked'?'log-success':'log-warning')+'">'+
            escapeText(scenarioText(labels[result.status])+' · '+source.name+' → '+target.name)+'</span>');
        if(result.status==='unavailable')return;
        if(id==='port_scan'&&result.status!=='blocked'){showPortScan(source,target);return;}
        const entry={kind:'scenario',scenario:id,source:source.name,target:target.name,status:result.status,
            blocked:result.status==='blocked',detected:result.detected,controls:result.blockedBy,
            mitigatedBy:result.mitigatedBy,detectedBy:result.detectedBy,
            severity:$('#atkSeverity').value,path:result.path,message:scenarioText(labels[result.status])+' · '+target.name,at:new Date().toISOString()};
        pendingSimulation.push(entry);
        if(projectId&&savedFingerprint===fingerprint()){
            const item=pendingSimulation.pop();
            requestApi({action:'simulation',id:projectId,result:item}).catch(e=>{pendingSimulation.push(item);notify(e.message);});
        }
        if(result.status!=='blocked')animatePath(result.path);
    }

    /* =============================================
       DEFEND MODE LOGIC
       ============================================= */
    const defenseById=new Map(defenseCatalog.controls.map(c=>[c.id,c]));
    function defenseName(id) {
        const item=defenseById.get(id);return item?scenarioLabel(item):id.toUpperCase();
    }
    function defenseMode(item) {
        return item.mode==='legacy'?(item.id==='ids'?'detect':'block'):item.mode;
    }
    function defenseModeLabel(item) {
        return scenarioText({block:['Parandalim','Prevention'],detect:['Zbulim','Detection'],mitigate:['Zbutje','Mitigation']}[defenseMode(item)]);
    }
    function refreshScope(){
        const select=$('#controlScope'),previous=select.value;
        select.replaceChildren(new Option(scenarioText(['Gjithë rrjeti','Entire network']),''));
        for(const d of state.devices.filter(d=>d.type!=='switch'))select.add(new Option(d.name+' · '+d.ip,d.id));
        if(state.devices.some(d=>d.id===previous))select.value=previous;
        updateRulesPanel();
    }
    function scopeDevice(){return state.devices.find(d=>d.id===$('#controlScope').value);}
    function scopeControls(){const d=scopeDevice();return new Set(d?(d.controls||[]):state.activeDefenses);}
    function setControls(ids){
        const d=scopeDevice();
        if(d)d.controls=[...ids];else state.activeDefenses=ids;
        updateRulesPanel();captureHistory();
    }
    function initDefendPanel() {
        $('#controlScope').onchange=updateRulesPanel;
        refreshScope();
        $$('.defense-item input[type="checkbox"]').forEach(toggle => {
            toggle.addEventListener('change', function () {
                const id=this.dataset.defense,card=this.closest('.defense-item');
                const ids=scopeControls();this.checked?ids.add(id):ids.delete(id);setControls(ids);
                card.classList.toggle('active',this.checked);
                log('<span class="log-defend">'+escapeText(defenseName(id))+' · '+
                    escapeText(scenarioText(this.checked?['Aktiv','Active']:['Joaktiv','Inactive']))+'</span>');
                updateRulesPanel();
            });
        });
        const search=$('#defenseSearch');
        function normalize(value){return value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');}
        search?.addEventListener('input',()=>{
            const query=normalize(search.value.trim());let total=0;
            $$('.defense-group').forEach(group=>{
                let matches=0;
                group.querySelectorAll('.defense-item').forEach(item=>{
                    const visible=!query||normalize(item.dataset.search).includes(query);
                    item.hidden=!visible;if(visible)matches++;
                });
                group.hidden=matches===0;
                if(query)group.open=matches>0;
                total+=matches;
            });
            $('#defenseNoResults').hidden=total>0;
        });
        updateRulesPanel();
    }
    function updateRulesPanel() {
        const ids=scopeControls();
        $$('.defense-item input').forEach(el=>{
            el.checked=ids.has(el.dataset.defense);
            el.closest('.defense-item').classList.toggle('active',el.checked);
        });
        $$('.defense-group').forEach(group=>{
            const items=[...group.querySelectorAll('.defense-item')];
            const count=items.filter(item=>ids.has(item.dataset.defense)).length;
            group.querySelector('.defense-group-count').textContent=count+' / '+items.length;
        });
        const container=$('#rulesContainer');if(!container)return;
        container.replaceChildren();
        const info=document.createElement('p');info.className='scenario-note';
        info.textContent=scopeDevice()?scopeDevice().name+' · '+scenarioText(['Shtesë mbi kontrollet e rrjetit','In addition to network controls']):scenarioText(['Zbatohen për çdo objektiv','Applied to every target']);
        container.append(info);
        if(!ids.size){
            const empty=document.createElement('p');empty.className='workspace-empty-note';
            empty.textContent=scenarioText(['Aktivizo një kontroll nga menuja majtas.','Enable a control from the menu on the left.']);
            container.append(empty);return;
        }
        const count=document.createElement('p');count.className='defense-active-count';
        count.textContent=scenarioText(['Kontrolle aktive','Active controls'])+' · '+ids.size;
        container.append(count);
        for(const id of ids){
            const item=defenseById.get(id);if(!item)continue;
            const card=document.createElement('div');card.className='active-defense-card';
            const name=document.createElement('strong');name.textContent=defenseName(id);
            const kind=document.createElement('small');kind.textContent=defenseModeLabel(item);
            const remove=document.createElement('button');remove.type='button';remove.textContent='×';
            remove.setAttribute('aria-label',scenarioText(['Çaktivizo','Disable'])+' '+defenseName(id));
            remove.onclick=()=>{const toggle=document.querySelector('.defense-item input[data-defense="'+id+'"]');toggle?.click();};
            card.append(name,kind,remove);container.append(card);
        }
        const clear=document.createElement('button');clear.type='button';clear.className='clear-defenses';
        clear.textContent=scenarioText(['Çaktivizo të gjitha','Disable all']);
        clear.onclick=()=>{
            setControls(new Set());
            $$('.defense-item input').forEach(el=>{el.checked=false;el.closest('.defense-item').classList.remove('active');});
            updateRulesPanel();captureHistory();
        };
        container.append(clear);
    }

    /* =============================================
       TOPBAR & CANVAS TOOLBAR BUTTONS
       ============================================= */
    function initTopbarButtons() {
        // Clear all
        $('#btnClearAll')?.addEventListener('click', () => {
            if (state.devices.length === 0) return;
            if (!confirm(window.redlabT?.('Fshi të gjitha pajisjet dhe lidhjet?') ?? 'Fshi të gjitha pajisjet dhe lidhjet?')) return;

            resetPing();
            closeGuidedLab();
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
    let consoleAccess = null;
    let passwordRequest = null;

    function refreshConsolePrompt() {
        const prompt = $('#deviceConsolePrompt');
        if (!prompt) return;
        const device = state.selectedDevice;
        const locked = device?.consolePassword &&
            (consoleAccess?.device !== device || consoleAccess.verifier !== device.consolePassword);
        prompt.textContent = passwordRequest ? bilingual('Fjalëkalimi:', 'Password:') :
            (device?.name || 'RedLab') + (locked ? ' 🔒>' : '>');
    }

    function initDeviceConsole() {
        const form = $('#deviceConsoleForm');
        const input = $('#deviceConsoleInput');
        let busy = false;
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            const value = input.value;
            input.value = '';
            if (!value) return;
            busy = true;
            try {
                if (passwordRequest) await submitConsolePassword(value);
                else runDeviceCommand(value.trim());
            } catch (error) {
                log(escapeText(error.message));
            } finally {
                busy = false;
            }
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' && passwordRequest && !busy) {
                input.value = '';
                setPasswordRequest(null);
            }
        });
        refreshConsolePrompt();
    }

    function setPasswordRequest(request) {
        passwordRequest = request;
        const input = $('#deviceConsoleInput');
        input.type = request ? 'password' : 'text';
        input.autocomplete = request ? 'new-password' : 'off';
        input.placeholder = request ? bilingual('Shkruaj fjalëkalimin', 'Enter password') : 'help';
        input.maxLength = request ? 128 : 8192;
        refreshConsolePrompt();
    }

    async function submitConsolePassword(value) {
        const request = passwordRequest;
        if (!request || !state.devices.includes(request.device) || state.selectedDevice !== request.device) {
            setPasswordRequest(null);
            throw Error(bilingual('Zgjidh përsëri pajisjen.', 'Select the device again.'));
        }
        const device = request.device;
        if (!request.isUnlock && value.length < 8) {
            throw Error(bilingual('Përdor të paktën 8 karaktere.', 'Use at least 8 characters.'));
        }
        try {
            const cli = window.RedLabDeviceCLI;
            const before = device.consolePassword;
            const verifier = request.isUnlock ? before : await cli.makePassword(value);
            const allowed = !request.isUnlock || await cli.verifyPassword(value, verifier);
            if (!allowed) throw Error(bilingual('Fjalëkalim i pasaktë.', 'Incorrect password.'));
            if (!state.devices.includes(device) || state.selectedDevice !== device || device.consolePassword !== before) {
                throw Error(bilingual('Pajisja ose konfigurimi ndryshoi.', 'The device or configuration changed.'));
            }
            consoleAccess = {device, verifier};
            if (request.isUnlock) log(escapeText(bilingual('Konsola u zhbllokua.', 'Console unlocked.')));
            else {
                updateDeviceConfiguration(device, {consolePassword: verifier});
                captureHistory();
                log(escapeText(bilingual('Fjalëkalimi virtual u vendos.', 'Virtual password configured.')));
            }
        } finally {
            setPasswordRequest(null);
        }
    }

    function consoleDevice(query) {
        const byId = state.devices.find(device => device.id === query);
        if (byId) return byId;
        const matches = state.devices.filter(device => device.name.toLowerCase() === query.toLowerCase());
        if (matches.length > 1) throw Error(bilingual('Emri është i dyfishtë. Përdor ID-në nga devices.', 'Duplicate name. Use the ID from devices.'));
        if (!matches.length) throw Error(bilingual('Pajisja nuk u gjet. Shkruaj devices.', 'Device not found. Enter devices.'));
        return matches[0];
    }

    function printDeviceHelp(topic) {
        const lines = topic === 'firewall' ? [
            'firewall show | firewall default allow|deny',
            'firewall add <allow|deny|reject> <tcp|udp|icmp|any> <src|*> <dst|*> <port|*>',
            'firewall set <#> <action> <proto> <src> <dst> <port>',
            'firewall remove|enable|disable <#> | firewall move <#> <new #>',
        ] : [
            bilingual('Kliko pajisjen në canvas ose përdor use <emri|ID>.', 'Click a device on the canvas or enter use <name|ID>.'),
            'devices | use <name|ID> | show [running-config|models|links|controls] | save | clear',
            'set name <name> | hostname <name> | set ip <IPv4> [mask] | set gateway <IPv4>',
            'set subnet <mask> | set mac <MAC> | set vlan <1–4094> | set model <id> | set power on|off',
            'ip address <IPv4> [mask] | ip default-gateway <IPv4> | shutdown | no shutdown',
            'set wifi on|off | set ssid <name> | set range <40–1000> | set port-vlans <1:10,2:20>',
            'set interfaces <port,ip,mask,vlan> | set services <tcp,80,HTTP> | set port-rules <tcp,22,filter>',
            bilingual('Ndaji rreshtat në një komandë me \\n. Për t’i zbrazur përdor unset <field>.', 'Separate rows in one command with \\n. Clear them with unset <field>.'),
            'connect <device> | disconnect <id> | link <id> <local port> <peer port> <ethernet|fiber> | ping <device>',
            'controls | control enable|disable <id> | help firewall',
            'password set|clear | unlock | lock',
        ];
        lines.forEach(line => log(escapeText(line)));
    }

    function runDeviceCommand(line) {
        if (!line) return;
        const [head, ...parts] = line.split(/\s+/);
        const command = head.toLowerCase();
        const rest = line.slice(head.length).trim();
        if (command === 'help' || command === '?') return printDeviceHelp(rest);
        if (command === 'clear' && !rest) { terminalLog.replaceChildren(); return; }
        if (command === 'devices' && !rest) {
            if (!state.devices.length) log(escapeText(bilingual('Nuk ka pajisje.', 'No devices.')));
            state.devices.forEach(d => log(escapeText(d.name + ' · ' + d.model + ' · ' + (d.ip || '—') + ' · ' + d.id)));
            return;
        }
        if (command === 'save' && !rest) { saveProject(); return; }
        if (command === 'use') {
            const target = consoleDevice(rest);
            switchMode('design');
            selectCanvasTool($('#toolSelect'));
            if (consoleAccess?.device !== target) consoleAccess = null;
            selectDevice(target.id);
            return;
        }

        const device = state.selectedDevice;
        if (!device || state.mode !== 'design') {
            throw Error(bilingual('Zgjidh një pajisje në Design ose shkruaj use <emri|ID>.', 'Select a device in Design or enter use <name|ID>.'));
        }
        if (command === 'lock' && !rest) {
            consoleAccess = null;
            refreshConsolePrompt();
            return;
        }
        if (command === 'unlock' && !rest) {
            if (device.consolePassword) setPasswordRequest({device, isUnlock: true});
            else log(escapeText(bilingual('Kjo pajisje s’ka fjalëkalim të konsolës.', 'This device has no console password.')));
            return;
        }
        if (device.consolePassword && (consoleAccess?.device !== device || consoleAccess.verifier !== device.consolePassword)) {
            throw Error(bilingual('Konsola është e kyçur. Shkruaj unlock.', 'Console locked. Enter unlock.'));
        }
        if (command === 'password') {
            if (!['router', 'firewall'].includes(device.type)) throw Error('password: Router / Firewall');
            if (rest === 'set') {
                setPasswordRequest({device, isUnlock: false});
                return;
            }
            if (rest === 'clear') {
                consoleAccess = null;
                updateDeviceConfiguration(device, {consolePassword: null});
                captureHistory();
                log(escapeText(bilingual('Fjalëkalimi virtual u hoq.', 'Virtual password removed.')));
                return;
            }
            throw Error('password set|clear');
        }
        if (command === 'show') {
            showDeviceConfiguration(device, rest);
            return;
        }
        if (command === 'controls' && !rest) {
            for (const id of defenseById.keys()) log(escapeText(id + ' · ' + defenseName(id)));
            return;
        }
        if (command === 'ping' && rest && device.type !== 'switch') {
            const target = state.devices.find(d => d.ip && d.ip === rest) || consoleDevice(rest);
            if (target === device || target.type === 'switch') throw Error('ping <different IP device>');
            runVirtualPing(device, target);
            return;
        }

        const cli = window.RedLabDeviceCLI;
        let patch;
        if (command === 'set' || command === 'unset' || command === 'hostname' || command === 'ip') {
            let [key] = parts;
            let value = key ? rest.slice(key.length).trim() : '';
            key = key?.toLowerCase();
            if (command === 'hostname') [key, value] = ['name', rest];
            if (command === 'ip') {
                if (key === 'address') key = 'ip';
                else if (key === 'default-gateway') key = 'gateway';
                else throw Error('ip address <IPv4> [mask] | ip default-gateway <IPv4>');
            }
            if (command === 'unset') {
                if (parts.length !== 1 || !['ip', 'subnet', 'mac', 'gateway', 'port-vlans', 'interfaces', 'services', 'port-rules'].includes(key)) throw Error('help');
            } else if (!value) throw Error('set <field> <value>');
            if (key === 'ip' && value.includes(' ')) {
                const fields = value.split(/\s+/);
                if (fields.length !== 2) throw Error('set ip <IPv4> [mask]');
                patch = {...cli.setting(device, 'ip', fields[0], models), ...cli.setting(device, 'subnet', fields[1], models)};
            } else patch = cli.setting(device, key, value, models);
        } else if (command === 'firewall') {
            if (rest === 'show' && device.type === 'firewall') {
                log(escapeText('Default: ' + (device.defaultAction || 'allow')));
                (device.policy || []).forEach((rule, i) => log(escapeText(
                    (i + 1) + ' · ' + (rule.enabled ? 'on' : 'off') + ' · ' + rule.action + ' ' + rule.proto + ' ' + rule.src + ' → ' + rule.dst + ' · ' + (rule.port || '*'))));
                return;
            }
            patch = cli.firewall(device, parts);
        } else if (command === 'control') {
            const [action, id] = parts;
            if (device.type === 'switch' || parts.length !== 2 || !['enable', 'disable'].includes(action) || !defenseById.has(id)) {
                throw Error('control enable|disable <id> · controls');
            }
            const controls = new Set(device.controls || []);
            if (action === 'enable') controls.add(id);
            else controls.delete(id);
            patch = {controls: [...controls]};
        } else if ((command === 'shutdown' && !rest) || (command === 'no' && rest === 'shutdown')) {
            patch = {powered: command === 'no'};
        } else if (command === 'disconnect') {
            const link = state.connections.find(c => c.id === rest && [c.from, c.to].includes(device.id));
            if (!link) throw Error('show links');
            document.getElementById(link.id)?.remove();
            state.connections = state.connections.filter(c => c !== link);
            updateStats();
            captureHistory();
            log(escapeText(bilingual('Lidhja u fshi.', 'Link removed.')));
            return;
        } else if (command === 'connect' || command === 'link') {
            if (command === 'connect') {
                const target = consoleDevice(rest);
                if (target === device || state.connections.some(c => [c.from, c.to].includes(device.id) && [c.from, c.to].includes(target.id))) {
                    throw Error(bilingual('Lidhja ekziston ose pajisja është e njëjtë.', 'Link already exists or the device is the same.'));
                }
                addConnection(device.id, target.id);
            } else {
                const [id, local, peer, type] = parts;
                const link = state.connections.find(c => c.id === id && [c.from, c.to].includes(device.id));
                if (!link || parts.length !== 4) throw Error('link <id> <local port> <peer port> <ethernet|fiber>');
                const ports = link.from === device.id ? [local, peer] : [peer, local];
                updateLinkConfiguration(link, ports.map(Number), type);
            }
            captureHistory();
            if (command === 'link') log(escapeText(bilingual('Lidhja u përditësua.', 'Link updated.')));
            return;
        } else throw Error(bilingual('Komandë e panjohur. Shkruaj help.', 'Unknown command. Enter help.'));

        updateDeviceConfiguration(device, patch);
        captureHistory();
        log(escapeText(device.name + ' · ' + bilingual('Konfigurimi u përditësua.', 'Configuration updated.')));
    }

    function showDeviceConfiguration(device, topic) {
        if (topic === 'models') {
            for (const [id, model] of Object.entries(models)) if (model.type === device.type) {
                log(escapeText(id + ' · ' + model.label + ' · ' + model.ports));
            }
        } else if (topic === 'links') {
            state.connections.filter(link => [link.from, link.to].includes(device.id)).forEach(link => {
                const peer = state.devices.find(d => d.id === (link.from === device.id ? link.to : link.from));
                const local = link.from === device.id ? link.portFrom : link.portTo;
                const remote = link.from === device.id ? link.portTo : link.portFrom;
                log(escapeText(link.id + ' · ' + (peer?.name || '—') + ' · ' + local + ' ↔ ' + remote + ' · ' + link.type));
            });
        } else if (topic === 'controls') {
            log(escapeText((device.controls || []).join(', ') || '—'));
        } else if (!topic || topic === 'running-config') {
            const fields = ['name', 'model', 'ip', 'subnet', 'mac', 'gateway', 'vlan', 'ports',
                'powered', 'wifiEnabled', 'ssid', 'range', 'portVlans', 'interfaces', 'services', 'portRules'];
            for (const key of fields) {
                const value = device[key] ?? (key === 'powered' ? true : '');
                log(escapeText(key + ' · ' + (String(value).replaceAll('\n', '; ') || '—')));
            }
        } else throw Error('show [models|links|controls]');
    }

    function updateDeviceConfiguration(device, patch, refreshPanel = true) {
        if (patch.model !== undefined) {
            const spec = models[patch.model];
            if (!spec || spec.type !== device.type) throw Error(bilingual('Model i pavlefshëm.', 'Invalid model.'));
            const occupied = state.connections.filter(c => c.from === device.id || c.to === device.id);
            if (occupied.some(c => (c.from === device.id ? c.portFrom : c.portTo) > spec.ports)) {
                throw Error(bilingual('Modeli ka më pak porte se lidhjet aktive.', 'This model has fewer ports than the active connections require.'));
            }
            Object.assign(patch, {ports: spec.ports, wifiEnabled: !!spec.wifi, range: spec.range || 200});
        }
        if (Object.hasOwn(patch, 'consolePassword') && !patch.consolePassword) {
            delete device.consolePassword;
            delete patch.consolePassword;
        }
        Object.assign(device, patch);
        const node = document.getElementById(device.id);
        if (node) {
            node.classList.toggle('offline', device.powered === false);
            node.querySelector('.topo-node-label').textContent = device.name || bilingual('Pajisje', 'Device');
        }
        refreshWireless();
        if (state.selectedDevice === device && refreshPanel) selectDevice(device.id);
        else refreshConsolePrompt();
    }

    function initPropertyInputs() {
        const fields = {
            propName: 'name',
            propIP: 'ip',
            propSubnet: 'subnet',
            propMAC: 'mac',
            propGateway: 'gateway',
            propVlan: 'vlan',
            propPorts: 'ports', propSsid:'ssid', propRange:'range', propPortVlans:'portVlans', propInterfaces:'interfaces', propServices:'services', propPortRules:'portRules',
        };

        $('#propWifi').addEventListener('change', () => {
            if (state.selectedDevice) updateDeviceConfiguration(state.selectedDevice, {wifiEnabled: $('#propWifi').checked}, false);
        });
        $('#propModel').addEventListener('change', () => {
            const device = state.selectedDevice;
            if (!device) return;
            try {
                updateDeviceConfiguration(device, {model: $('#propModel').value});
                captureHistory();
            } catch (error) {
                $('#propModel').value = device.model;
                notify(error.message);
            }
        });
        Object.entries(fields).forEach(([elId, key]) => {
            const input = $(`#${elId}`);
            if (!input) return;

            input.addEventListener('input', () => {
                if (!state.selectedDevice) return;
                const value = ['vlan', 'ports', 'range'].includes(key) ? Number(input.value) : input.value;
                updateDeviceConfiguration(state.selectedDevice, {[key]: value}, false);
            });
        });
    }

    /* =============================================
       KEYBOARD SHORTCUTS
       ============================================= */
    function initShortcuts() {
        document.addEventListener('keydown', (e) => {
            if (document.querySelector('dialog[open]'))return;
            if (e.key === 'Escape' && ($('.editor-workspace')?.classList.contains('console-maximized') || $('#toolbarFiles')?.open)) return;
            if (e.target.matches?.('input, select, textarea, [contenteditable="true"]')) return;

            if (e.key === '1') switchMode('design');
            if (e.key === '2') switchMode('attack');
            if (e.key === '3') switchMode('defend');
            if (e.key === 'Escape') {
                if (state.tool === 'ping') selectCanvasTool($('#toolSelect'));
                deselectAll();
                state.connectFrom = null;
            }
        });
    }

    /* =============================================
       HELPERS
       ============================================= */
    function updateStats() {
        refreshWireless();
        if (statDevices) statDevices.textContent = state.devices.length;
        if (statLinks) statLinks.textContent = state.connections.length;
    }

    function escapeText(value) {
        const span = document.createElement('span');
        span.textContent = String(value ?? '');
        return span.innerHTML;
    }
    function freePort(id) {
        const device = state.devices.find(d => d.id === id);
        const used = new Set(state.connections.flatMap(c => c.from === id ? [c.portFrom || 1] : c.to === id ? [c.portTo || 1] : []));
        for (let p = 1; p <= (device?.ports || 8); p++) if (!used.has(p)) return p;
        return null;
    }

    // Workspace persistence, editing tools and an isolated virtual network model.
    let projectId = 0, revision = null, savedFingerprint = '', history = [], historyIndex = -1;
    let selectedGroup = new Set(), clipboard = null, saving = false, pendingSimulation = [];
    const apiUrl = document.body.dataset.baseUrl + '/api/projects.php';
    const csrf = document.body.dataset.csrf;
    const idFor = prefix => prefix + '_' + Date.now() + '_' + Math.random().toString(36).slice(2,10);
    const clone = value => JSON.parse(JSON.stringify(value));
    function documentState() {
        return {version:1, project:$('#projectName').textContent.trim() || 'Projekt i ri',
            devices:clone(state.devices), connections:clone(state.connections), defenses:[...state.activeDefenses]};
    }
    function fingerprint() { return JSON.stringify(documentState()); }
    function validDocument(doc) {
        if (!doc || !Array.isArray(doc.devices) || !Array.isArray(doc.connections) ||
            doc.devices.length > 250 || doc.connections.length > 1000) throw Error('Dokument i pavlefshëm.');
        const ids = new Set(), links = new Set();
        for (const d of doc.devices) {
            if (!d || typeof d.id !== 'string' || !/^dev_[a-zA-Z0-9_-]{1,76}$/.test(d.id) || ids.has(d.id) || !Object.hasOwn(DEVICE_ICONS,d.type))
                throw Error('Pajisje e pavlefshme.');
            if((d.policy!==undefined&&!net.validPolicy(d.policy))||(d.defaultAction!==undefined&&!['deny','allow'].includes(d.defaultAction)))throw Error('Invalid firewall policy');
            if (d.consolePassword !== undefined && (!['router', 'firewall'].includes(d.type) ||
                typeof d.consolePassword !== 'string' || !window.RedLabDeviceCLI.fingerprintPattern.test(d.consolePassword))) {
                throw Error('Invalid virtual console password verifier');
            }
            if(d.controls!==undefined&&(!Array.isArray(d.controls)||d.controls.some(id=>!defenseById.has(id))))throw Error('Invalid device controls');
            ids.add(d.id);
            for (const key of ['name','ip','subnet','mac','gateway']) if (d[key] != null && typeof d[key] !== 'string') throw Error('Veti e pavlefshme.');
            if (!Number.isFinite(d.x) || !Number.isFinite(d.y) || d.x < 0 || d.y < 0 || d.x > 20000 || d.y > 20000) throw Error('Pozicion i pavlefshëm.');
        }
        for (const c of doc.connections) {
            if (!c || typeof c.id !== 'string' || !/^conn_[a-zA-Z0-9_-]{1,75}$/.test(c.id) || links.has(c.id) || !ids.has(c.from) || !ids.has(c.to) || c.from === c.to)
                throw Error('Lidhje e pavlefshme.');
            links.add(c.id);
        }
        if (doc.defenses && !Array.isArray(doc.defenses)) throw Error('Mbrojtje e pavlefshme.');
        return doc;
    }
    function restoreDocument(doc) {
        validDocument(doc);
        if (guidedLab && [guidedLab.source, guidedLab.target, guidedLab.firewall].some(
            id => !doc.devices.some(device => device.id === id))) closeGuidedLab();
        consoleAccess = null;
        setPasswordRequest(null);
        resetPing();
        $$('.topo-node,.conn-line').forEach(el => el.remove());
        state.devices = []; state.connections = []; state.deviceCounter = 0; state.connectFrom = null;
        selectedGroup.clear(); deselectAll();
        $('#projectName').textContent = String(doc.project || 'Projekt i ri').slice(0,100);
        for (const d of doc.devices) addDevice(d.type,d.x,d.y,{vlan:1,ports:8,subnet:'255.255.255.0',ip:'',mac:'',gateway:'',...clone(d)});
        state.connections = clone(doc.connections);
        for (const c of state.connections) drawConnection(c.id,c.from,c.to);
        state.activeDefenses = new Set((doc.defenses || []).filter(d => defenseById.has(d)));
        $$('.defense-item input').forEach(el => {
            el.checked = state.activeDefenses.has(el.dataset.defense);
            el.closest('.defense-item').classList.toggle('active',el.checked);
        });
        refreshScope();refreshAttackChoices();
        canvasEmpty.style.display = state.devices.length ? 'none' : '';
        updateStats(); resetAttackTargets();
    }
    function notify(message) {
        message=window.redlabT?.(message) ?? message;
        if (typeof showToast === 'function') showToast(message,'info');
        else log(escapeText(message));
    }
    function captureHistory() {
        const next = fingerprint();
        if (history[historyIndex] === next) return;
        history = history.slice(0,historyIndex+1);
        history.push(next);
        if (history.length > 60) history.shift();
        historyIndex = history.length-1;
        updateHistoryButtons();
    }
    function updateHistoryButtons() {
        $('#undoEdit').disabled = historyIndex <= 0;
        $('#redoEdit').disabled = historyIndex >= history.length-1;
    }
    function undoRedo(delta) {
        captureHistory();
        const target = historyIndex + delta;
        if (target < 0 || target >= history.length) return;
        historyIndex = target; restoreDocument(JSON.parse(history[historyIndex])); updateHistoryButtons();
    }
    async function requestApi(payload, query = '') {
        const response = await fetch(apiUrl + query, payload ? {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(payload)} : {});
        const data = await response.json().catch(() => { throw Error('Përgjigje e pavlefshme. Kontrollo serverin dhe migrimin e databazës.'); });
        if (!response.ok) throw Error(data.error || 'Kërkesa dështoi.');
        return data;
    }
    async function saveProject() {
        if (saving || $('#btnSave').disabled) return;
        saving = true; $('#btnSave').disabled = true;
        try {
            const wasNew = !projectId;
            const doc = documentState(), mark = JSON.stringify(doc);
            const result = await requestApi({action:'save',id:projectId,revision,document:doc});
            projectId=result.id; revision=result.revision; savedFingerprint=mark;
            const url = new URL(location.href); url.searchParams.set('project',projectId); historyReplace(url);
            notify('Projekti u ruajt në databazë.');
            const status=document.querySelector('#saveStatus');
            if(status) {
                status.replaceChildren(document.createTextNode('Projekti u ruajt. '));
                const a=document.createElement('a');a.href=document.body.dataset.baseUrl+'/pages/projects.php';
                a.textContent='Shiko projektet';status.append(a);status.hidden=false;
            }
            if (wasNew) {
                const link=document.createElement('a'); link.href=document.body.dataset.baseUrl+'/pages/projects.php';
                link.textContent='Shiko projektet e ruajtura'; link.className='saved-project-link';
                $('.saved-project-link')?.remove(); $('.topbar-right').prepend(link);
            }
            const queue = pendingSimulation.splice(0);
            for (const result of queue) {
                try { await requestApi({action:'simulation',id:projectId,result}); }
                catch (e) { pendingSimulation.push(result); notify(e.message); }
            }
        } catch (e) {
            notify(e.message);
            const status=document.querySelector('#saveStatus');
            if(status){status.textContent='Ruajtja dështoi: '+e.message;status.hidden=false;}
        }
        finally { saving=false; $('#btnSave').disabled=false; }
    }
    function historyReplace(url) { window.history.replaceState(null,'',url); }
    function dialog(title, build) {
        const modal = document.createElement('dialog'); modal.className='workspace-dialog';
        const header=document.createElement('div'); header.className='workspace-dialog-header';
        const heading = document.createElement('h2'); heading.textContent=window.redlabT?.(title) ?? title;
        heading.id='workspace-dialog-title'; modal.setAttribute('aria-labelledby',heading.id);
        const dismiss=document.createElement('button'); dismiss.type='button'; dismiss.className='dialog-dismiss';
        dismiss.textContent='×'; dismiss.setAttribute('aria-label',window.redlabT?.('Mbyll') ?? 'Mbyll');
        dismiss.onclick=()=>modal.close(); header.append(heading,dismiss); modal.append(header);
        const content=document.createElement('div'); content.className='workspace-dialog-content'; modal.append(content);
        const actions=document.createElement('div'); actions.className='dialog-actions';
        const close=document.createElement('button'); close.type='button'; close.textContent='Mbyll';
        close.onclick=()=>modal.close();
        build(content,actions,modal); actions.append(close); modal.append(actions);
        document.body.append(modal); modal.addEventListener('close',()=>modal.remove(),{once:true}); modal.showModal();
    }
    function makeButton(parent,label,fn) {
        const btn=document.createElement('button'); btn.type='button'; btn.textContent=window.redlabT?.(label) ?? label;
        btn.onclick=fn; parent.append(btn); return btn;
    }
    function selectField(parent,label,options) {
        const wrap=document.createElement('label'); wrap.className='workspace-field'; wrap.textContent=window.redlabT?.(label) ?? label;
        const select=document.createElement('select');
        for (const [value,text] of options) { const option=document.createElement('option'); option.value=value; option.textContent=text; select.append(option); }
        wrap.append(select); parent.append(wrap); return select;
    }
    function paragraph(parent,text) { const p=document.createElement('p'); p.textContent=window.redlabT?.(text) ?? text; parent.append(p); return p; }
    function ipv4(ip) {
        if (typeof ip !== 'string' || !/^\d{1,3}(\.\d{1,3}){3}$/.test(ip)) return null;
        const parts=ip.split('.').map(Number);
        if (parts.some(n=>n>255)) return null;
        return parts.reduce((n,p)=>(n*256+p)>>>0,0);
    }
    function maskValue(mask) {
        const value=ipv4(mask); if (value===null) return null;
        const bits=value.toString(2).padStart(32,'0'); return /^1*0*$/.test(bits) ? value : null;
    }
    function validate() {
        const issues=[], seen=new Map();
        for (const d of state.devices) {
            if (d.ip) {
                if (ipv4(d.ip)===null) issues.push(d.name+': IP jo e vlefshme.');
                if (seen.has(d.ip)) issues.push(d.name+': IP e dyfishtë me '+seen.get(d.ip)+'.');
                else seen.set(d.ip,d.name);
                if (maskValue(d.subnet)===null) issues.push(d.name+': subnet mask jo e vlefshme.');
            }
            if (d.gateway && ipv4(d.gateway)===null) issues.push(d.name+': gateway jo i vlefshëm.');
            if (!Number.isInteger(+d.vlan) || +d.vlan<1 || +d.vlan>4094) issues.push(d.name+': VLAN jo i vlefshëm.');
            const count=state.connections.filter(c=>c.from===d.id||c.to===d.id).length;
            if (count > (d.ports||8)) issues.push(d.name+': tejkalim i porteve.');
        }
        for (const c of state.connections) {
            const a=state.devices.find(d=>d.id===c.from), b=state.devices.find(d=>d.id===c.to);
            if (a && b && !['switch','router'].includes(a.type) && !['switch','router'].includes(b.type) && +a.vlan !== +b.vlan) issues.push(a.name+' ↔ '+b.name+': VLAN të ndryshme.');
        }
        return issues;
    }
    function virtualPath(from,to) {
        return net.ping(state.devices,state.connections,from,to);
    }
    function refreshWireless() {
        $$('.wifi-link').forEach(el=>el.remove());
        for(const link of net.wirelessLinks(state.devices)){
            const a=state.devices.find(d=>d.id===link.from),b=state.devices.find(d=>d.id===link.to);
            const line=document.createElementNS('http://www.w3.org/2000/svg','line');
            line.classList.add('wifi-link');line.setAttribute('x1',a.x+NODE_CENTER_X);line.setAttribute('y1',a.y+NODE_CENTER_Y);
            line.setAttribute('x2',b.x+NODE_CENTER_X);line.setAttribute('y2',b.y+NODE_CENTER_Y);svgLayer.append(line);
        }
    }
    function animatePath(path) {
        const ns='http://www.w3.org/2000/svg', points=path.map(id=>state.devices.find(d=>d.id===id)).filter(Boolean);
        if (points.length<2) return;
        const marker=document.createElementNS(ns,'circle'); marker.setAttribute('r','6'); marker.classList.add('packet-marker');
        const motion=document.createElementNS(ns,'animateMotion');
        motion.setAttribute('dur',Math.max(1,points.length*0.45)+'s');
        motion.setAttribute('path',points.map((d,i)=>(i?'L':'M')+(d.x+NODE_CENTER_X)+' '+(d.y+NODE_CENTER_Y)).join(' '));
        marker.append(motion); svgLayer.append(marker); setTimeout(()=>marker.remove(),points.length*450+1400);
    }
    const bilingual=(sq,en)=>document.documentElement.lang==='en'?en:sq;
    const traffic=[],ruleCounts=new WeakMap();
    function recordFlow(a,b,proto,port,result){
        const path=(result.path||[]).map(id=>state.devices.find(d=>d.id===id)?.name).join(' → ');
        const decisions=(result.decisions||[]).map(d=>d.name+' · '+(d.rule?'#'+d.rule:'Default')+' · '+d.action.toUpperCase()).join(' / ');
        for(const decision of result.decisions||[]){
            const fw=state.devices.find(d=>d.id===decision.id);
            if(fw){
                const key=JSON.stringify([decision.rule,fw.policy?.[decision.rule-1]||fw.defaultAction]);
                const counts=ruleCounts.get(fw)||new Map();counts.set(key,(counts.get(key)||0)+1);ruleCounts.set(fw,counts);
            }
        }
        const row=[new Date().toLocaleTimeString(),a.name,b.name,proto.toUpperCase()+(port?' / '+port:''),result.status||(result.ok?'ALLOW':'DENY'),path,decisions||result.reason||'—'];
        traffic.unshift(row);if(traffic.length>500)traffic.pop();
        if(decisions)log(escapeText(decisions));
        return row;
    }
    function trafficDialog(){
        dialog(bilingual('Trafiku virtual','Virtual traffic'),(content,actions,modal)=>{
            modal.classList.add('policy-dialog');
            const search=document.createElement('input');search.type='search';search.placeholder=bilingual('Filtro sipas pajisjes, protokollit ose rezultatit','Filter by device, protocol or outcome');content.append(search);
            const stats=paragraph(content,'');
            const table=document.createElement('table');table.className='port-results';content.append(table);
            const headers=bilingual(['Ora','Burimi','Objektivi','Protokolli','Rezultati','Rruga','Vendimi'],['Time','Source','Target','Protocol','Result','Path','Decision']);
            const filtered=()=>traffic.filter(r=>r.join(' ').toLowerCase().includes(search.value.toLowerCase()));
            function render(){
                const rows=filtered();stats.textContent=bilingual('Prova në këtë sesion','Tests in this session')+' · '+rows.length+' / '+traffic.length;
                table.replaceChildren();
                for(const row of [headers,...rows]){
                    const tr=table.insertRow();for(const value of row)tr.insertCell().textContent=value;
                }
            }
            search.oninput=render;render();
            makeButton(actions,'CSV',()=>{
                const csv=[headers,...filtered()].map(row=>row.map(v=>'"'+String(v).replace(/^([=+@\-\s])/,"'$1").replaceAll('"','""')+'"').join(',')).join('\n');
                const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='redlab-traffic.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
            });
        });
    }
    function policyDialog(device, afterApply){
        dialog('Firewall · '+device.name,(content,actions,modal)=>{
            modal.classList.add('policy-dialog');
            paragraph(content,bilingual('Rregulli i parë që përputhet vendos. Përdor IP, CIDR ose * për çdo adresë. Porta bosh vlen për çdo port.','First match wins. Use IP, CIDR or * for any address. Leave the port blank for all ports.'));
            const rows=clone(device.policy||[]);
            const hint=document.createElement('details');const summary=document.createElement('summary');
            summary.textContent=bilingual('Ushtrim me firewall','Firewall exercise');hint.append(summary);content.append(hint);
            paragraph(hint,bilingual('Në LAN + Firewall provo PC → Server në TCP 443 dhe ICMP. Shto një rregull ICMP ALLOW për IP-në e PC-së dhe të serverit. Zbatoje dhe përsërit Ping.','In LAN + Firewall test PC → Server over TCP 443 and ICMP. Add an ICMP ALLOW rule for the PC and server IPs. Apply it and repeat Ping.'));
            makeButton(hint,bilingual('Vlerëso rregullat','Grade rules'),()=>{
                const pc=state.devices.find(d=>d.type==='pc'),server=state.devices.find(d=>d.type==='server');
                const path=pc&&server&&net.routeBetween(state.devices,state.connections,pc.id,server.id).path;
                if(!path?.includes(device.id)||!net.validPolicy(rows)){
                    warning.textContent=bilingual('Kontrollo rregullat dhe rrugën PC → Firewall → Server.','Check rules and the PC → Firewall → Server path.');return;
                }
                const draft=state.devices.map(d=>d===device?{...d,policy:rows,defaultAction:fallback.value}:d);
                const scores=[['tcp',443,true],['icmp',0,true],['tcp',80,false]];
                warning.textContent=scores.map(([p,n,expected])=>p.toUpperCase()+' '+(n||'')+' '+(net.evaluate(draft,path,p,n).ok===expected?'✓':'✗')).join(' · ');
            });
            const fallback=selectField(content,bilingual('Pa përputhje','Default action'),[['allow','Allow'],['deny','Deny']]);
            fallback.value=device.defaultAction||'allow';
            const grid=document.createElement('div');content.append(grid);
            const warning=paragraph(content,'');warning.setAttribute('role','alert');
            const move=(i,j)=>{if(j<0||j>=rows.length)return;rows.splice(j,0,rows.splice(i,1)[0]);render();};
            function render(){
                grid.replaceChildren();
                rows.forEach((r,i)=>{
                    const line=document.createElement('div');line.className='policy-row';grid.append(line);
                    const title=document.createElement('b');title.textContent='#'+(i+1);line.append(title);
                    const hits=ruleCounts.get(device)?.get(JSON.stringify([i+1,r]))||0;
                    const badge=document.createElement('small');badge.textContent=hits+'×';badge.style.display='block';title.append(badge);
                    function input(key,label,type='text'){
                        const wrap=document.createElement('label');wrap.textContent=label;
                        const field=document.createElement('input');field.type=type;field.value=r[key]||'';
                        if(type==='checkbox')field.checked=r[key];
                        field.oninput=()=>{r[key]=type==='checkbox'?field.checked:type==='number'?Number(field.value):field.value.trim();};
                        wrap.append(field);line.append(wrap);return field;
                    }
                    input('enabled','On','checkbox');
                    input('src',bilingual('Burimi','Source'));input('dst',bilingual('Destinacioni','Destination'));
                    function pick(key,label,values){
                        const sel=selectField(line,label,values.map(v=>[v,v.toUpperCase()]));sel.value=r[key];return sel;
                    }
                    const protocol=pick('proto',bilingual('Protokolli','Protocol'),['any','tcp','udp','icmp']);
                    const port=input('port','Port','number');port.min=1;port.max=65535;port.placeholder='*';
                    protocol.onchange=()=>{r.proto=protocol.value;port.disabled=['any','icmp'].includes(r.proto);if(port.disabled){port.value='';r.port=0;}};
                    protocol.onchange();
                    const action=pick('action',bilingual('Veprimi','Action'),['allow','deny','reject']);action.onchange=()=>r.action=action.value;
                    makeButton(line,'↑',()=>move(i,i-1)).disabled=!i;
                    makeButton(line,'↓',()=>move(i,i+1)).disabled=i===rows.length-1;
                    makeButton(line,'×',()=>{rows.splice(i,1);render();}).title=bilingual('Fshi','Delete');
                    title.draggable=true;title.style.cursor='grab';
                    title.ondragstart=e=>e.dataTransfer.setData('application/x-redlab-rule',String(i));
                    line.ondragover=e=>e.preventDefault();
                    line.ondrop=e=>{e.preventDefault();const n=e.dataTransfer.getData('application/x-redlab-rule');if(/^\d+$/.test(n)&&+n<rows.length)move(+n,i);};
                });
            }
            render();
            makeButton(actions,bilingual('+ Rregull','+ Rule'),()=>{
                if(rows.length>=64){warning.textContent='Max 64';return;}
                rows.push({enabled:true,src:'*',dst:'*',proto:'tcp',port:0,action:'deny'});render();
            });
            makeButton(actions,bilingual('Zbato','Apply'),()=>{
                if(!net.validPolicy(rows)){warning.textContent=bilingual('Kontrollo adresat dhe portet.','Check addresses and ports.');return;}
                device.policy=rows;device.defaultAction=fallback.value;captureHistory();modal.close();
                log(escapeText('Firewall · '+device.name+' · '+rows.length+' · Default '+fallback.value));
                afterApply?.();
            }).className='dialog-primary';
        });
    }
    function flowTest(){
        dialog(bilingual('Testo politikën','Test policy'),(content,actions)=>{
            const opts=state.devices.filter(d=>d.type!=='switch').map(d=>[d.id,d.name+' · '+d.ip]);
            if(opts.length<2)return paragraph(content,'Shto të paktën dy pajisje.');
            const from=selectField(content,'Burimi',opts),to=selectField(content,'Objektivi',opts);to.selectedIndex=opts.length-1;
            const proto=selectField(content,'Protokolli',[['tcp','TCP'],['udp','UDP'],['icmp','ICMP']]);
            const port=document.createElement('input');port.type='number';port.min=1;port.max=65535;port.value=443;port.required=true;port.setAttribute('aria-label','Port');content.append(port);
            const out=paragraph(content,'');out.className='scenario-note';out.setAttribute('role','status');
            for(const el of [from,to,port,proto])el.oninput=()=>{out.textContent='';port.hidden=proto.value==='icmp';};
            makeButton(actions,bilingual('Provo','Test'),()=>{
                if(proto.value!=='icmp'&&!port.reportValidity())return;
                const a=state.devices.find(d=>d.id===from.value),b=state.devices.find(d=>d.id===to.value);
                const route=net.routeBetween(state.devices,state.connections,a.id,b.id);
                const n=proto.value==='icmp'?0:Number(port.value);
                const result=route.ok?{...route,...net.evaluate(state.devices,route.path,proto.value,n)}:{...route,status:'NO ROUTE'};
                if(result.ok&&n)result.status=net.portScan(state.devices,state.connections,a.id,b.id).get(proto.value,n).state;
                out.textContent=recordFlow(a,b,proto.value,n,result).slice(4).join(' · ');
            }).className='dialog-primary';
        });
    }
    function updatePingStatus(message) {
        pingStatus.hidden = !message;
        pingStatus.textContent = message;
    }

    function resetPing() {
        if (pingSource) document.getElementById(pingSource.id)?.classList.remove('ping-source');
        pingSource = null;
        pingMotion?.cancel();
        pingMotion = null;
        pingPacket?.remove();
        pingPacket = null;
        updatePingStatus(state.tool === 'ping'
            ? bilingual('Kliko pajisjen e parë.', 'Click the source device.') : '');
    }

    function selectPingEndpoint(device) {
        if (device.type === 'switch') {
            updatePingStatus(bilingual('Switch-i përcjell paketën. Zgjidh një pajisje me IP.',
                'A switch forwards the packet. Select an IP device.'));
            return;
        }
        if (!pingSource || pingSource === device) {
            resetPing();
            pingSource = device;
            document.getElementById(device.id)?.classList.add('ping-source');
            updatePingStatus(device.name + ' · ' + bilingual('Kliko pajisjen e dytë.', 'Click the destination device.'));
            return;
        }

        const source = pingSource;
        runVirtualPing(source, device);
    }

    let guidedLab = null;

    function closeGuidedLab() {
        guidedLab = null;
        $('#guidedLabBar').hidden = true;
    }

    function startGuidedLab() {
        if (guidedLab) {
            renderGuidedLab();
            return;
        }
        if (state.devices.length || projectId || $('#btnSave').disabled) {
            notify(bilingual('Hape ushtrimin nga Dashboard për të punuar në një projekt të ri.',
                'Open the exercise from Dashboard to use a new project.'));
            return;
        }

        switchMode('design');
        selectCanvasTool($('#toolSelect'));
        // Keep the complete path in view on a narrow canvas as well.
        const gap = Math.min(135, Math.floor((devicesLayer.clientWidth - 97) / 2));
        const pc = addDevice('pc', 16, 80);
        const firewall = addDevice('firewall', 16 + gap, 80);
        const server = addDevice('server', 16 + 2 * gap, 80);
        firewall.defaultAction = 'deny';
        firewall.policy = [
            {src: pc.ip, dst: server.ip, proto: 'icmp', port: 0, action: 'allow', enabled: true},
            {src: pc.ip, dst: server.ip, proto: 'tcp', port: 443, action: 'allow', enabled: true},
        ];
        addConnection(pc.id, firewall.id);
        addConnection(firewall.id, server.id);
        captureHistory();
        guidedLab = {source: pc.id, target: server.id, firewall: firewall.id, step: 1};
        renderGuidedLab();
        $('#guidedLabAction').focus();
    }

    function renderGuidedLab() {
        const guide = guidedLab;
        const instructions = $('#guidedLabStep');
        const action = $('#guidedLabAction');
        $('#guidedLabBar').hidden = false;
        if (guide.step === 1) {
            instructions.textContent = bilingual('1 / 3 · Zgjidh zarfin, kliko PC-në dhe pastaj serverin. Ndiq ✓ te destinacioni.',
                '1 / 3 · Select the envelope, then click the PC and the server. Watch for ✓ at the destination.');
            action.textContent = 'Virtual Ping';
            action.onclick = () => $('#virtualPing').click();
        } else if (guide.step === 2) {
            instructions.textContent = bilingual('2 / 3 · Ndrysho veprimin e rregullit ICMP nga ALLOW në DENY. Zbato dhe provo sërish nga PC-ja te serveri.',
                '2 / 3 · Change the ICMP rule from ALLOW to DENY. Apply it and ping from the PC to the server again.');
            action.textContent = bilingual('Hap rregullat', 'Open rules');
            action.onclick = () => {
                const firewall = state.devices.find(d => d.id === guide.firewall);
                if (firewall) policyDialog(firewall, () => $('#virtualPing').click());
            };
        } else {
            instructions.textContent = bilingual('3 / 3 · Përfundove! Ping-u tani ndalet te firewall-i. Rregullat trajtojnë çdo protokoll veçmas.',
                '3 / 3 · Complete! Ping now stops at the firewall. Rules can treat each protocol separately.');
            action.textContent = bilingual('Ruaj projektin', 'Save project');
            action.onclick = () => saveProject();
        }
    }

    function advanceGuidedLab(source, destination, result) {
        const guide = guidedLab;
        if (!guide || source !== guide.source || destination !== guide.target) return;
        if (guide.step === 1 && result.ok) {
            guide.step = 2;
            renderGuidedLab();
        } else if (guide.step === 2 && result.decisions?.some(decision =>
            decision.id === guide.firewall && decision.action !== 'allow')) {
            guide.step = 3;
            renderGuidedLab();
        }
    }

    function runVirtualPing(source, device) {
        resetPing();
        const result = source.powered === false || device.powered === false
            ? {ok: false, reason: bilingual('Njëra pajisje është e fikur.', 'One of the devices is powered off.')}
            : virtualPath(source.id, device.id);
        recordFlow(source, device, 'icmp', 0, result);
        const names = result.ok ? result.path.map(id => state.devices.find(d => d.id === id)?.name || id) : [];
        const endpoints = source.name + ' → ' + device.name;
        const reason = window.redlabT?.(result.reason) ?? result.reason;
        const message = result.ok
            ? '✓ ' + bilingual('Ping funksionon', 'Ping succeeded') + ' · ' + names.join(' → ')
            : '× ' + bilingual('Ping dështoi', 'Ping failed') + ' · ' + endpoints + ' · ' + reason;

        const path = result.path || [source.id];
        const blockedAt = result.ok ? -1 : path.indexOf(result.decisions?.at(-1)?.id);
        const traveled = blockedAt < 0 ? path : path.slice(0, blockedAt + 1);
        showPingPacket(traveled, result.ok, message);
        advanceGuidedLab(source.id, device.id, result);
        log(escapeText(message));
        const item = {kind: 'virtual_ping', ok: result.ok, path: names, message, at: new Date().toISOString()};
        if (projectId && savedFingerprint === fingerprint()) {
            requestApi({action: 'simulation', id: projectId, result: item}).catch(e => {
                pendingSimulation.push(item);
                notify(e.message);
            });
        } else {
            pendingSimulation.push(item);
        }
    }

    function showPingPacket(path, ok, message) {
        const points = path.map(id => state.devices.find(d => d.id === id)).map(d => ({
            transform: `translate(${d.x + NODE_CENTER_X - 15}px, ${d.y + NODE_CENTER_Y - 27}px)`
        }));
        const packet = document.createElement('div');
        packet.className = 'canvas-ping-packet';
        packet.setAttribute('aria-hidden', 'true');
        const envelope = document.createElement('i');
        envelope.className = 'fas fa-envelope';
        const badge = document.createElement('span');
        badge.hidden = true;
        packet.append(envelope, badge);
        packet.style.transform = points.at(-1).transform;
        canvasStage.append(packet);
        pingPacket = packet;

        const finish = () => {
            if (pingPacket !== packet) return;
            packet.classList.add(ok ? 'is-success' : 'is-failure');
            badge.textContent = ok ? '✓' : '×';
            badge.hidden = false;
            updatePingStatus(message);
        };
        if (points.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            finish();
            return;
        }
        updatePingStatus(bilingual('Pakoja po udhëton…', 'Packet in transit…'));
        pingMotion = packet.animate(points, {duration: Math.min(3200, 550 * (points.length - 1))});
        pingMotion.onfinish = finish;
    }
    function autoLayout() {
        resetPing();
        const width=Math.max(250,devicesLayer.clientWidth-100), cols=Math.max(1,Math.floor(width/120));
        state.devices.forEach((d,i)=>{ d.x=30+(i%cols)*120; d.y=30+Math.floor(i/cols)*115;
            const el=document.getElementById(d.id); if(el){el.style.left=d.x+'px';el.style.top=d.y+'px';} });
        updateConnectionLines(); captureHistory();
        notify('Pajisjet u renditën në canvas.');
    }
    function updateLinkConfiguration(link, ports, type) {
        if (!['ethernet', 'fiber'].includes(type)) throw Error('ethernet | fiber');
        for (const [index, id] of [link.from, link.to].entries()) {
            const device = state.devices.find(d => d.id === id);
            const port = ports[index];
            if (!Number.isInteger(port) || port < 1 || port > device.ports ||
                state.connections.some(c => c !== link && ((c.from === id && c.portFrom === port) || (c.to === id && c.portTo === port)))) {
                throw Error(bilingual('Port i zënë ose i pavlefshëm.', 'Port is busy or invalid.'));
            }
        }
        [link.portFrom, link.portTo] = ports;
        link.type = type;
        updateConnectionLines();
    }

    function connectionDialog() {
        if (!state.connections.length) return notify('Nuk ka lidhje.');
        dialog('Menaxho portet dhe lidhjet',(content,actions)=>{
            const link=selectField(content,'Lidhja',state.connections.map(c=>[c.id,
                (state.devices.find(d=>d.id===c.from)?.name||'')+' ↔ '+(state.devices.find(d=>d.id===c.to)?.name||'')]));
            const type=selectField(content,'Lloji',[['ethernet','Ethernet'],['fiber','Fiber']]);
            const fields=[];
            for (const label of ['Porti i burimit','Porti i objektivit']) {
                const wrap=document.createElement('label'); wrap.textContent=label;
                const input=document.createElement('input'); input.type='number'; input.min=1; input.max=48; wrap.append(input);content.append(wrap);fields.push(input);
            }
            const refresh=()=>{const c=state.connections.find(c=>c.id===link.value);type.value=c.type==='fiber'?'fiber':'ethernet';fields[0].value=c.portFrom||1;fields[1].value=c.portTo||1;};
            link.onchange=refresh; refresh();
            makeButton(actions,'Zbato',()=>{
                const c=state.connections.find(c=>c.id===link.value), ports=fields.map(f=>Number(f.value));
                try {
                    updateLinkConfiguration(c, ports, type.value);
                    captureHistory();
                    notify('Lidhja u përditësua.');
                } catch (error) { notify(error.message); }
            });
            makeButton(actions,'Fshi lidhjen',()=>{
                const c=state.connections.find(c=>c.id===link.value); if(!c || !confirm(window.redlabT?.('Fshi këtë lidhje?') ?? 'Fshi këtë lidhje?')) return;
                document.getElementById(c.id)?.remove(); state.connections=state.connections.filter(x=>x!==c);updateStats();captureHistory();
                content.replaceChildren(); actions.replaceChildren(); paragraph(content,'Lidhja u fshi. Mbyll dritaren për të vazhduar.');
            });
        });
    }
    function exportJson() {
        const blob=new Blob([JSON.stringify(documentState(),null,2)],{type:'application/json'});
        const url=URL.createObjectURL(blob), a=document.createElement('a'); a.href=url;a.download='redlab-topology.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
    }
    function importJson() {
        const input=document.createElement('input');input.type='file';input.accept='.json,application/json';
        input.onchange=async()=>{try {
            const file=input.files[0];if(!file)return;if(file.size>2000000)throw Error('Skedari është tepër i madh.');
            const doc=validDocument(JSON.parse(await file.text()));
            if (!confirm(window.redlabT?.('Zëvendëso topologjinë aktuale me skedarin?') ?? 'Zëvendëso topologjinë aktuale me skedarin?')) return;
            restoreDocument(doc);traffic.length=0;projectId=0;revision=null;savedFingerprint='';pendingSimulation=[];captureHistory();notify('Topologjia u importua.');
        }catch(e){notify(e.message);}}; input.click();
    }
    function reportDialog() {
        dialog('Raporti i topologjisë',(content,actions)=>{
            const doc=documentState(), issues=validate();
            paragraph(content,doc.project+' · '+doc.devices.length+' pajisje · '+doc.connections.length+' lidhje');
            for(const d of doc.devices) paragraph(content,d.name+' · '+d.type+' · '+(d.ip||'Pa IP')+' · VLAN '+d.vlan);
            paragraph(content,issues.length?'Gjetjet:':'Nuk u gjetën probleme nga kontrollet bazë.');
            issues.forEach(i=>paragraph(content,i));
            makeButton(actions,'Printo / PDF',()=>{
                const win=window.open('','_blank');if(!win)return notify('Lejo dritaren e raportit.');
                win.document.write('<!doctype html><html><head><meta charset="utf-8"><title>RedLab report</title></head><body><h1>'+escapeText(doc.project)+'</h1><h2>Pajisjet</h2>'+
                    doc.devices.map(d=>'<p>'+escapeText(d.name+' · '+d.type+' · '+d.ip+' · VLAN '+d.vlan)+'</p>').join('')+
                    '<h2>Kontrollet</h2>'+issues.map(i=>'<p>'+escapeText(i)+'</p>').join('')+'<p>'+doc.connections.length+' lidhje</p></body></html>');
                win.document.close();win.focus();win.print();
            });
        });
    }
    function copySelection() {
        const ids=selectedGroup.size?[...selectedGroup]:state.selectedDevice?[state.selectedDevice.id]:[];
        if (!ids.length) return;
        clipboard={devices:clone(state.devices.filter(d=>ids.includes(d.id))),
            connections:clone(state.connections.filter(c=>ids.includes(c.from)&&ids.includes(c.to)))};
        notify('Pajisjet u kopjuan.');
    }
    function pasteSelection() {
        if(!clipboard)return;
        const map={}; selectedGroup.clear();
        for(const d of clipboard.devices) {
            const item={...d,id:idFor('dev'),x:d.x+40,y:d.y+40,name:(d.name+' kopje').slice(0,50)};
            map[d.id]=item.id;addDevice(item.type,item.x,item.y,item);selectedGroup.add(item.id);
        }
        for(const c of clipboard.connections) {
            const item={...c,id:idFor('conn'),from:map[c.from],to:map[c.to]};
            state.connections.push(item);drawConnection(item.id,item.from,item.to);
        }
        deselectAll(); selectedGroup.forEach(id=>document.getElementById(id)?.classList.add('multi-selected'));
        captureHistory();
    }
    document.addEventListener('DOMContentLoaded',async()=>{
        $('#btnSave').addEventListener('click',saveProject);
        $('#undoEdit').onclick=()=>undoRedo(-1); $('#redoEdit').onclick=()=>undoRedo(1);
        $('#flowHistory').onclick=trafficDialog;
        $('#testPolicy').onclick=flowTest;
        $('#guidedLab').onclick = startGuidedLab;
        $('#guidedLabClose').onclick = closeGuidedLab;
        $('#secureLan').onclick=()=>{
            if(state.devices.length)return notify('Hap një projekt të ri për të krijuar LAN-in shembull.');
            const a=addDevice('pc',30,100),fw=addDevice('firewall',170,100),b=addDevice('server',310,100);
            fw.defaultAction='deny';
            fw.policy=[{src:'*',dst:b.ip,proto:'tcp',port:443,action:'allow',enabled:true}];
            addConnection(a.id,fw.id);addConnection(fw.id,b.id);
            selectDevice(fw.id);captureHistory();
            notify(bilingual('Provo HTTPS dhe Ping nga PC te serveri.','Test HTTPS and Ping from PC to server.'));
        };
        $('#virtualPing').onclick = () => {
            switchMode('design');
            $('#toolPing').click();
            $('#toolPing').focus();
        };
        $('#autoLayout').onclick=autoLayout;
        $('#sampleLan').onclick=()=>{
            if(state.devices.length){notify('Hap një projekt të ri për të krijuar LAN-in shembull.');return;}
            const r=addDevice('router',40,40,null,'router_home');
            const sw=addDevice('switch',180,150,null,'switch8');
            const pc=addDevice('pc',60,270,null,'pc');
            const srv=addDevice('server',300,270,null,'server');
            addConnection(r.id,sw.id);addConnection(pc.id,sw.id);addConnection(srv.id,sw.id);
            captureHistory();notify('LAN-i është gati. Provo Virtual Ping nga PC te Server.');
        };
        $('#validateNetwork').onclick=()=>dialog('Kontrolli IP / VLAN',content=>{
            const issues=validate();
            const summary=document.createElement('div');summary.className='validation-summary '+(issues.length?'is-failure':'is-success');
            summary.textContent=issues.length ? (window.redlabT?.('U gjetën probleme në konfigurim.') ?? 'U gjetën probleme në konfigurim.') :
                (window.redlabT?.('Nuk u gjetën probleme nga kontrollet bazë.') ?? 'Nuk u gjetën probleme nga kontrollet bazë.');
            content.append(summary);
            for(const issue of issues){const item=paragraph(content,issue);item.className='validation-item';}
        });
        $('#manageConnections').onclick=connectionDialog;
        $('#exportProject').onclick=exportJson; $('#importProject').onclick=importJson; $('#exportReport').onclick=reportDialog;
        const filesMenu=$('#toolbarFiles');
        filesMenu?.querySelectorAll('button').forEach(button=>button.addEventListener('click',()=>{filesMenu.open=false;}));
        document.addEventListener('click',e=>{if(filesMenu?.open && !filesMenu.contains(e.target))filesMenu.open=false;});
        document.addEventListener('keydown',e=>{
            if(e.key==='Escape' && filesMenu?.open){filesMenu.open=false;filesMenu.querySelector('summary').focus();}
        });
        const requested=Number(new URLSearchParams(location.search).get('project')||0);
        if(requested>0) {
            try {const result=await requestApi(null,'?id='+requested);restoreDocument(result.document);
                projectId=result.id;revision=result.revision;savedFingerprint=fingerprint();notify('Projekti u hap.');}
            catch(e){notify(e.message);$('#btnSave').disabled=true;notify('Projekti nuk u hap. Rifresko faqen për të provuar përsëri.');}
        }
        history=[fingerprint()];historyIndex=0;updateHistoryButtons();
        if (new URLSearchParams(location.search).get('guide') === '1' && !requested) startGuidedLab();
        const later=()=>setTimeout(captureHistory,0);
        for(const event of ['input','change','drop','mouseup','click']) document.addEventListener(event,later);
        document.addEventListener('mousedown',e=>{
            const node=e.target.closest('.topo-node');
            if(node && (e.ctrlKey||e.metaKey) && state.mode==='design') {
                e.stopPropagation();e.preventDefault();
                if(!selectedGroup.size && state.selectedDevice) selectedGroup.add(state.selectedDevice.id);
                selectedGroup.has(node.id)?selectedGroup.delete(node.id):selectedGroup.add(node.id);
                deselectAll(); $$('.topo-node').forEach(n=>n.classList.toggle('multi-selected',selectedGroup.has(n.id)));
            } else if(node && selectedGroup.has(node.id) && state.mode==='design' && state.tool==='select') {
                e.stopPropagation(); e.preventDefault();
                const startX=e.clientX,startY=e.clientY;
                const members=state.devices.filter(d=>selectedGroup.has(d.id)).map(d=>({d,x:d.x,y:d.y}));
                const move=ev=>{const dx=Math.max(-Math.min(...members.map(m=>m.x)),Math.round((ev.clientX-startX)/state.zoom));
                    const dy=Math.max(-Math.min(...members.map(m=>m.y)),Math.round((ev.clientY-startY)/state.zoom));
                    for(const m of members){m.d.x=m.x+dx;m.d.y=m.y+dy;const el=document.getElementById(m.d.id);el.style.left=m.d.x+'px';el.style.top=m.d.y+'px';}updateConnectionLines();};
                const up=()=>{document.removeEventListener('mousemove',move);document.removeEventListener('mouseup',up);captureHistory();};
                document.addEventListener('mousemove',move);document.addEventListener('mouseup',up);
            } else if(node) {selectedGroup.clear();$$('.multi-selected').forEach(n=>n.classList.remove('multi-selected'));}
        },true);
        document.addEventListener('keydown',e=>{
            if(!(e.ctrlKey||e.metaKey) || e.target.closest('input,textarea,[contenteditable="true"],select') || document.querySelector('dialog[open]'))return;
            const key=e.key.toLowerCase();
            if(!['z','y','s','c','v'].includes(key))return;
            if(key==='c'&&!state.selectedDevice&&!selectedGroup.size)return;
            if(key==='v'&&!clipboard)return;
            e.preventDefault();
            if(key==='z')undoRedo(e.shiftKey?1:-1);
            if(key==='y')undoRedo(1);
            if(key==='s')saveProject();
            if(key==='c')copySelection();
            if(key==='v')pasteSelection();
        });
        const autosave=document.createElement('label');autosave.className='autosave-label';
        const toggle=document.createElement('input');toggle.type='checkbox';toggle.checked=true;autosave.append(toggle,' Autosave');
        $('.topbar-right').prepend(autosave);
        setInterval(()=>{if(toggle.checked&&projectId&&!saving&&fingerprint()!==savedFingerprint)saveProject();},30000);
        window.addEventListener('beforeunload',e=>{if((projectId&&fingerprint()!==savedFingerprint)||(!projectId&&state.devices.length)){e.preventDefault();e.returnValue='';}});
    });

    // Console size and full-screen workspace view.
    document.addEventListener('DOMContentLoaded', () => {
        const workspace = $('.editor-workspace');
        const max = $('#btnMaxConsole');
        const handle = $('#consoleResize');
        if (!workspace || !max || !handle) return;
        function setMaximized(value) {
            workspace.classList.toggle('console-maximized', value);
            max.setAttribute('aria-pressed', String(value));
            const label = value ? 'Rikthe konsolën' : 'Zmadho konsolën';
            max.title = window.redlabT?.(label) ?? label;
            max.setAttribute('aria-label', max.title);
            max.querySelector('i').className = value ? 'fas fa-compress' : 'fas fa-expand';
        }
        max.addEventListener('click', () => setMaximized(!workspace.classList.contains('console-maximized')));
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && workspace.classList.contains('console-maximized')) {
                setMaximized(false); max.focus();
            }
        });
        function resize(height) {
            const limit = Math.max(180, Math.min(600, workspace.clientHeight - 130));
            const value = Math.round(Math.max(180, Math.min(limit, height)));
            workspace.style.setProperty('--console-height', value + 'px');
            handle.setAttribute('aria-valuenow', String(value));
            handle.setAttribute('aria-valuemax', String(limit));
        }
        handle.addEventListener('pointerdown', e => {
            if (e.button !== 0) return;
            e.preventDefault();
            const startY = e.clientY, startHeight = $('#editorConsole').getBoundingClientRect().height;
            handle.setPointerCapture(e.pointerId);
            const move = ev => resize(startHeight + startY - ev.clientY);
            const finish = () => {
                handle.removeEventListener('pointermove', move);
                handle.removeEventListener('lostpointercapture', finish);
            };
            handle.addEventListener('pointermove', move);
            handle.addEventListener('lostpointercapture', finish);
        });
        handle.addEventListener('keydown', e => {
            if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
            e.preventDefault();
            resize($('#editorConsole').getBoundingClientRect().height + (e.key === 'ArrowUp' ? 24 : -24));
        });
    });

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
