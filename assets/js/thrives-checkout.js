(function () {
	var root = document.querySelector(".thrives-checkout");
	if (!root || !root.querySelector(".thrives-checkout__details")) {
		return;
	}

	var form = root.querySelector(".thrives-checkout__details");
	var review = root.querySelector(".thrives-checkout__review");
	var done = root.querySelector(".thrives-checkout__done");
	var steps = root.querySelector(".thrives-checkout__steps");
	var country = form.querySelector("#thrives-country");
	var postcode = form.querySelector("#thrives-postcode");

	function fieldOf(input) {
		return input.closest(".thrives-checkout__field");
	}

	function setError(input, message) {
		var field = fieldOf(input);
		var note = field.querySelector(".thrives-checkout__error");
		if (message) {
			input.setAttribute("aria-invalid", "true");
			field.classList.add("is-invalid");
			note.textContent = message;
		} else {
			input.removeAttribute("aria-invalid");
			field.classList.remove("is-invalid");
			note.textContent = "";
		}
	}

	function digits(value) {
		return String(value || "").replace(/\D/g, "");
	}

	function validate(input) {
		var value = input.value.trim();
		var message = "";

		if (input.id === "thrives-email") {
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
				message = "Enter an email address.";
			}
		} else if (input.id === "thrives-postcode") {
			if (!value) {
				message = "Enter a postal code.";
			} else if (country && country.value === "PK" && !/^\d{5}$/.test(value)) {
				message = "Enter 5 digits.";
			}
		} else if (input.id === "thrives-phone") {
			if (digits(value).length < 10) {
				message = "Enter a phone number.";
			}
		} else if (input.required && !value) {
			message = "This field is required.";
		}

		setError(input, message);
		return !message;
	}

	function validateAll() {
		var inputs = form.querySelectorAll("input, select");
		var first = null;
		Array.prototype.forEach.call(inputs, function (input) {
			if (!validate(input) && !first) {
				first = input;
			}
		});
		if (first) {
			first.focus();
		}
		return !first;
	}

	function countryName() {
		if (!country) {
			return "";
		}
		var option = country.options[country.selectedIndex];
		return option ? option.text.trim() : "";
	}

	function fillReview(deliveryText) {
		var data = new FormData(form);
		var contact = root.querySelector("[data-review='contact']");
		var address = root.querySelector("[data-review='address']");
		var delivery = root.querySelector("[data-review='delivery']");
		if (contact) {
			contact.textContent = String(data.get("email") || "").trim();
		}
		if (address) {
			var parts = [
				data.get("first_name"),
				data.get("last_name"),
				data.get("address_1"),
				data.get("address_2"),
				data.get("city"),
				data.get("postcode"),
				countryName()
			].map(function (part) {
				return String(part || "").trim();
			}).filter(Boolean);
			address.textContent = parts.join(", ");
		}
		if (delivery && deliveryText) {
			delivery.textContent = deliveryText;
			root.setAttribute("data-delivery", deliveryText);
		}
	}

	function replaceSummary(html) {
		var summary = root.querySelector(".thrives-checkout__summary");
		if (!summary || !html) {
			return;
		}
		var fresh = document.createElement("div");
		fresh.innerHTML = html;
		var next = fresh.querySelector(".thrives-checkout__summary");
		if (!next) {
			return;
		}
		summary.replaceWith(next);
		bindCode(next);
	}

	function refreshShipping(done) {
		if (!window.thrivesCheckout) {
			done(false, "Checkout is not available.");
			return;
		}
		var body = new FormData(form);
		body.append("action", "thrives_checkout_shipping");
		body.append("security", window.thrivesCheckout.nonce);
		fetch(window.thrivesCheckout.ajax, {
			method: "POST",
			credentials: "same-origin",
			body: body
		}).then(function (response) {
			return response.json();
		}).then(function (payload) {
			if (!payload || !payload.success) {
				done(false, payload && payload.data && payload.data.message ? payload.data.message : "No delivery is available for this address.");
				return;
			}
			replaceSummary(payload.data.summary);
			done(true, payload.data.delivery || "");
		}).catch(function () {
			done(false, "No delivery is available for this address.");
		});
	}

	function syncPostcode() {
		if (!postcode || !country) {
			return;
		}
		if (country.value === "PK") {
			postcode.placeholder = "5 digits";
			postcode.setAttribute("inputmode", "numeric");
		} else {
			postcode.placeholder = "Postal code";
			postcode.setAttribute("inputmode", "text");
		}
	}

	function show(step) {
		var onReview = step === 2;
		root.setAttribute("data-step", onReview ? "2" : "1");
		form.hidden = onReview;
		review.hidden = !onReview;
		done.hidden = true;
		if (steps) {
			steps.hidden = false;
		}
		Array.prototype.forEach.call(root.querySelectorAll("[data-checkout-step]"), function (button) {
			var active = button.getAttribute("data-checkout-step") === String(onReview ? 2 : 1);
			button.classList.toggle("is-active", active);
			if (active) {
				button.setAttribute("aria-current", "step");
			} else {
				button.removeAttribute("aria-current");
			}
		});
		var title = root.querySelector(".thrives-checkout__title");
		if (title) {
			title.scrollIntoView({ block: "start", behavior: "smooth" });
		}
	}

	function goReview() {
		if (!validateAll()) {
			return;
		}
		var next = form.querySelector(".thrives-checkout__next");
		if (next && next.dataset.busy === "1") {
			return;
		}
		if (next) {
			next.dataset.busy = "1";
			next.disabled = true;
			next.setAttribute("aria-busy", "true");
		}
		refreshShipping(function (ok, message) {
			if (next) {
				next.dataset.busy = "";
				next.disabled = false;
				next.removeAttribute("aria-busy");
			}
			if (!ok) {
				var first = form.querySelector("#thrives-street") || form.querySelector("input, select");
				if (first) {
					setError(first, message);
					first.focus();
				}
				return;
			}
			fillReview(message);
			show(2);
		});
	}

	form.addEventListener("submit", function (event) {
		event.preventDefault();
		goReview();
	});

	form.addEventListener("input", function (event) {
		if (event.target && event.target.matches("input, select") && fieldOf(event.target).classList.contains("is-invalid")) {
			validate(event.target);
		}
	});

	if (country) {
		country.addEventListener("change", syncPostcode);
		syncPostcode();
	}

	var confirmBox = root.querySelector("#thrives-preview-confirm");
	if (confirmBox) {
		confirmBox.addEventListener("change", function () {
			var confirmNote = root.querySelector(".thrives-checkout__confirm-error");
			if (confirmBox.checked && confirmNote) {
				confirmNote.textContent = "";
			}
		});
	}

	root.addEventListener("click", function (event) {
		var stepButton = event.target.closest("[data-checkout-step]");
		if (stepButton && root.contains(stepButton)) {
			if (stepButton.getAttribute("data-checkout-step") === "2") {
				goReview();
			} else {
				show(1);
			}
			return;
		}

		var complete = event.target.closest(".thrives-checkout__complete");
		if (complete && root.contains(complete)) {
			var confirmBox = root.querySelector("#thrives-preview-confirm");
			var confirmNote = root.querySelector(".thrives-checkout__confirm-error");
			if (confirmBox && !confirmBox.checked) {
				if (confirmNote) {
					confirmNote.textContent = "Check this to place the order.";
				}
				confirmBox.focus();
				return;
			}
			if (complete.dataset.busy === "1" || !window.thrivesCheckout) {
				if (confirmNote && !window.thrivesCheckout) {
					confirmNote.textContent = "The order was not placed.";
				}
				return;
			}
			var body = new FormData(form);
			body.append("action", "thrives_checkout_place");
			body.append("security", window.thrivesCheckout.nonce);
			var payChoice = root.querySelector('input[name="payment_method"]:checked');
			body.append("payment_method", payChoice ? payChoice.value : "");
			complete.dataset.busy = "1";
			complete.disabled = true;
			complete.setAttribute("aria-busy", "true");
			if (confirmNote) {
				confirmNote.textContent = "";
			}
			fetch(window.thrivesCheckout.ajax, {
				method: "POST",
				credentials: "same-origin",
				body: body
			}).then(function (response) {
				return response.json();
			}).then(function (payload) {
				if (!payload || !payload.success) {
					complete.dataset.busy = "";
					complete.disabled = false;
					complete.removeAttribute("aria-busy");
					if (confirmNote) {
						confirmNote.textContent = payload && payload.data && payload.data.message ? payload.data.message : "The order was not placed.";
					}
					return;
				}
				if (payload.data && payload.data.redirect) {
					window.location.assign(payload.data.redirect);
					return;
				}
				complete.dataset.busy = "";
				complete.disabled = false;
				complete.removeAttribute("aria-busy");
				["kicker", "note", "meta"].forEach(function (key) {
					var node = done.querySelector("[data-thanks='" + key + "']");
					if (!node || !payload.data || !payload.data[key]) {
						return;
					}
					node.hidden = false;
					node.textContent = payload.data[key];
				});
				form.hidden = true;
				review.hidden = true;
				if (steps) {
					steps.hidden = true;
				}
				var summary = root.querySelector(".thrives-checkout__summary");
				if (summary) {
					summary.hidden = true;
				}
				done.hidden = false;
				root.setAttribute("data-step", "done");
				var heading = done.querySelector(".thrives-thanks__title");
				if (heading) {
					heading.setAttribute("tabindex", "-1");
					heading.focus();
				}
			}).catch(function () {
				complete.dataset.busy = "";
				complete.disabled = false;
				complete.removeAttribute("aria-busy");
				if (confirmNote) {
					confirmNote.textContent = "The order was not placed.";
				}
			});
		}
	});

	function bindCode(summary) {
		var toggle = summary.querySelector(".thrives-checkout__code-toggle");
		var codeForm = summary.querySelector(".thrives-checkout__code-form");
		if (!toggle || !codeForm || toggle.dataset.bound === "1") {
			return;
		}
		toggle.dataset.bound = "1";
		toggle.addEventListener("click", function () {
			codeForm.hidden = false;
			toggle.hidden = true;
			var input = codeForm.querySelector("input");
			if (input) {
				input.focus();
			}
		});
		codeForm.addEventListener("submit", function (event) {
			event.preventDefault();
			var input = codeForm.querySelector("input");
			var message = codeForm.querySelector(".thrives-checkout__code-msg");
			var button = codeForm.querySelector("button");
			var code = input ? input.value.trim() : "";
			if (!code) {
				message.textContent =
					window.thrivesCheckout &&
					window.thrivesCheckout.i18n &&
					window.thrivesCheckout.i18n.enterCode
						? window.thrivesCheckout.i18n.enterCode
						: "Enter a coupon code.";
				message.classList.add("is-error");
				return;
			}
			if (!window.thrivesCheckout) {
				return;
			}
			button.disabled = true;
			message.textContent = "";
			message.classList.remove("is-error");
			var body = new FormData();
			body.append("action", "thrives_checkout_code");
			body.append("security", window.thrivesCheckout.nonce);
			body.append("code", code);
			fetch(window.thrivesCheckout.ajax, {
				method: "POST",
				credentials: "same-origin",
				body: body
			}).then(function (response) {
				return response.json();
			}).then(function (payload) {
				if (!payload || !payload.success) {
					var bad =
						window.thrivesCheckout &&
						window.thrivesCheckout.i18n &&
						window.thrivesCheckout.i18n.badCode
							? window.thrivesCheckout.i18n.badCode
							: "That coupon code could not be applied.";
					message.textContent =
						payload && payload.data && payload.data.message
							? payload.data.message
							: bad;
					message.classList.add("is-error");
					button.disabled = false;
					return;
				}
				replaceSummary(payload.data.summary);
				var next = root.querySelector(".thrives-checkout__summary");
				if (next) {
					var note = next.querySelector(".thrives-checkout__code-msg");
					var nextForm = next.querySelector(".thrives-checkout__code-form");
					var nextToggle = next.querySelector(".thrives-checkout__code-toggle");
					if (nextForm && nextToggle) {
						nextForm.hidden = false;
						nextToggle.hidden = true;
					}
					if (note) {
						var applied =
							window.thrivesCheckout &&
							window.thrivesCheckout.i18n &&
							window.thrivesCheckout.i18n.codeApplied
								? window.thrivesCheckout.i18n.codeApplied
								: "Coupon code applied.";
						note.textContent = payload.data.message || applied;
					}
				}
			}).catch(function () {
				message.textContent =
					window.thrivesCheckout &&
					window.thrivesCheckout.i18n &&
					window.thrivesCheckout.i18n.badCode
						? window.thrivesCheckout.i18n.badCode
						: "That coupon code could not be applied.";
				message.classList.add("is-error");
				button.disabled = false;
			});
		});
	}

	var summary = root.querySelector(".thrives-checkout__summary");
	if (summary) {
		bindCode(summary);
	}
})();
