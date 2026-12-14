'use strict';

const board = document.querySelector('#board');
const links = document.querySelector('#links');
const statusText = document.querySelector('#status');
const devices = [];
const connections = [];
let selected = null;

function select(device) {
    selected?.setAttribute('aria-pressed', 'false');
    selected = device;
    selected?.setAttribute('aria-pressed', 'true');
    statusText.textContent = selected
        ? 'Choose a device to link with ' + selected.textContent
        : devices.length + ' devices / ' + connections.length + ' links';
}

function connect(a, b) {
    if (a === b || connections.some(edge =>
        (edge.a === a && edge.b === b) || (edge.a === b && edge.b === a))) return;
    const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
    links.append(line);
    connections.push({ a, b, line });
    draw();
}

function draw() {
    for (const { a, b, line } of connections) {
        line.setAttribute('x1', a.offsetLeft + a.offsetWidth / 2);
        line.setAttribute('y1', a.offsetTop + a.offsetHeight / 2);
        line.setAttribute('x2', b.offsetLeft + b.offsetWidth / 2);
        line.setAttribute('y2', b.offsetTop + b.offsetHeight / 2);
    }
}

function place(device, x, y) {
    device.style.left = Math.max(0, Math.min(x, board.clientWidth - device.offsetWidth)) + 'px';
    device.style.top = Math.max(0, Math.min(y, board.clientHeight - device.offsetHeight)) + 'px';
}

function add(template) {
    const device = template.cloneNode(true);
    const count = devices.filter(item => item.dataset.type === template.textContent).length;
    device.dataset.type = template.textContent;
    device.append('-' + (count + 1));
    device.setAttribute('aria-pressed', 'false');
    board.append(device);

    // Find an open spot, extending the board vertically if needed.
    let x = 20, y = 20;
    while (devices.some(item => Math.abs(item.offsetLeft - x) < 98 && Math.abs(item.offsetTop - y) < 86)) {
        x += 120;
        if (x + 88 > board.clientWidth) {
            x = 20;
            y += 100;
        }
    }
    if (y + 96 > board.clientHeight) board.style.height = y + 96 + 'px';
    place(device, x, y);
    devices.push(device);
    select(null);

    let start;
    let moved = false;
    device.onpointerdown = event => {
        if (!event.isPrimary || event.button !== 0) return;
        moved = false;
        start = { id: event.pointerId, x: event.clientX, y: event.clientY,
            left: device.offsetLeft, top: device.offsetTop };
        device.setPointerCapture(event.pointerId);
    };
    device.onpointermove = event => {
        if (start?.id !== event.pointerId) return;
        const dx = event.clientX - start.x, dy = event.clientY - start.y;
        if (!moved && Math.hypot(dx, dy) < 5) return;
        moved = true;
        place(device, start.left + dx, start.top + dy);
        draw();
    };
    device.onlostpointercapture = () => { start = null; };
    device.onclick = event => {
        if (moved && event.detail) return;
        if (selected) {
            connect(selected, device);
            select(null);
        } else {
            select(device);
        }
    };
    return device;
}

const palette = document.querySelectorAll('#palette button');
for (const button of palette) {
    button.onclick = () => add(button).scrollIntoView({ block: 'nearest' });
}
board.onclick = event => {
    if (event.target === board) select(null);
};
document.querySelector('#clear').onclick = () => {
    devices.forEach(device => device.remove());
    links.replaceChildren();
    devices.length = connections.length = 0;
    board.style.height = '';
    select(null);
};

// Keep the drawing accessible by scrolling when the window narrows.
function fitBoard() {
    board.style.minWidth = Math.max(280, ...devices.map(d => d.offsetLeft + d.offsetWidth + 12)) + 'px';
    board.style.minHeight = Math.max(420, ...devices.map(d => d.offsetTop + d.offsetHeight + 12)) + 'px';
}
const editor = document.querySelector('#editor');
const navigation = document.querySelectorAll('.panel nav a');
function showSection() {
    const active = Array.from(navigation).find(link => link.hash === location.hash) || navigation[0];
    for (const link of navigation) {
        if (link === active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    }
    editor.hidden = active.hash !== '#dashboard';
    const title = editor.hidden ? active.textContent : 'Network panel';
    document.querySelector('main h1').textContent = title;
    document.title = title + ' | RedLab';
    if (!editor.hidden) fitBoard();
}
window.addEventListener('hashchange', showSection);
window.addEventListener('resize', () => {
    if (!editor.hidden) fitBoard();
});
document.querySelector('#clear').addEventListener('click', fitBoard);

const router = add(palette[0]);
const pc = add(palette[2]);
place(router, board.clientWidth * .28 - 44, board.clientHeight * .5 - 38);
place(pc, board.clientWidth * .72 - 44, board.clientHeight * .5 - 38);
connect(router, pc);
select(null);
showSection();
