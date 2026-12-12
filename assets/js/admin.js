/**
 * Widgetoscope – Widget Usage Audit for Elementor - admin page.
 *
 * All data from the server is inserted as text (never as HTML), because post
 * titles and widget names come from user content.
 */
/* global jQuery, Chart, wafeAdmin */
jQuery(function ($) {
	'use strict';

	var strings = wafeAdmin.strings;
	var charts = {};

	/**
	 * Replace %s / %1$s style placeholders.
	 */
	function sprintf(format) {
		var args = Array.prototype.slice.call(arguments, 1);
		var index = 0;
		return format.replace(/%(?:(\d+)\$)?s/g, function (match, position) {
			var value = position ? args[position - 1] : args[index++];
			return value === undefined ? '' : String(value);
		});
	}

	/**
	 * POST to admin-ajax with the nonce added.
	 */
	function request(action, data) {
		return $.ajax({
			url: wafeAdmin.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: $.extend({ action: action, nonce: wafeAdmin.nonce }, data || {})
		});
	}

	/* ---------------------------------------------------------------------
	 * Analysis (runs in batches so large sites don't time out)
	 * ------------------------------------------------------------------- */

	$('#wafe-analyze-btn').on('click', function () {
		var $btn = $(this);
		var $progress = $('#wafe-progress');
		var $bar = $progress.find('.wafe-progress-bar');
		var $fill = $progress.find('.wafe-progress-fill');
		var $text = $progress.find('.wafe-progress-text');

		$btn.prop('disabled', true).text(strings.analyzing);
		$fill.css('width', '0%');
		$progress.show();

		function fail() {
			window.alert(strings.error);
			$btn.prop('disabled', false).text(strings.runAnalysis);
			$progress.hide();
		}

		function runBatch(offset) {
			request('wafe_analyze', { offset: offset })
				.done(function (response) {
					if (!response || !response.success) {
						fail();
						return;
					}

					var result = response.data;
					var percent = result.total > 0 ? Math.round((result.processed / result.total) * 100) : 100;

					$fill.css('width', percent + '%');
					$bar.attr('aria-valuenow', percent);
					$text.text(sprintf(strings.progress, result.processed, result.total));

					if (result.done) {
						window.location.reload();
					} else {
						runBatch(result.processed);
					}
				})
				.fail(fail);
		}

		runBatch(0);
	});

	$('#wafe-clear-btn').on('click', function () {
		if (!window.confirm(strings.confirmClear)) {
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true).text(strings.clearing);

		request('wafe_clear_data')
			.done(function (response) {
				if (response && response.success) {
					window.location.reload();
				} else {
					window.alert(strings.error);
				}
			})
			.fail(function () {
				window.alert(strings.error);
			})
			.always(function () {
				$btn.prop('disabled', false).text(strings.clearData);
			});
	});

	/* ---------------------------------------------------------------------
	 * Export
	 * ------------------------------------------------------------------- */

	$('#wafe-export-download-btn').on('click', function () {
		var $btn = $(this);
		var $status = $('#wafe-export-status');
		var format = $('input[name="wafe_export_format"]:checked').val();
		var type = $('input[name="wafe_export_type"]:checked').val();

		if (!format || !type) {
			window.alert(strings.selectExport);
			return;
		}

		$btn.prop('disabled', true);
		$status.show();

		var fields = { action: 'wafe_export_data', nonce: wafeAdmin.nonce, format: format, type: type };
		var $form = $('<form>', { method: 'POST', action: wafeAdmin.ajaxUrl, target: '_blank' });

		$.each(fields, function (name, value) {
			$('<input>', { type: 'hidden', name: name, value: value }).appendTo($form);
		});

		$form.appendTo('body').trigger('submit').remove();

		setTimeout(function () {
			$btn.prop('disabled', false);
			$status.hide();
		}, 2000);
	});

	/* ---------------------------------------------------------------------
	 * Detail modal
	 * ------------------------------------------------------------------- */

	var $modal = $('#wafe-modal');
	var $modalTitle = $('#wafe-modal-title');
	var $modalBody = $('#wafe-modal-body');
	var lastFocus = null;

	function openModal(title) {
		lastFocus = document.activeElement;
		$modalTitle.text(title);
		$modalBody.empty().append($('<p>').text(strings.loading));
		$modal.show();
		$modal.find('.wafe-modal-close').trigger('focus');
	}

	function closeModal() {
		$modal.hide();
		if (lastFocus) {
			$(lastFocus).trigger('focus');
		}
	}

	function showModalError() {
		$modalTitle.text(strings.errorTitle);
		$modalBody.empty().append($('<p>').text(strings.loadFailed));
	}

	/**
	 * Build a table. Each cell is a string (inserted as text) or a jQuery element.
	 */
	function buildTable(headers, rows) {
		var $table = $('<table class="wp-list-table widefat fixed striped">');
		var $headRow = $('<tr>');
		var $tbody = $('<tbody>');

		headers.forEach(function (header) {
			$('<th>').text(header).appendTo($headRow);
		});
		$('<thead>').append($headRow).appendTo($table);

		if (!rows.length) {
			$('<tr>').append($('<td>').attr('colspan', headers.length).text(strings.noResults)).appendTo($tbody);
		}

		rows.forEach(function (cells) {
			var $row = $('<tr>');
			cells.forEach(function (cell) {
				var $cell = $('<td>');
				if (cell instanceof $) {
					$cell.append(cell);
				} else {
					$cell.text(cell);
				}
				$row.append($cell);
			});
			$tbody.append($row);
		});

		return $table.append($tbody);
	}

	$(document).on('click', '.wafe-view-details', function () {
		openModal(strings.loading);

		request('wafe_get_content_details', { widget_name: String($(this).data('widget')) })
			.done(function (response) {
				if (!response || !response.success) {
					showModalError();
					return;
				}

				var rows = response.data.items.map(function (item) {
					var title = item.url
						? $('<a>', { href: item.url, target: '_blank', rel: 'noopener noreferrer' }).text(item.title)
						: item.title;
					return [title, item.type, String(item.widget_count), item.date];
				});

				$modalTitle.text(sprintf(strings.contentUsing, response.data.title));
				$modalBody.empty().append(buildTable([strings.colTitle, strings.colType, strings.colWidgetCount, strings.colDate], rows));
			})
			.fail(showModalError);
	});

	$(document).on('click', '.wafe-view-content-type', function () {
		openModal(strings.loading);

		request('wafe_get_content_type_widgets', { post_type: String($(this).data('post-type')) })
			.done(function (response) {
				if (!response || !response.success) {
					showModalError();
					return;
				}

				var rows = response.data.items.map(function (item) {
					var $name = $('<span>')
						.append($('<strong>').text(item.display_name))
						.append('<br>')
						.append($('<small>').text(item.name));
					return [$name, String(item.content_count), String(item.total_usage)];
				});

				$modalTitle.text(sprintf(strings.widgetsIn, response.data.title));
				$modalBody.empty().append(buildTable([strings.colWidget, strings.colContentCount, strings.colTotalUsage], rows));
			})
			.fail(showModalError);
	});

	$modal.on('click', '.wafe-modal-close', closeModal);

	$modal.on('click', function (event) {
		if (event.target === $modal[0]) {
			closeModal();
		}
	});

	$(document).on('keydown', function (event) {
		if (event.key === 'Escape' && $modal.is(':visible')) {
			closeModal();
		}
	});

	/* ---------------------------------------------------------------------
	 * Sortable / filterable tables
	 * ------------------------------------------------------------------- */

	$('.wafe-filter-table').each(function () {
		var $table = $(this);
		var $tbody = $table.find('tbody');
		var $rows = $tbody.children('tr');
		var $search = $($table.data('search'));
		var $status = $table.data('status') ? $($table.data('status')) : $();
		var $sort = $($table.data('sort'));
		var $order = $($table.data('order'));
		var $reset = $($table.data('reset'));
		var $empty = $('<tr class="wafe-no-results">')
			.append($('<td>').attr('colspan', $table.find('thead th').length).text(strings.noResults))
			.hide()
			.appendTo($tbody);

		function update() {
			var term = String($search.val() || '').toLowerCase().trim();
			var status = $status.length ? $status.val() : 'all';
			var field = $sort.val();
			var direction = $order.val() === 'desc' ? -1 : 1;

			var sorted = $rows.get().sort(function (a, b) {
				var aVal = $(a).data(field);
				var bVal = $(b).data(field);

				if (typeof aVal === 'number' && typeof bVal === 'number') {
					return (aVal - bVal) * direction;
				}
				return String(aVal).localeCompare(String(bVal)) * direction;
			});

			var visible = 0;
			sorted.forEach(function (row) {
				var $row = $(row);
				var matches = String($row.data('search-text')).indexOf(term) !== -1 &&
					(status === 'all' || $row.data('status') === status);

				$row.toggle(matches);
				if (matches) {
					visible++;
				}
				$tbody.append(row);
			});

			$empty.toggle(visible === 0).appendTo($tbody);

			$table.find('.wafe-sortable')
				.removeClass('wafe-sorted-asc wafe-sorted-desc')
				.removeAttr('aria-sort');
			$table.find('.wafe-sortable[data-sort="' + field + '"]')
				.addClass('wafe-sorted-' + $order.val())
				.attr('aria-sort', direction === 1 ? 'ascending' : 'descending');
		}

		$search.on('input', update);
		$status.on('change', update);
		$sort.on('change', update);
		$order.on('change', update);

		$reset.on('click', function () {
			$search.val('');
			$status.val($status.data('default'));
			$sort.prop('selectedIndex', 0);
			$order.val('asc');
			update();
		});

		$table.find('.wafe-sortable').on('click', function () {
			var field = $(this).data('sort');

			if ($sort.val() === field) {
				$order.val($order.val() === 'asc' ? 'desc' : 'asc');
			} else {
				$sort.val(field);
				$order.val('asc');
			}
			update();
		});

		update();
	});

	/* ---------------------------------------------------------------------
	 * Charts
	 * ------------------------------------------------------------------- */

	function loadChart(canvas) {
		var $canvas = $(canvas);
		var key = $canvas.data('chart');
		var type = $canvas.data('chart-type');

		return request('wafe_get_chart_data', { chart_type: key })
			.done(function (response) {
				if (!response || !response.success) {
					return;
				}

				if (charts[key + type]) {
					charts[key + type].destroy();
				}

				var options = {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: {
							display: type !== 'bar',
							position: 'bottom',
							labels: { padding: 20, usePointStyle: true }
						}
					}
				};

				if (type === 'bar') {
					options.scales = { y: { beginAtZero: true, ticks: { precision: 0 } } };
				}

				charts[key + type] = new Chart(canvas, { type: type, data: response.data, options: options });
			});
	}

	function loadAllCharts() {
		var $canvases = $('canvas[data-chart]');
		if (!$canvases.length || typeof Chart === 'undefined') {
			return $.Deferred().resolve().promise();
		}

		var $loading = $('#wafe-charts-loading').show();
		var requests = $canvases.map(function () {
			return loadChart(this);
		}).get();

		return $.when.apply($, requests).always(function () {
			$loading.hide();
		});
	}

	$('#wafe-refresh-charts').on('click', function () {
		var $btn = $(this).prop('disabled', true).text(strings.refreshing);

		loadAllCharts().always(function () {
			$btn.prop('disabled', false).text(strings.refreshCharts);
		});
	});

	loadAllCharts();
});
