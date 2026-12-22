
"use strict";
!function(e,t){"function"==typeof define&&define.amd?define(t):"object"==typeof exports?module.exports=t:e.fluidvids=t()}(this,function(){"use strict";function e(e){return new RegExp("^(https?:)?//(?:"+d.players.join("|")+").*$","i").test(e)}function t(e,t){return parseInt(e,10)/parseInt(t,10)*100+"%"}function i(i){if((e(i.src)||e(i.data))&&!i.getAttribute("data-fluidvids")){var n=document.createElement("div");i.parentNode.insertBefore(n,i),i.className+=(i.className?" ":"")+"fluidvids-item",i.setAttribute("data-fluidvids","loaded"),n.className+="fluidvids",n.style.paddingTop=t(i.height,i.width),n.appendChild(i)}}function n(){var e=document.createElement("div");e.innerHTML="<p>x</p>"}var d={selector:["iframe","object"],players:["www.youtube.com","player.vimeo.com"]},r=document.head||document.getElementsByTagName("head")[0];return d.render=function(){for(var e=document.querySelectorAll(d.selector.join()),t=e.length;t--;)i(e[t])},d.init=function(e){for(var t in e)d[t]=e[t];d.render(),n()},d});

document.addEventListener("DOMContentLoaded", function() {
	tpvideoInit(document)
	lazyloadVideos(document);
})

/*
 * Video lightbox. Fancybox.bind() turns every data-* attribute of a matching element into a
 * slide option (data-type="html", data-src, data-caption), and post authors can write those.
 * So build each slide here from the link address only.
 */
if (!window.tpvideoLightboxReady) {
	window.tpvideoLightboxReady = true;
	document.addEventListener('click', tpvideoLightbox, true);
}

function tpvideoSlide(link) {
	let url;
	try {
		url = new URL(link.getAttribute('href') || '', window.location.href);
	} catch (e) {
		return null;
	}
	if (url.protocol !== 'https:' && url.protocol !== 'http:') {
		return null;
	}

	const slide = { src: url.href };
	const players = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com', 'player.vimeo.com'];
	if (players.indexOf(url.hostname) === -1) {
		// Anything else has to be a video file, and is only ever played in a <video> tag.
		const file = url.pathname.match(/\.(mp4|mov|ogv|webm)$/i);
		if (!file && link.getAttribute('type') !== 'video/mp4') {
			return null;
		}
		const ext = file ? file[1].toLowerCase() : 'mp4';
		slide.type = 'html5video';
		slide.videoFormat = 'video/' + (ext === 'ogv' ? 'ogg' : ext);
	}

	if (url.hostname === 'player.vimeo.com') {
		slide.type = 'iframe';
	}

	const img = link.querySelector('img:not([aria-hidden])');
	const thumb = img ? img.currentSrc || img.src : '';
	if (/^https?:/i.test(thumb)) {
		slide.thumbEl = img;
		slide.thumbSrc = thumb;
	}
	return slide;
}

function tpvideoLightbox(event) {
	if (typeof Fancybox === 'undefined' || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey) {
		return;
	}
	const link = event.target.closest ? event.target.closest('.tp-video a[data-fancybox]') : null;
	if (!link) {
		return;
	}
	const group = link.getAttribute('data-fancybox');
	if (link.closest('.tp-video').getAttribute('data-id') !== group) {
		return;
	}

	const slides = [];
	let startIndex = -1;
	document.querySelectorAll('.tp-video a[data-fancybox]').forEach((item) => {
		if (item.getAttribute('data-fancybox') !== group) {
			return;
		}
		const slide = tpvideoSlide(item);
		if (slide) {
			if (item === link) {
				startIndex = slides.length;
			}
			slides.push(slide);
		}
	});
	if (startIndex < 0) {
		return;
	}

	event.preventDefault();
	Fancybox.show(slides, { Hash: false, startIndex: startIndex });
}

function tpvideoInit(doc){
	if (doc.querySelectorAll('iframe').length) {
		doc.addEventListener('DOMContentLoaded', function() { initFluidVids(doc); });
		document.body.addEventListener('post-load', function() { initFluidVids(doc); });
	}

	document.addEventListener("ajaxComplete", function() {
		lazyloadVideos(document);
	});
	document.addEventListener("click", function(event) {
		if (event.target.matches('.tpgb-video-play-btn') || event.target.matches('.ts-video-icon')) {
			event.preventDefault();
			var videoWrapper = event.target.closest(".ts-video-wrapper");
			if (videoWrapper) {
				playVideo(videoWrapper);
			}
		}
	});
}

function initFluidVids(doc) {
	var elements = doc.querySelectorAll('iframe:not(.pt-plus-bg-video):not(.tpgb-social-vimeo):not(.wp-block-embed-youtube iframe):not(.wp-block-embed-vimeo iframe)');
	for (var i = 0; i < elements.length; i++) {
		fluidvids.init(elements[i]);
	}
}


function playVideo(element) {
	var video = element.querySelector("video");
	var lazyload = element.querySelector(".ts-video-lazyload");
	
	if (element.dataset.grow) {
		element.style.maxWidth = "none";
	}
	var childElements = element.querySelectorAll(".tpgb-video-title, .tpgb-video-play-btn, .tpgb-video-thumb");
	childElements.forEach(function(childElement) {
		childElement.classList.add("ts-video-hidden");
	});
	if (lazyload) {
		var iframe = document.createElement("iframe"),
			videoData = lazyload.dataset,
			allowedAttrs = ["src", "class", "title", "allow", "allowfullscreen", "frameborder", "scrolling", "sandbox", "width", "height"];

		// Only copy known-safe attributes; never let markup choose arbitrary attributes (onload, srcdoc...).
		allowedAttrs.forEach(function(key) {
			if (!Object.prototype.hasOwnProperty.call(videoData, key)) { return; }
			var val = videoData[key];
			if (key === "src") {
				var parsed;
				try { parsed = new URL(val, window.location.href); } catch (e) { return; }
				var hosts = ["www.youtube.com", "www.youtube-nocookie.com", "youtube.com", "youtube-nocookie.com", "player.vimeo.com"];
				if (parsed.protocol !== "https:" || hosts.indexOf(parsed.hostname) === -1) { return; }
				val = parsed.href;
			}
			iframe.setAttribute(key, val);
		});
		lazyload.parentNode.insertBefore(iframe, lazyload.nextSibling);
	}
	if (video) {
		video.play();
	}
}

function lazyloadVideos(doc) {
	var elements = doc.querySelectorAll('.ts-video-wrapper[data-inview-lazyload]');
	for (var i = 0; i < elements.length; i++) {
		elements[i].addEventListener("inview", function(event) {
			if (event.detail.isInViewport) {
				playVideo(event.target);
			}
		}, {
			once: true
		});
	}
}