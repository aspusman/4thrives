(function ($) {
	"use strict";

	var frame = null;
	var activeShot = null;

	function rows() {
		return $("#thrives-admin-slides .thrives-admin-slide");
	}

	function reindex() {
		rows().each(function (index) {
			$(this)
				.find("[name]")
				.each(function () {
					this.name = this.name.replace(/slides\]\[\d+\]/, "slides][" + index + "]");
				});
		});
	}

	function shotFrom(target) {
		return $(target).closest(".thrives-admin-slide__shot");
	}

	function bindMedia() {
		if (frame) {
			return;
		}

		frame = wp.media({
			title: "Select slide image",
			button: { text: "Use this image" },
			library: { type: "image" },
			multiple: false,
		});

		frame.on("select", function () {
			if (!activeShot || !activeShot.length) {
				return;
			}
			var attachment = frame.state().get("selection").first().toJSON();
			var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
			activeShot.children("input[data-image-id]").val(attachment.id);
			activeShot.children(".thrives-admin-slide__preview").attr("src", url).prop("hidden", false);
			activeShot.children(".thrives-hero-clear").prop("hidden", false);
		});
	}

	$(document).on("click", ".thrives-hero-pick", function (event) {
		event.preventDefault();
		bindMedia();
		activeShot = shotFrom(this);
		frame.open();
	});

	$(document).on("click", ".thrives-hero-clear", function (event) {
		event.preventDefault();
		var shot = shotFrom(this);
		shot.children("input[data-image-id]").val("0");
		shot.children(".thrives-admin-slide__preview").attr("src", "").prop("hidden", true);
		$(this).prop("hidden", true);
	});

	$(document).on("click", ".thrives-admin-remove", function (event) {
		event.preventDefault();
		$(this).closest(".thrives-admin-slide").remove();
		reindex();
	});

	$(document).on("click", ".thrives-admin-up", function (event) {
		event.preventDefault();
		var row = $(this).closest(".thrives-admin-slide");
		var previous = row.prev(".thrives-admin-slide");
		if (previous.length) {
			row.insertBefore(previous);
			reindex();
		}
	});

	$(document).on("click", ".thrives-admin-down", function (event) {
		event.preventDefault();
		var row = $(this).closest(".thrives-admin-slide");
		var next = row.next(".thrives-admin-slide");
		if (next.length) {
			row.insertAfter(next);
			reindex();
		}
	});

	$("#thrives-admin-add").on("click", function (event) {
		event.preventDefault();
		var template = document.getElementById("thrives-admin-slide-template");
		if (!template) {
			return;
		}
		$("#thrives-admin-slides").append(template.content.cloneNode(true));
		reindex();
	});

	$(".thrives-admin form").on("submit", reindex);
})(jQuery);
