(function ($) {
	'use strict';

	if (typeof wptsAiSlotFinder === 'undefined') {
		return;
	}

	var i18n = wptsAiSlotFinder.i18n || {};

	function resolveFbuilderForms() {
		if (typeof window.fbuilderjQuery !== 'undefined' && window.fbuilderjQuery.fbuilder && window.fbuilderjQuery.fbuilder.forms) {
			return window.fbuilderjQuery.fbuilder.forms;
		}
		if ($ && $.fbuilder && $.fbuilder.forms) {
			return $.fbuilder.forms;
		}
		return null;
	}

	function findFslotsControl(instanceSuffix) {
		var forms = resolveFbuilderForms();
		if (!forms || !forms[instanceSuffix]) {
			return null;
		}
		var items = forms[instanceSuffix].getItems();
		if (!items || !items.length) {
			return null;
		}
		for (var i = 0; i < items.length; i++) {
			if (items[i] && items[i].ftype === 'fslots') {
				return items[i];
			}
		}
		return null;
	}

	function escapeHtml(str) {
		return String(str === null || typeof str === 'undefined' ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function initFinder($wrap) {
		var calendarId     = parseInt($wrap.attr('data-calendar-id'), 10) || 0;
		var instanceSuffix = $wrap.attr('data-instance-suffix') || '_1';
		var $input         = $wrap.find('.wpts-ai-finder-input');
		var $hp            = $wrap.find('.wpts-ai-finder-hp');
		var $btn           = $wrap.find('.wpts-ai-finder-btn');
		var $btnLabel      = $wrap.find('.wpts-ai-finder-btn-label');
		var $results       = $wrap.find('.wpts-ai-finder-results');
		var isBusy         = false;

		if (!calendarId || !$input.length) {
			return;
		}

		function setLoading(loading) {
			isBusy = loading;
			$btn.prop('disabled', loading).toggleClass('is-loading', loading);
			$input.prop('disabled', loading);
			$btnLabel.text(loading ? (i18n.searching || 'Searching...') : (i18n.findSlots || 'Find Slots'));
		}

		function showMessage(msg, typeClass) {
			$results
				.html('<div class="wpts-ai-finder-msg ' + escapeHtml(typeClass || 'is-info') + '">' + escapeHtml(msg) + '</div>')
				.removeAttr('hidden');
		}

		function renderResults(data) {
			var slots = (data && $.isArray(data.slots)) ? data.slots : [];
			if (!slots.length) {
				showMessage(i18n.noSlots || 'No matching open slots were found.', 'is-empty');
				return;
			}

			var html = '';
			if (data.is_fallback) {
				html += '<div class="wpts-ai-finder-summary is-fallback">' + escapeHtml(i18n.fallbackHeading || 'No exact match for that window — here are the next available times:') + '</div>';
			} else if (data.summary) {
				html += '<div class="wpts-ai-finder-summary">' + escapeHtml(data.summary) + '</div>';
			}

			html += '<div class="wpts-ai-finder-slots" role="list">';
			for (var i = 0; i < slots.length; i++) {
				var s = slots[i];
				var metaParts = [];
				if (s.formatted_price) {
					metaParts.push(s.formatted_price);
				}
				if (s.capacity > 1 && typeof s.remaining !== 'undefined') {
					metaParts.push((i18n.seatsLeft || '%d left').replace('%d', s.remaining));
				}
				if (data.has_quantity && s.quantity > 1) {
					metaParts.push((i18n.forGuests || 'for %d').replace('%d', s.quantity));
				}

				html += '<button type="button" class="wpts-ai-finder-slot" role="listitem"' +
					' data-date="' + escapeHtml(s.date) + '"' +
					' data-time="' + escapeHtml(s.time) + '"' +
					' data-qty="' + escapeHtml(s.quantity || 1) + '">' +
					'<span class="wpts-ai-slot-date">' +
						(s.weekday ? '<span class="wpts-ai-slot-day">' + escapeHtml(s.weekday) + '</span> ' : '') +
						escapeHtml(s.display_date || s.date) +
					'</span>' +
					'<span class="wpts-ai-slot-time">' + escapeHtml(s.display_time || s.time) + '</span>' +
					(metaParts.length ? '<span class="wpts-ai-slot-meta">' + escapeHtml(metaParts.join(' · ')) + '</span>' : '') +
				'</button>';
			}
			html += '</div>';
			html += '<div class="wpts-ai-finder-feedback" aria-live="polite" hidden></div>';

			$results.html(html).removeAttr('hidden');
		}

		function performSearch(queryText) {
			var q = $.trim(queryText || '');
			if (!q) {
				showMessage(i18n.emptyQuery || 'Please enter a date or time preference.', 'is-error');
				$input.focus();
				return;
			}
			if (isBusy) {
				return;
			}

			setLoading(true);

			var headers = { 'Content-Type': 'application/json' };
			if (wptsAiSlotFinder.nonce) {
				headers['X-WP-Nonce'] = wptsAiSlotFinder.nonce;
			}

			$.ajax({
				url: wptsAiSlotFinder.endpoint,
				method: 'POST',
				dataType: 'json',
				contentType: 'application/json; charset=UTF-8',
				headers: headers,
				xhrFields: { withCredentials: true },
				data: JSON.stringify({
					calendar_id: calendarId,
					query: q,
					website: $hp.val() || ''
				}),
				success: function (resp) {
					setLoading(false);
					renderResults(resp);
				},
				error: function (xhr) {
					setLoading(false);
					var errMsg = i18n.networkError || 'Could not check availability right now.';
					if (xhr && xhr.responseJSON) {
						if (xhr.responseJSON.message) {
							errMsg = xhr.responseJSON.message;
						}
						if (xhr.responseJSON.data && xhr.responseJSON.data.debug_error && window.console && console.warn) {
							console.warn('[WP Time Slots AI Slot Finder]', xhr.responseJSON.data.debug_error);
						}
					}
					showMessage(errMsg, 'is-error');
				}
			});
		}

		$btn.on('click', function () {
			performSearch($input.val());
		});

		$input.on('keydown', function (e) {
			if (e.key === 'Enter' || e.keyCode === 13) {
				e.preventDefault();
				performSearch($input.val());
			}
		});

		$wrap.on('click', '.wpts-ai-finder-chip', function () {
			var chipQuery = $(this).attr('data-query') || $(this).text();
			$input.val(chipQuery);
			performSearch(chipQuery);
		});

		$results.on('click', '.wpts-ai-finder-slot', function () {
			var $slotBtn  = $(this);
			var dateStr   = $slotBtn.attr('data-date') || '';
			var timeStr   = $slotBtn.attr('data-time') || '';
			var qty       = parseInt($slotBtn.attr('data-qty'), 10) || 1;
			var $feedback = $results.find('.wpts-ai-finder-feedback');

			var ctrl = findFslotsControl(instanceSuffix);
			if (!ctrl || typeof ctrl.preselectSlot !== 'function') {
				$feedback
					.removeClass('is-ok')
					.addClass('is-error')
					.text(i18n.slotUnavailable || 'Please select this time directly on the calendar below.')
					.removeAttr('hidden');
				return;
			}

			$slotBtn.prop('disabled', true);
			ctrl.preselectSlot(dateStr, timeStr, qty, function (res) {
				$slotBtn.prop('disabled', false);
				if (res && res.ok) {
					$results.find('.wpts-ai-finder-slot').removeClass('is-selected').attr('aria-pressed', 'false');
					$slotBtn.addClass('is-selected').attr('aria-pressed', 'true');
					$feedback
						.removeClass('is-error')
						.addClass('is-ok')
						.text(res.alreadySelected
							? (i18n.alreadySelected || 'That time slot is already selected below.')
							: (i18n.selectedOk || 'Time slot selected! Complete your details below to finish booking.'))
						.removeAttr('hidden');

					// Scroll smoothly toward the selected slots / next form input
					var $form = $('#cp_tslotsbooking_pform' + instanceSuffix);
					var $target = $form.find('.usedSlots').first();
					if (!$target.length) {
						$target = $form;
					}
					if ($target.length && $target.offset()) {
						var targetTop = $target.offset().top - 110;
						if (targetTop > $(window).scrollTop() + 40) {
							$('html, body').animate({ scrollTop: Math.max(0, targetTop) }, 300);
						}
					}
				} else {
					$feedback
						.removeClass('is-ok')
						.addClass('is-error')
						.text(i18n.slotUnavailable || 'That slot could not be selected. Please choose directly on the calendar below.')
						.removeAttr('hidden');
				}
			});
		});
	}

	$(function () {
		$('.wpts-ai-finder').each(function () {
			initFinder($(this));
		});
	});
})(jQuery);
