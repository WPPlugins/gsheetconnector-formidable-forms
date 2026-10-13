/**
 * Error Log card (Integration tab / System Status) - Clear Logs + Copy Logs.
 *
 * Markup rendered by gscfrmdform_error_logs::render_page_html().
 *
 * @since 2.1
 */
jQuery(function ($) {
	$(document).on('click', '#gscfrmd-clear-error-logs-btn', function () {
		$.post(ajaxurl, {
			action: 'gscfrmd_clear_error_logs',
			security: $('#gscfrmd-error-logs-nonce').val()
		}).always(function () {
			location.reload();
		});
	});

	$(document).on('click', '#gscfrmd-copy-error-logs', function () {
		var rows = [];
		$('.error-log-table tbody tr').each(function () {
			var cells = [];
			$(this).find('td').each(function () {
				cells.push($(this).text().trim().replace(/\s+/g, ' '));
			});
			rows.push(cells.join(' | '));
		});
		var text = rows.join('\n');
		var done = function () {
			$('.gscfrmd-copy-error-msg').removeClass('d-none');
			setTimeout(function () {
				$('.gscfrmd-copy-error-msg').addClass('d-none');
			}, 2000);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done, done);
		} else {
			var $t = $('<textarea>').val(text).appendTo('body').select();
			try {
				document.execCommand('copy');
			} catch (e) {}
			$t.remove();
			done();
		}
	});
});
