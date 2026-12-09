import {createServer} from 'node:http';
import {WebSocket, WebSocketServer} from 'ws';

const host = process.env.BOOKING_LIVE_HOST || '127.0.0.1';
const port = Number(process.env.BOOKING_LIVE_PORT || 8090);
const source = process.env.BOOKING_LIVE_SOURCE || 'http://127.0.0.1:8000/booking_revision.php';
const origins = new Set((process.env.BOOKING_LIVE_ORIGINS || 'http://127.0.0.1:8000,http://localhost:8000')
    .split(',').map(origin => origin.trim()));

const http = createServer((request, response) => {
    response.writeHead(404).end();
});
const sockets = new WebSocketServer({noServer: true, perMessageDeflate: false, maxPayload: 256});

http.on('upgrade', (request, socket, head) => {
    if (request.url !== '/booking-live' || !origins.has(request.headers.origin)) {
        socket.destroy();
        return;
    }

    sockets.handleUpgrade(request, socket, head, connection => {
        sockets.emit('connection', connection);
    });
});

const awaitingPong = new WeakSet();
sockets.on('connection', socket => {
    socket.on('error', () => socket.terminate());
    socket.on('message', () => socket.close(1008));
    socket.on('pong', () => awaitingPong.delete(socket));
});

setInterval(() => {
    for (const socket of sockets.clients) {
        if (awaitingPong.has(socket)) {
            socket.terminate();
        } else if (socket.readyState === WebSocket.OPEN) {
            awaitingPong.add(socket);
            socket.ping();
        }
    }
}, 30_000).unref();

let revision;
let checking = false;
setInterval(async () => {
    if (checking || sockets.clients.size === 0) return;
    checking = true;

    try {
        const response = await fetch(source, {signal: AbortSignal.timeout(2000), redirect: 'error'});
        if (!response.ok) return;
        const update = await response.json();
        if (typeof update.revision !== 'string' || update.revision === revision) return;

        revision = update.revision;
        for (const socket of sockets.clients) {
            if (socket.readyState === WebSocket.OPEN) socket.send('booking-changed');
        }
    } catch {
        // Clients can continue refreshing over HTTP while the source is unavailable.
    } finally {
        checking = false;
    }
}, 1000).unref();

http.listen(port, host, () => console.log('Booking WebSocket listening on %s:%d', host, port));
