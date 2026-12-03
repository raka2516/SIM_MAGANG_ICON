// =============================================
// SIM-MAGANG ICON+ — Main JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', () => {
  initScrollAnimations();
  initDropdowns();
  initNotificationPanel();
  initModals();
  initPasswordToggles();
  initNumberCounters();
  initNavbarScroll();
});

// ---- Scroll Animations (IntersectionObserver) ----
function initScrollAnimations() {
  const els = document.querySelectorAll('.fade-in, .slide-up');
  if (!els.length) return;
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
  els.forEach(el => observer.observe(el));
}

// ---- Dropdowns ----
function initDropdowns() {
  document.querySelectorAll('[data-dropdown-trigger]').forEach(trigger => {
    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const dropdown = trigger.closest('.dropdown');
      document.querySelectorAll('.dropdown.active').forEach(d => {
        if (d !== dropdown) d.classList.remove('active');
      });
      dropdown.classList.toggle('active');
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown.active').forEach(d => d.classList.remove('active'));
  });
}

// ---- Notification Panel ----
function initNotificationPanel() {
  const btn = document.getElementById('notif-btn');
  const panel = document.getElementById('notif-panel');
  if (!btn || !panel) return;

  const apiUrl = panel.dataset.apiUrl || '../api/notifications.php';

  function clearUnreadBadge() {
    document.querySelectorAll('#notif-count, .notif-count').forEach(el => el.remove());
  }

  function showEmptyState() {
    const body = document.getElementById('notif-panel-body') || panel.querySelector('.notif-panel-body');
    if (body) body.innerHTML = '<div class="notif-empty">🔕 Tidak ada notifikasi baru</div>';
    const markBtn = document.getElementById('notif-mark-read');
    if (markBtn) markBtn.remove();
    clearUnreadBadge();
  }

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.toggle('active');
  });

  panel.addEventListener('click', async (e) => {
    e.stopPropagation();

    const markAllBtn = e.target.closest('#notif-mark-read');
    if (markAllBtn) {
      markAllBtn.disabled = true;
      try {
        const res = await fetch(`${apiUrl}?action=mark_read`, {
          method: 'POST',
          credentials: 'same-origin'
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showEmptyState();
          showToast('Semua notifikasi ditandai sudah dibaca', 'success');
        } else {
          markAllBtn.disabled = false;
          showToast(data.message || 'Gagal menandai notifikasi', 'danger');
        }
      } catch {
        markAllBtn.disabled = false;
        showToast('Terjadi kesalahan jaringan', 'danger');
      }
      return;
    }

    const item = e.target.closest('.notif-item[data-notif-id]');
    if (item && !item.dataset.loading) {
      const id = item.dataset.notifId;
      item.dataset.loading = '1';
      try {
        const res = await fetch(`${apiUrl}?action=mark_one&id=${encodeURIComponent(id)}`, {
          method: 'POST',
          credentials: 'same-origin'
        });
        const data = await res.json();
        if (res.ok && data.success) {
          item.remove();
          const body = document.getElementById('notif-panel-body') || panel.querySelector('.notif-panel-body');
          const remainingDom = body ? body.querySelectorAll('.notif-item').length : 0;
          const remaining = typeof data.unread_count === 'number' ? data.unread_count : remainingDom;

          if (remaining <= 0 || remainingDom === 0) {
            showEmptyState();
          } else {
            document.querySelectorAll('#notif-count, .notif-count').forEach(el => {
              el.textContent = remaining;
            });
          }
        } else {
          delete item.dataset.loading;
          showToast(data.message || 'Gagal menandai notifikasi', 'danger');
        }
      } catch {
        delete item.dataset.loading;
        showToast('Terjadi kesalahan jaringan', 'danger');
      }
    }
  });

  document.addEventListener('click', (e) => {
    if (!panel.contains(e.target) && e.target !== btn) {
      panel.classList.remove('active');
    }
  });
}

// ---- Modals ----
function initModals() {
  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
      const modalId = btn.getAttribute('data-modal-close');
      closeModal(modalId);
    });
  });
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.add('active');
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.remove('active');
}

// ---- Password Toggle ----
function initPasswordToggles() {
  document.querySelectorAll('.auth-input-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      if (input) {
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.textContent = input.type === 'password' ? '👁' : '🙈';
      }
    });
  });
}

// ---- Number Counter Animation ----
function initNumberCounters() {
  const counters = document.querySelectorAll('[data-animate]');
  if (!counters.length) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target);
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });

  counters.forEach(el => observer.observe(el));
}

function animateCounter(el) {
  const target = parseInt(el.textContent) || 0;
  if (target === 0) return;
  const duration = 1200;
  const start = performance.now();

  function tick(now) {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.round(target * ease);
    if (progress < 1) requestAnimationFrame(tick);
    else el.textContent = target;
  }
  el.textContent = '0';
  requestAnimationFrame(tick);
}

// ---- Navbar Scroll Effect ----
function initNavbarScroll() {
  const navbar = document.getElementById('navbar');
  if (!navbar) return;
  window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
  });
}

// ---- Toast Notification ----
function showToast(message, type = 'info', duration = 4000) {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const icons = { success: '✓', danger: '✕', warning: '⚠', info: 'ℹ' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<span style="font-size:16px;">${icons[type] || 'ℹ'}</span><span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(30px)';
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ---- Hamburger Menu ----
document.addEventListener('click', (e) => {
  if (e.target.closest('.hamburger')) {
    const nav = document.querySelector('.navbar-nav');
    const actions = document.querySelector('.navbar-actions');
    if (nav) nav.style.display = nav.style.display === 'flex' ? 'none' : 'flex';
    if (actions) actions.style.display = actions.style.display === 'flex' ? 'none' : 'flex';
  }
});
