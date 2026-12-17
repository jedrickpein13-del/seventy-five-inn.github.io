(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const login = document.getElementById('sign-in');
  if (login && login.showModal) {
    // The server renders an open dialog so the form also works without JS.
    login.removeAttribute('open');
    const firstInput = login.querySelector('input:not([type=hidden])');
    if (firstInput) firstInput.autofocus = true;
    login.showModal();
    const dismiss = async (event) => {
      event.preventDefault();
      if (login.classList.contains('leaving')) return;
      if (!reduced.matches && login.getAnimations) {
        login.classList.add('leaving');
        await Promise.allSettled(login.getAnimations().map(animation => animation.finished));
      }
      login.close();
      login.remove();
      document.querySelector('main').inert = false;
      history.replaceState(null, '', '?p=home');
      document.title = 'Welcome · ' + document.title.split(' · ').slice(1).join(' · ');
      document.querySelector('.actions .outline').focus({ preventScroll: true });
    };
    login.querySelector('.dismiss').addEventListener('click', dismiss);
    login.addEventListener('cancel', dismiss);
  }

  const emailStep = document.querySelector('[data-signup-email]');
  if (emailStep) {
    const email = emailStep.elements.email;
    const next = emailStep.querySelector('button[type=submit]');
    const update = () => (next.disabled = !email.validity.valid);
    email.addEventListener('input', update);
    email.addEventListener('change', update);
    window.addEventListener('pageshow', update);
    update();
  }

  const codeForm = document.querySelector('[data-email-code]');
  if (codeForm) {
    const next = codeForm.querySelector('.signup-next');
    const code = codeForm.elements.code;
    const cells = codeForm.querySelectorAll('.otp-cells span');
    const update = () => {
      if (code) {
        code.value = code.value.replace(/\D/g, '').slice(0, 6);
        cells.forEach((cell, index) => {
          cell.textContent = code.value[index] || '';
          cell.classList.toggle('active', index === Math.min(code.selectionStart, 5));
        });
      }
      next.disabled = !codeForm.matches(':valid');
    };
    codeForm.addEventListener('input', update);
    codeForm.addEventListener('change', update);
    window.addEventListener('pageshow', update);
    if (code) {
      code.parentElement.classList.add('enhanced');
      code.addEventListener('keyup', update);
      code.addEventListener('click', () => {
        code.setSelectionRange(code.value.length, code.value.length);
        update();
      });
      const resend = codeForm.querySelector('.resend');
      const readyAt = Date.now() + Number(resend.dataset.wait) * 1000;
      function countdown() {
        const seconds = Math.max(0, Math.ceil((readyAt - Date.now()) / 1000));
        resend.disabled = seconds > 0;
        resend.textContent = seconds ? 'Resend in ' + seconds + 's' : 'Resend code';
        if (seconds) setTimeout(countdown, 1000);
      }
      countdown();
    }
    update();
  }

  const home = document.querySelector('main .hero');
  const menu = [...document.querySelectorAll('#mainnav a')];
  // Only the indicator travels. The browser handles navigation and history.
  const previous = window.navigation?.activation?.from?.url;
  const mark = document.querySelector('#mainnav .nav-mark');
  if (previous && mark?.animate && !reduced.matches && matchMedia('(min-width: 1101px)').matches) {
    const route = new URL(previous).searchParams.get('p') || 'home';
    const from = menu.find(link => new URL(link.href).searchParams.get('p') === route);
    if (from && !from.contains(mark)) {
      const oldRect = from.getBoundingClientRect();
      const newRect = mark.getBoundingClientRect();
      const distance = oldRect.left + oldRect.width / 2 - newRect.left - newRect.width / 2;
      mark.animate([
        { transform: 'translateX(' + distance + 'px) scaleX(' + (oldRect.width - 4) / newRect.width + ')' },
        { transform: 'none' },
      ], { duration: 230, easing: 'cubic-bezier(.2,.74,.24,1)' });
    }
  }
  if (home) {
    home.id = 'home';
    // Keep the default landing URL and ?p=home on the same document.
    for (const link of menu) {
      if (new URL(link.href).searchParams.get('p') === 'home') link.href = link.hash || '#home';
    }
  }
  const nav = document.getElementById('mainnav');
  const menuButton = document.querySelector('[data-menu="mainnav"]');
  function closeMenu(restoreFocus = false) {
    if (!nav?.classList.contains('open')) return;
    nav.classList.remove('open');
    menuButton.setAttribute('aria-expanded', 'false');
    if (restoreFocus) menuButton.focus({ preventScroll: true });
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu(true);
  });
  document.addEventListener('pointerdown', (event) => {
    if (nav && !nav.contains(event.target) && !menuButton.contains(event.target)) closeMenu();
  });
  matchMedia('(min-width: 1101px)').addEventListener('change', (event) => {
    if (event.matches) closeMenu();
  });
  // Keep ordinary section links when JS is unavailable. Enhanced room tabs
  // change panels in place, including on deep links and history traversal.
  const tabs = document.querySelector('.detail .tabs');
  if (!tabs) return;
  const links = [...tabs.querySelectorAll('a')];
  const panels = links.map(link => document.getElementById(link.hash.slice(1)));
  tabs.setAttribute('role', 'tablist');
  links.forEach((link, index) => {
    const panel = panels[index];
    link.id = 'tab-' + panel.id;
    link.setAttribute('role', 'tab');
    link.setAttribute('aria-controls', panel.id);
    panel.setAttribute('role', 'tabpanel');
    panel.setAttribute('aria-labelledby', link.id);
    panel.tabIndex = 0;
    link.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
      event.preventDefault();
      history.replaceState(history.state, '', link.hash);
      selectTab(index);
    });
  });

  function selectTab(index) {
    links.forEach((link, i) => {
      link.tabIndex = index === i ? 0 : -1;
      link.setAttribute('aria-selected', String(index === i));
      panels[i].hidden = index !== i;
    });
  }
  function matchHash() {
    const index = links.findIndex(link => link.hash === location.hash);
    if (index >= 0 || !tabs.querySelector('[aria-selected=true]')) selectTab(Math.max(index, 0));
  }
  tabs.addEventListener('keydown', (event) => {
    const i = links.indexOf(event.target);
    const keys = {
      ArrowRight: (i + 1) % links.length,
      ArrowLeft: (i + links.length - 1) % links.length,
      Home: 0, End: links.length - 1, ' ': i,
    };
    if (i < 0 || !Object.hasOwn(keys, event.key)) return;
    event.preventDefault();
    const next = links[keys[event.key]];
    next.focus({ preventScroll: true });
    next.click();
  });
  matchHash();
  window.addEventListener('hashchange', matchHash);
  // A review score is also a shortcut to the reviews panel.
  document.querySelector('.room-detail > .spread a[href="#reviews"]')?.addEventListener('click', () => {
    selectTab(links.findIndex(link => link.hash === '#reviews'));
  });
})();
