<?php
/**
 * RedLab - Konstantet e Aplikacionit
 */

// Informacione bazë
define('APP_NAME', 'RedLab');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Network Simulation & Cybersecurity Platform');

// Paths
define('BASE_URL', '/redlab');
define('ROOT_PATH', dirname(__DIR__));

// Faqet e navigimit
define('NAV_ITEMS', [
    'dashboard' => [
        'title' => 'Përmbledhje',
        'icon'  => 'fas fa-tachometer-alt',
        'url'   => BASE_URL . '/pages/dashboard.php',
    ],
    'mission' => [
        'title' => 'Mission',
        'icon'  => 'fas fa-crosshairs',
        'url'   => BASE_URL . '/pages/mission.php',
    ],
    'academy' => [
        'title' => 'Academy',
        'icon'  => 'fas fa-graduation-cap',
        'url'   => BASE_URL . '/pages/academy.php',
    ],
    'editor' => [
        'title' => 'Network Editor',
        'icon'  => 'fas fa-network-wired',
        'url'   => BASE_URL . '/pages/editor.php',
    ],
]);

// Llojet e pajisjeve
define('DEVICE_TYPES', [
    'router'   => ['label' => 'Router',   'icon' => 'fas fa-route',          'color' => '#e74c3c'],
    'switch'   => ['label' => 'Switch',   'icon' => 'fas fa-exchange-alt',   'color' => '#3498db'],
    'pc'       => ['label' => 'PC',       'icon' => 'fas fa-desktop',        'color' => '#2ecc71'],
    'server'   => ['label' => 'Server',   'icon' => 'fas fa-server',         'color' => '#9b59b6'],
    'firewall' => ['label' => 'Firewall', 'icon' => 'fas fa-fire',           'color' => '#f39c12'],
]);

// Llojet e sulmeve (Attack Mode)
define('ATTACK_TYPES', [
    'ping_flood'   => 'Ping Flood (ICMP)',
    'port_scan'    => 'Port Scan',
    'syn_flood'    => 'SYN Flood',
    'dns_spoof'    => 'DNS Spoofing',
    'arp_spoof'    => 'ARP Spoofing',
    'mitm'         => 'Man-in-the-Middle',
    'brute_force'  => 'Brute Force',
]);

// Llojet e mbrojtjeve (Defend Mode)
define('DEFENSE_TYPES', [
    'firewall'   => 'Firewall Rules',
    'ids'        => 'Intrusion Detection System',
    'ips'        => 'Intrusion Prevention System',
    'acl'        => 'Access Control Lists',
    'encryption' => 'Encryption',
]);

// Session settings
define('SESSION_LIFETIME', 3600); // 1 orë
