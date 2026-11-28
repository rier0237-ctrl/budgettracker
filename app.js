// Dashboard behavior for Personal Budget Expense Tracker.
document.addEventListener('DOMContentLoaded', function () {
  // Reload when the month changes
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.value) el.form.submit(); });
  });

  // Draw budget meter and category bars
  document.querySelectorAll('[data-pct]').forEach(function (el) {
    el.style.width = el.dataset.pct + '%';
  });

  // Confirm before deleting
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  // Filter the transaction table
  var search = document.getElementById('tx-search');
  var type = document.getElementById('tx-type');
  var table = document.getElementById('tx-table');
  var none = document.getElementById('tx-none');
  if (!search || !type || !table) return;

  function applyFilters() {
    var text = search.value.trim().toLowerCase();
    var shown = 0;
    table.querySelectorAll('tbody tr').forEach(function (row) {
      var matchText = row.textContent.toLowerCase().indexOf(text) !== -1;
      var matchType = !type.value || row.dataset.type === type.value;
      row.hidden = !(matchText && matchType);
      if (!row.hidden) shown++;
    });
    none.hidden = shown !== 0;
  }
  search.addEventListener('input', applyFilters);
  type.addEventListener('change', applyFilters);
});
