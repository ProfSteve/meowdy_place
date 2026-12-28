<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login – Meowdy Place</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ff00aa">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="apple-touch-icon" href="icons/icon-192.png">
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header>
    🎨 Meowdy Place
    <div style="font-size: 0.85rem; color: #aaa; margin-top: 0.25rem;">
      <a href="index.php" style="color: #f0a;">Back to Grid</a>
    </div>
  </header>

  <main>
    <h2>Login</h2>
    <form id="loginForm">
      <input type="text" name="username" placeholder="Username" required autocomplete="username">
      <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
      <button type="submit">Login</button>
      <div id="loginStatus" style="margin-top: 0.75rem; font-weight: bold;"></div>
    </form>

    <h2>Create Account</h2>
    <form id="signupForm">
      <input type="text" name="username" placeholder="Login Username" required autocomplete="username">
      <input type="text" name="displayNamePublic" placeholder="Public Posting Name" required>
      <input type="text" name="displayNamePrivate" placeholder="Private Group Name (optional)">
      <input type="email" name="email" placeholder="Email" required autocomplete="email">
      <input type="password" name="password" placeholder="Password (min 8 chars)" required minlength="8" autocomplete="new-password">
      <button type="submit">Sign Up</button>
      <div id="signupStatus" style="margin-top: 0.75rem; font-weight: bold;"></div>
    </form>
  </main>

  <script>
    document.getElementById('loginForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      const form = e.target;
      const statusDiv = document.getElementById('loginStatus');

      try {
        const response = await fetch('api/user_auth.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'login',
            username: form.username.value,
            password: form.password.value
          })
        });

        const result = await response.json();
        if (result.status === 'success') {
          statusDiv.textContent = '✅ ' + result.message;
          window.location.href = 'index.php';
        } else {
          statusDiv.textContent = '❌ ' + result.message;
        }
      } catch (err) {
        console.error('Login error:', err);
        statusDiv.textContent = '❌ Network or server error.';
      }
    });

    document.getElementById('signupForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      const form = e.target;
      const statusDiv = document.getElementById('signupStatus');

      try {
        const response = await fetch('api/user_auth.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'register',
            username: form.username.value,
            displayNamePublic: form.displayNamePublic.value,
            displayNamePrivate: form.displayNamePrivate.value,
            email: form.email.value,
            password: form.password.value
          })
        });

        const result = await response.json();
        if (result.status === 'success') {
          statusDiv.textContent = '✅ ' + result.message;
          window.location.href = 'index.php';
        } else {
          statusDiv.textContent = '❌ ' + result.message;
        }
      } catch (err) {
        console.error('Signup error:', err);
        statusDiv.textContent = '❌ Network or server error.';
      }
    });
  </script>
</body>
</html>