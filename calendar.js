(() => {
  const dateValue = date => date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
  const parseDate = value => {
    const [year, month, day] = value.split('-').map(Number);
    return new Date(year, month - 1, day);
  };

  document.querySelectorAll('.calendar-control [data-calendar]').forEach((input, index) => {
    const control = input.closest('.calendar-control');
    const toggle = control.querySelector('.calendar-toggle');
    const popup = document.createElement('div');
    const popupId = 'date-calendar-' + (input.id || index);
    popup.className = 'calendar-popup';
    popup.id = popupId;
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', 'Choose date');
    popup.hidden = true;
    popup.innerHTML =
      '<div class="calendar-heading">' +
        '<button type="button" class="calendar-nav" data-calendar-previous aria-label="Previous month">‹</button>' +
        '<strong data-calendar-month></strong>' +
        '<button type="button" class="calendar-nav" data-calendar-next aria-label="Next month">›</button>' +
      '</div>' +
      '<div class="calendar-weekdays" aria-hidden="true"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div>' +
      '<div class="calendar-days" data-calendar-days></div>' +
      '<div class="calendar-footer"><button type="button" class="calendar-today" data-calendar-today>Choose today</button></div>';
    control.append(popup);
    toggle.setAttribute('aria-haspopup', 'dialog');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', popupId);

    const monthTitle = popup.querySelector('[data-calendar-month]');
    const daysGrid = popup.querySelector('[data-calendar-days]');
    let cursor = input.value ? parseDate(input.value) : new Date();

    function render() {
      const year = cursor.getFullYear();
      const month = cursor.getMonth();
      const offset = (new Date(year, month, 1).getDay() + 6) % 7;
      const count = new Date(year, month + 1, 0).getDate();
      const today = dateValue(new Date());
      monthTitle.textContent = new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }).format(cursor);
      daysGrid.innerHTML = '';

      for (let i = 0; i < offset; i++) {
        const blank = document.createElement('span');
        blank.className = 'calendar-empty';
        blank.setAttribute('aria-hidden', 'true');
        daysGrid.append(blank);
      }
      for (let day = 1; day <= count; day++) {
        const date = new Date(year, month, day);
        const value = dateValue(date);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'calendar-day';
        button.textContent = day;
        button.setAttribute('aria-label', new Intl.DateTimeFormat(undefined, { dateStyle: 'full' }).format(date));
        button.setAttribute('aria-pressed', String(value === input.value));
        if (value === input.value) button.classList.add('selected');
        if (value === today) button.classList.add('today');
        button.addEventListener('click', () => {
          input.value = value;
          input.dispatchEvent(new Event('change', { bubbles: true }));
          close();
          toggle.focus();
        });
        daysGrid.append(button);
      }
    }
    function open() {
      render();
      popup.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
    }
    function close() {
      popup.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', () => popup.hidden ? open() : close());
    popup.querySelector('[data-calendar-previous]').addEventListener('click', () => {
      cursor = new Date(cursor.getFullYear(), cursor.getMonth() - 1, 1);
      render();
    });
    popup.querySelector('[data-calendar-next]').addEventListener('click', () => {
      cursor = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 1);
      render();
    });
    popup.querySelector('[data-calendar-today]').addEventListener('click', () => {
      const today = new Date();
      input.value = dateValue(today);
      input.dispatchEvent(new Event('change', { bubbles: true }));
      cursor = today;
      close();
      toggle.focus();
    });
    input.addEventListener('change', () => {
      if (input.value) cursor = parseDate(input.value);
    });
    document.addEventListener('pointerdown', event => {
      if (!control.contains(event.target)) close();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !popup.hidden) {
        close();
        toggle.focus();
      }
    });
  });
})();
