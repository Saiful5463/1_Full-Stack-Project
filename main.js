document.addEventListener('DOMContentLoaded', async () => {
  try {
    const r = await fetch('auth/me.php', { credentials: 'same-origin' });
    const j = await r.json();
    if (!j.ok) {
      // protect pages except login/signup
      if (!location.pathname.endsWith('/login.html')) {
        location.href = 'login.html?error=login_required';
      }
      return;
    }
    const who = document.getElementById('whoami');
    if (who) {
      who.textContent = j.user.name || j.user.email;
      who.classList.remove('hidden');
    }
    const out = document.getElementById('logout-link');
    if (out) out.classList.remove('hidden');
    window.__ME__ = j.user;
  } catch {
    // ignore
  }
});
