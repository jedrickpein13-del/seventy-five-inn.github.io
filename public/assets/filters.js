// Only GET filters opt in. Booking, payment and edit forms still need explicit submission.
(() => {
  const forms = [...document.querySelectorAll('form[data-auto-filter]')];
  const results = document.querySelector('[data-filter-results]');
  if (!forms.length || !results) return;

  const sidebar = document.getElementById('filters');
  const stay = document.querySelector('.search[data-auto-filter]');
  const saved = document.querySelector('[data-saved]');
  const roomResults = results.matches('[data-room-results]');
  const availability = document.querySelector('form[data-availability]');
  const reserve = availability?.querySelector('button[value="booking"]');
  let pending;
  let timer;
  let resetting = false;

  function filterUrl() {
    // On Rooms, keep the stay, sidebar, sort order and saved-only mode together.
    if (sidebar && stay) {
      for (const [name, value] of new FormData(stay)) {
        sidebar.elements.namedItem(name).value = value;
      }
    }
    const url = new URL(location.href);
    url.search = new URLSearchParams(new FormData(sidebar || forms[0]));
    // Home previews update in place. An explicit search opens all matching rooms.
    if (stay && !sidebar) url.searchParams.set('p', 'home');
    if (availability) url.searchParams.set('p', 'details');
    if (url.searchParams.get('q') === '') url.searchParams.delete('q');
    return url;
  }

  async function refresh(destination) {
    if (resetting) return;
    clearTimeout(timer);
    pending?.abort();
    if (!forms.every((form) => form.reportValidity())) {
      results.removeAttribute('aria-busy');
      return;
    }
    const request = new AbortController();
    pending = request;
    const url = destination || filterUrl();
    results.setAttribute('aria-busy', 'true');
    if (reserve) reserve.disabled = true;

    try {
      const response = await fetch(url, {
        signal: request.signal,
        cache: 'no-store',
        headers: roomResults ? { 'X-Room-Results': '1' } : undefined,
      });
      const html = await response.text();
      if (request.signal.aborted) return;
      const page = new DOMParser().parseFromString(html, 'text/html');
      const next = page.querySelector('[data-filter-results]');
      if (!response.ok || response.redirected || !next) {
        location.assign(response.redirected ? response.url : url.href);
        return;
      }

      // Reuse decoded photos when sorting or changing guest counts.
      if (stay) {
        const images = new Map([...results.querySelectorAll('img')].map(img => [img.src, img]));
        next.querySelectorAll('img').forEach(img => {
          const previous = images.get(img.src);
          if (previous) {
            img.replaceWith(previous);
            images.delete(img.src);
          }
        });
      }
      const focused = document.activeElement;
      const step = results.contains(focused) ? focused.getAttribute('aria-label') : null;
      const day = focused?.dataset.date;
      results.replaceChildren(...next.childNodes);
      // Calendar navigation, CSV exports and reset links depend on the current selection.
      const links = document.querySelector('[data-filter-links]');
      const nextLinks = page.querySelector('[data-filter-links]');
      if (links && nextLinks) {
        // Keep keyboard focus on the same calendar arrow.
        [...links.querySelectorAll('a')].forEach((link, i) => {
          link.href = nextLinks.querySelectorAll('a')[i].href;
        });
      }
      const link = document.querySelector('[data-filter-link]');
      const nextLink = page.querySelector('[data-filter-link]');
      if (link && roomResults) link.href = next.dataset.roomReset;
      else if (link && nextLink) link.href = nextLink.getAttribute('href');
      const nextReserve = page.querySelector('[data-availability] [value="booking"]');
      if (reserve && nextReserve) reserve.disabled = nextReserve.disabled;
      if (saved && sidebar) {
        const found = document.querySelector('[data-found]');
        if (roomResults && found) {
          const count = Number(next.dataset.roomCount);
          found.textContent = count + ' room type' + (count === 1 ? '' : 's') + ' found';
        }
        saved.dispatchEvent(new Event('roomsupdated'));
        const savedField = sidebar.elements.namedItem('saved');
        if (savedField?.disabled) url.searchParams.delete('saved');
        else if (savedField) url.searchParams.set('saved', '1');
      }
      if (results.querySelector('[data-lucide]:empty')) lucide.createIcons();
      if (availability && (step || day)) {
        const target = [...results.querySelectorAll('a, [data-date]')].find(el =>
          day ? el.dataset.date === day : el.getAttribute('aria-label') === step,
        );
        target?.focus({ preventScroll: true });
      }
      presentUpdate(results.querySelector(':scope > h2, .spread > b, .record-heading, .empty'));
      history.replaceState(history.state, '', url);
    } catch {
      if (!request.signal.aborted) location.assign(url.href);
    } finally {
      if (pending === request) {
        pending = null;
        results.removeAttribute('aria-busy');
      }
    }
  }

  for (const form of forms) {
    form.addEventListener('submit', (event) => {
      if ((reserve && event.submitter === reserve) || (form === stay && !sidebar)) return;
      event.preventDefault();
      refresh();
      if (form === stay && roomResults) {
        document.querySelector('.rooms-toolbar').scrollIntoView({ block: 'start' });
      }
    });
    // form.elements also includes the sort dropdown outside the Rooms sidebar.
    for (const field of form.elements) {
      if (field.matches('select, input[type="date"], input[type="checkbox"]')) {
        field.addEventListener('change', () => refresh());
      } else if (field.matches('input[type="search"], input[type="number"]')) {
        field.addEventListener('input', () => {
          pending?.abort();
          clearTimeout(timer);
          if (roomResults) {
            pending = null;
            results.setAttribute('aria-busy', 'true');
          }
          timer = setTimeout(refresh, roomResults ? 160 : 350);
        });
      }
    }
    form.querySelector('[data-clear-search]')?.addEventListener('click', () => {
      form.elements.q.value = '';
      form.elements.q.focus();
      refresh();
    });
  }

  if (roomResults && sidebar && stay) {
    const resetStay = stay.querySelector('[data-stay-defaults]');
    const resetFilters = sidebar.querySelector('[data-filter-link]');
    const setValue = (field, value) => {
      field.value = value;
      field.dispatchEvent(new Event('change', { bubbles: true }));
    };

    function resetRooms(event) {
      if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)
        return;
      event.preventDefault();
      resetting = true;
      const { min, max, capacity, sort } = sidebar.elements;
      min.value = '';
      max.value = '';
      sidebar.querySelectorAll('input:checked').forEach((input) => (input.checked = false));
      setValue(capacity, '1');
      setValue(sort, 'low');
      if (saved?.getAttribute('aria-pressed') === 'true') saved.click();
      if (event.currentTarget === resetStay) {
        for (const [name, value] of Object.entries(JSON.parse(resetStay.dataset.stayDefaults))) {
          setValue(stay.elements.namedItem(name), value);
        }
      }
      resetting = false;
      refresh();
    }

    resetStay?.addEventListener('click', resetRooms);
    resetFilters?.addEventListener('click', resetRooms);
  } else if (stay) {
    stay.querySelector('[data-stay-defaults]')?.addEventListener('click', (event) => {
      if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)
        return;
      event.preventDefault();
      resetting = true;
      for (const [name, value] of Object.entries(JSON.parse(event.currentTarget.dataset.stayDefaults))) {
        const field = stay.elements.namedItem(name);
        field.value = value;
        field.dispatchEvent(new Event('change', { bubbles: true }));
      }
      resetting = false;
      refresh();
    });
  }

  // Reuse the existing GET filter for previous/next month and calendar controls.
  const calendar = document.querySelector('.calendar-controls');
  if (calendar || availability) {
    const controls = calendar ? document.querySelector('[data-filter-links]') : results;
    controls.addEventListener('click', (event) => {
      const link = event.target.closest('a[href]');
      if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const url = new URL(link.href);
      if (calendar) {
        const date = calendar.elements.date;
        date.value = url.searchParams.get('date');
        date.dispatchEvent(new Event('change', { bubbles: true }));
      } else if (url.searchParams.has('month')) {
        refresh(url);
      } else return;
      event.preventDefault();
    });
  }

  if (availability) {
    results.addEventListener('click', (event) => {
      const day = event.target.closest('[data-date]');
      if (!day || day.disabled) return;
      const { arrival, departure } = availability.elements;
      const tomorrow = new Date(day.dataset.date + 'T00:00:00Z');
      tomorrow.setUTCDate(tomorrow.getUTCDate() + 1);
      arrival.value = day.dataset.date;
      departure.value = tomorrow.toISOString().slice(0, 10);
      // The shared date picker synchronizes both labels before the filter runs.
      arrival.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
})();
