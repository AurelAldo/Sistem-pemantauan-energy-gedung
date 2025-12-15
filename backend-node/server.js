const express = require('express');
const http = require('http');
const WebSocket = require('ws');
const mysql = require('mysql2/promise');
const https = require('https');

const PORT = process.env.EMS_NODE_PORT ? Number(process.env.EMS_NODE_PORT) : 3001;

const DB_HOST = process.env.EMS_DB_HOST || '127.0.0.1';
const DB_USER = process.env.EMS_DB_USER || 'root';
const DB_PASS = process.env.EMS_DB_PASS || '';
const DB_NAME = process.env.EMS_DB_NAME || 'energy_monitoring';

const YK_LAT = process.env.EMS_WEATHER_LAT || '-7.801389';
const YK_LON = process.env.EMS_WEATHER_LON || '110.381111';

const app = express();
app.use(express.json());

const server = http.createServer(app);
const wss = new WebSocket.Server({ server });

const pool = mysql.createPool({
  host: DB_HOST,
  user: DB_USER,
  password: DB_PASS,
  database: DB_NAME,
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0,
});

let latestWeather = null;

function httpsGetJson(url) {
  return new Promise((resolve, reject) => {
    https
      .get(url, (res) => {
        let data = '';
        res.on('data', (chunk) => {
          data += chunk;
        });
        res.on('end', () => {
          try {
            resolve(JSON.parse(data));
          } catch (e) {
            reject(e);
          }
        });
      })
      .on('error', (err) => reject(err));
  });
}

async function fetchWeather() {
  const url = `https://api.open-meteo.com/v1/forecast?latitude=${encodeURIComponent(YK_LAT)}&longitude=${encodeURIComponent(YK_LON)}&current=temperature_2m,relative_humidity_2m,wind_speed_10m`;
  try {
    let json;
    if (typeof fetch === 'function') {
      const res = await fetch(url, { method: 'GET' });
      if (!res.ok) return;
      json = await res.json();
    } else {
      json = await httpsGetJson(url);
    }
    latestWeather = {
      source: 'open-meteo.com',
      at: new Date().toISOString(),
      current: json.current || null,
    };
  } catch {
  }
}

async function queryStats() {
  const [statsRows] = await pool.query(
    "SELECT COUNT(*) AS sensors_total, SUM(status='active') AS sensors_active FROM sensors"
  );
  const [alertRows] = await pool.query(
    "SELECT COUNT(*) AS alerts_active FROM alerts WHERE status='active'"
  );
  const [kwhRows] = await pool.query(
    "SELECT COALESCE(SUM(reading_kwh),0) AS total_kwh FROM energy_readings WHERE reading_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"
  );

  return {
    sensors_total: Number(statsRows?.[0]?.sensors_total || 0),
    sensors_active: Number(statsRows?.[0]?.sensors_active || 0),
    alerts_active: Number(alertRows?.[0]?.alerts_active || 0),
    total_kwh: Number(kwhRows?.[0]?.total_kwh || 0),
  };
}

async function queryActiveAlerts(limit = 5) {
  const [rows] = await pool.query(
    "SELECT a.id, a.alert_type, a.severity, a.message, a.created_at, b.name AS building, s.name AS sensor " +
      "FROM alerts a " +
      "LEFT JOIN buildings b ON b.id = a.building_id " +
      "LEFT JOIN sensors s ON s.id = a.sensor_id " +
      "WHERE a.status='active' " +
      "ORDER BY a.created_at DESC " +
      "LIMIT ?",
    [limit]
  );
  return rows;
}

function broadcast(obj) {
  const msg = JSON.stringify(obj);
  wss.clients.forEach((client) => {
    if (client.readyState === WebSocket.OPEN) {
      client.send(msg);
    }
  });
}

async function simulateReadings() {
  const conn = await pool.getConnection();
  try {
    const [sensors] = await conn.query(
      "SELECT s.id, s.building_id, s.threshold_kwh, s.status FROM sensors s"
    );

    const now = new Date();

    for (const s of sensors) {
      if (s.status !== 'active') continue;

      const base = 2.5;
      const spikeChance = 0.08;
      const spike = Math.random() < spikeChance;
      const reading = spike ? base + 8 + Math.random() * 6 : base + Math.random() * 6;
      const readingKwh = Number(reading.toFixed(2));

      await conn.query(
        'INSERT INTO energy_readings (sensor_id, reading_kwh, reading_at) VALUES (?,?,?)',
        [s.id, readingKwh, now]
      );

      if (readingKwh > Number(s.threshold_kwh)) {
        const [existing] = await conn.query(
          "SELECT id FROM alerts WHERE status='active' AND alert_type='threshold' AND sensor_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 60 MINUTE) LIMIT 1",
          [s.id]
        );

        if (!existing || existing.length === 0) {
          await conn.query(
            "INSERT INTO alerts (building_id, sensor_id, alert_type, severity, message, status, created_at) VALUES (?,?,?,?,?,'active',NOW())",
            [
              s.building_id,
              s.id,
              'threshold',
              'high',
              `Pemakaian ${readingKwh} kWh melebihi ambang batas ${Number(s.threshold_kwh).toFixed(2)} kWh.`,
            ]
          );
        }
      }
    }
  } finally {
    conn.release();
  }
}

wss.on('connection', async (ws) => {
  try {
    const stats = await queryStats();
    ws.send(JSON.stringify({ type: 'stats', ...stats }));
    const alerts = await queryActiveAlerts(5);
    ws.send(JSON.stringify({ type: 'alerts', alerts }));
    if (latestWeather) {
      ws.send(JSON.stringify({ type: 'weather', weather: latestWeather }));
    }
  } catch {
  }
});

app.get('/health', (_req, res) => {
  res.json({ ok: true });
});

app.get('/api/weather', (_req, res) => {
  res.json({ weather: latestWeather });
});

async function tick() {
  try {
    await simulateReadings();
    const stats = await queryStats();
    broadcast({ type: 'stats', ...stats });

    const alerts = await queryActiveAlerts(5);
    broadcast({ type: 'alerts', alerts });

    if (!latestWeather || (Date.now() - Date.parse(latestWeather.at)) > 10 * 60 * 1000) {
      await fetchWeather();
      if (latestWeather) {
        broadcast({ type: 'weather', weather: latestWeather });
      }
    }
  } catch {
  }
}

server.listen(PORT, async () => {
  await fetchWeather();
  setInterval(tick, 30 * 1000);
});
