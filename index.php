<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
$username    = $_SESSION['username'] ?? 'anon';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Meowdy Place</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Location-based ephemeral civic grid chat">
  <meta name="author" content="Steve">
  <meta name="theme-color" content="#ff00aa">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="icon" href="icons/icon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" href="icons/icon-192.png">
  <link rel="stylesheet" href="styles.css" />
  <script>window.process = { env: { NODE_ENV: 'production' } };</script>
  <script type="importmap">
    {
      "imports": {
        "@googlemaps/js-api-loader": "./node_modules/@googlemaps/js-api-loader/dist/index.js"
      }
    }
  </script>
</head>
<body>
<header>
  🎨 Meowdy Place
  <div style="font-size: 0.85rem; color: #aaa; margin-top: 0.25rem;">
    Logged in as: <strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong>
    <?php if ($is_logged_in): ?>
      | <a href="api/channels.php" style="color: #f0a;">Channels</a>
      | <a href="api/set_meta.php" style="color: #f0a;">Profile</a>
      | <a href="logout.php" style="color: #f0a;">Logout</a>
    <?php else: ?>
      | <a href="api/channels.php" style="color: #f0a;">Channels</a>
      | <a href="login.php" style="color: #f0a;">Login or Create Account</a>
    <?php endif; ?>
    <button type="button" id="installBtn" hidden style="margin-left: 0.5rem; padding: 0.25rem 0.6rem; font-size: 0.8rem;">Install App</button>
  </div>
</header>

<div id="offlineBanner" role="status" hidden style="background: #5c1a3a; color: #fff; text-align: center; padding: 0.5rem; font-size: 0.9rem;">
  📡 You're offline. Messages will resume when your connection returns.
</div>

<main class="workspace-grid">
  <!-- geoStamp: lat/lon + Plus Code -->
  <div id="geoStamp"
       style="position: fixed; bottom: 0.5rem; right: 0.5rem;
              font-size: 0.75rem; color: #888; background: rgba(17,17,17,0.85);
              padding: 0.2rem 0.45rem; border-radius: 4px; z-index: 10;">
  </div>

  <div class="chat-column">
    <h2 id="zone-banner">🔄 Locating your civic grid...</h2>

    <!-- On-Demand Real-Time Controls -->
    <section class="controls-bar" aria-label="Live update controls">
      <button type="button" id="refreshNowBtn">🔄 Refresh Now</button>
      <button type="button" id="refreshPoisBtn">📍 Refresh POIs</button>
      <label class="live-toggle">
        <input type="checkbox" id="liveAutoToggle">
        ⚡ Live Auto-Refresh (15s)
      </label>
      <div id="lastUpdated" class="last-updated">Not yet updated</div>
    </section>

    <form id="graffitiForm">
      <label for="content">Leave your mark:</label><br>
      <textarea id="content" name="content" placeholder="What's on your mind?" required></textarea><br>

      <label for="channelSelect">Channel:</label>
      <select id="channelSelect" name="channel_id">
        <option value="">Loading channels...</option>
      </select>

      <?php if ($is_logged_in): ?>
        <label for="newChannel">Create a new channel:</label><br>
        <input type="text" id="newChannel" placeholder="e.g. SkateParkCrew"><br>
        <button type="button" id="createChannelBtn">Create Channel</button>
      <?php endif; ?>

      <button type="submit">Post</button>

      <div style="text-align:center; margin-top:1rem;">
        <label>Font size:</label>
        <button type="button" id="fontSmallBtn">Small</button>
        <button type="button" id="fontLargeBtn">Large</button>
      </div>

      <div id="locationStatus" style="margin-top:0.5rem; color:#aaa;"></div>
    </form>

    <div id="messages">
      <h3>📜 Messages</h3>
      <div id="messageList">Loading...</div>
    </div>
  </div>

  <!-- Right Sidebar on Laptop: Simplistic Map + POI List -->
  <aside class="poi-sidebar" aria-label="Nearby Map and Points of Interest">
    <section class="map-card">
      <div class="map-header">
        <h3>🗺️ Nearby Map &amp; POIs</h3>
      </div>
      <div id="mapsError" class="alert-banner" role="alert" hidden></div>
      <div id="map" aria-label="Simplistic neighborhood map"></div>
      <div class="poi-filters" role="group" aria-label="POI category filters">
        <button type="button" class="poi-filter-btn active" data-category="all">All</button>
        <button type="button" class="poi-filter-btn" data-category="food">Cafes &amp; Food</button>
        <button type="button" class="poi-filter-btn" data-category="parks">Parks</button>
        <button type="button" class="poi-filter-btn" data-category="transit">Transit</button>
      </div>
      <div id="poiList" class="poi-list">Tap "Refresh POIs" to discover nearby places.</div>
    </section>
  </aside>
</main>

<script type="module">
  import {
    initLiveMap,
    updateUserPosition,
    getMapCenter,
    renderMessageMarkers,
    refreshNearbyPois
  } from './js/map.js';

  const isLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;
  let currentLat = null;
  let currentLon = null;
  let activePoiCategory = 'all';
  let liveIntervalId = null;

  function setFontSize(size) {
    document.documentElement.style.fontSize = size === 'small' ? '14px' : '18px';
  }
  document.getElementById('fontSmallBtn').addEventListener('click', () => setFontSize('small'));
  document.getElementById('fontLargeBtn').addEventListener('click', () => setFontSize('large'));

  function setLastUpdated(label = 'Updated') {
    const el = document.getElementById('lastUpdated');
    if (el) {
      el.textContent = `${label}: ${new Date().toLocaleTimeString()}`;
    }
  }

  async function getLocation(forceRefresh = false) {
    if (!forceRefresh && currentLat !== null && currentLon !== null) {
      return { lat: currentLat, lon: currentLon };
    }

    if (!navigator.geolocation) {
      document.getElementById('zone-banner').textContent = '🛑 Geolocation is not supported by your browser.';
      return null;
    }

    return new Promise(resolve => {
      navigator.geolocation.getCurrentPosition(
        pos => {
          currentLat = pos.coords.latitude;
          currentLon = pos.coords.longitude;
          resolve({ lat: currentLat, lon: currentLon });
        },
        () => {
          document.getElementById('zone-banner').textContent = '🛑 Location access denied.';
          resolve(null);
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });
  }

  async function fetchPlusCode(lat, lon) {
    try {
      const res = await fetch(`api/pluscode.php?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`);
      const json = await res.json();
      return (json.status === 'success' || json.status === 'cached') ? json.plus_code : null;
    } catch {
      return null;
    }
  }

  async function updateGeoStamp(forceRefresh = false) {
    const coords = await getLocation(forceRefresh);
    if (!coords) return;
    const code = await fetchPlusCode(coords.lat, coords.lon);
    document.getElementById('geoStamp').textContent =
      `📍 ${coords.lat.toFixed(5)}, ${coords.lon.toFixed(5)} | ➕ ${code || '…'}`;
  }

  async function getZoneName(forceRefresh = false) {
    const coords = await getLocation(forceRefresh);
    if (!coords) return 'Unknown';

    try {
      const res = await fetch(`api/nominatim.php?lat=${encodeURIComponent(coords.lat)}&lon=${encodeURIComponent(coords.lon)}`);
      const data = await res.json();
      if (data.status === 'success') {
        const name = data.full || data.neighborhood || data.zip || 'Unknown';
        document.getElementById('zone-banner').textContent = `🟢 Welcome to ${name}`;
        return name;
      }
    } catch {}

    const fallback = `Grid-${coords.lat.toFixed(5)}-${coords.lon.toFixed(5)}`;
    document.getElementById('zone-banner').textContent = `🟢 Welcome to ${fallback}`;
    return fallback;
  }

  async function loadChannels() {
    const select = document.getElementById('channelSelect');
    const prevValue = select.value;
    select.innerHTML = '';

    const zoneName = await getZoneName();
    select.add(new Option(`${zoneName} (local grid)`, ''));

    if (isLoggedIn) {
      try {
        const res = await fetch('api/get_user_channels.php');
        const json = await res.json();
        if (json.status === 'success') {
          json.channels.forEach(ch => {
            select.add(new Option(ch.name, ch.id));
          });
        }
      } catch {}
    }

    if (prevValue) {
      select.value = prevValue;
    }
  }

  async function loadMessages(forceLocation = false) {
    const coords = await getLocation(forceLocation);
    const list = document.getElementById('messageList');
    if (!coords) {
      list.textContent = 'Enable location access to see nearby messages.';
      return;
    }

    const selectedChannel = document.getElementById('channelSelect').value;
    const params = new URLSearchParams({
      latitude: coords.lat,
      longitude: coords.lon
    });
    if (selectedChannel) {
      params.set('channel_id', selectedChannel);
    }

    try {
      const res = await fetch(`api/get_messages.php?${params.toString()}`);
      const json = await res.json();
      list.textContent = '';

      if (json.status === 'success' && json.messages.length) {
        renderMessageMarkers(json.messages);
        json.messages.forEach(msg => {
          const div = document.createElement('div');
          div.className = 'message';

          const body = document.createElement('div');
          body.textContent = msg.content;

          const meta = document.createElement('div');
          meta.className = 'meta';
          const expires = msg.expires_at ? new Date(msg.expires_at).toLocaleTimeString() : '—';
          meta.textContent = `🕒 ${expires} | 👤 ${msg.username || 'anon'}`;

          div.appendChild(body);
          div.appendChild(meta);
          list.appendChild(div);
        });
      } else {
        renderMessageMarkers([]);
        const p = document.createElement('p');
        p.textContent = json.message || 'No messages yet.';
        list.appendChild(p);
      }
      setLastUpdated('Messages updated');
    } catch {
      list.textContent = 'Error loading messages.';
    }
  }

  // On-demand full refresh button (GPS + zone + Plus Code + messages + map position)
  const refreshNowBtn = document.getElementById('refreshNowBtn');
  refreshNowBtn.addEventListener('click', async () => {
    refreshNowBtn.disabled = true;
    refreshNowBtn.textContent = '⏳ Refreshing...';
    try {
      const coords = await getLocation(true);
      if (coords) {
        await initLiveMap({ lat: coords.lat, lng: coords.lon });
        updateUserPosition({ lat: coords.lat, lng: coords.lon });
        await Promise.all([
          getZoneName(false),
          updateGeoStamp(false),
          loadMessages(false)
        ]);
        setLastUpdated('Refreshed');
      }
    } finally {
      refreshNowBtn.disabled = false;
      refreshNowBtn.textContent = '🔄 Refresh Now';
    }
  });

  // On-demand POI refresh button (never polled on a timer)
  const refreshPoisBtn = document.getElementById('refreshPoisBtn');
  async function handleRefreshPois(force = true) {
    const coords = await getLocation(false);
    if (!coords) return;
    refreshPoisBtn.disabled = true;
    refreshPoisBtn.textContent = '⏳ Loading POIs...';
    try {
      const center = getMapCenter({ lat: coords.lat, lng: coords.lon });
      await refreshNearbyPois(center, activePoiCategory, { force });
      setLastUpdated('POIs updated');
    } finally {
      refreshPoisBtn.disabled = false;
      refreshPoisBtn.textContent = '📍 Refresh POIs';
    }
  }
  refreshPoisBtn.addEventListener('click', () => handleRefreshPois(true));

  // POI category filter buttons (on-demand)
  document.querySelectorAll('.poi-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.poi-filter-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activePoiCategory = btn.dataset.category || 'all';
      handleRefreshPois(true);
    });
  });

  // Optional live auto-refresh toggle (messages only; off by default)
  const liveAutoToggle = document.getElementById('liveAutoToggle');
  liveAutoToggle.addEventListener('change', () => {
    if (liveIntervalId) {
      clearInterval(liveIntervalId);
      liveIntervalId = null;
    }
    if (liveAutoToggle.checked) {
      loadMessages(false);
      liveIntervalId = setInterval(() => {
        if (navigator.onLine) {
          loadMessages(false);
        }
      }, 15_000);
    }
  });

  document.getElementById('channelSelect').addEventListener('change', () => loadMessages(false));

  document.getElementById('graffitiForm').addEventListener('submit', async e => {
    e.preventDefault();
    const content = document.getElementById('content').value.trim();
    if (!content) return;

    const coords = await getLocation(false);
    if (!coords) {
      alert('Location is required to post.');
      return;
    }

    const channel = document.getElementById('channelSelect').value;
    const payload = {
      content,
      latitude: coords.lat,
      longitude: coords.lon
    };
    if (channel) payload.channel_id = parseInt(channel, 10);

    try {
      const res = await fetch('api/post_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const json = await res.json();
      if (json.status === 'success') {
        document.getElementById('content').value = '';
        await loadMessages(false);
      } else {
        alert(json.message || 'Failed to post.');
      }
    } catch {
      alert('Network error.');
    }
  });

  const createChannelBtn = document.getElementById('createChannelBtn');
  if (createChannelBtn) {
    createChannelBtn.addEventListener('click', async () => {
      const name = document.getElementById('newChannel').value.trim();
      if (!name) return alert('Enter a channel name.');

      try {
        const res = await fetch('api/create_channel.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name, is_public: true, requires_auth: false })
        });

        const json = await res.json();
        if (json.status === 'success') {
          alert('Channel created!');
          document.getElementById('newChannel').value = '';
          loadChannels();
        } else {
          alert(json.message || 'Failed to create channel.');
        }
      } catch (err) {
        console.error('Create channel error:', err);
        alert('Network error: ' + err.message);
      }
    });
  }

  // PWA: Service Worker registration
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('./sw.js').catch(err => {
        console.warn('Service worker registration failed:', err);
      });
    });
  }

  // PWA: Install prompt button
  let deferredInstallPrompt = null;
  const installBtn = document.getElementById('installBtn');
  window.addEventListener('beforeinstallprompt', e => {
    e.preventDefault();
    deferredInstallPrompt = e;
    installBtn.hidden = false;
  });
  installBtn.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    installBtn.hidden = true;
  });
  window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    installBtn.hidden = true;
  });

  // PWA: Offline banner
  const offlineBanner = document.getElementById('offlineBanner');
  function syncOnlineStatus() {
    offlineBanner.hidden = navigator.onLine;
  }
  window.addEventListener('online', () => {
    syncOnlineStatus();
    loadMessages(false);
  });
  window.addEventListener('offline', syncOnlineStatus);
  syncOnlineStatus();

  // Initial load
  (async function init() {
    const coords = await getLocation(true);
    await loadChannels();
    await loadMessages(false);
    await updateGeoStamp(false);

    if (coords) {
      const mapReady = await initLiveMap({ lat: coords.lat, lng: coords.lon });
      if (mapReady) {
        await handleRefreshPois(false);
      }
    }
  })();
</script>
</body>
</html>
