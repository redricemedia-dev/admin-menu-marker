(function () {
	'use strict';

	var palette = null;
	var input = null;
	var results = null;
	var allItems = [];
	var visibleItems = [];
	var activeIndex = 0;
	var previousFocus = null;

	function isEditableTarget(target) {
		if (!target) {
			return false;
		}

		var tagName = target.tagName ? target.tagName.toLowerCase() : '';
		return tagName === 'input' || tagName === 'textarea' || tagName === 'select' || target.isContentEditable;
	}

	function collectItems() {
		var seen = {};
		allItems = [];

		document.querySelectorAll('#adminmenu > li.menu-top > a').forEach(function (link) {
			var parent = link.parentElement;
			var labelNode = link.querySelector('.wp-menu-name');
			var iconNode = link.querySelector('.wp-menu-image');
			var label = labelNode ? labelNode.textContent.trim() : link.textContent.trim();
			var href = link.href;

			if (!parent || !label || !href || parent.id === 'collapse-menu' || seen[href]) {
				return;
			}

			seen[href] = true;
			var iconClasses = [];
			if (iconNode) {
				iconNode.classList.forEach(function (className) {
					if (className.indexOf('dashicons-') === 0) {
						iconClasses.push(className);
					}
				});
			}

			allItems.push({
				label: label,
				href: href,
				search: label.toLocaleLowerCase(),
				iconClasses: iconClasses
			});
		});
	}

	function createPalette() {
		palette = document.createElement('div');
		palette.id = 'amm-command-palette';
		palette.hidden = true;
		palette.setAttribute('role', 'dialog');
		palette.setAttribute('aria-modal', 'true');
		palette.setAttribute('aria-label', AdminMenuMarkerCommandPalette.title);

		var dialog = document.createElement('div');
		dialog.className = 'amm-command-dialog';

		var header = document.createElement('div');
		header.className = 'amm-command-header';

		var title = document.createElement('span');
		title.className = 'amm-command-title';
		title.textContent = AdminMenuMarkerCommandPalette.title;

		input = document.createElement('input');
		input.type = 'search';
		input.className = 'amm-command-input';
		input.placeholder = AdminMenuMarkerCommandPalette.placeholder;
		input.autocomplete = 'off';
		input.setAttribute('aria-label', AdminMenuMarkerCommandPalette.placeholder);

		results = document.createElement('ul');
		results.className = 'amm-command-results';
		results.setAttribute('role', 'listbox');

		var footer = document.createElement('div');
		footer.className = 'amm-command-footer';
		footer.textContent = AdminMenuMarkerCommandPalette.hint;

		header.appendChild(title);
		header.appendChild(input);
		dialog.appendChild(header);
		dialog.appendChild(results);
		dialog.appendChild(footer);
		palette.appendChild(dialog);
		document.body.appendChild(palette);

		input.addEventListener('input', filterItems);
		palette.addEventListener('mousedown', function (event) {
			if (event.target === palette) {
				closePalette();
			}
		});
	}

	function renderItems() {
		results.innerHTML = '';

		if (!visibleItems.length) {
			var empty = document.createElement('li');
			empty.className = 'amm-command-empty';
			empty.textContent = AdminMenuMarkerCommandPalette.empty;
			results.appendChild(empty);
			return;
		}

		visibleItems.forEach(function (item, index) {
			var row = document.createElement('li');
			row.className = 'amm-command-result' + (index === activeIndex ? ' is-active' : '');
			row.setAttribute('role', 'option');
			row.setAttribute('aria-selected', index === activeIndex ? 'true' : 'false');

			var link = document.createElement('a');
			link.className = 'amm-command-link';
			link.href = item.href;

			var icon = document.createElement('span');
			icon.className = 'amm-command-icon';
			item.iconClasses.forEach(function (className) {
				icon.classList.add(className);
			});

			var label = document.createElement('span');
			label.textContent = item.label;

			link.appendChild(icon);
			link.appendChild(label);
			row.appendChild(link);
			results.appendChild(row);
		});

		var active = results.querySelector('.is-active');
		if (active) {
			active.scrollIntoView({ block: 'nearest' });
		}
	}

	function filterItems() {
		var query = input.value.trim().toLocaleLowerCase();
		visibleItems = allItems.filter(function (item) {
			return !query || item.search.indexOf(query) !== -1;
		});
		activeIndex = 0;
		renderItems();
	}

	function openPalette() {
		collectItems();
		visibleItems = allItems.slice();
		activeIndex = 0;
		previousFocus = document.activeElement;
		palette.hidden = false;
		input.value = '';
		renderItems();
		window.setTimeout(function () {
			input.focus();
		}, 0);
	}

	function closePalette() {
		palette.hidden = true;
		if (previousFocus && typeof previousFocus.focus === 'function') {
			previousFocus.focus();
		}
	}

	function moveSelection(direction) {
		if (!visibleItems.length) {
			return;
		}
		activeIndex = (activeIndex + direction + visibleItems.length) % visibleItems.length;
		renderItems();
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (typeof AdminMenuMarkerCommandPalette === 'undefined') {
			return;
		}
		createPalette();
	});

	document.addEventListener('keydown', function (event) {
		if ((event.ctrlKey || event.metaKey) && event.key.toLocaleLowerCase() === 'k') {
			if (isEditableTarget(event.target) && palette && palette.hidden) {
				return;
			}
			event.preventDefault();
			if (palette && palette.hidden) {
				openPalette();
			} else if (palette) {
				closePalette();
			}
			return;
		}

		if (!palette || palette.hidden) {
			return;
		}

		if (event.key === 'Escape') {
			event.preventDefault();
			closePalette();
		} else if (event.key === 'ArrowDown') {
			event.preventDefault();
			moveSelection(1);
		} else if (event.key === 'ArrowUp') {
			event.preventDefault();
			moveSelection(-1);
		} else if (event.key === 'Enter' && visibleItems.length) {
			event.preventDefault();
			window.location.href = visibleItems[activeIndex].href;
		}
	});
}());
