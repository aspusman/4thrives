/**
 * Front-end behavior: hero slider, mobile drawer, search, cart drawer, and cart page.
 */
(function () {
	"use strict";

	function replaceCart(html) {
		if (!html) {
			return;
		}
		document.querySelectorAll(".thrives-cart").forEach(function (node) {
			var wrap = document.createElement("div");
			wrap.innerHTML = html;
			var next = wrap.firstElementChild;
			if (next) {
				node.replaceWith(next);
			}
		});
	}

	function pad(value) {
		return String(value).padStart(2, "0");
	}

	function init(root) {
		var slides = Array.prototype.slice.call(root.querySelectorAll(".thrives-slider__slide"));
		if (!slides.length) {
			return;
		}

		var count = slides.length;
		var playing = root.getAttribute("data-autoplay") === "1" && count > 1;
		var index = 0;
		var bar = root.querySelector(".thrives-slider__progress");
		var segments = Array.prototype.slice.call(root.querySelectorAll(".thrives-slider__progress-segment"));
		var current = root.querySelector("[data-current]");
		var pauseButton = root.querySelector(".thrives-slider__pause");
		var drag = null;
		var advancing = false;
		var finishToken = 0;
		var playTimer = 0;
		var progressAnim = null;
		var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

		if (reducedMotion) {
			playing = false;
			root.classList.remove("is-playing");
			root.classList.add("is-paused");
		}

		function activeFill() {
			var segment = root.querySelector(".thrives-slider__progress-segment.is-active");
			return segment ? segment.querySelector(".thrives-slider__progress-fill") : null;
		}

		function intervalMs() {
			var value = parseInt(root.getAttribute("data-interval"), 10);
			return value > 0 ? value : 6000;
		}

		function syncSegments() {
			segments.forEach(function (segment, segmentIndex) {
				segment.classList.toggle("is-complete", segmentIndex < index);
				segment.classList.toggle("is-active", segmentIndex === index);
			});
			if (bar) {
				bar.setAttribute("aria-valuenow", String(index + 1));
				bar.setAttribute("aria-valuemax", String(count));
			}
		}

		function clearPlayTimer() {
			if (playTimer) {
				window.clearTimeout(playTimer);
				playTimer = 0;
			}
		}

		function stopFills() {
			finishToken += 1;
			clearPlayTimer();
			progressAnim = null;
			segments.forEach(function (segment) {
				var fill = segment.querySelector(".thrives-slider__progress-fill");
				if (fill) {
					fill.style.animation = "none";
				}
			});
		}

		function playProgress() {
			var token = ++finishToken;
			var seconds = intervalMs() / 1000;
			clearPlayTimer();
			segments.forEach(function (segment, segmentIndex) {
				var fill = segment.querySelector(".thrives-slider__progress-fill");
				if (!fill) {
					return;
				}
				fill.style.animation = "none";
				if (!playing || segmentIndex !== index) {
					return;
				}
				void fill.offsetWidth;
				fill.style.animation = "thrives-progress " + seconds + "s linear forwards";
			});

			if (!playing || count < 2) {
				return;
			}
			playTimer = window.setTimeout(function () {
				if (token !== finishToken || !playing) {
					return;
				}
				show(index + 1);
			}, intervalMs());
		}

		function show(nextIndex) {
			if (advancing) {
				return;
			}
			advancing = true;
			index = (nextIndex + count) % count;

			slides.forEach(function (slide, slideIndex) {
				var active = slideIndex === index;
				slide.classList.toggle("is-active", active);
				slide.setAttribute("aria-hidden", active ? "false" : "true");
				if (active) {
					slide.removeAttribute("inert");
				} else {
					slide.setAttribute("inert", "");
				}
			});

			if (current) {
				current.textContent = pad(index + 1);
			}

			syncSegments();

			if (playing && count > 1) {
				root.classList.add("is-playing");
				playProgress();
			} else {
				root.classList.remove("is-playing");
				stopFills();
			}
			advancing = false;
		}

		function setPlaying(nextPlaying) {
			playing = !!(nextPlaying && count > 1 && !reducedMotion);
			root.classList.toggle("is-paused", !playing);

			if (pauseButton) {
				pauseButton.setAttribute("aria-pressed", playing ? "false" : "true");
				pauseButton.setAttribute("aria-label", playing ? "Pause slides" : "Play slides");
			}

			root.classList.toggle("is-playing", playing);

			var fill = activeFill();

			if (!playing) {
				clearPlayTimer();
				if (fill) {
					fill.style.animationPlayState = "paused";
				}
				if (progressAnim && progressAnim.playState === "running") {
					progressAnim.pause();
				}
				return;
			}

			playProgress();
		}

		var nextButton = root.querySelector(".thrives-slider__arrow--next");
		var prevButton = root.querySelector(".thrives-slider__arrow--prev");

		if (nextButton) {
			nextButton.addEventListener("click", function () {
				show(index + 1);
			});
		}
		if (prevButton) {
			prevButton.addEventListener("click", function () {
				show(index - 1);
			});
		}
		if (pauseButton) {
			pauseButton.addEventListener("click", function () {
				setPlaying(!playing);
			});
		}
		if (playing) {
			playProgress();
		}

		root.addEventListener("pointerdown", function (event) {
			if (event.button > 0 || event.target.closest("a, button")) {
				return;
			}
			drag = { x: event.clientX, y: event.clientY, id: event.pointerId };
			if (event.target.closest("img")) {
				event.preventDefault();
			}
			try {
				root.setPointerCapture(event.pointerId);
			} catch (error) {}
		});
		root.addEventListener("pointerup", function (event) {
			if (!drag || drag.id !== event.pointerId) {
				return;
			}
			var deltaX = event.clientX - drag.x;
			var deltaY = event.clientY - drag.y;
			drag = null;
			if (Math.abs(deltaX) < 48 || Math.abs(deltaX) < Math.abs(deltaY)) {
				return;
			}
			show(index + (deltaX < 0 ? 1 : -1));
		});
		root.addEventListener("pointercancel", function () {
			drag = null;
		});

		if (!playing) {
			syncSegments();
		}
	}

	function initDrawer(header) {
		var toggle = header.querySelector(".elementor-widget-nav-menu .elementor-menu-toggle");
		var panel = header.querySelector(".elementor-widget-nav-menu .elementor-nav-menu--dropdown");
		if (!toggle || !panel || header.dataset.thrivesDrawer === "1") {
			return;
		}
		header.dataset.thrivesDrawer = "1";

		var backdrop = document.createElement("button");
		backdrop.className = "thrives-drawer-backdrop";
		backdrop.type = "button";
		backdrop.setAttribute("aria-label", "Close menu");
		backdrop.setAttribute("aria-hidden", "true");
		backdrop.tabIndex = -1;
		document.body.appendChild(backdrop);

		function isOpen() {
			return toggle.classList.contains("elementor-active");
		}

		function releaseSmartMenus() {
			var menu = panel.querySelector("ul.elementor-nav-menu");
			if (window.jQuery && jQuery.fn.smartmenus && menu) {
				var $menu = jQuery(menu);
				if ($menu.data("smartmenus")) {
					try {
						$menu.smartmenus("destroy");
					} catch (error) {}
				}
			}
			panel.querySelectorAll("a.has-submenu").forEach(function (link) {
				link.classList.remove("has-submenu");
			});
		}

		var branchHandled = 0;

		function toggleBranch(item) {
			if (!item) {
				return;
			}
			var now = Date.now();
			if (now - branchHandled < 500) {
				return;
			}
			branchHandled = now;
			var open = !item.classList.contains("is-open");
			panel.querySelectorAll("ul.elementor-nav-menu > li.thrives-mega.is-open").forEach(function (other) {
				if (other !== item) {
					setBranch(other, false);
				}
			});
			setBranch(item, open);
		}

		function setBranch(item, open) {
			var button = item.querySelector(":scope > .thrives-drawer__toggle");
			var sub = item.querySelector(":scope > ul.thrives-mega__sub");
			var label = (item.querySelector(":scope > a") || {}).textContent || "submenu";
			label = label.replace(/\s+/g, " ").trim();
			item.classList.toggle("is-open", open);
			if (button) {
				button.setAttribute("aria-expanded", open ? "true" : "false");
				button.setAttribute("aria-label", (open ? "Close " : "Open ") + label);
			}
			if (sub) {
				sub.setAttribute("aria-hidden", open ? "false" : "true");
			}
		}

		function buildToggles() {
			panel.querySelectorAll("ul.elementor-nav-menu > li.thrives-mega").forEach(function (item) {
				var sub = item.querySelector(":scope > ul.thrives-mega__sub");
				var link = item.querySelector(":scope > a");
				if (!sub || !link || item.querySelector(":scope > .thrives-drawer__toggle")) {
					return;
				}
				if (!sub.id) {
					sub.id = "thrives-drawer-" + Math.random().toString(36).slice(2, 8);
				}
				var button = document.createElement("button");
				button.type = "button";
				button.className = "thrives-drawer__toggle";
				button.setAttribute("aria-expanded", "false");
				button.setAttribute("aria-controls", sub.id);
				button.innerHTML = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 6.2 8 10.2l4.5-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/></svg>';
				button.addEventListener("pointerup", function (event) {
					if (event.button > 0) {
						return;
					}
					event.preventDefault();
					event.stopPropagation();
					toggleBranch(item);
				});
				link.addEventListener("pointerdown", function (event) {
					if (!isBlankLink(link)) {
						return;
					}
					event.preventDefault();
				});
				link.addEventListener("pointerup", function (event) {
					if (event.button > 0 || !isBlankLink(link)) {
						return;
					}
					event.preventDefault();
					event.stopPropagation();
					toggleBranch(item);
				});
				link.insertAdjacentElement("afterend", button);
				setBranch(item, false);
			});
			document.documentElement.classList.add("thrives-drawer-ready");
		}

		var closeTimer = 0;

		function isBlankLink(link) {
			var href = (link.getAttribute("href") || "").trim();
			return href === "" || href === "#" || link.classList.contains("elementor-item-anchor");
		}

		function sync() {
			var open = isOpen();
			var root = document.documentElement;
			if (open) {
				window.clearTimeout(closeTimer);
				root.classList.add("thrives-drawer-open");
				root.classList.remove("thrives-drawer-closing");
			} else if (root.classList.contains("thrives-drawer-open")) {
				root.classList.add("thrives-drawer-closing");
				window.clearTimeout(closeTimer);
				closeTimer = window.setTimeout(function () {
					if (!isOpen()) {
						root.classList.remove("thrives-drawer-open");
						root.classList.remove("thrives-drawer-closing");
					}
				}, 480);
			}
			backdrop.setAttribute("aria-hidden", open ? "false" : "true");
			backdrop.tabIndex = -1;
			panel.querySelectorAll("a.elementor-item, .thrives-drawer__toggle").forEach(function (el) {
				el.tabIndex = open ? 0 : -1;
			});
			if (!open) {
				panel.style.removeProperty("height");
				panel.style.removeProperty("max-height");
				panel.style.removeProperty("display");
				panel.querySelectorAll("li.thrives-mega.is-open").forEach(function (item) {
					setBranch(item, false);
				});
			}
		}

		function close() {
			if (!isOpen()) {
				return;
			}
			document.documentElement.classList.add("thrives-drawer-closing");
			if (document.activeElement && document.activeElement.blur) {
				document.activeElement.blur();
			}
			toggle.click();
			panel.style.removeProperty("height");
			panel.style.removeProperty("max-height");
			panel.style.removeProperty("display");
		}

		new MutationObserver(sync).observe(toggle, {
			attributes: true,
			attributeFilter: ["class"]
		});

		backdrop.addEventListener("pointerdown", function (event) {
			event.preventDefault();
		});
		backdrop.addEventListener("pointerup", function (event) {
			if (event.button > 0) {
				return;
			}
			event.preventDefault();
			close();
		});
		backdrop.addEventListener("click", close);
		panel.addEventListener("click", function (event) {
			var branchButton = event.target.closest(".thrives-drawer__toggle");
			if (branchButton && panel.contains(branchButton)) {
				event.preventDefault();
				event.stopPropagation();
				toggleBranch(branchButton.closest("li.thrives-mega"));
				return;
			}

			var link = event.target.closest("a");
			if (!link || !panel.contains(link) || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}
			var href = link.getAttribute("href") || "";
			var parentItem = link.parentElement;
			var isParent = parentItem && parentItem.classList.contains("thrives-mega") && parentItem.parentElement && parentItem.parentElement.classList.contains("elementor-nav-menu") && link === parentItem.querySelector(":scope > a");
			if (isParent && isBlankLink(link)) {
				event.preventDefault();
				event.stopPropagation();
				toggleBranch(parentItem);
				return;
			}
			if (!href || href === "#") {
				event.preventDefault();
				event.stopPropagation();
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			window.location.assign(link.href);
		}, true);

		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape") {
				close();
			}
		});

		releaseSmartMenus();
		buildToggles();
		window.setTimeout(function () {
			releaseSmartMenus();
			buildToggles();
		}, 400);
		sync();
	}

	function initStickyHeader() {
		var header = document.querySelector(".elementor-location-header");
		if (!header) {
			return;
		}

		if (document.querySelector(".thrives-slider")) {
			document.body.classList.add("thrives-has-banner");
		}

		function adminOffset() {
			if (!document.body.classList.contains("admin-bar")) {
				return 0;
			}
			return window.innerWidth <= 782 ? 46 : 32;
		}

		function syncOffset() {
			if (document.body.classList.contains("thrives-has-banner")) {
				document.body.style.removeProperty("--thrives-sticky-offset");
				return;
			}
			var bottom = Math.ceil(header.getBoundingClientRect().bottom);
			document.body.style.setProperty("--thrives-sticky-offset", Math.max(0, bottom - adminOffset()) + "px");
		}

		function onScroll() {
			if (document.body.classList.contains("thrives-has-banner")) {
				header.classList.toggle("is-stuck", window.scrollY > 8);
			} else {
				header.classList.add("is-stuck");
			}
		}

		onScroll();
		syncOffset();
		window.addEventListener("scroll", onScroll, { passive: true });
		window.addEventListener("resize", syncOffset);
	}

	function initSearch() {
		var root = document.getElementById("thrives-search");
		var openers = document.querySelectorAll(".thrives-menu-tools__search");
		if (!root || !openers.length || root.dataset.ready === "1") {
			return;
		}
		root.dataset.ready = "1";

		var input = root.querySelector(".thrives-search__input");
		var form = root.querySelector(".thrives-search__form");
		var results = root.querySelector(".thrives-search__results");
		var lastOpener = null;
		var timer = 0;
		var closeTimer = 0;
		var request = null;
		var requestId = 0;
		var motionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");
		var motionId = 0;

		function lockPage() {
			if (document.documentElement.classList.contains("thrives-search-open")) {
				return;
			}
			var gap = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
			document.documentElement.style.setProperty("--thrives-scrollbar", gap + "px");
			document.documentElement.classList.add("thrives-search-open");
		}

		function unlockPage() {
			document.documentElement.classList.remove("thrives-search-open");
			if (!document.documentElement.classList.contains("thrives-bag-open")) {
				document.documentElement.style.removeProperty("--thrives-scrollbar");
			}
		}

		function motionParts() {
			return {
				panel: root.querySelector(".thrives-search__panel"),
				overlay: root.querySelector(".thrives-search__overlay")
			};
		}

		function clearMotion() {
			var parts = motionParts();
			parts.panel.getAnimations().forEach(function (anim) {
				anim.cancel();
			});
			parts.overlay.getAnimations().forEach(function (anim) {
				anim.cancel();
			});
		}

		function runMotion(open) {
			var id = ++motionId;
			clearMotion();
			var parts = motionParts();
			if (motionQuery.matches) {
				root.classList.toggle("is-open", open);
				return;
			}
			var easing = "cubic-bezier(0.22, 1, 0.36, 1)";
			window.requestAnimationFrame(function () {
				if (id !== motionId) {
					return;
				}
				if (open) {
					root.classList.add("is-open");
					parts.overlay.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 280, easing: "ease", fill: "both" });
					parts.panel.animate(
						[
							{ opacity: 0, transform: "translateY(12px)" },
							{ opacity: 1, transform: "translateY(0px)" }
						],
						{ duration: 340, easing: easing, fill: "both" }
					);
					return;
				}
				parts.overlay.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 220, easing: "ease", fill: "both" });
				parts.panel.animate(
					[
						{ opacity: 1, transform: "translateY(0px)" },
						{ opacity: 0, transform: "translateY(10px)" }
					],
					{ duration: 240, easing: easing, fill: "both" }
				);
				root.classList.remove("is-open");
			});
		}

		function finishClose() {
			clearMotion();
			root.hidden = true;
			root.classList.remove("is-open");
			unlockPage();
			if (lastOpener) {
				lastOpener.focus({ preventScroll: true });
			}
		}

		function setOpen(open) {
			window.clearTimeout(closeTimer);
			openers.forEach(function (button) {
				button.setAttribute("aria-expanded", open ? "true" : "false");
			});
			if (open) {
				var bag = document.getElementById("thrives-bag");
				if (bag && !bag.hidden) {
					var bagClose = bag.querySelector(".thrives-bag__close");
					if (bagClose) {
						bagClose.click();
					}
				}
				lockPage();
				root.hidden = false;
				window.requestAnimationFrame(function () {
					runMotion(true);
				});
				window.setTimeout(function () {
					input.focus({ preventScroll: true });
				}, motionQuery.matches ? 0 : 180);
				return;
			}
			runMotion(false);
			closeTimer = window.setTimeout(finishClose, motionQuery.matches ? 0 : 420);
		}

		function mark() {
			var icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
			var path = document.createElementNS("http://www.w3.org/2000/svg", "path");
			icon.setAttribute("class", "thrives-search__go");
			icon.setAttribute("viewBox", "0 0 7 7");
			icon.setAttribute("aria-hidden", "true");
			icon.setAttribute("focusable", "false");
			path.setAttribute("d", "M1 6V1H6M6 1L1 6");
			path.setAttribute("fill", "none");
			path.setAttribute("stroke", "currentColor");
			path.setAttribute("stroke-width", "1");
			icon.appendChild(path);
			return icon;
		}

		function showStatus(message) {
			results.replaceChildren();
			var note = document.createElement("p");
			note.className = "thrives-search__status";
			note.textContent = message;
			results.appendChild(note);
		}

		function render(items) {
			results.replaceChildren();
			if (!items.length) {
				showStatus("No matches");
				return;
			}
			items.forEach(function (item) {
				var link = document.createElement("a");
				var kicker = document.createElement("span");
				var name = document.createElement("span");
				var title = document.createElement("span");
				link.className = "thrives-search__item";
				link.href = item.url;
				kicker.className = "thrives-search__kicker";
				kicker.textContent = item.label;
				name.className = "thrives-search__name";
				title.className = "thrives-search__title";
				title.textContent = item.title;
				name.appendChild(title);
				name.appendChild(mark());
				link.appendChild(kicker);
				link.appendChild(name);
				results.appendChild(link);
			});
		}

		function search(term) {
			if (request) {
				request.abort();
			}
			var current = ++requestId;
			if (term.length < 2) {
				results.replaceChildren();
				return;
			}
			if (!window.thrivesSearch || !window.thrivesSearch.ajaxUrl) {
				showStatus("Search is unavailable");
				return;
			}
			showStatus("Searching");
			var controller = new AbortController();
			request = controller;
			var url = window.thrivesSearch.ajaxUrl + (window.thrivesSearch.ajaxUrl.indexOf("?") === -1 ? "?" : "&") + "action=thrives_search&term=" + encodeURIComponent(term);
			fetch(url, { signal: controller.signal, credentials: "same-origin" })
				.then(function (response) {
					return response.json();
				})
				.then(function (payload) {
					if (current !== requestId) {
						return;
					}
					var items = payload && payload.success && payload.data && payload.data.items ? payload.data.items : [];
					render(items);
				})
				.catch(function (error) {
					if (error && error.name === "AbortError") {
						return;
					}
					if (current === requestId) {
						showStatus("Search is unavailable");
					}
				});
		}

		openers.forEach(function (button) {
			button.addEventListener("click", function () {
				lastOpener = button;
				setOpen(true);
			});
		});

		root.querySelector(".thrives-search__overlay").addEventListener("click", function () {
			setOpen(false);
		});
		root.querySelector(".thrives-search__close").addEventListener("click", function () {
			setOpen(false);
		});
		form.addEventListener("submit", function (event) {
			event.preventDefault();
			window.clearTimeout(timer);
			search(input.value.trim());
		});
		input.addEventListener("input", function () {
			window.clearTimeout(timer);
			var term = input.value.trim();
			timer = window.setTimeout(function () {
				search(term);
			}, 250);
		});
		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape" && !root.hidden) {
				setOpen(false);
			}
		});
	}

	function initBag() {
		var root = document.getElementById("thrives-bag");
		var openers = document.querySelectorAll("button.thrives-menu-tools__cart");
		if (!root || !openers.length || root.dataset.ready === "1") {
			return;
		}
		root.dataset.ready = "1";

		var lastOpener = null;
		var closeTimer = 0;
		var motionId = 0;
		var motionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");

		function lockPage() {
			if (document.documentElement.classList.contains("thrives-bag-open")) {
				return;
			}
			var gap = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
			document.documentElement.style.setProperty("--thrives-scrollbar", gap + "px");
			document.documentElement.classList.add("thrives-bag-open");
		}

		function unlockPage() {
			document.documentElement.classList.remove("thrives-bag-open");
			if (!document.documentElement.classList.contains("thrives-search-open")) {
				document.documentElement.style.removeProperty("--thrives-scrollbar");
			}
		}

		function motionParts() {
			return {
				panel: root.querySelector(".thrives-bag__panel"),
				overlay: root.querySelector(".thrives-bag__overlay")
			};
		}

		function clearMotion() {
			var parts = motionParts();
			if (parts.panel) {
				parts.panel.getAnimations().forEach(function (anim) {
					anim.cancel();
				});
			}
			if (parts.overlay) {
				parts.overlay.getAnimations().forEach(function (anim) {
					anim.cancel();
				});
			}
		}

		function runMotion(open) {
			var id = ++motionId;
			clearMotion();
			var parts = motionParts();
			if (!parts.panel || !parts.overlay || motionQuery.matches) {
				root.classList.toggle("is-open", open);
				return;
			}
			var easing = "cubic-bezier(0.22, 1, 0.36, 1)";
			window.requestAnimationFrame(function () {
				if (id !== motionId) {
					return;
				}
				if (open) {
					root.classList.add("is-open");
					parts.overlay.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 280, easing: "ease", fill: "both" });
					parts.panel.animate(
						[
							{ transform: "translateX(100%)" },
							{ transform: "translateX(0px)" }
						],
						{ duration: 380, easing: easing, fill: "both" }
					);
					return;
				}
				parts.overlay.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 220, easing: "ease", fill: "both" });
				parts.panel.animate(
					[
						{ transform: "translateX(0px)" },
						{ transform: "translateX(100%)" }
					],
					{ duration: 260, easing: easing, fill: "both" }
				);
				root.classList.remove("is-open");
			});
		}

		function finishClose() {
			clearMotion();
			root.hidden = true;
			root.classList.remove("is-open");
			unlockPage();
			if (lastOpener) {
				lastOpener.focus({ preventScroll: true });
			}
		}

		function closeSearch() {
			var search = document.getElementById("thrives-search");
			if (!search || search.hidden) {
				return;
			}
			var closer = search.querySelector(".thrives-search__close");
			if (closer) {
				closer.click();
			}
		}

		function closeMenu() {
			var toggle = document.querySelector(".elementor-menu-toggle.elementor-active");
			if (toggle) {
				toggle.click();
			}
		}

		function setOpen(open) {
			if (open && !root.hidden && root.classList.contains("is-open")) {
				return;
			}
			window.clearTimeout(closeTimer);
			openers.forEach(function (button) {
				button.setAttribute("aria-expanded", open ? "true" : "false");
			});
			if (open) {
				closeSearch();
				closeMenu();
				lockPage();
				root.hidden = false;
				window.requestAnimationFrame(function () {
					runMotion(true);
				});
				window.setTimeout(function () {
					var close = root.querySelector(".thrives-bag__close");
					if (close) {
						close.focus({ preventScroll: true });
					}
				}, motionQuery.matches ? 0 : 180);
				return;
			}
			runMotion(false);
			closeTimer = window.setTimeout(finishClose, motionQuery.matches ? 0 : 280);
		}

		function syncCountLabel() {
			openers.forEach(function (button) {
				var live = button.querySelector(".thrives-menu-tools__live");
				var text = live ? live.textContent.trim() : "0";
				var count = parseInt(text, 10);
				if (isNaN(count)) {
					count = 0;
				}
				button.setAttribute("aria-label", "Open your bag, " + text + " " + (count === 1 ? "item" : "items"));
			});
		}

		function setCount(count) {
			document.querySelectorAll(".thrives-menu-tools__live").forEach(function (node) {
				node.textContent = String(count);
			});
			syncCountLabel();
		}

		function replaceMain(html) {
			var main = root.querySelector(".thrives-bag__main");
			if (!main || !html) {
				return;
			}
			var wrap = document.createElement("div");
			wrap.innerHTML = html;
			var next = wrap.firstElementChild;
			if (next) {
				main.replaceWith(next);
			}
		}

		function applyFragments(fragments) {
			if (!fragments) {
				return;
			}
			[".thrives-bag__main", ".thrives-menu-tools__live", ".thrives-cart"].forEach(function (selector) {
				if (!fragments[selector]) {
					return;
				}
				document.querySelectorAll(selector).forEach(function (node) {
					var wrap = document.createElement("div");
					wrap.innerHTML = fragments[selector];
					var next = wrap.firstElementChild;
					if (next) {
						node.replaceWith(next);
					}
				});
			});
			syncCountLabel();
		}

		function focusLine(key, delta) {
			var safe = key && window.CSS && window.CSS.escape ? window.CSS.escape(key) : key;
			var item = safe ? root.querySelector('.thrives-bag__item[data-key="' + safe + '"]') : null;
			if (!item) {
				var close = root.querySelector(".thrives-bag__close");
				if (close) {
					close.focus({ preventScroll: true });
				}
				return;
			}
			var button = item.querySelector(delta > 0 ? '[data-bag-delta="1"]' : '[data-bag-delta="-1"]');
			if (button && !button.disabled) {
				button.focus({ preventScroll: true });
			}
		}

		function send(key, quantity, delta) {
			if (root.dataset.busy === "1" || !window.thrivesBag || !window.thrivesBag.ajaxUrl) {
				return;
			}
			var main = root.querySelector(".thrives-bag__main");
			var body = new FormData();
			body.append("key", key);
			body.append("quantity", String(quantity));
			body.append("nonce", window.thrivesBag.nonce || "");
			root.dataset.busy = "1";
			if (main) {
				main.classList.add("is-busy");
			}
			fetch(window.thrivesBag.ajaxUrl, {
				method: "POST",
				body: body,
				credentials: "same-origin"
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (payload) {
					root.dataset.busy = "";
					if (!payload || !payload.success || !payload.data) {
						if (main) {
							main.classList.remove("is-busy");
						}
						return;
					}
					replaceMain(payload.data.html);
					setCount(payload.data.count);
					replaceCart(payload.data.cart);
					focusLine(quantity > 0 ? key : "", delta);
				})
				.catch(function () {
					root.dataset.busy = "";
					if (main) {
						main.classList.remove("is-busy");
					}
				});
		}

		openers.forEach(function (button) {
			button.addEventListener("click", function () {
				lastOpener = button;
				setOpen(true);
			});
		});

		root.querySelector(".thrives-bag__overlay").addEventListener("click", function () {
			setOpen(false);
		});
		root.querySelector(".thrives-bag__close").addEventListener("click", function () {
			setOpen(false);
		});
		root.addEventListener("click", function (event) {
			var remove = event.target.closest("[data-bag-remove]");
			var step = event.target.closest("[data-bag-delta]");
			if (!remove && !step) {
				return;
			}
			var item = event.target.closest(".thrives-bag__item");
			if (!item || step && step.disabled) {
				return;
			}
			var key = item.getAttribute("data-key");
			if (!key) {
				return;
			}
			if (remove) {
				send(key, 0, 0);
				return;
			}
			var delta = parseInt(step.getAttribute("data-bag-delta"), 10);
			var qty = parseInt(item.getAttribute("data-qty"), 10) || 1;
			var max = parseInt(item.getAttribute("data-max"), 10);
			var next = qty + delta;
			if (next < 1 || (!isNaN(max) && max > 0 && next > max)) {
				return;
			}
			send(key, next, delta);
		});
		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape" && !root.hidden) {
				setOpen(false);
			}
		});

		if (window.jQuery) {
			window.jQuery(document.body).on("added_to_cart", function (_event, fragments) {
				applyFragments(fragments);
				setOpen(true);
			});
			window.jQuery(document.body).on("wc_fragments_refreshed", syncCountLabel);
		}

		syncCountLabel();
	}

	function initCart() {
		if (document.documentElement.dataset.thrivesCart === "1") {
			return;
		}
		document.documentElement.dataset.thrivesCart = "1";

		function focusLine(key, delta) {
			var cart = document.querySelector(".thrives-cart");
			if (!cart) {
				return;
			}
			var safe = key && window.CSS && window.CSS.escape ? window.CSS.escape(key) : key;
			var item = safe ? cart.querySelector('.thrives-cart__item[data-key="' + safe + '"]') : null;
			if (!item) {
				var back = cart.querySelector(".thrives-cart__back");
				if (back) {
					back.focus({ preventScroll: true });
				}
				return;
			}
			var button = item.querySelector(delta > 0 ? '[data-bag-delta="1"]' : '[data-bag-delta="-1"]');
			if (button && !button.disabled) {
				button.focus({ preventScroll: true });
			}
		}

		function send(key, quantity, delta) {
			var cart = document.querySelector(".thrives-cart");
			if (!cart || cart.dataset.busy === "1" || !window.thrivesBag || !window.thrivesBag.ajaxUrl) {
				return;
			}
			var body = new FormData();
			body.append("key", key);
			body.append("quantity", String(quantity));
			body.append("nonce", window.thrivesBag.nonce || "");
			cart.dataset.busy = "1";
			cart.classList.add("is-busy");
			fetch(window.thrivesBag.ajaxUrl, {
				method: "POST",
				body: body,
				credentials: "same-origin"
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						var current = document.querySelector(".thrives-cart");
						if (current) {
							current.dataset.busy = "";
							current.classList.remove("is-busy");
						}
						return;
					}
					replaceCart(payload.data.cart);
					document.querySelectorAll(".thrives-bag__main").forEach(function (node) {
						if (!payload.data.html) {
							return;
						}
						var wrap = document.createElement("div");
						wrap.innerHTML = payload.data.html;
						var next = wrap.firstElementChild;
						if (next) {
							node.replaceWith(next);
						}
					});
					if (payload.data.count !== undefined) {
						document.querySelectorAll(".thrives-menu-tools__live").forEach(function (node) {
							node.textContent = String(payload.data.count);
						});
					}
					focusLine(quantity > 0 ? key : "", delta);
				})
				.catch(function () {
					var current = document.querySelector(".thrives-cart");
					if (current) {
						current.dataset.busy = "";
						current.classList.remove("is-busy");
					}
				});
		}

		document.addEventListener("click", function (event) {
			var cart = event.target.closest(".thrives-cart");
			if (!cart) {
				return;
			}
			var remove = event.target.closest("[data-bag-remove]");
			var step = event.target.closest("[data-bag-delta]");
			if (!remove && !step) {
				return;
			}
			var item = event.target.closest(".thrives-cart__item");
			if (!item || (step && step.disabled)) {
				return;
			}
			var key = item.getAttribute("data-key");
			if (!key) {
				return;
			}
			if (remove) {
				send(key, 0, 0);
				return;
			}
			var delta = parseInt(step.getAttribute("data-bag-delta"), 10);
			var qty = parseInt(item.getAttribute("data-qty"), 10) || 1;
			var max = parseInt(item.getAttribute("data-max"), 10);
			var next = qty + delta;
			if (next < 1 || (!isNaN(max) && max > 0 && next > max)) {
				return;
			}
			send(key, next, delta);
		});
	}

	function initProductSlider() {
		document.querySelectorAll(".thrives-products.is-slider").forEach(function (track) {
			if (track.dataset.sliderReady === "1") {
				return;
			}
			track.dataset.sliderReady = "1";
			var drag = null;
			var timer = 0;
			var resumeTimer = 0;
			var pendingLink = null;
			var openTimer = 0;
			var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
			var delay = 5000;
			var originals = Array.prototype.slice.call(track.children);
			var count = originals.length;

			if (count > 1) {
				var before = document.createDocumentFragment();
				var after = document.createDocumentFragment();
				originals.forEach(function (card) {
					var lead = card.cloneNode(true);
					var tail = card.cloneNode(true);
					[lead, tail].forEach(function (clone) {
						clone.classList.add("is-clone");
						clone.setAttribute("aria-hidden", "true");
						clone.querySelectorAll("a, button").forEach(function (control) {
							control.setAttribute("tabindex", "-1");
							delete control.dataset.ready;
						});
					});
					before.appendChild(lead);
					after.appendChild(tail);
				});
				track.insertBefore(before, track.firstChild);
				track.appendChild(after);
				initProducts();
			}

			function stepSize() {
				var card = track.querySelector(".thrives-product");
				if (!card) {
					return 0;
				}
				var styles = window.getComputedStyle(track);
				var gap = parseFloat(styles.columnGap || styles.gap) || 0;
				return card.getBoundingClientRect().width + gap;
			}

			function loopWidth() {
				if (count < 2 || !originals[0]) {
					return 0;
				}
				var trackBox = track.getBoundingClientRect();
				var cardBox = originals[0].getBoundingClientRect();
				return cardBox.left - trackBox.left + track.scrollLeft;
			}

			function normalize() {
				var loop = loopWidth();
				if (loop < 8) {
					return;
				}
				var left = track.scrollLeft;
				var shifted = 0;
				while (left >= loop * 2 - 1) {
					left -= loop;
					shifted -= loop;
				}
				while (left < loop - 1) {
					left += loop;
					shifted += loop;
				}
				if (!shifted) {
					return;
				}
				track.scrollLeft = left;
				if (drag) {
					drag.left += shifted;
				}
			}

			if (count > 1) {
				normalize();
				if (track.scrollLeft < 8) {
					var loop = loopWidth();
					if (loop) {
						track.scrollLeft = loop;
					}
				}
			}

			function pause() {
				window.clearInterval(timer);
				timer = 0;
			}

			function resume() {
				if (drag || reduced) {
					return;
				}
				play();
			}

			function play() {
				pause();
				window.clearTimeout(resumeTimer);
				resumeTimer = 0;
				if (reduced) {
					return;
				}
				timer = window.setInterval(advance, delay);
			}

			function advance() {
				if (drag) {
					return;
				}
				var step = stepSize();
				if (!step) {
					return;
				}
				var max = Math.max(0, track.scrollWidth - track.clientWidth);
				if (max < 8) {
					return;
				}
				normalize();
				var behavior = reduced ? "auto" : "smooth";
				if (count < 2 && track.scrollLeft >= max - 8) {
					track.scrollTo({ left: 0, behavior: "auto" });
					return;
				}
				track.scrollTo({
					left: Math.min(max, track.scrollLeft + step),
					behavior: behavior
				});
			}

			track.querySelectorAll("a, img").forEach(function (node) {
				node.setAttribute("draggable", "false");
			});

			track.addEventListener("dragstart", function (event) {
				event.preventDefault();
			});

			function followLink(link) {
				if (!link || !link.href) {
					return;
				}
				window.location.assign(link.href);
			}

			track.addEventListener("pointerdown", function (event) {
				pause();
				if (event.pointerType === "mouse" && event.button !== 0) {
					return;
				}
				if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
					return;
				}
				if (event.target.closest("button, input, textarea, select")) {
					return;
				}
				if (event.pointerType === "mouse") {
					event.preventDefault();
				}
				drag = {
					id: event.pointerId,
					x: event.clientX,
					left: track.scrollLeft,
					moved: false,
					link: event.target.closest("a[href]")
				};
				try {
					track.setPointerCapture(event.pointerId);
				} catch (error) {
					/* Pointer capture is optional. */
				}
			});

			track.addEventListener("pointermove", function (event) {
				if (!drag || drag.id !== event.pointerId) {
					return;
				}
				var delta = event.clientX - drag.x;
				if (Math.abs(delta) > 5) {
					drag.moved = true;
					track.classList.add("is-dragging");
				}
				track.scrollLeft = drag.left - delta;
				normalize();
			});

			function finish(event) {
				if (!drag || drag.id !== event.pointerId) {
					return;
				}
				var moved = drag.moved;
				var delta = event.clientX - drag.x;
				var start = drag.left;
				var link = drag.link;
				drag = null;
				track.classList.remove("is-dragging");
				if (!moved) {
					resume();
					if (event.type === "pointerup" && link) {
						pendingLink = link;
						window.clearTimeout(openTimer);
						openTimer = window.setTimeout(function () {
							var target = pendingLink;
							pendingLink = null;
							followLink(target);
						}, 40);
					}
					return;
				}
				track.dataset.suppressClick = "1";
				var step = stepSize();
				var max = Math.max(0, track.scrollWidth - track.clientWidth);
				var left = track.scrollLeft;
				if (step) {
					var startIndex = Math.round(start / step);
					var nearest = Math.round(left / step);
					if (nearest === startIndex && Math.abs(delta) > 24) {
						nearest = startIndex + (delta < 0 ? 1 : -1);
					}
					left = nearest * step;
				}
				track.scrollTo({ left: Math.max(0, Math.min(max, left)), behavior: "smooth" });
				window.setTimeout(function () {
					normalize();
					resume();
				}, 600);
			}

			track.addEventListener("pointerup", finish);
			track.addEventListener("pointercancel", finish);

			track.addEventListener("click", function (event) {
				if (track.dataset.suppressClick === "1") {
					event.preventDefault();
					event.stopPropagation();
					track.dataset.suppressClick = "";
					pendingLink = null;
					window.clearTimeout(openTimer);
					return;
				}
				if (!pendingLink) {
					return;
				}
				var link = pendingLink;
				pendingLink = null;
				window.clearTimeout(openTimer);
				if (event.target.closest && event.target.closest("a[href]") === link) {
					return;
				}
				event.preventDefault();
				followLink(link);
			}, true);

			track.addEventListener("keydown", function (event) {
				if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") {
					return;
				}
				var step = stepSize();
				if (!step) {
					return;
				}
				event.preventDefault();
				normalize();
				var dir = event.key === "ArrowRight" ? 1 : -1;
				var max = Math.max(0, track.scrollWidth - track.clientWidth);
				track.scrollTo({
					left: Math.max(0, Math.min(max, track.scrollLeft + dir * step)),
					behavior: "smooth"
				});
			});

			track.addEventListener("scrollend", normalize);
			window.addEventListener("resize", function () {
				var step = stepSize();
				var loop = loopWidth();
				if (!step || loop < 8) {
					return;
				}
				var within = Math.round((track.scrollLeft % loop) / step);
				track.scrollLeft = loop + within * step;
			});

			track.addEventListener("focusin", pause);
			track.addEventListener("focusout", function (event) {
				if (!track.contains(event.relatedTarget)) {
					resume();
				}
			});
			track.addEventListener("pointerup", function () {
				window.setTimeout(resume, 0);
			});
			track.addEventListener("pointercancel", function () {
				window.setTimeout(resume, 0);
			});
			track.addEventListener("wheel", function () {
				pause();
				window.clearTimeout(resumeTimer);
				resumeTimer = window.setTimeout(resume, delay);
			}, { passive: true });
			document.addEventListener("visibilitychange", function () {
				if (document.hidden) {
					pause();
				} else {
					resume();
				}
			});

			play();
		});
	}

	function initProducts() {
		document.querySelectorAll(".thrives-product__quick[data-product-id]").forEach(function (button) {
			if (button.dataset.ready === "1") {
				return;
			}
			button.dataset.ready = "1";
			var card = button.closest(".thrives-product");
			if (card) {
				card.addEventListener("mouseleave", function () {
					button.classList.remove("is-added");
				});
			}
			button.addEventListener("click", function () {
				if (button.dataset.busy === "1" || !window.thrivesProducts || !window.thrivesProducts.ajaxUrl) {
					return;
				}
				var body = new FormData();
				body.append("product_id", button.getAttribute("data-product-id"));
				body.append("quantity", "1");
				button.dataset.busy = "1";
				button.classList.remove("is-added");
				button.classList.add("is-loading");
				button.setAttribute("aria-busy", "true");
				fetch(window.thrivesProducts.ajaxUrl, {
					method: "POST",
					body: body,
					credentials: "same-origin"
				})
					.then(function (response) {
						return response.json();
					})
					.then(function (data) {
						button.dataset.busy = "";
						button.classList.remove("is-loading");
						button.removeAttribute("aria-busy");
						if (!data || data.error) {
							if (data && data.product_url) {
								window.location.href = data.product_url;
							}
							return;
						}
						button.classList.add("is-added");
						if (card) {
							card.querySelectorAll(".added_to_cart").forEach(function (link) {
								link.remove();
							});
						}
						if (window.jQuery) {
							window.jQuery(document.body).trigger("added_to_cart", [data.fragments, data.cart_hash]);
						}
					})
					.catch(function () {
						button.dataset.busy = "";
						button.classList.remove("is-loading");
						button.removeAttribute("aria-busy");
					});
			});
		});
	}

	function initSingle() {
		var root = document.querySelector(".thrives-single");
		if (!root || root.dataset.ready === "1") {
			return;
		}
		root.dataset.ready = "1";

		var dataEl = document.getElementById("thrives-single-data");
		var data = { productId: 0, variable: false, needsSize: false, variations: [] };
		if (dataEl) {
			try {
				data = JSON.parse(dataEl.textContent);
			} catch (error) {
				data = { productId: 0, variable: false, needsSize: false, variations: [] };
			}
		}

		var color = "";
		var size = "";
		var qty = 1;
		var selectedColor = root.querySelector(".thrives-single__swatch.is-selected");
		if (selectedColor) {
			color = selectedColor.getAttribute("data-color") || "";
		}
		var qtyEl = root.querySelector(".thrives-single__qty-value");
		var priceEl = root.querySelector(".thrives-single__price-value");
		var colorName = root.querySelector(".thrives-single__color-name");
		var notice = root.querySelector(".thrives-single__notice");
		var add = root.querySelector(".thrives-single__add");
		var chart = root.querySelector(".thrives-single__chart");
		var chartNote = root.querySelector("#thrives-size-chart");

		function match() {
			var list = data.variations || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].color === color && (!data.needsSize || list[i].size === size)) {
					return list[i];
				}
			}
			return null;
		}

		// Standard / Customized toggle.
		var personal = root.querySelector(".thrives-personal");
		var personalBody = personal ? personal.querySelector(".thrives-personal__body") : null;
		var personalState = personal ? personal.querySelector(".thrives-personal__state") : null;
		var custom = false;

		function refreshPrice() {
			if (!priceEl) {
				return;
			}
			var found = data.variable ? match() : null;
			var text = "";
			if (found) {
				text = custom && found.priceCustom ? found.priceCustom : found.price;
			} else if (!data.variable) {
				text = custom && data.baseCustom ? data.baseCustom : data.basePrice;
			}
			if (text) {
				priceEl.textContent = text;
			}
		}

		function setCustom(on) {
			custom = !!on;
			if (!personal) {
				return;
			}
			personal.classList.toggle("is-custom", custom);
			if (personalBody) {
				personalBody.hidden = !custom;
			}
			personal.querySelectorAll(".thrives-personal__opt").forEach(function (button) {
				var selected = (button.getAttribute("data-personal") === "custom") === custom;
				button.classList.toggle("is-selected", selected);
				button.setAttribute("aria-pressed", selected ? "true" : "false");
				if (button.hasAttribute("aria-expanded")) {
					button.setAttribute("aria-expanded", custom ? "true" : "false");
				}
				if (selected && personalState) {
					personalState.textContent = button.getAttribute("data-label") || "";
				}
			});
			personal.querySelectorAll(".thrives-personal__input").forEach(function (label) {
				label.classList.remove("is-invalid");
			});
			if (custom) {
				var firstInput = personal.querySelector(".thrives-personal input[name]");
				if (firstInput) {
					firstInput.focus();
				}
			}
			if (notice) {
				notice.textContent = "";
			}
			refreshPrice();
		}

		if (personal) {
			personal.querySelectorAll(".thrives-personal__opt").forEach(function (button) {
				button.addEventListener("click", function () {
					setCustom(button.getAttribute("data-personal") === "custom");
				});
			});
		}

		root.querySelectorAll(".thrives-single__swatch").forEach(function (button) {
			button.addEventListener("click", function () {
				color = button.getAttribute("data-color") || "";
				root.querySelectorAll(".thrives-single__swatch").forEach(function (other) {
					var on = other === button;
					other.classList.toggle("is-selected", on);
					other.setAttribute("aria-pressed", on ? "true" : "false");
				});
				if (colorName) {
					colorName.textContent = button.getAttribute("data-label") || "";
				}
				refreshPrice();
				if (notice) {
					notice.textContent = "";
				}
			});
		});

		root.querySelectorAll(".thrives-single__size").forEach(function (button) {
			button.addEventListener("click", function () {
				size = button.getAttribute("data-size") || "";
				root.querySelectorAll(".thrives-single__size").forEach(function (other) {
					var on = other === button;
					other.classList.toggle("is-selected", on);
					other.setAttribute("aria-pressed", on ? "true" : "false");
				});
				refreshPrice();
				if (notice) {
					notice.textContent = "";
				}
			});
		});

		root.querySelectorAll(".thrives-single__qty-btn").forEach(function (button) {
			button.addEventListener("click", function () {
				var delta = parseInt(button.getAttribute("data-qty"), 10) || 0;
				qty = Math.min(10, Math.max(1, qty + delta));
				if (qtyEl) {
					qtyEl.textContent = String(qty);
				}
			});
		});

		if (chart && chartNote) {
			chart.addEventListener("click", function () {
				var open = chartNote.hidden;
				chartNote.hidden = !open;
				chart.setAttribute("aria-expanded", open ? "true" : "false");
			});
		}

		var slides = root.querySelectorAll(".thrives-single__slide");
		var stage = root.querySelector(".thrives-single__stage");
		var slideIndex = 0;

		function placeArrows() {
			var img = slides[slideIndex] && slides[slideIndex].querySelector(".thrives-single__img");
			var prev = root.querySelector(".thrives-single__arrow--prev");
			var next = root.querySelector(".thrives-single__arrow--next");
			if (!stage || !img || !prev || !next) {
				return;
			}
			var nw = img.naturalWidth;
			var nh = img.naturalHeight;
			var sw = stage.clientWidth;
			var sh = stage.clientHeight;
			if (!nw || !nh || !sw || !sh) {
				return;
			}
			var scale = Math.min(sw / nw, sh / nh);
			var width = nw * scale;
			var height = nh * scale;
			var x = (sw - width) / 2;
			var y = (sh - height) / 2;
			var inset = 16;
			var prevLeft = x + inset;
			var nextLeft = x + width - inset - next.offsetWidth;
			var top = y + height / 2;
			prev.style.left = prevLeft + "px";
			prev.style.right = "auto";
			next.style.left = nextLeft + "px";
			next.style.right = "auto";
			prev.style.top = top + "px";
			next.style.top = top + "px";
			var thumbs = root.querySelector(".thrives-single__thumbs");
			if (thumbs) {
				var needed = 0;
				var items = thumbs.querySelectorAll(".thrives-single__thumb");
				items.forEach(function (item) {
					needed += item.offsetWidth;
				});
				if (items.length > 1) {
					needed += (items.length - 1) * 8;
				}
				thumbs.style.marginLeft = x + "px";
				thumbs.style.width = width + "px";
				thumbs.style.justifyContent = needed > width + 1 ? "flex-start" : "center";
			}
		}

		function showSlide(next) {
			var count = slides.length;
			if (!count) {
				return;
			}
			slideIndex = (next + count) % count;
			slides.forEach(function (slide, i) {
				slide.hidden = i !== slideIndex;
			});
			root.querySelectorAll(".thrives-single__thumb, .thrives-single__dot").forEach(function (button) {
				var on = parseInt(button.getAttribute("data-index"), 10) === slideIndex;
				button.classList.toggle("is-selected", on);
				if (on && button.classList.contains("thrives-single__thumb") && button.parentElement) {
					var strip = button.parentElement;
					var left = button.offsetLeft - (strip.clientWidth - button.offsetWidth) / 2;
					strip.scrollTo({ left: Math.max(0, left) });
				}
			});
			placeArrows();
		}
		root.querySelectorAll(".thrives-single__thumb, .thrives-single__dot").forEach(function (button) {
			button.addEventListener("click", function () {
				showSlide(parseInt(button.getAttribute("data-index"), 10) || 0);
			});
		});
		root.querySelectorAll(".thrives-single__arrow").forEach(function (button) {
			button.addEventListener("click", function () {
				showSlide(slideIndex + (parseInt(button.getAttribute("data-dir"), 10) || 1));
			});
		});
		slides.forEach(function (slide) {
			var img = slide.querySelector(".thrives-single__img");
			if (img && !img.complete) {
				img.addEventListener("load", placeArrows);
			}
		});
		window.addEventListener("resize", placeArrows);
		placeArrows();

		if (!add) {
			return;
		}
		root.querySelectorAll(".thrives-personal input[name]").forEach(function (input) {
			input.addEventListener("input", function () {
				var value = input.name === "thrives_personal_number"
					? input.value.replace(/\D/g, "").slice(0, 2)
					: input.value.replace(/[^A-Za-z0-9\u00C0-\u024F .'-]/g, "").toUpperCase().slice(0, 12);
				if (value !== input.value) {
					input.value = value;
				}
			});
		});

		add.addEventListener("click", function () {
			if (add.dataset.busy === "1" || !window.thrivesProducts || !window.thrivesProducts.ajaxUrl) {
				return;
			}
			if (data.needsSize && !size) {
				if (notice) {
					notice.textContent = "Select a size";
				}
				return;
			}
			var found = data.variable ? match() : null;
			var productId = found ? found.id : data.productId;
			if (!productId) {
				if (notice) {
					notice.textContent = "That combination is not available.";
				}
				return;
			}
			if (personal && custom) {
				var missing = null;
				personal.querySelectorAll(".thrives-personal input[name]").forEach(function (input) {
					var empty = !input.value.trim();
					var label = input.closest(".thrives-personal__input");
					if (label) {
						label.classList.toggle("is-invalid", empty);
					}
					if (empty && !missing) {
						missing = input;
					}
				});
				if (missing) {
					if (notice) {
						notice.textContent = missing.name === "thrives_personal_number"
							? "Enter the shirt number to print."
							: "Enter the name to print.";
					}
					missing.focus();
					return;
				}
			}
			var body = new FormData();
			body.append("product_id", String(productId));
			body.append("quantity", String(qty));
			if (personal) {
				body.append("thrives_personal_choice", custom ? "custom" : "standard");
				if (custom) {
					personal.querySelectorAll(".thrives-personal input[name]").forEach(function (input) {
						var value = input.value.trim();
						if (value) {
							body.append(input.name, value);
						}
					});
				}
			}
			add.dataset.busy = "1";
			add.classList.add("is-loading");
			add.setAttribute("aria-busy", "true");
			if (notice) {
				notice.textContent = "";
			}
			fetch(window.thrivesProducts.ajaxUrl, {
				method: "POST",
				body: body,
				credentials: "same-origin"
			})
				.then(function (response) {
					return response.json();
				})
				.then(function (result) {
					add.dataset.busy = "";
					add.classList.remove("is-loading");
					add.removeAttribute("aria-busy");
					if (!result || result.error) {
						if (notice) {
							notice.textContent = "That combination is not available.";
						}
						return;
					}
					if (notice) {
						notice.textContent =
							window.thrivesBag &&
							window.thrivesBag.i18n &&
							window.thrivesBag.i18n.added
								? window.thrivesBag.i18n.added
								: "Added to your bag.";
					}
					if (window.jQuery) {
						window.jQuery(document.body).trigger("added_to_cart", [result.fragments, result.cart_hash]);
					}
				})
				.catch(function () {
					add.dataset.busy = "";
					add.classList.remove("is-loading");
					add.removeAttribute("aria-busy");
					if (notice) {
						notice.textContent = "Could not add this to the bag.";
					}
				});
		});
	}

	function initHeadingLines() {
		document.querySelectorAll(".elementor-widget-heading").forEach(function (widget) {
			if (widget.dataset.lineReady === "1" || !widget.querySelector(".elementor-heading-title a")) {
				return;
			}
			widget.dataset.lineReady = "1";
			var border = parseFloat(window.getComputedStyle(widget).borderBottomWidth);
			if (!border) {
				return;
			}
			widget.classList.add("thrives-line");
			widget.style.setProperty("--thrives-line", border + "px");
		});
	}

	function initMega() {
		var header = document.querySelector("header.elementor-location-header");
		function place() {
			if (!header) {
				return;
			}
			var bottom = header.getBoundingClientRect().bottom;
			header.style.setProperty("--thrives-header-bottom", bottom + "px");
			header.querySelectorAll("li.thrives-mega").forEach(function (item) {
				var bridge = Math.max(28, Math.ceil(bottom - item.getBoundingClientRect().bottom + 6));
				item.style.setProperty("--thrives-mega-bridge", bridge + "px");
			});
		}
		function syncMegaHeader() {
			if (!header) {
				return;
			}
			header.classList.toggle("is-mega-open", !!header.querySelector("li.thrives-mega.is-open"));
		}
		function closeMega(item) {
			item.classList.remove("is-open");
			var link = item.querySelector(":scope > a");
			if (link) {
				link.setAttribute("aria-expanded", "false");
			}
			syncMegaHeader();
		}
		function openMega(item) {
			document.querySelectorAll("li.thrives-mega.is-open").forEach(function (other) {
				if (other === item) {
					return;
				}
				clearTimeout(other._megaTimer);
				closeMega(other);
			});
			clearTimeout(item._megaTimer);
			item.classList.add("is-open");
			var link = item.querySelector(":scope > a");
			if (link) {
				link.setAttribute("aria-expanded", "true");
			}
			syncMegaHeader();
		}
		place();
		if (header) {
			header.addEventListener("pointerenter", place);
		}
		window.addEventListener("resize", place);
		window.addEventListener("scroll", place, { passive: true });
		document.querySelectorAll("li.thrives-mega").forEach(function (item) {
			var link = item.querySelector(":scope > a");
			var panel = item.querySelector(":scope > .thrives-mega__panel");
			if (!link) {
				return;
			}
			link.setAttribute("aria-haspopup", "true");
			link.setAttribute("aria-expanded", "false");
			item.addEventListener("mouseenter", function () {
				place();
				openMega(item);
			});
			item.addEventListener("mouseleave", function () {
				item._megaTimer = setTimeout(function () {
					closeMega(item);
				}, 280);
			});
			if (panel) {
				panel.addEventListener("mouseenter", function () {
					openMega(item);
				});
				panel.addEventListener("mouseleave", function () {
					item._megaTimer = setTimeout(function () {
						closeMega(item);
					}, 180);
				});
			}
			item.addEventListener("focusin", function () {
				place();
				openMega(item);
			});
			item.addEventListener("focusout", function (event) {
				if (!item.contains(event.relatedTarget)) {
					closeMega(item);
				}
			});
		});
	}

	function initShopFilters() {
		var nav = document.querySelector(".thrives-shop__filters");
		var rail = nav && nav.parentElement;
		var track = rail && rail.querySelector(".thrives-shop__rail-track");
		var thumb = track && track.querySelector(".thrives-shop__rail-thumb");
		if (!nav || !track || !thumb || nav.dataset.ready === "1") {
			return;
		}
		nav.dataset.ready = "1";
		document.documentElement.classList.add("thrives-shop-rail");

		function place() {
			var max = nav.scrollWidth - nav.clientWidth;
			var overflow = max > 4;
			track.hidden = false;
			thumb.hidden = !overflow;
			nav.classList.toggle("is-overflow", overflow);
			nav.classList.toggle("is-scrolled", overflow && nav.scrollLeft > 4);
			nav.classList.toggle("is-end", overflow && nav.scrollLeft >= max - 4);
			if (!overflow) {
				return;
			}
			var width = Math.min(72, track.clientWidth);
			var travel = Math.max(0, track.clientWidth - width);
			var x = (nav.scrollLeft / max) * travel;
			thumb.style.width = width + "px";
			thumb.style.transform = "translate3d(" + x + "px,0,0)";
		}

		place();
		nav.addEventListener("scroll", place, { passive: true });
		window.addEventListener("resize", place);

		var active = nav.querySelector(".is-active");
		if (active) {
			var start = active.offsetLeft - 8;
			var end = start + active.offsetWidth;
			if (start < nav.scrollLeft || end > nav.scrollLeft + nav.clientWidth) {
				nav.scrollLeft = Math.max(0, start);
				place();
			}
		}
	}

	function initBackToTop() {
		var button = document.getElementById("bct");
		if (!button || button.dataset.ready === "1") {
			return;
		}
		button.dataset.ready = "1";
		button.addEventListener("click", function (event) {
			event.preventDefault();
			window.scrollTo({ top: 0, left: 0, behavior: "smooth" });
		});
	}

	function boot() {
		document.querySelectorAll(".thrives-slider").forEach(init);
		document.querySelectorAll(".elementor-location-header").forEach(initDrawer);
		initShopFilters();
		initMega();
		initStickyHeader();
		initSearch();
		initBag();
		initCart();
		initProducts();
		initProductSlider();
		initSingle();
		initHeadingLines();
		initBackToTop();
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", boot);
	} else {
		boot();
	}
})();
