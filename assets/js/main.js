/* assets/js/main.js */

// ── Modal toggle ──────────────────────────────────────────
function toggleModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.toggle('hidden');
  if (!el.classList.contains('hidden')) {
    // Trap focus on first input
    const first = el.querySelector('input, select, textarea');
    if (first) setTimeout(() => first.focus(), 50);
  }
}

// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.add('hidden');
  }
});

// Close modal on Escape key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay:not(.hidden)')
      .forEach(m => m.classList.add('hidden'));
  }
});

// ── Edit Task Modal ───────────────────────────────────────
function openEditModal(task) {
  document.getElementById('edit_task_id').value      = task.id;
  document.getElementById('edit_title').value        = task.title;
  document.getElementById('edit_description').value  = task.description || '';
  document.getElementById('edit_due_date').value     = task.due_date    || '';
  setSelectValue('edit_priority',    task.priority);
  setSelectValue('edit_status',      task.status);
  setSelectValue('edit_assigned_to', task.assigned_to || '');
  toggleModal('editModal');
}

function setSelectValue(id, value) {
  const sel = document.getElementById(id);
  if (!sel) return;
  for (const opt of sel.options) {
    opt.selected = (opt.value == value);
  }
}

// ── Auto-dismiss alerts ───────────────────────────────────
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .4s';
    el.style.opacity    = '0';
    setTimeout(() => el.remove(), 400);
  }, 4000);
});
