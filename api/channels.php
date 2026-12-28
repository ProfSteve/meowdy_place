<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? 'anon';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Channels – Meowdy Place</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ff00aa">
  <link rel="manifest" href="../manifest.webmanifest">
  <link rel="apple-touch-icon" href="../icons/icon-192.png">
  <link rel="stylesheet" href="../styles.css">
  <style>
    .channel { background: #1e1e1e; padding: 1rem; margin-bottom: 1rem; border-left: 4px solid #f0a; border-radius: 6px; }
  </style>
</head>
<body>
  <header>
    📡 Join a Channel
    <div style="font-size: 0.85rem; color: #aaa;">
      Logged in as: <strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong>
      | <a href="../index.php" style="color: #f0a;">Back to Grid</a>
    </div>
  </header>
  <main>
    <div id="channelList">Loading...</div>
  </main>

  <script>
    const isLoggedIn = <?= $is_logged_in ? 'true' : 'false' ?>;

    async function loadChannels() {
      const list = document.getElementById('channelList');
      try {
        const res = await fetch('get_public_channels.php');
        const data = await res.json();
        list.textContent = '';

        if (data.status === 'success' && data.channels.length > 0) {
          data.channels.forEach(ch => {
            const div = document.createElement('div');
            div.className = 'channel';

            const title = document.createElement('strong');
            title.textContent = ch.name;
            div.appendChild(title);
            div.appendChild(document.createElement('br'));

            const badge = document.createElement('span');
            badge.textContent = (ch.requires_auth === true || ch.requires_auth === 't')
              ? '🔒 Auth required'
              : '🌐 Public';
            div.appendChild(badge);
            div.appendChild(document.createElement('br'));

            if (isLoggedIn) {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.textContent = 'Join';
              btn.addEventListener('click', () => joinChannel(ch.id));
              div.appendChild(btn);
            } else {
              const em = document.createElement('em');
              em.textContent = 'Login to join';
              div.appendChild(em);
            }
            list.appendChild(div);
          });
        } else {
          list.textContent = 'No public channels yet.';
        }
      } catch {
        list.textContent = 'Error loading channels.';
      }
    }

    async function joinChannel(id) {
      const res = await fetch('join_channel.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ channel_id: id })
      });
      const data = await res.json();
      alert(data.message);
    }

    loadChannels();
  </script>
</body>
</html>