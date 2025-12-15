(function () {
  const wsUrl = window.EMS_WS_URL || 'ws://localhost:3001';

  const elTotalKwh = document.getElementById('statTotalKwh');
  const elCost = document.getElementById('statCost');
  const elSensorsActive = document.getElementById('statSensorsActive');
  const elSensorsTotal = document.getElementById('statSensorsTotal');
  const elAlerts = document.getElementById('statAlerts');
  const elWsStatus = document.getElementById('wsStatus');
  const elAlertsList = document.getElementById('alertsList');
  const elRecoList = document.getElementById('recoList');
  const elRange = document.getElementById('rangeSelect');

  const trendCtx = document.getElementById('chartTrend');
  const buildingCtx = document.getElementById('chartBuilding');

  const trendChart = new Chart(trendCtx, {
    type: 'line',
    data: { labels: [], datasets: [{ label: 'kWh', data: [], borderColor: '#2d7dd2', backgroundColor: 'rgba(45,125,210,.12)', tension: .25, fill: true }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });

  const buildingChart = new Chart(buildingCtx, {
    type: 'bar',
    data: { labels: [], datasets: [{ label: 'kWh', data: [], backgroundColor: 'rgba(31,78,121,.85)' }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
  });

  function formatIdr(n) {
    try {
      return new Intl.NumberFormat('id-ID').format(n);
    } catch {
      return String(n);
    }
  }

  function renderAlerts(alerts) {
    elAlertsList.innerHTML = '';
    if (!alerts || alerts.length === 0) {
      elAlertsList.innerHTML = '<div class="text-muted">Tidak ada alert aktif.</div>';
      return;
    }

    for (const a of alerts) {
      const div = document.createElement('div');
      div.className = `ems-alert ${a.severity || 'medium'}`;
      div.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div>
            <div class="fw-semibold">${(a.alert_type || '').toUpperCase()}</div>
            <div class="text-muted small">${a.building || '-'} • ${a.sensor || '-'}</div>
          </div>
          <span class="badge text-bg-secondary">${a.created_at || ''}</span>
        </div>
        <div class="mt-2">${a.message || ''}</div>
      `;
      elAlertsList.appendChild(div);
    }
  }

  function renderRecommendations(items) {
    elRecoList.innerHTML = '';
    if (!items || items.length === 0) {
      elRecoList.innerHTML = '<div class="text-muted">Tidak ada rekomendasi.</div>';
      return;
    }

    for (const r of items) {
      const div = document.createElement('div');
      div.className = 'ems-reco';
      const badgeClass = r.priority === 'high' ? 'danger' : (r.priority === 'medium' ? 'warning' : 'info');
      div.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div>
            <div class="fw-semibold">${r.title || ''}</div>
            <div class="text-muted small">${r.building || 'Semua gedung'}</div>
          </div>
          <span class="badge text-bg-${badgeClass}">${(r.priority || '').toUpperCase()}</span>
        </div>
        <div class="mt-2">${r.message || ''}</div>
      `;
      elRecoList.appendChild(div);
    }
  }

  async function loadDashboard(range) {
    const res = await fetch(`api/dashboard.php?range=${encodeURIComponent(range)}`, { credentials: 'same-origin' });
    if (!res.ok) {
      throw new Error('Failed to load dashboard');
    }
    const data = await res.json();

    elTotalKwh.textContent = (data.stats?.total_kwh ?? 0).toFixed(2);
    elCost.textContent = 'Rp ' + formatIdr(data.stats?.estimated_cost_idr ?? 0);
    elSensorsActive.textContent = data.stats?.sensors_active ?? 0;
    elSensorsTotal.textContent = data.stats?.sensors_total ?? 0;
    elAlerts.textContent = data.stats?.alerts_active ?? 0;

    trendChart.data.labels = data.charts?.trend?.labels ?? [];
    trendChart.data.datasets[0].data = data.charts?.trend?.values ?? [];
    trendChart.update();

    buildingChart.data.labels = data.charts?.by_building?.labels ?? [];
    buildingChart.data.datasets[0].data = data.charts?.by_building?.values ?? [];
    buildingChart.update();

    renderAlerts(data.alerts);
    renderRecommendations(data.recommendations);
  }

  function connectWs() {
    let ws;
    try {
      ws = new WebSocket(wsUrl);
    } catch {
      return;
    }

    ws.addEventListener('open', () => {
      elWsStatus.textContent = 'WS: connected';
      elWsStatus.className = 'badge text-bg-success';
    });

    ws.addEventListener('close', () => {
      elWsStatus.textContent = 'WS: disconnected';
      elWsStatus.className = 'badge text-bg-secondary';
      setTimeout(connectWs, 3000);
    });

    ws.addEventListener('error', () => {
      elWsStatus.textContent = 'WS: error';
      elWsStatus.className = 'badge text-bg-danger';
    });

    ws.addEventListener('message', (ev) => {
      let payload;
      try {
        payload = JSON.parse(ev.data);
      } catch {
        return;
      }

      if (payload.type === 'stats') {
        if (typeof payload.total_kwh === 'number') elTotalKwh.textContent = payload.total_kwh.toFixed(2);
        if (typeof payload.alerts_active === 'number') elAlerts.textContent = payload.alerts_active;
        if (typeof payload.sensors_active === 'number') elSensorsActive.textContent = payload.sensors_active;
        if (typeof payload.sensors_total === 'number') elSensorsTotal.textContent = payload.sensors_total;
      }

      if (payload.type === 'alerts' && Array.isArray(payload.alerts)) {
        renderAlerts(payload.alerts);
      }
    });
  }

  if (elRange) {
    elRange.addEventListener('change', async () => {
      try {
        await loadDashboard(elRange.value);
      } catch {
      }
    });
  }

  loadDashboard(elRange ? elRange.value : '7d').catch(() => {});
  connectWs();
})();
