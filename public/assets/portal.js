// The same rail and desktop preference follow the user through every workspace.
const portalMenu = document.querySelector('[data-portal-menu]');
if (portalMenu) {
  const side = portalMenu.closest('.side');
  const compact = matchMedia('(max-width: 1050px)');
  const preference = 'seventy-five.navigation';
  let expandedOnDesktop = true;
  try {
    expandedOnDesktop = sessionStorage.getItem(preference) !== 'collapsed';
  } catch { /* Storage may be unavailable in a private window. */ }

  function setExpanded(expanded) {
    side.classList.toggle('collapsed', !expanded);
    portalMenu.setAttribute('aria-expanded', String(expanded));
    portalMenu.title = expanded ? 'Collapse navigation' : 'Expand navigation';
    portalMenu.setAttribute('aria-label', portalMenu.title + ' · ' + portalMenu.textContent.trim());
  }
  portalMenu.hidden = false;
  const setDefault = () => setExpanded(!compact.matches && expandedOnDesktop);
  setDefault();
  compact.addEventListener('change', setDefault);
  portalMenu.addEventListener('click', () => {
    const expanded = side.classList.contains('collapsed');
    side.classList.add('toggled');
    setExpanded(expanded);
    if (compact.matches) return;
    expandedOnDesktop = expanded;
    try {
      sessionStorage.setItem(preference, expanded ? 'expanded' : 'collapsed');
    } catch { /* The menu still works in memory. */ }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && compact.matches && !side.classList.contains('collapsed')) {
      setExpanded(false);
      portalMenu.focus();
    }
  });
}
