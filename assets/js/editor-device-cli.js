/* Configuration syntax for RedLab's virtual devices. No host commands or network I/O. */
(function () {
    'use strict';

    const net = window.RedLabNetwork;
    const integer = (value, min, max) => /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max;
    const onOff = value => ['on', 'off'].includes(value);
    const size = value => new TextEncoder().encode(value).length;
    const fingerprintPattern = /^[a-f0-9]{32}:[a-f0-9]{64}$/;
    const isRouter = device => ['router', 'firewall'].includes(device.type);

    function setting(device, key, value, models) {
        const require = (condition, usage) => {
            if (!condition) throw new Error(usage);
        };
        if (['ip', 'subnet', 'gateway', 'mac', 'services', 'port-rules'].includes(key)) {
            require(device.type !== 'switch', 'Switch: set vlan / set port-vlans');
        }
        switch (key) {
            case 'name':
            case 'hostname':
                require(value && size(value) <= 50, 'set name <1–50 bytes>');
                return {name: value};
            case 'model':
                require(models[value]?.type === device.type, 'show models');
                return {model: value};
            case 'ip':
            case 'gateway':
                require(value === '' || net.ip(value) !== null, 'set ' + key + ' <IPv4>');
                return {[key]: value};
            case 'subnet':
                require(value === '' || net.mask(value) !== null, 'set subnet <mask>');
                return {subnet: value};
            case 'mac':
                require(value === '' || /^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/i.test(value), 'set mac <AA:BB:CC:DD:EE:FF>');
                return {mac: value.toUpperCase()};
            case 'vlan':
                require(integer(value, 1, 4094), 'set vlan <1–4094>');
                return {vlan: Number(value)};
            case 'power':
                require(onOff(value), 'set power on|off');
                return {powered: value === 'on'};
            case 'wifi':
            case 'ssid':
            case 'range':
                require(models[device.model]?.wifi, 'Wi-Fi: ' + device.model);
                if (key === 'wifi') {
                    require(onOff(value), 'set wifi on|off');
                    return {wifiEnabled: value === 'on'};
                }
                if (key === 'range') {
                    require(integer(value, 40, 1000), 'set range <40–1000>');
                    return {range: Number(value)};
                }
                require(value && size(value) <= 32, 'set ssid <1–32 bytes>');
                return {ssid: value};
            case 'port-vlans': {
                require(device.type === 'switch', 'set port-vlans <switch>');
                const pairs = value ? value.split(',').map(row => row.trim().split(':').map(part => part.trim())) : [];
                require(size(value) <= 1000 && pairs.every(([port, vlan, ...extra]) =>
                    !extra.length && integer(port, 1, device.ports) && integer(vlan, 1, 4094)) &&
                    new Set(pairs.map(([port]) => Number(port))).size === pairs.length, 'set port-vlans <1:10,2:20>');
                return {portVlans: pairs.map(([port, vlan]) => Number(port) + ':' + Number(vlan)).join(', ')};
            }
            case 'interfaces':
            case 'services':
            case 'port-rules':
                return lineSetting(device, key, value, require);
            default:
                throw new Error('help');
        }
    }

    function lineSetting(device, key, value, require) {
        const rows = value.replaceAll('\\n', '\n').split('\n').map(row => row.trim()).filter(Boolean);
        const normalized = rows.map(row => row.split(',').map(part => part.trim()));
        if (key === 'interfaces') {
            require(isRouter(device), 'set interfaces <router|firewall>');
            require(size(value) <= 4000 && normalized.every(([port, address, mask, vlan, ...extra]) =>
                !extra.length && integer(port, 1, device.ports) && net.ip(address) !== null &&
                net.mask(mask) !== null && integer(vlan, 1, 4094)) &&
                new Set(normalized.map(([port]) => Number(port))).size === rows.length,
            'set interfaces <port,ip,mask,vlan>');
            return {interfaces: normalized.map(row => row.join(',')).join('\n')};
        }

        require(size(value) <= 8000, 'max 8000 bytes');
        if (key === 'services') {
            require(normalized.every(([proto, port, ...name]) => ['tcp', 'udp'].includes(proto) &&
                integer(port, 1, 65535) && name.join(',').length > 0 && name.join(',').length <= 60),
            'set services <tcp|udp,port,name>');
            return {services: normalized.map(row => row.join(',')).join('\n')};
        }
        require(normalized.every(([proto, port, action, ...extra]) => !extra.length &&
            ['tcp', 'udp', 'any'].includes(proto) && (port === '*' || integer(port, 1, 65535)) &&
            ['allow', 'filter', 'reject'].includes(action)), 'set port-rules <tcp|udp|any,port|*,allow|filter|reject>');
        return {portRules: normalized.map(row => row.join(',')).join('\n')};
    }

    function firewall(device, args) {
        if (device.type !== 'firewall') throw new Error('firewall: Firewall');
        const [verb, first, second] = args;
        const rows = (device.policy || []).map(row => ({...row}));
        const index = Number(first) - 1;
        if (verb === 'default' && args.length === 2 && ['allow', 'deny'].includes(first)) {
            return {defaultAction: first};
        }
        if ((verb === 'add' && args.length === 6) || (verb === 'set' && args.length === 7 && integer(first, 1, rows.length))) {
            const [action, proto, src, dst, port] = args.slice(verb === 'add' ? 1 : 2);
            if (port !== '*' && !integer(port, 1, 65535)) throw new Error('port: <1–65535>|*');
            const row = {enabled: verb === 'add' || rows[index].enabled, action, proto, src, dst,
                port: port === '*' ? 0 : Number(port)};
            if (verb === 'add') rows.push(row);
            else rows[index] = row;
        } else if (integer(first, 1, rows.length)) {
            if (verb === 'remove' && args.length === 2) rows.splice(index, 1);
            else if (['enable', 'disable'].includes(verb) && args.length === 2) rows[index].enabled = verb === 'enable';
            else if (verb === 'move' && args.length === 3 && integer(second, 1, rows.length)) {
                rows.splice(Number(second) - 1, 0, rows.splice(index, 1)[0]);
            } else throw new Error('help firewall');
        } else throw new Error('help firewall');
        if (!net.validPolicy(rows)) throw new Error('firewall add <allow|deny|reject> <tcp|udp|icmp|any> <src|*> <dst|*> <port|*>');
        return {policy: rows};
    }

    const hex = buffer => Array.from(new Uint8Array(buffer), value => value.toString(16).padStart(2, '0')).join('');

    async function derivePassword(password, salt) {
        if (!window.crypto?.subtle) throw new Error('HTTPS / localhost required');
        const subtle = window.crypto.subtle;
        const key = await subtle.importKey('raw', new TextEncoder().encode(password), 'PBKDF2', false, ['deriveBits']);
        const bytes = Uint8Array.from(salt.match(/../g), pair => parseInt(pair, 16));
        return hex(await subtle.deriveBits({name: 'PBKDF2', hash: 'SHA-256', salt: bytes, iterations: 600000}, key, 256));
    }

    async function makePassword(password) {
        const salt = hex(window.crypto.getRandomValues(new Uint8Array(16)));
        return salt + ':' + await derivePassword(password, salt);
    }

    async function verifyPassword(password, stored) {
        if (!fingerprintPattern.test(stored)) return false;
        const [salt, digest] = stored.split(':');
        return await derivePassword(password, salt) === digest;
    }

    window.RedLabDeviceCLI = {setting, firewall, makePassword, verifyPassword, fingerprintPattern};
})();
