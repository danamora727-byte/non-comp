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
</script>
</main>
<script src="calendar.js"></script>
</body>
</html>

