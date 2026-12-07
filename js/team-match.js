(() => {
  let dialog;
  let opener;
  function openMatch(trigger) {
    const content = trigger.querySelector('.team-match-content');
    if (!content) return;
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'team-match-dialog';
      dialog.setAttribute('aria-labelledby', 'team-dialog-title');
      document.body.append(dialog);
      dialog.addEventListener('click', event => {
        if (event.target === dialog || event.target.closest('[data-close-match]')) dialog.close();
      });
      dialog.addEventListener('close', () => { if (opener) opener.focus(); });
    }
    opener = trigger;
    dialog.replaceChildren();
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '\u00d7';
    close.setAttribute('aria-label', 'Fermer le d\u00e9tail du match');
    close.title = 'Fermer';
    close.dataset.closeMatch = '';
    close.className = 'team-dialog-close';
    const scrollArea = document.createElement('div');
    scrollArea.className = 'team-dialog-scroll';
    scrollArea.append(content.content.cloneNode(true));
    dialog.append(close, scrollArea);
    dialog.querySelector('h2').id = 'team-dialog-title';
    dialog.showModal();
  }
  document.addEventListener('click', event => {
    if (event.target.closest('a')) return;
    const trigger = event.target.closest('.team-match-trigger');
    if (trigger) { openMatch(trigger); return; }
    const row = event.target.closest('tr');
    const name = row && row.querySelector('[data-parcours]');
    if (name) window.location.href = name.dataset.parcours;
  });
  document.querySelectorAll('[data-parcours]').forEach(name => {
    const row = name.closest('tr');
    if (row) { row.style.cursor = 'pointer'; row.tabIndex = 0; }
  });
  document.addEventListener('keydown', event => {
    if (event.target.matches('tr') && (event.key === 'Enter' || event.key === ' ')) {
      const name = event.target.querySelector('[data-parcours]');
      if (name) { event.preventDefault(); window.location.href = name.dataset.parcours; return; }
    }
    if (!event.target.matches('.team-match-trigger')) return;
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      openMatch(event.target);
    }
  });
})();
