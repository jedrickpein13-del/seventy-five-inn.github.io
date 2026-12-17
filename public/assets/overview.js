(() => {
  const plots = [...document.querySelectorAll('[data-overview-plot]')];
  const controls = document.querySelector('.overview-chart-controls');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const bars = plots.map(plot => [...plot.querySelectorAll('progress')]);
  const values = bars.map(group => group.map(bar => bar.value));
  let current = plots.findIndex(plot => !plot.hidden && plot.getClientRects().length);
  let frame;

  // Keep the selected month when switching between revenue and reservations.
  function selectMonth(month) {
    for (const plot of plots) {
      const button = [...plot.querySelectorAll('[data-plot-month]')].find(
        bar => bar.dataset.plotMonth === month,
      );
      if (!button) continue;
      plot.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false');
      button.setAttribute('aria-pressed', 'true');
      plot.querySelector('[data-plot-value]').textContent = button.dataset.value;
      plot.querySelector('[data-plot-label]').textContent = month;
    }
  }

  for (const plot of plots) {
    plot.addEventListener('click', (event) => {
      const button = event.target.closest('[data-plot-month]');
      if (button) selectMonth(button.dataset.plotMonth);
    });
  }
  controls.addEventListener('change', (event) => {
    const next = plots.findIndex(plot => plot.dataset.overviewPlot === event.target.value);
    if (current < 0 || next < 0 || next === current) return;
    cancelAnimationFrame(frame);
    const start = bars[current].map(bar => bar.position);
    const group = bars[next];
    const target = values[next];
    current = next;
    const began = performance.now();
    function draw(now) {
      const t = reduced.matches ? 1 : Math.min(1, Math.max(0, (now - began) / 230));
      group.forEach((bar, i) => {
        bar.value = target[i] + (start[i] * bar.max - target[i]) * (1 - t) ** 3;
      });
      if (t < 1) frame = requestAnimationFrame(draw);
    }
    draw(began);
  });
})();
