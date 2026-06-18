<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CreditLink – Login</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0a0a0f;
    --surface: #12121a;
    --border: #1e1e2e;
    --accent: #6c63ff;
    --accent2: #ff6584;
    --text: #e8e8f0;
    --muted: #6b6b80;
    --success: #43e97b;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }
  /* animated grid background */
  body::before {
    content: '';
    position: fixed; inset: 0;
    background-image:
      linear-gradient(var(--border) 1px, transparent 1px),
      linear-gradient(90deg, var(--border) 1px, transparent 1px);
    background-size: 40px 40px;
    opacity: 0.5;
    pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed;
    width: 600px; height: 600px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(108,99,255,0.15) 0%, transparent 70%);
    top: -100px; right: -100px;
    pointer-events: none;
  }

  .login-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 48px 44px;
    width: 440px;
    position: relative;
    z-index: 1;
    box-shadow: 0 40px 80px rgba(0,0,0,0.5);
  }

  .logo {
    font-family: 'Syne', sans-serif;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -0.5px;
    margin-bottom: 6px;
  }
  .logo span { color: var(--accent); }
  .subtitle { color: var(--muted); font-size: 14px; margin-bottom: 36px; }

  /* Role tabs */
  .role-tabs {
    display: flex;
    background: var(--bg);
    border-radius: 10px;
    padding: 4px;
    margin-bottom: 28px;
    gap: 4px;
  }
  .role-tab {
    flex: 1;
    padding: 9px;
    border: none;
    background: transparent;
    color: var(--muted);
    border-radius: 7px;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    font-size: 13px;
    font-weight: 500;
    transition: all .2s;
  }
  .role-tab.active {
    background: var(--accent);
    color: #fff;
  }

  .form-group { margin-bottom: 18px; }
  label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 8px; letter-spacing: .5px; text-transform: uppercase; }
  input {
    width: 100%;
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 13px 16px;
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    font-size: 15px;
    outline: none;
    transition: border-color .2s;
  }
  input:focus { border-color: var(--accent); }

  .btn-login {
    width: 100%;
    padding: 14px;
    background: var(--accent);
    border: none;
    border-radius: 10px;
    color: #fff;
    font-family: 'Syne', sans-serif;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 8px;
    transition: opacity .2s, transform .15s;
  }
  .btn-login:hover { opacity: .9; transform: translateY(-1px); }
  .btn-login:active { transform: translateY(0); }

  .error-msg {
    background: rgba(255,101,132,.12);
    border: 1px solid rgba(255,101,132,.3);
    color: var(--accent2);
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 13px;
    margin-top: 16px;
    display: none;
  }
  .field-group { display: none; }
  .field-group.visible { display: block; }
</style>
</head>
<body>
<div class="login-card">
  <div class="logo">Safteey Credit<span>Link</span></div>
  <p class="subtitle">Scan. Shop. Settle later.</p>

  <div class="role-tabs">
    <button class="role-tab active" data-role="admin">Admin</button>
    <button class="role-tab" data-role="customer">Customer</button>
    <button class="role-tab" data-role="shop">Shop</button>
  </div>

  <div class="form-group field-group visible" id="field-email">
    <label>Email Address</label>
    <input type="email" id="email" placeholder="you@example.com" autocomplete="email">
  </div>

  <div class="form-group field-group" id="field-phone">
    <label>Phone Number</label>
    <input type="tel" id="phone" placeholder="07X XXX XXXX">
  </div>

  <div class="form-group">
    <label>Password</label>
    <input type="password" id="password" placeholder="••••••••" autocomplete="current-password">
  </div>

  <button class="btn-login" id="btnLogin">Sign In</button>
  <div class="error-msg" id="errorMsg"></div>
</div>

<script>
  let currentRole = 'admin';
  const tabs = document.querySelectorAll('.role-tab');
  const emailGroup = document.getElementById('field-email');
  const phoneGroup = document.getElementById('field-phone');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      currentRole = tab.dataset.role;

      if (currentRole === 'customer') {
        emailGroup.classList.remove('visible');
        phoneGroup.classList.add('visible');
      } else {
        emailGroup.classList.add('visible');
        phoneGroup.classList.remove('visible');
      }
      document.getElementById('errorMsg').style.display = 'none';
    });
  });

  document.getElementById('btnLogin').addEventListener('click', async () => {
    const btn = document.getElementById('btnLogin');
    const errDiv = document.getElementById('errorMsg');
    btn.textContent = 'Signing in…';
    btn.disabled = true;
    errDiv.style.display = 'none';

    const body = new FormData();
    body.append('role', currentRole);
    body.append('password', document.getElementById('password').value);
    if (currentRole === 'customer') {
      body.append('phone', document.getElementById('phone').value);
    } else {
      body.append('email', document.getElementById('email').value);
    }

    try {
      const res  = await fetch('php/login.php', { method: 'POST', body });
      const data = await res.json();
      if (data.success) {
        window.location.href = data.redirect;
      } else {
        errDiv.textContent = data.message;
        errDiv.style.display = 'block';
      }
    } catch (e) {
      errDiv.textContent = 'Server error. Please try again.';
      errDiv.style.display = 'block';
    }

    btn.textContent = 'Sign In';
    btn.disabled = false;
  });
</script>
</body>
</html>