<?php
/**
 * Landing Component: PlatformPreviewSection
 * Illustrative preview of the RedLab Network Editor workspace
 */
?>
<section class="rl-section rl-section-bordered" id="labs">
    <div class="rl-container">
        <div class="rl-preview-head rl-reveal">
            <div class="rl-section-head">
                <div class="rl-eyebrow">
                    <span class="rl-eyebrow-dot" aria-hidden="true"></span>
                    <span>VIRTUAL WORKSPACE</span>
                </div>
                <h2>A Virtual Lab. Real Practical Skills.</h2>
                <p>Design topologies, inspect devices, and switch between offensive and defensive viewpoints inside one interface.</p>
            </div>
            <a href="<?= BASE_URL ?>/pages/editor.php" class="rl-btn rl-btn-primary">
                <span>Explore the Platform</span>
                <?= redlabLucideIcon('arrow-right', 16) ?>
            </a>
        </div>

        <div class="rl-preview-shell rl-reveal" id="rlPreviewShell" data-preview-mode="attack">
            <div class="rl-preview-topbar">
                <div class="rl-preview-status-wrap">
                    <span class="rl-window-dots" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span class="rl-preview-status">
                        <span class="rl-status-dot" aria-hidden="true"></span>
                        <span id="rlPreviewStatusText">Attack Mode · Isolated Sandbox</span>
                    </span>
                    <span class="rl-preview-badge">Illustrative Preview</span>
                </div>

                <div class="rl-mode-tabs" role="tablist" aria-label="Preview simulation mode">
                    <button type="button" class="rl-mode-tab is-active" data-mode="attack" role="tab" aria-selected="true">
                        <?= redlabLucideIcon('crosshair', 14) ?>
                        <span>Attack Mode</span>
                    </button>
                    <button type="button" class="rl-mode-tab" data-mode="defense" role="tab" aria-selected="false">
                        <?= redlabLucideIcon('shield-check', 14) ?>
                        <span>Defense Mode</span>
                    </button>
                </div>
            </div>

            <div class="rl-preview-body">
                <div class="rl-preview-canvas" id="rlPreviewCanvas">
                    <svg class="rl-preview-svg" id="rlPreviewSvg" aria-hidden="true"></svg>

                    <button type="button" class="rl-node" data-node="client" style="left: 14%; top: 68%;">
                        <span class="rl-node-box"><?= redlabLucideIcon('laptop', 20) ?></span>
                        <span class="rl-node-label">Client_PC_01</span>
                    </button>

                    <button type="button" class="rl-node" data-node="router" style="left: 34%; top: 44%;">
                        <span class="rl-node-box"><?= redlabLucideIcon('router', 20) ?></span>
                        <span class="rl-node-label">Edge_Router</span>
                    </button>

                    <button type="button" class="rl-node is-selected" data-node="firewall" style="left: 52%; top: 50%;">
                        <span class="rl-node-box"><?= redlabLucideIcon('shield', 20) ?></span>
                        <span class="rl-node-label">Core_Firewall</span>
                    </button>

                    <button type="button" class="rl-node" data-node="switch" style="left: 71%; top: 62%;">
                        <span class="rl-node-box"><?= redlabLucideIcon('network', 20) ?></span>
                        <span class="rl-node-label">Core_Switch</span>
                    </button>

                    <button type="button" class="rl-node" data-node="server" style="left: 86%; top: 34%;">
                        <span class="rl-node-box"><?= redlabLucideIcon('server', 20) ?></span>
                        <span class="rl-node-label">App_Server</span>
                    </button>
                </div>

                <aside class="rl-preview-inspector" aria-label="Device configuration preview">
                    <div class="rl-inspector-title">Device Inspector</div>
                    <div>
                        <div class="rl-inspector-row"><span>Device</span><code id="rlInspName">Core_Firewall</code></div>
                        <div class="rl-inspector-row"><span>Role</span><code id="rlInspRole">Security Boundary</code></div>
                        <div class="rl-inspector-row"><span>IP Address</span><code id="rlInspIp">10.10.0.1 /24</code></div>
                        <div class="rl-inspector-row"><span>Zone</span><code id="rlInspZone">DMZ Boundary</code></div>
                        <div class="rl-inspector-row"><span>State</span><code id="rlInspControl">Target inspection check</code></div>
                    </div>
                    <div class="rl-inspector-note">
                        Click any node or switch between Attack and Defense modes to preview the workspace flow. Full topology editing is available inside the signed-in Network Editor.
                    </div>
                </aside>
            </div>

            <div class="rl-preview-terminal" id="rlPreviewTerminal" aria-live="polite"></div>
        </div>
    </div>
</section>
