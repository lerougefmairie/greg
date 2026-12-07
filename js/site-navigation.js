(() => {
  const nav = document.querySelector('nav.navbar.navbar-default');
  if (!nav) return;
  const closeMenus = () => nav.querySelectorAll('.dropdown.open').forEach(item => {
    item.classList.remove('open');
    item.querySelector('.dropdown-toggle').setAttribute('aria-expanded', 'false');
  });
  document.addEventListener('click', event => {
    const toggle = event.target.closest('.navbar-toggle');
    if (toggle && nav.contains(toggle)) {
      event.preventDefault(); event.stopImmediatePropagation();
      const open = nav.querySelector('.navbar-collapse').classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
      return;
    }
    const dropdown = event.target.closest('.dropdown-toggle');
    if (dropdown && nav.contains(dropdown)) {
      event.preventDefault(); event.stopImmediatePropagation();
      const item = dropdown.closest('.dropdown');
      const open = !item.classList.contains('open');
      closeMenus();
      item.classList.toggle('open', open);
      dropdown.setAttribute('aria-expanded', String(open));
    } else if (!event.target.closest('.dropdown-menu')) closeMenus();
  }, true);
  nav.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      const toggle = nav.querySelector('.dropdown.open .dropdown-toggle');
      closeMenus();
      if (toggle) toggle.focus();
    }
  });
})();
