/*
	Spectral by HTML5 UP — Enhanced + Fixed
	Production Stable Version
*/

// A failed responsive candidate does not make browsers retry the img's src.
// Keep the original image available if a resized file is missing on the host.
(function() {
	var retried = new WeakSet();

	function retryOriginal(image) {
		if (!(image instanceof HTMLImageElement) || retried.has(image)) return;
		var original = image.getAttribute('src');
		var picture = image.parentElement && image.parentElement.tagName === 'PICTURE' ? image.parentElement : null;
		var sources = picture ? picture.querySelectorAll('source[srcset]') : [];
		if (!original || (!image.hasAttribute('srcset') && !sources.length)) return;
		if (image.currentSrc && image.currentSrc === image.src) return;

		retried.add(image);
		sources.forEach(function(source) { source.removeAttribute('srcset'); });
		image.removeAttribute('srcset');
		image.removeAttribute('sizes');
		image.src = original;
	}

	// Capture also handles images inserted later and native lazy loading errors.
	document.addEventListener('error', function(event) { retryOriginal(event.target); }, true);
	// Above-the-fold images may already have failed before this script loaded.
	document.querySelectorAll('img').forEach(function(image) {
		if (image.complete && image.naturalWidth === 0) retryOriginal(image);
	});
})();

(function($) {
	var i18n = window.RenoveeriI18n;
	var language = i18n ? i18n.language : 'et';
	var fallbackMessages = {
		apartment: 'Korteri remont', menuClose: 'Sulge menüü', sending: 'Saadan…',
		inquirySending: 'Saadan päringut…', file: 'fail',
		captchaMissing: 'Turvakontrolli ei õnnestunud laadida. Palun värskenda lehte või võta meiega ühendust.',
		captchaRequired: 'Palun kinnita, et sa ei ole robot.',
		sendFailed: 'Päringu saatmine ebaõnnestus. Palun proovi hiljem uuesti.',
		sendSuccess: 'Päring saadetud. Võtame sinuga ühendust.',
		serverError: 'Ühendus serveriga ebaõnnestus. Palun proovi hiljem uuesti.'
	};
	function t(key) { return i18n ? i18n.t(key) : (fallbackMessages[key] || key); }
	function route(key) { return i18n ? i18n.route(key) : (key === 'apartment' ? '/korteri-remont/' : '/kontakt.html'); }

	var $window = $(window),
		$body = $('body'),
		$wrapper = $('#page-wrapper'),
		$banner = $('#banner'),
		$header = $('#header'),
		$menu = $('#menu');

	// =============================
	// BREAKPOINTS
	// =============================
	breakpoints({
		xlarge: [ '1281px','1680px' ],
		large: [ '981px','1280px' ],
		medium: [ '737px','980px' ],
		small: [ '481px','736px' ],
		xsmall: [ null,'480px' ]
	});

	// =============================
	// INITIAL LOAD ANIMATION
	// =============================
	$window.on('load', function() {
		setTimeout(() => $body.removeClass('is-preload'), 100);
	});

	// =============================
	// MOBILE DETECTION
	// =============================
//	if (browser.mobile) {
//		$body.addClass('is-mobile');
//	} else {
//		breakpoints.on('>medium', () => $body.removeClass('is-mobile'));
//		breakpoints.on('<=medium', () => $body.addClass('is-mobile'));
//	}

	// =============================
	// SMOOTH SCROLL
	// =============================
	$('.scrolly').scrolly({
		speed: 1500,
		offset: $header.length ? $header.outerHeight() : 0
	});

	// =============================
	// MENU PANEL (HTML5UP)
	// =============================
	if ($menu.length) {

		// Share the apartment service link across the existing desktop/mobile menu.
		var serviceMenu = $menu[0].querySelector('.submenu-items');
		if (serviceMenu && !Array.from(serviceMenu.querySelectorAll('a')).some(function(link) {
			return new URL(link.href).pathname.replace(/index\.html$/, '') === route('apartment');
		})) {
			var apartmentItem = document.createElement('li');
			var apartmentLink = document.createElement('a');
			apartmentLink.href = route('apartment');
			apartmentLink.textContent = t('apartment');
			apartmentItem.appendChild(apartmentLink);
			serviceMenu.prepend(apartmentItem);
		}

		$menu
			.append($('<a href="#menu" class="close"></a>').attr('aria-label', t('menuClose')))
			.appendTo($body)
			.panel({
				delay: 300,
				hideOnClick: true,
				hideOnSwipe: true,
				resetScroll: true,
				resetForms: true,
				side: 'right',
				target: $body,
				visibleClass: 'is-menu-visible'
			});

		// Keep keyboard focus and expanded state in sync with the existing panel.
		var menuElement = $menu[0];
		var menuTrigger = document.querySelector('.menuToggle');
		var menuWasOpen = false;
		function syncMenuState() {
			var open = $body.hasClass('is-menu-visible');
			menuElement.inert = !open;
			if (menuTrigger) menuTrigger.setAttribute('aria-expanded', String(open));
			if (open && !menuWasOpen) menuElement.querySelector('a, button')?.focus();
			if (!open && menuWasOpen && menuTrigger) menuTrigger.focus();
			menuWasOpen = open;
		}
		new MutationObserver(syncMenuState).observe(document.body, {attributes: true, attributeFilter: ['class']});
		syncMenuState();
		menuElement.querySelectorAll('.submenu-header').forEach(function(header) {
			header.setAttribute('role', 'button');
			header.tabIndex = 0;
			var submenu = header.closest('.submenu');
			function syncSubmenu() { header.setAttribute('aria-expanded', String(submenu.classList.contains('open'))); }
			new MutationObserver(syncSubmenu).observe(submenu, {attributes: true, attributeFilter: ['class']});
			syncSubmenu();
			header.addEventListener('keydown', function(event) {
				if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); header.click(); }
			});
		});

		// ESC closes menu
		$(document).on('keydown', e => {
			if(e.key === "Escape")
				$body.removeClass('is-menu-visible');
		});

		document.addEventListener('click', function(event) {
			var trigger = event.target.closest && event.target.closest('#open-services');

			if(!trigger) return;

			event.preventDefault();
			event.stopPropagation();

			if(event.stopImmediatePropagation)
				event.stopImmediatePropagation();

			$body.addClass('is-menu-visible');

			setTimeout(function() {
				var services = document.querySelector('#menu .submenu');

				if(services)
					services.classList.add('open');
			}, 50);
		}, true);
	}

	// =============================
	// HEADER SHRINK ON SCROLL
	// =============================
	$window.on('scroll', function(){

		if($window.scrollTop() > 80)
			$header.addClass('scrolled');
		else
			$header.removeClass('scrolled');

	});

	// =============================
	// BANNER ALT HEADER
	// =============================
	if ($banner.length > 0 && $header.hasClass('alt')) {

		$window.on('resize', debounce(() => {
			$window.trigger('scroll');
		}, 150));

		$banner.scrollex({
			bottom: $header.outerHeight() + 1,
			terminate: () => $header.removeClass('alt'),
			enter: () => $header.addClass('alt'),
			leave: () => $header.removeClass('alt')
		});
	}

	// =============================
	// FORM DOUBLE SUBMIT PROTECTION
	// =============================
	$('form').on('submit', function(){
		var $btn = $(this).find('input[type=submit]');
		if($btn.data('submitted')) return false;
		$btn.data('submitted', true).val(t('sending'));
	});

	// =============================
	// LAZY IMAGE AUTO
	// =============================
	$('img').each(function(){
		if(!$(this).attr('loading') && !$(this).is('.hero-logo, .home-hero-logo, .site-logo'))
			$(this).attr('loading','lazy');
	});

	// =============================
	// FILE UPLOAD PREVIEWS
	// =============================
	(function initFileUploadPreviews() {
		var inputs = document.querySelectorAll('input[type="file"][name="attachments[]"]');
		var imagePattern = /\.(jpe?g|png|gif|webp)$/i;

		if (!inputs.length) {
			return;
		}

		if (!document.getElementById('file-upload-preview-styles')) {
			var style = document.createElement('style');
			style.id = 'file-upload-preview-styles';
			style.textContent = '.file-upload-preview{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0 24px;width:100%;letter-spacing:0;text-transform:none}.file-upload-preview[hidden]{display:none}.file-preview-item{display:flex;gap:10px;align-items:center;min-width:0;padding:10px;border:1px solid rgba(255,255,255,.22);border-radius:8px;background:rgba(255,255,255,.07);color:#fff}.file-preview-thumb{width:58px;height:58px;flex:0 0 58px;border-radius:6px;object-fit:cover;background:rgba(0,0,0,.18)}.file-preview-icon{width:58px;height:58px;flex:0 0 58px;display:flex;align-items:center;justify-content:center;border-radius:6px;background:rgba(255,255,255,.12);font-size:.72em;font-weight:700;letter-spacing:.04em;text-transform:uppercase}.file-preview-meta{min-width:0}.file-preview-name{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82em;line-height:1.35}.file-preview-size{display:block;color:rgba(255,255,255,.68);font-size:.72em;line-height:1.35}.file-preview-remove{flex:0 0 auto;margin-left:auto;width:34px;height:34px;border:1px solid rgba(255,255,255,.35);border-radius:50%;background:rgba(0,0,0,.12);color:#fff;cursor:pointer;font-size:20px;line-height:1;padding:0}.file-preview-remove:hover{background:rgba(255,255,255,.16)}@media screen and (max-width:736px){.file-upload-preview{grid-template-columns:1fr}.file-preview-item{padding:9px}.file-preview-thumb,.file-preview-icon{width:52px;height:52px;flex-basis:52px}}';
			document.head.appendChild(style);
		}

		function formatSize(bytes) {
			if (!bytes && bytes !== 0) {
				return '';
			}

			if (bytes < 1024) {
				return bytes + ' B';
			}

			if (bytes < 1024 * 1024) {
				return (bytes / 1024).toFixed(1) + ' KB';
			}

			return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
		}

		function getExtension(fileName) {
			var parts = fileName.split('.');
			return parts.length > 1 ? parts.pop().slice(0, 5) : t('file');
		}

		function getFileKey(file) {
			return [file.name, file.size, file.lastModified].join('|');
		}

		function syncInputFiles(input) {
			if (typeof DataTransfer === 'undefined') {
				return;
			}

			var transfer = new DataTransfer();
			(input._selectedFiles || []).forEach(function(file) {
				transfer.items.add(file);
			});
			input.files = transfer.files;
		}

		function clearPreview(preview) {
			var urls = preview._objectUrls || [];
			urls.forEach(function(url) {
				URL.revokeObjectURL(url);
			});
			preview._objectUrls = [];
			preview.innerHTML = '';
			preview.hidden = true;
		}

		function renderPreview(input, preview) {
			var files = input._selectedFiles || Array.prototype.slice.call(input.files || []);
			clearPreview(preview);

			if (!files.length) {
				return;
			}

			preview.hidden = false;

			files.forEach(function(file, index) {
				var item = document.createElement('div');
				var media;
				var meta = document.createElement('div');
				var name = document.createElement('span');
				var size = document.createElement('span');
				var remove = document.createElement('button');

				item.className = 'file-preview-item';
				meta.className = 'file-preview-meta';
				name.className = 'file-preview-name';
				size.className = 'file-preview-size';
				remove.className = 'file-preview-remove';
				remove.type = 'button';
				remove.setAttribute('aria-label', i18n ? i18n.t('removeFile', {name: file.name}) : 'Eemalda fail ' + file.name);
				remove.textContent = '×';
				name.textContent = file.name;
				size.textContent = formatSize(file.size);

				if (imagePattern.test(file.name)) {
					var objectUrl = URL.createObjectURL(file);
					preview._objectUrls.push(objectUrl);

					media = document.createElement('img');
					media.className = 'file-preview-thumb';
					media.src = objectUrl;
					media.alt = file.name;
				} else {
					media = document.createElement('div');
					media.className = 'file-preview-icon';
					media.textContent = getExtension(file.name);
				}

				remove.addEventListener('click', function() {
					input._selectedFiles = (input._selectedFiles || []).filter(function(selectedFile, selectedIndex) {
						return selectedIndex !== index;
					});
					syncInputFiles(input);
					renderPreview(input, preview);
				});

				meta.appendChild(name);
				meta.appendChild(size);
				item.appendChild(media);
				item.appendChild(meta);
				item.appendChild(remove);
				preview.appendChild(item);
			});
		}

		inputs.forEach(function(input) {
			var preview = document.createElement('div');
			var form = input.closest('form');
			var actions = input.closest('.glass-actions');
			var fieldWrap = input.closest('.col-12') || input.parentElement;

			preview.className = 'file-upload-preview';
			preview.hidden = true;
			preview._objectUrls = [];
			input._selectedFiles = [];

			if (actions) {
				actions.insertAdjacentElement('afterend', preview);
			} else if (fieldWrap) {
				fieldWrap.insertAdjacentElement('afterend', preview);
			} else {
				input.insertAdjacentElement('afterend', preview);
			}

			input.addEventListener('change', function() {
				var seen = {};
				var nextFiles = [];

				(input._selectedFiles || []).concat(Array.prototype.slice.call(input.files || [])).forEach(function(file) {
					var key = getFileKey(file);
					if (!seen[key]) {
						seen[key] = true;
						nextFiles.push(file);
					}
				});

				input._selectedFiles = nextFiles;
				syncInputFiles(input);
				renderPreview(input, preview);
			});

			if (form) {
				form.addEventListener('reset', function() {
					setTimeout(function() {
						input._selectedFiles = [];
						clearPreview(preview);
					}, 0);
				});
			}
		});
	})();

	function waitForRecaptcha(callback, attempt) {
		attempt = attempt || 0;

		if (window.grecaptcha && typeof window.grecaptcha.render === 'function') {
			callback();
			return;
		}

		if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
			window.grecaptcha.ready(function() {
				waitForRecaptcha(callback, attempt + 1);
			});
			return;
		}

		if (attempt < 80)
			setTimeout(function() {
				waitForRecaptcha(callback, attempt + 1);
			}, 100);
	}

	function loadRecaptchaScript(callback) {
		waitForRecaptcha(function() {
			callback();
		});

		if (window.grecaptcha)
			return;

		var existing = document.querySelector('script[data-recaptcha-script]');

		if (existing) {
			existing.addEventListener('load', function() {
				waitForRecaptcha(callback);
			}, { once: true });
			return;
		}

		var script = document.createElement('script');
		script.src = 'https://www.google.com/recaptcha/api.js?render=explicit&hl=' + language;
		script.async = true;
		script.defer = true;
		script.setAttribute('data-recaptcha-script', 'true');
		script.addEventListener('load', function() {
			waitForRecaptcha(callback);
		}, { once: true });
		document.head.appendChild(script);
	}

	function initContactRecaptcha() {
		var widgets = document.querySelectorAll('[data-recaptcha-widget]');

		if (!widgets.length)
			return;

		widgets.forEach(function(widget) {
			var form = widget.closest('form');
			var submitButton = form && form.querySelector('button[type="submit"], input[type="submit"]');

			if (submitButton) {
				submitButton.disabled = true;
				submitButton.setAttribute('aria-disabled', 'true');
			}
		});

		fetch('/api/recaptcha-config.php', {
			method: 'GET',
			credentials: 'same-origin',
			headers: {
				'Accept': 'application/json'
			}
		})
			.then(function(response) {
				if (!response.ok)
					throw new Error(t('captchaMissing'));

				return response.json();
			})
			.then(function(result) {
				if (!result || !result.success || !result.siteKey)
					throw new Error(t('captchaMissing'));

				loadRecaptchaScript(function() {
					widgets.forEach(function(widget) {
						if (widget.getAttribute('data-widget-id'))
							return;

						var form = widget.closest('form');
						var submitButton = form && form.querySelector('button[type="submit"], input[type="submit"]');
						var setSubmitEnabled = function(enabled) {
							if (!submitButton)
								return;

							submitButton.disabled = !enabled;
							submitButton.setAttribute('aria-disabled', enabled ? 'false' : 'true');
						};
						var id = window.grecaptcha.render(widget, {
							sitekey: result.siteKey,
							callback: function() { setSubmitEnabled(true); },
							'expired-callback': function() { setSubmitEnabled(false); },
							'error-callback': function() { setSubmitEnabled(false); }
						});

						widget.setAttribute('data-widget-id', String(id));
					});
				});
			})
			.catch(function() {
				widgets.forEach(function(widget) {
					widget.textContent = t('captchaMissing');
				});
			});
	}

	// Prepare spam protection when the visitor approaches or focuses a form.
	var contactWidgets = document.querySelectorAll('[data-recaptcha-widget]');
	var recaptchaStarted = false;
	var observer;
	function prepareContact() {
		if (recaptchaStarted) return;
		recaptchaStarted = true;
		if (observer) observer.disconnect();
		initContactRecaptcha();
	}
	contactWidgets.forEach(function(widget) {
		var form = widget.closest('form');
		var submit = form && form.querySelector('[type="submit"]');
		if (submit) { submit.disabled = true; submit.setAttribute('aria-disabled', 'true'); }
		if (form) form.addEventListener('focusin', prepareContact, {once: true});
	});
	if ('IntersectionObserver' in window) {
		observer = new IntersectionObserver(function(entries) {
			if (entries.some(function(entry) { return entry.isIntersecting; })) prepareContact();
		}, {rootMargin: '500px'});
		contactWidgets.forEach(function(widget) { observer.observe(widget); });
	} else { prepareContact(); }

	// =============================
	// SUBMENU (STABLE VERSION)
	// =============================
	document.addEventListener('click', function(event) {
		var header = event.target.closest && event.target.closest('#menu .submenu-header');

		if(!header) return;

		event.preventDefault();
		event.stopPropagation();

		if(event.stopImmediatePropagation)
			event.stopImmediatePropagation();

		var submenu = header.closest('.submenu');

		if(!submenu) return;

		document.querySelectorAll('#menu .submenu.open').forEach(function(item) {
			if(item !== submenu)
				item.classList.remove('open');
		});

		submenu.classList.toggle('open');
	}, true);

	$('#menu').on('click', '.submenu-header', function(e){

		e.preventDefault();
		e.stopPropagation();

		var $parent = $(this).closest('.submenu');

		// ainult üks korraga lahti
		$('.submenu').not($parent).removeClass('open');

		$parent.toggleClass('open');
	});

// =============================
// ACTIVE MENU AUTO DETECT (FIXED)
// =============================
function normalizedPath(value) {
	return new URL(value, window.location.href).pathname.replace(/index\.html$/, '').replace(/\/$/, '') || '/';
}
var path = normalizedPath(window.location.href);

$('#menu a, #nav a').each(function(){

	var href = $(this).attr('href');

	if(!href) return;

	if (href.charAt(0) === '#') return;
	href = normalizedPath(href);

	if(href === path){
		$(this).addClass('active');

		// kui submenu sees → ava ka parent
		$(this).closest('.submenu').addClass('open');
	}
});

	// =============================
	// CONTACT FORM BACKEND SUBMIT
	// =============================
	document.addEventListener('submit', async function(event) {
		var form = event.target;

		if (!form || form.id !== 'contactForm') {
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		if (event.stopImmediatePropagation)
			event.stopImmediatePropagation();

		var submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
		var messageBox = document.getElementById('contactMessage');

		if (!messageBox) {
			messageBox = document.createElement('div');
			messageBox.id = 'contactMessage';
			messageBox.className = 'form-message';
			form.parentNode.insertBefore(messageBox, form);
		}
		messageBox.setAttribute('role', 'status');
		messageBox.setAttribute('aria-live', 'polite');

		var captchaResponse = form.querySelector('[name="g-recaptcha-response"]');

		if (!captchaResponse || !captchaResponse.value.trim()) {
			messageBox.hidden = false;
			messageBox.textContent = t('captchaRequired');

			if (submitButton) {
				submitButton.disabled = true;
				submitButton.setAttribute('aria-disabled', 'true');
			}
			return;
		}

		var originalText = submitButton ? (submitButton.value || submitButton.textContent) : '';
		var formData = new FormData(form);
		formData.set('source', window.location.href);
		formData.set('language', language);

		if (submitButton) {
			submitButton.disabled = true;
			if (submitButton.tagName === 'INPUT')
				submitButton.value = t('sending');
			else
				submitButton.textContent = t('sending');
		}

		messageBox.hidden = false;
		messageBox.textContent = t('inquirySending');

		try {
			var response = await fetch('/api/contact.php', {
				method: 'POST',
				body: formData,
				headers: {
					'Accept': 'application/json'
				}
			});

			var result = {};
			var responseText = await response.text();

			try {
				result = responseText ? JSON.parse(responseText) : {};
			} catch (parseError) {
				result = {};
			}

			if (!response.ok || !result.success)
				throw new Error(result.message || t('sendFailed'));

			messageBox.textContent = result.message || t('sendSuccess');

			// Only a successful server response is a lead; clicks and failed requests are not.
			// Do not send form fields or change the visitor's Google consent settings.
			var submissionId = 'rk-' + (window.crypto && typeof window.crypto.randomUUID === 'function'
				? window.crypto.randomUUID()
				: Date.now().toString(36) + '-' + Math.random().toString(36).slice(2));
			try {
				if (typeof window.gtag === 'function') {
					window.gtag('event', 'conversion', {
						send_to: 'AW-18466210438/4yw4CKPHr7gdEIaFsOVE',
						transaction_id: submissionId
					});
				}
			} catch (trackingError) {
				// A blocked analytics request must not turn a delivered lead into a form error.
			}
			document.dispatchEvent(new CustomEvent('rk:contact-success', {
				detail: { form_id: form.id, submission_id: submissionId }
			}));
			form.reset();
		} catch (error) {
			messageBox.textContent = error instanceof TypeError ? t('serverError') : (error.message || t('serverError'));
		} finally {
			form.querySelectorAll('[data-recaptcha-widget][data-widget-id]').forEach(function(widget) {
				if (window.grecaptcha && typeof window.grecaptcha.reset === 'function')
					window.grecaptcha.reset(Number(widget.getAttribute('data-widget-id')));
			});

			if (submitButton) {
				submitButton.disabled = true;
				submitButton.setAttribute('aria-disabled', 'true');
				if (submitButton.tagName === 'INPUT')
					submitButton.value = originalText;
				else
					submitButton.textContent = originalText;
			}
		}
	}, true);

	// =============================
	// RESIZE DEBOUNCE
	// =============================
	function debounce(func, wait){
		var timeout;
		return function(){
			clearTimeout(timeout);
			timeout = setTimeout(func, wait);
		};
	}

})(jQuery);

// GA4 only. Ads conversion remains in the verified submit handler above.
(function () {
	var id = 'G-FHY5FDJ5DH', seen = new Set();
	if (window.rkContactEvents || !/^(www\.)?renoveerikodu\.ee$/.test(location.hostname)) return;
	window.rkContactEvents = true;

	function track(name, params) {
		try {
			// analytics.js owns these events when its opt-in configuration is loaded.
			if (window.RK_ANALYTICS_CONFIG || window['ga-disable-' + id] || typeof window.gtag !== 'function') return;
			if (window.localStorage.getItem('rk-analytics-consent-v1') === 'denied') return;
			var canonical = document.querySelector('link[rel="canonical"]');
			if (!canonical) return;
			window.gtag('event', name, Object.assign({
				send_to: id, transport_type: 'beacon',
				page_location: canonical.href.split(/[?#]/)[0], page_referrer: ''
			}, params));
		} catch (_) { /* Tracking must never interfere with a contact action. */ }
	}

	document.addEventListener('rk:contact-success', function (event) {
		var lead = event.detail;
		if (!lead || lead.form_id !== 'contactForm' || !lead.submission_id || seen.has(lead.submission_id)) return;
		seen.add(lead.submission_id);
		track('generate_lead', {form_id: 'contactForm', method: 'contact_form'});
	});

	document.addEventListener('click', function (event) {
		if (event.defaultPrevented || !event.target.closest) return;
		var link = event.target.closest('a[href]');
		var protocol = link && link.protocol;
		// The chat also offers a localized call button with the same label as its phone link.
		var button = !link && event.target.closest('.rk-support-suggestions button');
		var phone = button && document.querySelector('.rk-support-links a[href^="tel:"]');
		if (protocol === 'tel:' || (phone && button.textContent === phone.textContent))
			track('phone_click', {contact_method: 'phone'});
		if (protocol === 'mailto:') track('email_click', {contact_method: 'email'});
	});
})();
