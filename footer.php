<script>
const menuButton = document.getElementById('menu');
const sidebarKey = 'student-compliance-sidebar-collapsed';

try {
  if (localStorage.getItem(sidebarKey) === 'true') document.body.classList.add('collapsed');
} catch (error) {}

function syncSidebarButton() {
  const collapsed = document.body.classList.contains('collapsed');
  menuButton.setAttribute('aria-expanded', String(!collapsed));
  menuButton.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
  try {
    localStorage.setItem(sidebarKey, String(collapsed));
  } catch (error) {}
}

menuButton.addEventListener('click', () => {
  document.body.classList.toggle('collapsed');
  syncSidebarButton();
});
syncSidebarButton();

// Required dropdowns start empty (no "Select..." entry in the list) unless a value is already chosen.
document.querySelectorAll('select[required]').forEach(select => {
  if (!select.querySelector('option[selected]')) {
    select.selectedIndex = -1;
    select.dispatchEvent(new Event('change'));
  }
});

// Custom dropdowns keep the original select as the submitted form value.
const customSelects = [];
document.querySelectorAll('select').forEach(select => {
  const wrapper = document.createElement('div');
  wrapper.className = 'custom-select';
  select.parentNode.insertBefore(wrapper, select);
  wrapper.appendChild(select);
  select.tabIndex = -1;

  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.className = 'select-trigger';
  trigger.setAttribute('role', 'combobox');
  trigger.setAttribute('aria-haspopup', 'listbox');
  trigger.setAttribute('aria-expanded', 'false');
  trigger.setAttribute('aria-label', select.getAttribute('aria-label') || select.closest('label')?.childNodes[0]?.textContent.trim() || 'Select an option');
  trigger.innerHTML = '<span class="select-value"></span><svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';

  const menu = document.createElement('div');
  menu.className = 'select-menu';
  menu.setAttribute('role', 'listbox');
  menu.id = 'select-menu-' + Math.random().toString(36).slice(2);
  trigger.setAttribute('aria-controls', menu.id);
  wrapper.append(trigger, menu);
  const value = trigger.querySelector('.select-value');

  function close(restoreFocus = false) {
    wrapper.classList.remove('open');
    trigger.setAttribute('aria-expanded', 'false');
    if (restoreFocus) trigger.focus();
  }
  function open() {
    customSelects.forEach(item => item.close());
    wrapper.classList.add('open');
    trigger.setAttribute('aria-expanded', 'true');
    const selected = menu.querySelector('[aria-selected="true"]') || menu.querySelector('.select-option:not(:disabled)');
    selected?.focus();
  }
  function refresh() {
    const chosen = select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
    value.textContent = chosen?.textContent.trim() || 'Choose an option';
    value.classList.toggle('select-placeholder', !chosen);
    menu.innerHTML = '';
    [...select.children].forEach(child => {
      if (child.tagName === 'OPTGROUP') {
        const heading = document.createElement('div');
        heading.className = 'select-group';
        heading.textContent = child.label;
        menu.appendChild(heading);
        [...child.children].forEach(addOption);
      } else if (child.tagName === 'OPTION') addOption(child);
    });
    function addOption(option) {
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'select-option';
      item.setAttribute('role', 'option');
      item.setAttribute('aria-selected', String(option === chosen));
      const classification = option.dataset.class?.toLowerCase();
      if (classification) item.classList.add('classification-' + classification);
      item.textContent = option.textContent.trim();
      item.disabled = option.disabled;
      item.addEventListener('click', () => {
        select.value = option.value;
        // Update local listeners now; filtered forms submit after the close animation.
        select.dispatchEvent(new Event('change'));
        refresh();
        close(true);
        if (select.form?.classList.contains('filters')) {
          setTimeout(() => select.form.requestSubmit(), 180);
        }
      });
      menu.appendChild(item);
    }
  }
  const api = { wrapper, trigger, menu, close };
  customSelects.push(api);
  trigger.addEventListener('click', () => wrapper.classList.contains('open') ? close() : open());
  trigger.addEventListener('keydown', event => {
    if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) { event.preventDefault(); open(); }
  });
  menu.addEventListener('keydown', event => {
    const items = [...menu.querySelectorAll('.select-option:not(:disabled)')];
    const index = items.indexOf(document.activeElement);
    if (event.key === 'Escape') { event.preventDefault(); close(true); }
    else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault(); items[(index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
    } else if (event.key === 'Home') { event.preventDefault(); items[0]?.focus(); }
    else if (event.key === 'End') { event.preventDefault(); items.at(-1)?.focus(); }
  });
  select.addEventListener('change', refresh);
  select.addEventListener('invalid', event => { event.preventDefault(); wrapper.classList.add('invalid'); trigger.focus(); });
  trigger.addEventListener('click', () => wrapper.classList.remove('invalid'));
  select.form?.addEventListener('reset', () => setTimeout(refresh));
  refresh();
  return api;
});

document.addEventListener('click', event => {
  customSelects.forEach(item => { if (!item.wrapper.contains(event.target)) item.close(); });
});

// Use a styled in-page dialog for resolve actions instead of the browser confirmation.
const resolveDialog = document.createElement('dialog');
resolveDialog.className = 'resolve-dialog';
resolveDialog.setAttribute('aria-labelledby', 'resolve-dialog-title');
resolveDialog.setAttribute('aria-describedby', 'resolve-dialog-description');
resolveDialog.innerHTML = `
  <div class="resolve-mark" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
  </div>
  <h2 id="resolve-dialog-title">Resolve this record?</h2>
  <p id="resolve-dialog-description">It will leave the active records list and be saved in History.</p>
  <div class="resolve-dialog-actions">
    <button type="button" class="btn alt" data-resolve-cancel>Cancel</button>
    <button type="button" class="btn resolve" data-resolve-confirm>Resolve Record</button>
  </div>`;
document.body.appendChild(resolveDialog);

let pendingResolve = null;
const resolveTitle = resolveDialog.querySelector('#resolve-dialog-title');
const resolveDescription = resolveDialog.querySelector('#resolve-dialog-description');
const resolveMark = resolveDialog.querySelector('.resolve-mark');
const resolveConfirmButton = resolveDialog.querySelector('[data-resolve-confirm]');
function cancelResolve() {
  resolveDialog.close();
  pendingResolve?.submitter?.focus();
  pendingResolve = null;
}
resolveDialog.querySelector('[data-resolve-cancel]').addEventListener('click', cancelResolve);
resolveConfirmButton.addEventListener('click', () => {
  if (!pendingResolve) return;
  const { form, submitter } = pendingResolve;
  pendingResolve = null;
  resolveDialog.close();
  form.dataset.resolveConfirmed = 'true';
  if (submitter) form.requestSubmit(submitter);
  else form.requestSubmit();
});
resolveDialog.addEventListener('cancel', event => { event.preventDefault(); cancelResolve(); });
resolveDialog.addEventListener('click', event => { if (event.target === resolveDialog) cancelResolve(); });

document.addEventListener('submit', event => {
  if (!['resolve', 'void'].includes(event.submitter?.name)) return;
  const form = event.target;
  if (form.dataset.resolveConfirmed === 'true') {
    delete form.dataset.resolveConfirmed;
    return;
  }
  event.preventDefault();
  pendingResolve = { form, submitter: event.submitter };
  if (event.submitter.name === 'void') {
    resolveTitle.textContent = 'Void this record?';
    resolveDescription.textContent = 'This marks the record as invalid and moves it to History for reference. It is excluded from active totals and will not be deleted.';
    resolveConfirmButton.textContent = 'Void Record';
    resolveConfirmButton.classList.remove('resolve');
    resolveConfirmButton.classList.add('void-action');
    resolveMark.classList.add('void-mark');
    resolveMark.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 8v5m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg>';
  } else {
    resolveTitle.textContent = 'Resolve this record?';
    resolveDescription.textContent = 'It will leave the active records list and be saved in History.';
    resolveConfirmButton.textContent = 'Resolve Record';
    resolveConfirmButton.classList.remove('void-action');
    resolveConfirmButton.classList.add('resolve');
    resolveMark.classList.remove('void-mark');
    resolveMark.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>';
  }
  resolveDialog.showModal();
  resolveDialog.querySelector('[data-resolve-cancel]').focus();
});
</script>
</main>
<script src="calendar.js"></script>
</body>
</html>

