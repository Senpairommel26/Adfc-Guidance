document.addEventListener('DOMContentLoaded', function() {
  const logoutButtons = document.querySelectorAll('.logout-btn');
  if (!logoutButtons.length) return;

  let modal = document.getElementById('logoutConfirmModal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'logoutConfirmModal';
    modal.className = 'modal';
    modal.style.display = 'none';
    modal.innerHTML = (
      '<div class="modal-content">' +
        '<div class="modal-header">' +
          '<h3>Confirm Logout</h3>' +
          '<span class="modal-close">&times;</span>' +
        '</div>' +
        '<div class="modal-body">' +
          '<p>Are you sure you want to log out of your counselor session?</p>' +
          '<div class="modal-actions">' +
            '<button type="button" id="logoutCancelBtn" class="btn btn-secondary">Cancel</button>' +
            '<button type="button" id="logoutConfirmBtn" class="btn btn-primary">Logout</button>' +
          '</div>' +
        '</div>' +
      '</div>'
    );
    document.body.appendChild(modal);
  }

  const closeBtn = modal.querySelector('.modal-close');
  const cancelBtn = document.getElementById('logoutCancelBtn');
  const confirmBtn = document.getElementById('logoutConfirmBtn');

  const fallbackHref = '../../login/logout.php';
  let targetHref = fallbackHref;

  function openLogoutModal(event) {
    event.preventDefault();
    const link = event.currentTarget;
    const href = link.getAttribute('href') || link.getAttribute('data-logout-href');
    targetHref = href || fallbackHref;

    modal.style.display = 'block';
    document.body.classList.add('modal-open');
  }

  function closeLogoutModal() {
    modal.style.display = 'none';
    document.body.classList.remove('modal-open');
  }

  logoutButtons.forEach(function (btn) {
    btn.addEventListener('click', openLogoutModal);
  });

  if (closeBtn) closeBtn.addEventListener('click', function(e) { e.preventDefault(); closeLogoutModal(); });
  if (cancelBtn) cancelBtn.addEventListener('click', function(e) { e.preventDefault(); closeLogoutModal(); });
  if (confirmBtn) confirmBtn.addEventListener('click', function(e) { e.preventDefault(); window.location.href = targetHref || fallbackHref; });

  window.addEventListener('click', function (e) {
    if (e.target === modal) closeLogoutModal();
  });
});
