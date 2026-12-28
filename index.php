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
  <script>
    if (!navigator.geolocation) {
      alert("🛑 Geolocation is not supported by your browser.");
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

<main>
  <!-- geoStamp: lat/lon + Plus Code -->
  <div id="geoStamp"
       style="position: fixed; bottom: 0.5rem; right: 0.5rem;
              font-size: 0.75rem; color: #888;">
  </div>

  <h2 id="zone-banner">🔄 Locating your civic grid...</h2>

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
      <button type="button" onclick="createChannel()">Create Channel</button>
    <?php endif; ?>

    <button type="submit">Post</button>

    <div style="text-align:center; margin-top:1rem;">
      <label>Font size:</label>
      <button type="button" onclick="setFontSize('small')">Small</button>
      <button type="button" onclick="setFontSize('large')">Large</button>
    </div>

    <div id="locationStatus" style="margin-top:0.5rem; color:#aaa;"></div>
  </form>

  <div id="messages">
    <h3>📜 Messages</h3>
    <div id="messageList">Loading...</div>
  </div>
</main>

<script>
  function setFontSize(size) {
    document.documentElement.style.fontSize = size === 'small' ? '14px' : '18px';
  }

  let currentLat = null, currentLon = null;
  const isLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;

  async function getLocation(forceRefresh = false) {
    if (!forceRefresh && currentLat !== null && currentLon !== null) {
      return { lat: currentLat, lon: currentLon };
    }

    if (!navigator.geolocation) {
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
          document.getElementById('zone-banner').textContent =
            '🛑 Location access denied.';
          resolve(null);
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });
  }

  async function fetchPlusCode(lat, lon) {
    try {
      const res  = await fetch(`api/pluscode.php?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`);
      const json = await res.json();
      return (json.status === 'success' || json.status === 'cached')
        ? json.plus_code
        : null;
    } catch {
      return null;
    }
  }

  async function updateGeoStamp() {
    const coords = await getLocation();
    if (!coords) return;
    const code = await fetchPlusCode(coords.lat, coords.lon);
    document.getElementById('geoStamp').textContent =
      `📍 ${coords.lat.toFixed(5)}, ${coords.lon.toFixed(5)} | ➕ ${code || '…'}`;
  }

  async function getZoneName() {
    const coords = await getLocation();
    if (!coords) return 'Unknown';

    try {
      const res  = await fetch(`api/nominatim.php?lat=${encodeURIComponent(coords.lat)}&lon=${encodeURIComponent(coords.lon)}`);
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
    select.innerHTML = '';

    const zoneName = await getZoneName();
    select.add(new Option(`${zoneName} (local grid)`, ''));

    if (isLoggedIn) {
      try {
        const res  = await fetch('api/get_user_channels.php');
        const json = await res.json();
        if (json.status === 'success') {
          json.channels.forEach(ch => {
            select.add(new Option(ch.name, ch.id));
          });
        }
      } catch {}
    }
  }

  async function loadMessages() {
    const coords = await getLocation();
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
      const res  = await fetch(`api/get_messages.php?${params.toString()}`);
      const json = await res.json();
      list.textContent = '';

      if (json.status === 'success' && json.messages.length) {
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
        const p = document.createElement('p');
        p.textContent = json.message || 'No messages yet.';
        list.appendChild(p);
      }
    } catch {
      list.textContent = 'Error loading messages.';
    }
  }

  document.getElementById('channelSelect').addEventListener('change', loadMessages);

  document.getElementById('graffitiForm').addEventListener('submit', async e => {
    e.preventDefault();
    const content = document.getElementById('content').value.trim();
    if (!content) return;

    const coords = await getLocation();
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
      const res  = await fetch('api/post_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const json = await res.json();
      if (json.status === 'success') {
        document.getElementById('content').value = '';
        loadMessages();
      } else {
        alert(json.message || 'Failed to post.');
      }
    } catch {
      alert('Network error.');
    }
  });

  async function createChannel() {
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
    loadMessages();
  });
  window.addEventListener('offline', syncOnlineStatus);
  syncOnlineStatus();

  (async function init() {
    await loadChannels();
    await loadMessages();
    await updateGeoStamp();

    setInterval(() => {
      loadMessages();
      updateGeoStamp();
    }, 60_000);

    setInterval(getZoneName, 300_000);
  })();
</script>
</body>
</html>
