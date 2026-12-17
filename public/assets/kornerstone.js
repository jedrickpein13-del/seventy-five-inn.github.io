const orderForm = document.querySelector('[data-kornerstone-order]');

const menuSearch = document.querySelector('.dining-search input');
if (menuSearch) {
  const words = (text) => text.toLowerCase().split(/[^a-z0-9]+/);
  const groups = [...document.querySelectorAll('.kornerstone-category')].map((group) => {
    const category = group.querySelector('h3').textContent;
    const rows = [...group.querySelectorAll('li')].map((row) => ({
      row,
      words: words(`${category} ${row.querySelector('.kornerstone-item > span').textContent}`),
    }));
    return { group, rows };
  });
  const sections = [...document.querySelectorAll('.kornerstone-layout > .stack > section')];
  const empty = document.querySelector('.dining-no-results');

  function filterMenu() {
    const terms = words(menuSearch.value).filter(Boolean);
    for (const { group, rows } of groups) {
      for (const { row, words } of rows) {
        row.hidden = !terms.every((term) => words.some((word) => word.startsWith(term)));
      }
      group.hidden = rows.every(({ row }) => row.hidden);
    }
    for (const section of sections) {
      section.hidden = !section.querySelector('.kornerstone-category:not([hidden])');
    }
    empty.hidden = sections.some((section) => !section.hidden);
  }

  menuSearch.parentElement.hidden = false;
  menuSearch.addEventListener('input', () => {
    filterMenu();
    const menu = document.querySelector('.kornerstone-layout');
    if (menu.getBoundingClientRect().top < 0) {
      document.getElementById('dining-menu').scrollIntoView({ behavior: 'instant' });
    }
  });
  const links = document.querySelectorAll('.dining-toolbar a');
  function showSection() {
    for (const link of links) {
      if (link.hash === location.hash) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    }
  }
  window.addEventListener('hashchange', showSection);
  showSection();
  window.addEventListener('pageshow', filterMenu);
  links.forEach((link) => {
    if (link.hash === '#kornerstone-order-title') return;
    link.addEventListener('click', () => {
      menuSearch.value = '';
      filterMenu();
    });
  });
}

if (orderForm) {
  const item = orderForm.elements.namedItem('item');
  const itemControl = item.labels[0]?.querySelector('button.choice') ?? item;
  const other = orderForm.elements.namedItem('other');
  const quantity = orderForm.elements.namedItem('quantity');
  const options = orderForm.elements.namedItem('options');
  const otherLabel = document.querySelector('[data-other-item]');
  const itemList = document.querySelector('[data-order-items]');
  const checkout = document.querySelector('[data-dining-checkout]');
  const checkoutItems = checkout.elements.namedItem('items');
  const fulfillment = checkout.elements.namedItem('fulfillment');
  const roomNumber = checkout.elements.namedItem('room_number');
  const roomField = checkout.querySelector('[data-dining-room]');
  const status = document.querySelector('[data-order-status]');
  const items = [];
  const addonField = orderForm.querySelector('[data-drink-addons]');
  const addonInputs = Array.from(addonField.querySelectorAll('input[type="checkbox"]'));
  const lineEstimate = orderForm.querySelector('[data-line-estimate]');
  const orderEstimate = document.querySelector('[data-order-estimate]');
  const formatPesos = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    maximumFractionDigits: 0,
  }).format;
  const quantityButtons = orderForm.querySelectorAll('[data-quantity-step]');
  const minimum = Number(quantity.min);
  const maximum = Number(quantity.max);

  function updateQuantityButtons() {
    const value = quantity.valueAsNumber;
    quantityButtons.forEach((button) => {
      const atLimit = Number(button.dataset.quantityStep) < 0 ? value <= minimum : value >= maximum;
      button.setAttribute('aria-disabled', String(atLimit));
    });
    updateLineEstimate();
  }

  function stepQuantity(step) {
    const value = quantity.valueAsNumber;
    const next = step > 0 ? Math.floor(value) + 1 : Math.ceil(value) - 1;
    quantity.value = Number.isNaN(next) ? minimum : Math.max(minimum, Math.min(maximum, next));
  }

  function draftLinePrice(count) {
    const price = item.selectedOptions[0]?.dataset.price;
    if (price === undefined) return null;
    const addons = addonInputs.reduce((sum, input) =>
      sum + (!addonField.disabled && input.checked ? Number(input.dataset.addonPrice) : 0), 0);
    return count * (Number(price) + addons);
  }

  function updateLineEstimate() {
    const count = quantity.valueAsNumber;
    const total = quantity.validity.valid ? draftLinePrice(count) : null;
    lineEstimate.hidden = total === null;
    lineEstimate.textContent = total === null ? '' : `Item estimate: ${formatPesos(total)}`;
  }

  quantityButtons.forEach((button) => {
    button.addEventListener('click', () => {
      if (button.getAttribute('aria-disabled') === 'true') return;
      stepQuantity(Number(button.dataset.quantityStep));
      updateQuantityButtons();
    });
  });
  quantity.addEventListener('input', updateQuantityButtons);
  orderForm.addEventListener('reset', () => queueMicrotask(updateQuantityButtons));
  updateQuantityButtons();

  const menuButtons = document.querySelectorAll('[data-menu-item]');
  function markSelection() {
    menuButtons.forEach(button => button.toggleAttribute('data-selected', item.value === button.dataset.menuItem));
  }
  menuButtons.forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', () => {
      const choice = button.dataset.menuItem;
      if (item.value === choice) {
        stepQuantity(1);
      } else {
        orderForm.reset();
        item.value = choice;
        item.dispatchEvent(new Event('change', { bubbles: true }));
        quantity.value = minimum;
      }
      updateQuantityButtons();
      presentUpdate(quantity);
    });
  });

  function showCustomField() {
    markSelection();
    const custom = item.value === 'other';
    otherLabel.hidden = !custom;
    other.disabled = !custom;
    other.required = custom;
    other.setCustomValidity('');
    const hasAddons = item.selectedOptions[0]?.hasAttribute('data-allows-addons');
    addonField.hidden = addonField.disabled = !hasAddons;
    addonInputs.forEach((input) => { input.checked = false; });
    updateLineEstimate();
  }

  function orderLine({ name, count, details, addonNames }) {
    const notes = [...addonNames, details].filter(Boolean).join(', ');
    return `${count} × ${name}${notes ? ` (${notes})` : ''}`;
  }

  function estimateText() {
    const total = items.reduce((sum, entry) => sum + (entry.total ?? 0), 0);
    if (items.every((entry) => entry.total === null)) return 'The hotel will confirm your total.';
    if (items.some((entry) => entry.total === null)) {
      return `Priced items: ${formatPesos(total)} · Other items priced by the hotel`;
    }
    return `Estimated total: ${formatPesos(total)}`;
  }

  function renderOrder() {
    itemList.replaceChildren();
    items.forEach((entry, index) => {
      const row = document.createElement('li');
      const label = document.createElement('span');
      label.textContent = orderLine(entry);
      const remove = document.createElement('button');
      remove.className = 'plain';
      remove.type = 'button';
      remove.textContent = 'Remove';
      remove.setAttribute('aria-label', `Remove ${entry.name}`);
      remove.addEventListener('click', () => {
        items.splice(index, 1);
        renderOrder();
        const next = itemList.children[Math.min(index, items.length - 1)];
        (next?.querySelector('button') ?? itemControl).focus();
        status.textContent = `${entry.name} removed.`;
      });
      const actions = document.createElement('div');
      actions.className = 'dining-line-actions';
      const price = document.createElement('b');
      price.textContent = entry.total === null ? 'Ask hotel' : formatPesos(entry.total);
      actions.append(price, remove);
      row.append(label, actions);
      itemList.append(row);
    });
    itemList.hidden = orderEstimate.hidden = checkout.hidden = !items.length;
    orderEstimate.textContent = items.length ? estimateText() : '';
    checkoutItems.value = JSON.stringify(items.map(({ choice, name, count, details, addons }) =>
      ({ choice, name, count, details, addons })));
  }

  function addOrderItem(entry) {
    const existing = items.find((line) =>
      line.choice === entry.choice && line.name === entry.name && line.details === entry.details &&
      line.addons.length === entry.addons.length &&
      line.addons.every((addon) => entry.addons.includes(addon)));
    if (existing && existing.count + entry.count > maximum) {
      status.textContent = 'You can add up to ' + maximum + ' of this item with the same options.';
      return false;
    }
    if (!existing && items.length >= 25) {
      status.textContent = 'An order can have up to 25 item lines.';
      return false;
    }
    if (existing) {
      existing.count += entry.count;
      if (existing.total !== null) existing.total += entry.total;
    } else {
      items.push(entry);
    }
    renderOrder();
    status.textContent = entry.name + ' added. Quantity ' + (existing ?? entry).count + '.';
    return true;
  }

  item.addEventListener('change', showCustomField);
  addonField.addEventListener('change', updateLineEstimate);
  other.addEventListener('input', () => other.setCustomValidity(''));
  orderForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const name = item.value === 'other' ? other.value.trim() : item.value;
    if (!name) {
      other.setCustomValidity('Enter an item name.');
      other.reportValidity();
      return;
    }
    const selectedAddons = addonField.disabled ? [] : addonInputs.filter((input) => input.checked);
    const count = quantity.valueAsNumber;
    const added = addOrderItem({
      choice: item.value,
      name,
      count,
      details: options.value.trim(),
      addons: selectedAddons.map((input) => input.value),
      addonNames: selectedAddons.map((input) => input.dataset.addonName),
      total: draftLinePrice(count),
    });
    if (!added) return;
    orderForm.reset();
    showCustomField();
    itemControl.focus();
  });
  const phone = checkout.elements.namedItem('guest_phone');
  const guestName = checkout.elements.namedItem('guest_name');
  function showRoomField() {
    const delivery = fulfillment.value === 'room';
    roomField.hidden = !delivery;
    roomNumber.disabled = !delivery;
    roomNumber.required = delivery;
  }
  fulfillment.addEventListener('change', showRoomField);
  window.addEventListener('pageshow', showRoomField);
  showRoomField();
  for (const field of [roomNumber, phone, guestName]) {
    field.addEventListener('input', () => field.setCustomValidity(''));
  }
  checkout.addEventListener('submit', (event) => {
    const name = guestName.value.trim();
    const number = phone.value.trim();
    const room = roomNumber.value.trim();
    const delivery = fulfillment.value === 'room';
    if (phone.readOnly && (!name || !number)) {
      event.preventDefault();
      status.textContent = 'Update your account name and contact number in your profile before placing an order.';
      return;
    }
    if (!items.length) {
      event.preventDefault();
      itemControl.focus();
      status.textContent = 'Add an item before reviewing your order.';
      return;
    }
    if (!name) {
      event.preventDefault();
      guestName.setCustomValidity('Enter the guest name.');
      guestName.reportValidity();
      return;
    }
    if (delivery && !room) {
      event.preventDefault();
      roomNumber.setCustomValidity('Enter your hotel room number.');
      roomNumber.reportValidity();
      return;
    }
    if (!/^\+?[\d ()-]+$/.test(number) || number.replace(/\D/g, '').length < 7) {
      event.preventDefault();
      phone.setCustomValidity('Enter a valid contact number with at least seven digits.');
      phone.reportValidity();
      return;
    }
    checkout.dataset.detail = [
      `Guest: ${name}`,
      `Contact: ${number}`,
      delivery ? `Deliver to room ${room}` : 'Pick up at the counter',
      '',
      ...items.map((entry) =>
        `${orderLine(entry)} — ${entry.total === null ? 'Ask hotel' : formatPesos(entry.total)}`),
      '',
      estimateText(),
    ].join('\n');
  });
  showCustomField();
  orderForm.hidden = false;
}
