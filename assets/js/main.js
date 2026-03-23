// ============================================================
// BITTWIZE - Main JavaScript
// ============================================================

// Sidebar toggle
function toggleSidebar() {
  document.querySelector('.sidebar')?.classList.toggle('open');
}

// Auto-close flash messages
document.addEventListener('DOMContentLoaded', function () {
  setTimeout(() => {
    document.querySelectorAll('.alert.auto-close').forEach(el => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .5s';
      setTimeout(() => el.remove(), 500);
    });
  }, 5000);

  // Copy buttons
  document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', function () {
      const text = this.dataset.copy;
      navigator.clipboard.writeText(text).then(() => {
        const icon = this.querySelector('i');
        if (icon) {
          icon.classList.replace('bi-copy', 'bi-check2');
          setTimeout(() => icon.classList.replace('bi-check2', 'bi-copy'), 1500);
        }
      });
    });
  });

  // Payment method selection
  document.querySelectorAll('.pay-method').forEach(card => {
    card.addEventListener('click', function () {
      document.querySelectorAll('.pay-method').forEach(c => c.classList.remove('selected'));
      this.classList.add('selected');
      const method = this.dataset.method;
      const input = document.querySelector('input[name="payment_method"]');
      if (input) input.value = method;
      // Show relevant wallet info
      document.querySelectorAll('.wallet-info').forEach(w => w.style.display = 'none');
      const target = document.querySelector('.wallet-info[data-method="' + method + '"]');
      if (target) target.style.display = 'block';
    });
  });

  // Modals
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', function () {
      const id = this.dataset.modal;
      document.getElementById(id)?.classList.add('show');
    });
  });
  document.querySelectorAll('.modal-close, [data-modal-close]').forEach(btn => {
    btn.addEventListener('click', function () {
      const overlay = this.closest('.modal-overlay');
      if (overlay) overlay.classList.remove('show');
    });
  });
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function (e) {
      if (e.target === this) this.classList.remove('show');
    });
  });

  // Form submit loader
  document.querySelectorAll('form[data-submit-btn]').forEach(form => {
    form.addEventListener('submit', function () {
      const btnId = this.dataset.submitBtn;
      const btn = document.getElementById(btnId);
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Processing...';
      }
    });
  });

  // Confirm actions
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm)) e.preventDefault();
    });
  });

  // Tooltips
  document.querySelectorAll('[data-tooltip]').forEach(el => {
    el.setAttribute('title', el.dataset.tooltip);
  });
});

// Modal openers
function openModal(id) {
  document.getElementById(id)?.classList.add('show');
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('show');
}

// Toast notification
function showToast(msg, type = 'info') {
  const colors = {
    success: '#4ade80', error: '#ef4444', warning: '#f59e0b', info: '#60a5fa'
  };
  const toast = document.createElement('div');
  toast.style.cssText = `
    position:fixed;bottom:24px;right:24px;z-index:9999;
    background:#0d1422;border:1px solid ${colors[type]};
    color:${colors[type]};padding:14px 20px;border-radius:12px;
    font-size:14px;font-weight:500;box-shadow:0 10px 40px rgba(0,0,0,.5);
    animation:slideIn .3s ease;max-width:360px;
  `;
  toast.textContent = msg;
  document.body.appendChild(toast);
  setTimeout(() => { toast.style.opacity='0'; toast.style.transition='opacity .5s'; setTimeout(()=>toast.remove(),500); }, 3500);
}

// Number counter animation
function animateCount(el) {
  const target = parseFloat(el.dataset.count);
  const duration = 1500;
  const start = Date.now();
  const prefix = el.dataset.prefix || '';
  const suffix = el.dataset.suffix || '';
  const decimals = el.dataset.decimals || 0;
  function update() {
    const elapsed = Date.now() - start;
    const progress = Math.min(elapsed / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);
    const current = target * ease;
    el.textContent = prefix + current.toFixed(decimals) + suffix;
    if (progress < 1) requestAnimationFrame(update);
  }
  requestAnimationFrame(update);
}

// Observe stats for animation
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      animateCount(e.target);
      observer.unobserve(e.target);
    }
  });
}, { threshold: .3 });
document.querySelectorAll('[data-count]').forEach(el => observer.observe(el));

// CSS for spinner
const style = document.createElement('style');
style.textContent = `
  .spinner {
    display:inline-block;width:16px;height:16px;border:2px solid rgba(255,255,255,.3);
    border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite;
  }
  @keyframes spin { to { transform:rotate(360deg); } }
  @keyframes slideIn { from { opacity:0;transform:translateX(100px); } to { opacity:1;transform:translateX(0); } }
`;
document.head.appendChild(style);
