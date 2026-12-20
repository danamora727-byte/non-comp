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

// Use a styled in-page dialog for record, student and type actions instead of the browser confirmation.
const checkMark = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>';
const alertMark = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 8v5m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg>';
const undoMark = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>';

// One entry per button name. "note" adds an optional text box whose value is sent with the form.
const dialogActions = {
  resolve: { title: 'Resolve this record?', text: 'It will leave the active records list and be saved in History.', button: 'Resolve Record', danger: false, mark: checkMark,
             note: { field: 'resolution_note', label: 'Resolution note', placeholder: 'What was done to resolve this? (optional)' } },
  void: { title: 'Void this record?', text: 'This marks the record as invalid and moves it to History for reference. It is excluded from active totals and will not be deleted.', button: 'Void Record', danger: true, mark: alertMark },
  reopen: { title: 'Reopen this record?', text: 'It will return to the active records list and count toward the dashboard again.', button: 'Reopen Record', danger: false, mark: undoMark },
  remove_student: { title: 'Remove this student?', text: 'The student leaves the Students list and is kept in History. Their records are not deleted, and they can be restored.', button: 'Remove Student', danger: true, mark: alertMark,
             note: { field: 'removal_reason', label: 'Reason', placeholder: 'Why is this student being removed? (optional)' } },
  restore_student: { title: 'Restore this student?', text: 'They will return to the Students list together with their records.', button: 'Restore Student', danger: false, mark: undoMark },
  delete_type: { title: 'Delete this compliance type?', text: 'It has no records, so it can be deleted for good. This cannot be undone. Archive it instead to keep it for later.', button: 'Delete Type', danger: true, mark: alertMark },
};

const resolveDialog = document.createElement('dialog');
resolveDialog.className = 'resolve-dialog';
resolveDialog.setAttribute('aria-labelledby', 'resolve-dialog-title');
resolveDialog.setAttribute('aria-describedby', 'resolve-dialog-description');
resolveDialog.innerHTML = `
  <div class="resolve-mark" aria-hidden="true"></div>
  <h2 id="resolve-dialog-title"></h2>
  <p id="resolve-dialog-description"></p>
  <label class="resolve-note" hidden><span></span><textarea rows="3" maxlength="500"></textarea></label>
  <div class="resolve-dialog-actions">
    <button type="button" class="btn alt" data-resolve-cancel>Cancel</button>
    <button type="button" class="btn resolve" data-resolve-confirm></button>
  </div>`;
document.body.appendChild(resolveDialog);

let pendingResolve = null;
const resolveTitle = resolveDialog.querySelector('#resolve-dialog-title');
const resolveDescription = resolveDialog.querySelector('#resolve-dialog-description');
const resolveMark = resolveDialog.querySelector('.resolve-mark');
const resolveConfirmButton = resolveDialog.querySelector('[data-resolve-confirm]');
const resolveNote = resolveDialog.querySelector('.resolve-note');
const resolveNoteText = resolveNote.querySelector('textarea');
function cancelResolve() {
  resolveDialog.close();
  pendingResolve?.submitter?.focus();
  pendingResolve = null;
}
resolveDialog.querySelector('[data-resolve-cancel]').addEventListener('click', cancelResolve);
resolveConfirmButton.addEventListener('click', () => {
  if (!pendingResolve) return;
  const { form, submitter, action } = pendingResolve;
  pendingResolve = null;
  if (action.note) {
    // The note travels with the form as a hidden field.
    let field = form.querySelector('input[type="hidden"][name="' + action.note.field + '"]');
    if (!field) {
      field = document.createElement('input');
      field.type = 'hidden';
      field.name = action.note.field;
      form.appendChild(field);
    }
    field.value = resolveNoteText.value.trim();
  }
  resolveDialog.close();
  form.dataset.resolveConfirmed = 'true';
  if (submitter) form.requestSubmit(submitter);
  else form.requestSubmit();
});
resolveDialog.addEventListener('cancel', event => { event.preventDefault(); cancelResolve(); });
resolveDialog.addEventListener('click', event => { if (event.target === resolveDialog) cancelResolve(); });

document.addEventListener('submit', event => {
  const action = dialogActions[event.submitter?.name];
  if (!action) return;
  const form = event.target;
  if (form.dataset.resolveConfirmed === 'true') {
    delete form.dataset.resolveConfirmed;
    return;
  }
  event.preventDefault();
  pendingResolve = { form, submitter: event.submitter, action };
  resolveTitle.textContent = action.title;
  resolveDescription.textContent = action.text;
  resolveConfirmButton.textContent = action.button;
  resolveConfirmButton.classList.toggle('void-action', action.danger);
  resolveConfirmButton.classList.toggle('resolve', !action.danger);
  resolveMark.classList.toggle('void-mark', action.danger);
  resolveMark.innerHTML = action.mark;
  resolveNote.hidden = !action.note;
  resolveNoteText.value = '';
  if (action.note) {
    resolveNote.querySelector('span').textContent = action.note.label;
    resolveNoteText.placeholder = action.note.placeholder;
  }
  resolveDialog.showModal();
  resolveDialog.querySelector('[data-resolve-cancel]').focus();
});
</script>
</main>
<script src="calendar.js"></script>
</body>
</html>
