import http from 'node:http';
import { URL } from 'node:url';
import { WebSocket, WebSocketServer } from 'ws';

const HOST = process.env.WS_GATEWAY_HOST || '127.0.0.1';
const PORT = Number(process.env.WS_GATEWAY_PORT || 8081);
const LARAVEL_INTERNAL_URL = (process.env.LARAVEL_INTERNAL_URL || 'http://127.0.0.1').replace(/\/+$/, '');
const WS_GATEWAY_SECRET = process.env.WS_GATEWAY_SECRET || '';
const WS_DEVICE_TOKEN = process.env.WS_DEVICE_TOKEN || '';
const HEARTBEAT_MS = Number(process.env.WS_HEARTBEAT_MS || 25000);

/** @type {Map<string, import('ws').WebSocket>} */
const clients = new Map();
/** @type {Set<import('ws').WebSocket>} */
const dashboardClients = new Set();

function broadcastToDashboards(event, deviceId = '') {
  if (dashboardClients.size === 0) {
    return;
  }
  const msg = JSON.stringify({
    type: 'monitoring_update',
    event,
    device_id: deviceId,
    ts: new Date().toISOString(),
  });
  for (const dashWs of dashboardClients) {
    if (dashWs.readyState === WebSocket.OPEN) {
      dashWs.send(msg);
    }
  }
}

function readJsonBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let total = 0;

    req.on('data', (chunk) => {
      total += chunk.length;
      if (total > 1024 * 1024) {
        reject(new Error('Payload too large'));
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });

    req.on('end', () => {
      try {
        const raw = Buffer.concat(chunks).toString('utf8').trim();
        resolve(raw ? JSON.parse(raw) : {});
      } catch (err) {
        reject(err);
      }
    });

    req.on('error', reject);
  });
}

function sendJson(res, statusCode, payload) {
  res.writeHead(statusCode, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify(payload));
}

function verifyInternalSecret(req) {
  if (!WS_GATEWAY_SECRET) {
    return true;
  }
  const provided = String(req.headers['x-ws-secret'] || '');
  return provided === WS_GATEWAY_SECRET;
}

async function notifyLaravelOffline(deviceId) {
  try {
    const headers = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    };
    if (WS_GATEWAY_SECRET) {
      headers['X-WS-Secret'] = WS_GATEWAY_SECRET;
    }

    await fetch(`${LARAVEL_INTERNAL_URL}/api/devices/offline`, {
      method: 'POST',
      headers,
      body: JSON.stringify({ controller_device_id: deviceId }),
    });
  } catch (err) {
    console.error(`[WS] Gagal kirim status offline untuk ${deviceId}:`, err.message);
  }
}

async function forwardTelemetryToLaravel(deviceId, msg, ws) {
  const payload = {
    controller_device_id: String(msg.controller_device_id || deviceId),
    gateway_id: String(msg.gateway_id || 'GW-WS-01'),
    lux_value: Number(msg.lux_value ?? 0),
    activity_detected: Boolean(msg.activity_detected),
    voltage_volt: Number(msg.voltage_volt ?? 220),
    current_ampere: Number(msg.current_ampere ?? 0),
  };

  if (msg.lamp_lux_value !== undefined && msg.lamp_lux_value !== null) {
    payload.lamp_lux_value = Number(msg.lamp_lux_value);
  }
  if (msg.power_watt !== undefined && msg.power_watt !== null) {
    payload.power_watt = Number(msg.power_watt);
  }
  if (msg.power_status === 'ON' || msg.power_status === 'OFF') {
    payload.power_status = msg.power_status;
  }

  try {
    const resp = await fetch(`${LARAVEL_INTERNAL_URL}/api/telemetry`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(payload),
    });

    const json = await resp.json().catch(() => ({}));

    if (ws.readyState !== WebSocket.OPEN) {
      return;
    }

    if (resp.ok) {
      const data = json.data || {};
      const meta = json.meta || {};
      ws.send(
        JSON.stringify({
          type: 'command',
          source: 'telemetry',
          http_code: resp.status,
          power_status: data.power_status || 'OFF',
          intensity_percent: Number(data.intensity_percent ?? 0),
          fault_detected: Boolean(meta.fault_detected),
          ticket_code: meta.fault_ticket?.ticket_code || '',
        }),
      );
      broadcastToDashboards('telemetry', deviceId);
    } else {
      ws.send(
        JSON.stringify({
          type: 'error',
          http_code: resp.status,
          message: json.message || 'Telemetry rejected',
        }),
      );
    }
  } catch (err) {
    if (ws.readyState === WebSocket.OPEN) {
      ws.send(
        JSON.stringify({
          type: 'error',
          http_code: 502,
          message: `Laravel upstream error: ${err.message}`,
        }),
      );
    }
  }
}

const server = http.createServer(async (req, res) => {
  const reqUrl = new URL(req.url || '/', `http://${req.headers.host || '127.0.0.1'}`);

  if (req.method === 'GET' && reqUrl.pathname === '/health') {
    return sendJson(res, 200, {
      ok: true,
      count: clients.size,
      connected_devices: Array.from(clients.keys()),
      dashboard_subscribers: dashboardClients.size,
    });
  }

  if (req.method === 'POST' && reqUrl.pathname === '/push') {
    if (!verifyInternalSecret(req)) {
      return sendJson(res, 403, { ok: false, message: 'Forbidden: invalid X-WS-Secret' });
    }

    try {
      const body = await readJsonBody(req);
      const deviceId = String(body.controller_device_id || '').trim();

      if (!deviceId) {
        return sendJson(res, 422, { ok: false, message: 'controller_device_id wajib diisi' });
      }

      const target = clients.get(deviceId);
      if (!target || target.readyState !== WebSocket.OPEN) {
        return sendJson(res, 200, {
          ok: true,
          delivered: false,
          device_id: deviceId,
          reason: 'device_not_connected',
        });
      }

      target.send(
        JSON.stringify({
          type: 'command',
          source: String(body.source || 'web_push'),
          http_code: 200,
          power_status: body.power_status || 'OFF',
          intensity_percent: Number(body.intensity_percent ?? 0),
          is_active: body.is_active !== undefined ? Boolean(body.is_active) : true,
          operation_mode: body.operation_mode || 'ADAPTIVE',
          ts: new Date().toISOString(),
        }),
      );
      broadcastToDashboards(String(body.source || 'web_push'), deviceId);

      return sendJson(res, 200, {
        ok: true,
        delivered: true,
        device_id: deviceId,
      });
    } catch (err) {
      return sendJson(res, 400, { ok: false, message: err.message });
    }
  }

  return sendJson(res, 404, { ok: false, message: 'Not Found' });
});

const wss = new WebSocketServer({ server, path: '/ws' });

wss.on('connection', (ws, req) => {
  const reqUrl = new URL(req.url || '/ws', `http://${req.headers.host || '127.0.0.1'}`);
  const role = String(reqUrl.searchParams.get('role') || '').trim().toLowerCase();

  if (role === 'dashboard') {
    ws.isAlive = true;
    ws.role = 'dashboard';
    dashboardClients.add(ws);

    ws.send(
      JSON.stringify({
        type: 'dashboard_connected',
        connected_devices: Array.from(clients.keys()),
        ts: new Date().toISOString(),
      }),
    );

    ws.on('pong', () => {
      ws.isAlive = true;
    });

    ws.on('message', (raw) => {
      try {
        const msg = JSON.parse(raw.toString('utf8'));
        if (msg.type === 'ping') {
          ws.send(JSON.stringify({ type: 'pong', ts: Date.now() }));
        }
      } catch (_) {}
    });

    ws.on('close', () => {
      dashboardClients.delete(ws);
    });
    return;
  }

  const deviceId = String(reqUrl.searchParams.get('device_id') || req.headers['x-device-id'] || '').trim();

  if (!deviceId) {
    ws.close(4001, 'Missing device_id');
    return;
  }

  if (WS_DEVICE_TOKEN) {
    const token = String(reqUrl.searchParams.get('token') || req.headers['x-device-token'] || '').trim();
    if (token !== WS_DEVICE_TOKEN) {
      ws.close(4003, 'Unauthorized device token');
      return;
    }
  }

  const existing = clients.get(deviceId);
  if (existing && existing !== ws) {
    try {
      existing.close(4000, 'Replaced by newer connection');
    } catch (_) {}
  }

  ws.isAlive = true;
  ws.deviceId = deviceId;
  clients.set(deviceId, ws);

  console.log(`[WS] Connected: ${deviceId} (total=${clients.size})`);

  ws.send(
    JSON.stringify({
      type: 'connected',
      device_id: deviceId,
      server_time: new Date().toISOString(),
    }),
  );
  broadcastToDashboards('device_connected', deviceId);

  ws.on('pong', () => {
    ws.isAlive = true;
  });

  ws.on('message', (raw) => {
    let msg;
    try {
      msg = JSON.parse(raw.toString('utf8'));
    } catch (_) {
      ws.send(JSON.stringify({ type: 'error', http_code: 400, message: 'Invalid JSON payload' }));
      return;
    }

    if (msg.type === 'ping') {
      ws.send(JSON.stringify({ type: 'pong', ts: Date.now() }));
      return;
    }

    if (msg.type === 'telemetry' || msg.lux_value !== undefined) {
      forwardTelemetryToLaravel(deviceId, msg, ws);
    }
  });

  ws.on('close', async (code, reason) => {
    if (clients.get(deviceId) === ws) {
      clients.delete(deviceId);
      console.log(`[WS] Disconnected: ${deviceId} (code=${code}, reason=${reason?.toString() || ''})`);
      await notifyLaravelOffline(deviceId);
      broadcastToDashboards('device_disconnected', deviceId);
    }
  });
});

const heartbeatTimer = setInterval(() => {
  for (const [deviceId, ws] of clients.entries()) {
    if (ws.isAlive === false) {
      console.warn(`[WS] Heartbeat timeout: ${deviceId}`);
      ws.terminate();
      continue;
    }
    ws.isAlive = false;
    ws.ping();
  }
  for (const dashWs of dashboardClients) {
    if (dashWs.isAlive === false) {
      dashboardClients.delete(dashWs);
      dashWs.terminate();
      continue;
    }
    dashWs.isAlive = false;
    dashWs.ping();
  }
}, HEARTBEAT_MS);

wss.on('close', () => {
  clearInterval(heartbeatTimer);
});

server.listen(PORT, HOST, () => {
  console.log(`[WS-Gateway] Listening on http://${HOST}:${PORT} (WebSocket path: /ws)`);
});
