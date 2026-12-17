lucide.createIcons();
document.querySelectorAll('[data-saved]').forEach((toggle) => {
  let hearts = [];
  const found = document.querySelector('[data-found]');
  const error = document.querySelector('[data-save-error]');
  const key = (b) => 'aurelia.favorite.' + b.dataset.favorite;
  const pressed = (b) => b.getAttribute('aria-pressed') === 'true';

  function update() {
    const onlySaved = pressed(toggle);
    const saved = hearts.filter(pressed).length;
    const count = onlySaved ? saved : hearts.length;
    toggle.querySelector('span').textContent = saved;
    document.querySelector('input[name=saved]').disabled = !onlySaved;
    document.querySelector('[data-saved-empty]').hidden = !hearts.length || count !== 0;
    found.textContent = count + ' room type' + (count === 1 ? '' : 's') + ' found';
    for (const b of hearts) {
      const row = b.closest('.listing-row');
      row.hidden = onlySaved && !pressed(b);
    }
  }
  function restore() {
    hearts = [...document.querySelectorAll('[data-favorite]')];
    hearts.forEach((b) => (b.onclick = toggleFavorite));
    try {
      for (const b of hearts)
        b.setAttribute('aria-pressed', localStorage.getItem(key(b)) === 'yes');
    } catch {
      return;
    }
    toggle.hidden = !hearts.length && !pressed(toggle);
    hearts.forEach((b) => (b.hidden = false));
    update();
  }
  toggle.onclick = () => {
    toggle.setAttribute('aria-pressed', !pressed(toggle));
    update();
  };
  function toggleFavorite({ currentTarget: b }) {
    const on = !pressed(b);
    try {
      localStorage.setItem(key(b), on ? 'yes' : 'no');
    } catch {
      error.hidden = false;
      return;
    }
    error.hidden = true;
    b.setAttribute('aria-pressed', on);
    b.classList.toggle('just-saved', on);
    if (!on && pressed(toggle)) toggle.focus();
    update();
  }
  restore();
  toggle.addEventListener('roomsupdated', restore);
  window.addEventListener('pageshow', restore);
  window.addEventListener('storage', restore);
});

const quote = document.querySelector('#quote');
if (quote) {
  const form = quote.closest('form');
  const next = form.querySelector('[data-continue]');
  const back = form.querySelector('[data-stay-back]');
  const stock = form.querySelectorAll('[data-stock]');
  function updateStock(availability) {
    for (const label of stock) {
      const status = availability[label.dataset.stock] || '';
      label.textContent = status;
      label.dataset.ready = status === 'Available' ? 'yes' : 'no';
    }
  }
  let revision = 0;
  let pendingQuote;
  async function refreshQuote() {
    const current = ++revision;
    pendingQuote?.abort();
    pendingQuote = new AbortController();
    next.disabled = true;
    quote.setAttribute('aria-busy', 'true');
    const params = new URLSearchParams({ p: 'rooms' });
    for (const key of ['people', 'qty', 'arrival', 'departure'])
      params.set(key, form.elements[key].value);
    back.href = '?' + params;
    params.set('p', 'booking');
    params.set('quote', '1');
    params.set('category_id', form.elements.category_id.value);
    try {
      const res = await fetch('?' + params, { cache: 'no-store', signal: pendingQuote.signal });
      const html = await res.text();
      if (current !== revision) return;
      if (res.redirected) {
        location.reload();
        return;
      }
      if (res.headers.get('X-Booking-Quote') !== '1' || (!res.ok && res.status !== 422))
        throw new Error();
      quote.innerHTML = html;
      presentUpdate(quote.querySelector('.total, .stay-warning'));
      const summary = quote.querySelector('[data-availability]');
      updateStock(summary ? JSON.parse(summary.dataset.availability) : {});
      next.disabled = !res.ok;
    } catch {
      if (current !== revision) return;
      updateStock({});
      quote.innerHTML =
        '<div class="stay-warning">Could not check availability. <button type="button" class="light" data-retry>Try again</button></div>';
    } finally {
      if (current === revision) quote.removeAttribute('aria-busy');
    }
  }
  form.addEventListener('change', (event) => {
    if (event.target.name === 'category_id' || event.target.closest('.picker')) refreshQuote();
  });
  quote.addEventListener('click', (event) => {
    if (event.target.closest('[data-retry]')) return refreshQuote();
    const shift = event.target.closest('[data-arrival]');
    if (shift) {
      const { arrival, departure } = form.elements;
      arrival.value = shift.dataset.arrival;
      departure.value = shift.dataset.departure;
      arrival.dispatchEvent(new Event('change', { bubbles: true }));
      return;
    }
    const fix = event.target.closest('[data-use-rooms]');
    if (!fix) return;
    const rooms = form.elements.qty;
    rooms.value = fix.dataset.useRooms;
    rooms.dispatchEvent(new Event('change', { bubbles: true }));
    rooms.closest('.picker').querySelector('[role=combobox]')?.focus({ preventScroll: true });
  });
  form.addEventListener('submit', (event) => {
    if (next.disabled) event.preventDefault();
  });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) refreshQuote();
  });
}
document.querySelectorAll('[data-print]').forEach((b) => (b.onclick = () => window.print()));
document.querySelectorAll('[data-history-back]').forEach((button) => {
  button.addEventListener('click', () => history.back());
});
document.querySelectorAll('[data-menu]').forEach((b) => {
  b.hidden = false;
  b.onclick = () => {
    const nav = document.getElementById(b.dataset.menu);
    b.setAttribute('aria-expanded', nav.classList.toggle('open'));
  };
});
document.querySelectorAll('#mainnav a').forEach((link) =>
  link.addEventListener('click', () => {
    document.getElementById('mainnav').classList.remove('open');
    document.querySelector('[data-menu="mainnav"]').setAttribute('aria-expanded', 'false');
  }),
);
document.querySelectorAll('[data-close]').forEach((b) => (b.onclick = () => b.parentNode.remove()));
// Briefly move just the changed item. Never dim a page or a whole result set.
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
function presentUpdate(element) {
  if (reduceMotion.matches || !element?.animate) return;
  element.animate([{ transform: 'translateY(3px)' }, { transform: 'translateY(0)' }], {
    duration: 175,
    easing: 'cubic-bezier(.2,.74,.24,1)',
  });
}

const thumbnails = document.querySelectorAll('[data-photo]');
let selectedPhoto;
thumbnails.forEach((button) => {
  button.addEventListener('click', async () => {
    selectedPhoto = button;
    if (button.getAttribute('aria-pressed') === 'true') return;
    const thumbnail = button.querySelector('img');
    // Keep the current photo visible while the browser decodes the replacement.
    try { await thumbnail.decode(); } catch { if (!thumbnail.naturalWidth) return; }
    if (selectedPhoto !== button) return;
    const preview = document.querySelector('#preview');
    const previous = preview.cloneNode();
    preview.src = thumbnail.src;
    preview.alt = thumbnail.alt.replace(/^Show /, '');
    thumbnails.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    if (!reduceMotion.matches && previous.animate) {
      previous.removeAttribute('id');
      previous.className = 'previous-photo';
      previous.alt = '';
      preview.parentElement.querySelector('.previous-photo')?.remove();
      preview.after(previous);
      previous.animate([{ opacity: 1 }, { opacity: 0 }], {
        duration: 220, easing: 'ease-out', fill: 'forwards',
      }).finished.then(() => previous.remove(), () => previous.remove());
    }
  });
});
const confirmation = document.querySelector('#confirmation');
let approvedForm = null;
document.addEventListener('submit', (event) => {
  if (event.defaultPrevented) return;
  const { target: form, submitter } = event;
  const source = submitter?.hasAttribute('data-confirm') ? submitter : form;
  const { confirm: title, detail, back, confirmAccept } = source.dataset;
  if (title && approvedForm !== form) {
    event.preventDefault();
    if (confirmation.open) return;
    confirmation.classList.toggle(
      'destructive',
      source.hasAttribute('data-danger') || source.classList.contains('danger'),
    );
    confirmation.querySelector('h2').textContent = title;
    const description = confirmation.querySelector('#confirm-detail');
    description.textContent = detail || '';
    if (detail?.includes('\n')) description.tabIndex = 0;
    else description.removeAttribute('tabindex');
    confirmation.querySelector('[autofocus]').textContent = back || 'Go Back';
    const accept = confirmation.querySelector('[data-accept]');
    accept.textContent = confirmAccept || submitter?.textContent.trim() || 'Continue';
    confirmation
      .querySelectorAll('[data-dismiss]')
      .forEach((button) => (button.onclick = () => confirmation.close()));
    accept.onclick = () => {
      confirmation.close();
      // Revalidate and retain the clicked button's name and value.
      approvedForm = form;
      try {
        form.requestSubmit(submitter || undefined);
      } finally {
        approvedForm = null;
      }
    };
    confirmation.showModal();
    return;
  }
  if (form.method === 'post' && submitter) {
    form.classList.add('loading');
    submitter.classList.add('submitting');
  }
});
window.addEventListener('pageshow', () =>
  document.querySelectorAll('.loading, .submitting').forEach(el => el.classList.remove('loading', 'submitting')),
);
