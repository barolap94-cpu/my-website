// ── SIDEBAR ────────────────────────────────────────
function openSidebar() {
  document.getElementById('sidebar')?.classList.add('open');
  document.getElementById('sidebarOverlay')?.classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar')?.classList.remove('open');
  document.getElementById('sidebarOverlay')?.classList.remove('show');
  document.body.style.overflow = '';
}

// ── MODALS ─────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('show'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.remove('show'); document.body.style.overflow = ''; }
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-backdrop')) {
    e.target.classList.remove('show');
    document.body.style.overflow = '';
  }
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-backdrop.show').forEach(m => {
      m.classList.remove('show');
      document.body.style.overflow = '';
    });
  }
});

// ── TOAST ──────────────────────────────────────────
function toast(msg, type = 'success', duration = 3200) {
  document.getElementById('_toast')?.remove();
  const colors = {
    success: { bg:'#D1FAE5', text:'#065F46', border:'#A7F3D0', icon:'✓' },
    error:   { bg:'#FEE2E2', text:'#991B1B', border:'#FECACA', icon:'✕' },
    info:    { bg:'#DBEAFE', text:'#1E40AF', border:'#BFDBFE', icon:'ℹ' },
  };
  const c = colors[type] || colors.success;
  const el = document.createElement('div');
  el.id = '_toast';
  Object.assign(el.style, {
    position:'fixed', top:'20px', right:'20px', zIndex:'9999',
    background: c.bg, color: c.text, border: `1px solid ${c.border}`,
    borderRadius:'12px', padding:'13px 18px',
    boxShadow:'0 8px 30px rgba(0,0,0,.12)',
    display:'flex', alignItems:'center', gap:'10px',
    fontFamily:"'Plus Jakarta Sans',sans-serif", fontWeight:'700',
    fontSize:'.875rem', maxWidth:'360px',
    animation:'toastIn .3s cubic-bezier(.34,1.56,.64,1)',
  });
  el.innerHTML = `<span style="font-size:1.1rem">${c.icon}</span><span>${msg}</span>`;
  const style = document.getElementById('_toastStyle') || (() => {
    const s = document.createElement('style');
    s.id = '_toastStyle';
    s.textContent = `@keyframes toastIn{from{transform:translateX(110%);opacity:0}to{transform:translateX(0);opacity:1}}`;
    document.head.appendChild(s);
    return s;
  })();
  document.body.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .28s'; setTimeout(() => el.remove(), 280); }, duration);
}

// ── IMAGE PREVIEW ──────────────────────────────────
function previewImage(input, previewId, zoneId) {
  const preview = document.getElementById(previewId);
  const zone    = document.getElementById(zoneId);
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      if (preview) { preview.src = e.target.result; preview.style.display = 'block'; }
      if (zone) zone.classList.add('has-preview');
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// ── CONFIRM ────────────────────────────────────────
function confirmAction(msg, onConfirm) {
  document.getElementById('confirmMsg').textContent = msg;
  document.getElementById('confirmOkBtn').onclick = () => { closeModal('confirmModal'); onConfirm(); };
  openModal('confirmModal');
}

// ── CURRENCY ───────────────────────────────────────
function formatCurrency(n) {
  return '₱' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// ── PRINT ──────────────────────────────────────────
function printReceipt() { window.print(); }