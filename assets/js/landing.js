/**
 * RedLab Landing Page Interactions
 * Navbar scroll state, scrollspy, mobile menu, reveal observer, and illustrative lab preview
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        initNavbar();
        initScrollSpy();
        initReveals();
        initPlatformPreview();
    });

    /* ---- Sticky Navbar & Mobile Menu ---- */
    function initNavbar() {
        const navbar = document.getElementById('rlNavbar');
        const menuBtn = document.getElementById('rlMenuBtn');
        const mobileMenu = document.getElementById('rlMobileMenu');

        function updateScroll() {
            if (!navbar) return;
            navbar.classList.toggle('is-scrolled', window.scrollY > 12);
        }

        updateScroll();
        window.addEventListener('scroll', updateScroll, { passive: true });

        if (!menuBtn || !mobileMenu) return;

        function setMenuOpen(open) {
            mobileMenu.classList.toggle('is-open', open);
            menuBtn.setAttribute('aria-expanded', String(open));
            mobileMenu.setAttribute('aria-hidden', String(!open));
        }

        menuBtn.addEventListener('click', function () {
            const isOpen = mobileMenu.classList.contains('is-open');
            setMenuOpen(!isOpen);
        });

        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMenuOpen(false));
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mobileMenu.classList.contains('is-open')) {
                setMenuOpen(false);
                menuBtn.focus();
            }
        });
    }

    /* ---- Active Section Highlight ---- */
    function initScrollSpy() {
        const navLinks = Array.from(document.querySelectorAll('.rl-nav-link, .rl-mobile-links a'));
        const sectionIds = ['home', 'platform', 'how-it-works', 'labs', 'challenges', 'about'];
        const sections = sectionIds
            .map((id) => document.getElementById(id))
            .filter(Boolean);

        if (!sections.length || !navLinks.length) return;

        function setActive(id) {
            navLinks.forEach((link) => {
                const href = link.getAttribute('href') || '';
                link.classList.toggle('is-active', href === `#${id}`);
            });
        }

        if (!('IntersectionObserver' in window)) {
            setActive('home');
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        setActive(entry.target.id);
                    }
                });
            },
            { rootMargin: '-32% 0px -55% 0px', threshold: 0 }
        );

        sections.forEach((sec) => observer.observe(sec));
    }

    /* ---- Subtle Reveal on Scroll ---- */
    function initReveals() {
        const items = document.querySelectorAll('.rl-reveal');
        if (!items.length) return;

        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !('IntersectionObserver' in window)) {
            items.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12 }
        );

        items.forEach((el) => observer.observe(el));
    }

    /* ---- Illustrative Platform Preview ---- */
    function initPlatformPreview() {
        const shell = document.getElementById('rlPreviewShell');
        const canvas = document.getElementById('rlPreviewCanvas');
        const svg = document.getElementById('rlPreviewSvg');
        const terminal = document.getElementById('rlPreviewTerminal');
        const statusText = document.getElementById('rlPreviewStatusText');

        if (!shell || !canvas || !svg) return;

        const modeTabs = shell.querySelectorAll('.rl-mode-tab');
        const nodes = shell.querySelectorAll('.rl-node');

        const NODE_META = {
            client: {
                name: 'Client_PC_01',
                role: 'Workstation',
                ip: '10.10.2.14 /24',
                zone: 'User Segment',
                attackControl: 'Simulated probe origin',
                defenseControl: 'Endpoint telemetry active',
            },
            router: {
                name: 'Edge_Router',
                role: 'Gateway Router',
                ip: '10.10.1.1 /24',
                zone: 'Perimeter',
                attackControl: 'Routing path hop',
                defenseControl: 'ACL egress filtering',
            },
            firewall: {
                name: 'Core_Firewall',
                role: 'Security Boundary',
                ip: '10.10.0.1 /24',
                zone: 'DMZ Boundary',
                attackControl: 'Target inspection check',
                defenseControl: 'IDS + Stateful Block',
            },
            switch: {
                name: 'Core_Switch',
                role: 'Layer-2 Switch',
                ip: '10.10.0.10 /24',
                zone: 'Internal LAN',
                attackControl: 'ARP traffic observed',
                defenseControl: 'Port isolation enabled',
            },
            server: {
                name: 'App_Server',
                role: 'Application Host',
                ip: '10.10.20.5 /24',
                zone: 'Protected Server',
                attackControl: 'Ports 22, 80, 443 tested',
                defenseControl: 'TLS 1.3 + Rate Limit',
            },
        };

        const EDGES = [
            ['client', 'router', true],
            ['router', 'firewall', true],
            ['firewall', 'switch', true],
            ['switch', 'server', true],
        ];

        let activeMode = 'attack';
        let selectedNode = 'firewall';

        function drawConnections() {
            const cRect = canvas.getBoundingClientRect();
            if (!cRect.width || !cRect.height) return;

            svg.setAttribute('viewBox', `0 0 ${cRect.width} ${cRect.height}`);
            svg.innerHTML = '';

            EDGES.forEach(([fromKey, toKey, isPath]) => {
                const fromBox = canvas.querySelector(`.rl-node[data-node="${fromKey}"] .rl-node-box`);
                const toBox = canvas.querySelector(`.rl-node[data-node="${toKey}"] .rl-node-box`);
                if (!fromBox || !toBox) return;

                const fRect = fromBox.getBoundingClientRect();
                const tRect = toBox.getBoundingClientRect();

                const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                line.setAttribute('x1', String(fRect.left - cRect.left + fRect.width / 2));
                line.setAttribute('y1', String(fRect.top - cRect.top + fRect.height / 2));
                line.setAttribute('x2', String(tRect.left - cRect.left + tRect.width / 2));
                line.setAttribute('y2', String(tRect.top - cRect.top + tRect.height / 2));
                line.setAttribute('class', isPath ? 'rl-preview-line is-path' : 'rl-preview-line');
                svg.appendChild(line);
            });
        }

        function renderInspector() {
            const meta = NODE_META[selectedNode] || NODE_META.firewall;
            const elName = document.getElementById('rlInspName');
            const elRole = document.getElementById('rlInspRole');
            const elIp = document.getElementById('rlInspIp');
            const elZone = document.getElementById('rlInspZone');
            const elControl = document.getElementById('rlInspControl');

            if (elName) elName.textContent = meta.name;
            if (elRole) elRole.textContent = meta.role;
            if (elIp) elIp.textContent = meta.ip;
            if (elZone) elZone.textContent = meta.zone;
            if (elControl) {
                elControl.textContent = activeMode === 'attack' ? meta.attackControl : meta.defenseControl;
            }
        }

        function renderTerminal() {
            if (!terminal) return;
            if (activeMode === 'attack') {
                terminal.innerHTML = [
                    '<div class="rl-term-line"><span class="rl-term-tag is-red">[ATTACK]</span><span>Simulated Port Scan · Client_PC_01 → App_Server (10.10.20.5)</span></div>',
                    '<div class="rl-term-line"><span class="rl-term-tag is-red">[TRACE]</span><span>Path inspected: Client_PC_01 → Edge_Router → Core_Firewall</span></div>',
                    '<div class="rl-term-line"><span class="rl-term-tag is-red">[FINDING]</span><span>Illustrative simulation: exposed service port flagged for hardening review</span></div>',
                ].join('');
                if (statusText) statusText.textContent = 'Attack Mode · Isolated Sandbox';
            } else {
                terminal.innerHTML = [
                    '<div class="rl-term-line"><span class="rl-term-tag is-blue">[DEFEND]</span><span>Firewall + IDS active on Core_Firewall (10.10.0.1)</span></div>',
                    '<div class="rl-term-line"><span class="rl-term-tag is-blue">[POLICY]</span><span>Zone boundary enforced: User Segment isolated from Protected Server</span></div>',
                    '<div class="rl-term-line"><span class="rl-term-tag is-green">[MITIGATED]</span><span>Simulated unauthorized probe blocked and logged for review</span></div>',
                ].join('');
                if (statusText) statusText.textContent = 'Defense Mode · Protected Sandbox';
            }
        }

        modeTabs.forEach((tab) => {
            tab.addEventListener('click', function () {
                activeMode = this.dataset.mode === 'defense' ? 'defense' : 'attack';
                shell.setAttribute('data-preview-mode', activeMode);
                modeTabs.forEach((t) => {
                    const active = t === this;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', String(active));
                });
                renderInspector();
                renderTerminal();
            });
        });

        nodes.forEach((node) => {
            node.addEventListener('click', function () {
                selectedNode = this.dataset.node;
                nodes.forEach((n) => n.classList.toggle('is-selected', n === this));
                renderInspector();
            });
        });

        renderInspector();
        renderTerminal();
        drawConnections();
        window.addEventListener('resize', drawConnections);

        if (typeof ResizeObserver !== 'undefined') {
            const observer = new ResizeObserver(drawConnections);
            observer.observe(canvas);
        }

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(drawConnections).catch(() => {});
        }
    }
})();
