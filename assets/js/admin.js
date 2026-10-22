/**
 * Theme Check2 Admin Scripts
 * Handles real-time search, instant client-side filter, check-all toggles, and code snippet preview.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var searchInput    = document.getElementById('theme-check2-search');
		var counterEl      = document.getElementById('theme-check2-counter');
		var noResultsEl    = document.getElementById('theme-check2-no-results');
		var findingsTable  = document.getElementById('theme-check2-findings-table');
		var severityBoxes  = document.querySelectorAll('input[name="severity[]"]');
		var categoryBoxes  = document.querySelectorAll('input[name="category[]"]');

		// 1. Select All / Deselect All
		document.querySelectorAll('.theme-check2-check-all, .theme-check2-uncheck-all').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				var targetName = btn.getAttribute('data-target');
				var isCheck    = btn.classList.contains('theme-check2-check-all');
				var boxes      = document.querySelectorAll('input[name="' + targetName + '"]');

				boxes.forEach(function (cb) {
					cb.checked = isCheck;
				});

				applyLiveFilter();
			});
		});

		// 2. Code Snippet Toggles
		document.querySelectorAll('.theme-check2-snippet-toggle').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetId   = btn.getAttribute('data-target');
				var snippetRow = document.getElementById(targetId);

				if (!snippetRow) {
					return;
				}

				if (snippetRow.style.display === 'none' || snippetRow.style.display === '') {
					snippetRow.style.display = 'table-row';
					btn.textContent = 'Tutup Kode';
					btn.classList.add('button-secondary');
				} else {
					snippetRow.style.display = 'none';
					btn.textContent = 'Lihat Kode';
					btn.classList.remove('button-secondary');
				}
			});
		});

		// 3. Live Client-Side Filter & Search
		function getCheckedValues(nodeList) {
			var values = [];
			nodeList.forEach(function (cb) {
				if (cb.checked) {
					values.push(cb.value);
				}
			});
			return values;
		}

		function applyLiveFilter() {
			if (!findingsTable) {
				return;
			}

			var activeSeverities = getCheckedValues(severityBoxes);
			var activeCategories = getCheckedValues(categoryBoxes);
			var query            = searchInput ? searchInput.value.toLowerCase().trim() : '';

			var rows = findingsTable.querySelectorAll('tbody tr.theme-check2-row');
			var totalCount   = rows.length;
			var visibleCount = 0;

			rows.forEach(function (row) {
				var rowSeverity = row.getAttribute('data-severity');
				var rowCategory = row.getAttribute('data-category');
				var rowText     = row.textContent.toLowerCase();

				// Filter by severity: if empty, treat as none or all? If checkboxes are used, empty means none visible
				var matchesSeverity = (activeSeverities.length === 0) ? false : activeSeverities.indexOf(rowSeverity) !== -1;
				var matchesCategory = (activeCategories.length === 0) ? false : activeCategories.indexOf(rowCategory) !== -1;
				var matchesSearch   = query === '' || rowText.indexOf(query) !== -1;

				var isVisible = matchesSeverity && matchesCategory && matchesSearch;

				// Find associated snippet row if any
				var toggleBtn = row.querySelector('.theme-check2-snippet-toggle');
				var snippetRow = null;
				if (toggleBtn) {
					snippetRow = document.getElementById(toggleBtn.getAttribute('data-target'));
				}

				if (isVisible) {
					row.style.display = '';
					visibleCount++;
				} else {
					row.style.display = 'none';
					if (snippetRow) {
						snippetRow.style.display = 'none';
						if (toggleBtn) {
							toggleBtn.textContent = 'Lihat Kode';
						}
					}
				}
			});

			// Update counter
			if (counterEl) {
				counterEl.textContent = 'Menampilkan ' + visibleCount + ' dari ' + totalCount + ' temuan';
			}

			// Show/hide empty state
			if (noResultsEl) {
				noResultsEl.style.display = (visibleCount === 0 && totalCount > 0) ? 'block' : 'none';
			}
		}

		// Listen on live search input
		if (searchInput) {
			searchInput.addEventListener('input', applyLiveFilter);
		}

		// Listen on checkbox changes
		severityBoxes.forEach(function (cb) {
			cb.addEventListener('change', applyLiveFilter);
		});
		categoryBoxes.forEach(function (cb) {
			cb.addEventListener('change', applyLiveFilter);
		});
	});
})();