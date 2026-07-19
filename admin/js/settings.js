(function () {
	'use strict';

	function getContrastColor(hex) {
		var clean = String(hex || '').replace('#', '');

		if (clean.length === 3) {
			clean = clean.split('').map(function (character) {
				return character + character;
			}).join('');
		}

		var red = parseInt(clean.substring(0, 2), 16);
		var green = parseInt(clean.substring(2, 4), 16);
		var blue = parseInt(clean.substring(4, 6), 16);
		var luminance = (0.299 * red) + (0.587 * green) + (0.114 * blue);

		return luminance > 160 ? '#1d2327' : '#ffffff';
	}

	function updateRow(row) {
		var enabled = row.querySelector('.amm-enabled');
		var color = row.querySelector('.amm-color');
		var style = row.querySelector('.amm-style');
		var preview = row.querySelector('.amm-preview');

		if (!enabled || !color || !style || !preview) {
			return;
		}

		preview.classList.toggle('is-disabled', !enabled.checked);
		preview.dataset.style = style.value;
		preview.style.setProperty('--amm-color', color.value);
		preview.style.backgroundColor = style.value === 'background' ? color.value : '#1d2327';
		preview.style.color = style.value === 'background' ? getContrastColor(color.value) : '#f0f0f1';
		preview.style.boxShadow = style.value === 'border' ? 'inset 5px 0 0 ' + color.value : 'none';
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.amm-setting-row').forEach(function (row) {
			updateRow(row);

			row.querySelectorAll('input, select').forEach(function (control) {
				control.addEventListener('change', function () {
					updateRow(row);
				});

				control.addEventListener('input', function () {
					updateRow(row);
				});
			});
		});
	});
}());
