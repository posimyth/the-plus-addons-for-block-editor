function tpgbEscHtml(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
function tpgbEscAttr(v){return tpgbEscHtml(v);}
document.addEventListener("DOMContentLoaded", (event) => {
	tpcodeInit(document);
});

function tpcodeInit(doc) {
	const elements = doc.querySelectorAll(".tpgb-code-highlighter");

	if(elements){
		elements.forEach((el) => {
			var data = JSON.parse(el.getAttribute("data-code-atr")),
            coDiv = el.querySelector(".copy-to-clipboard-button");

            if( data.copyicon == '' &&  data.copytext == ''){
                coDiv.style.display = 'none';
            }

			if (data.copyicon != "" || data.copiedicon != "") {
				setTimeout(function () {	
					var copyhtml = "",
					copiedhtml = "";

					if (data.copyicon != "") {
						copyhtml = '<span class="code-copy-icon"><i class="' + tpgbEscAttr(data.copyicon) + '"></i></span>';
					}
					if (data.copiedicon != "") {
						copiedhtml = '<span class="code-copied-icon"><i class="' + tpgbEscAttr(data.copiedicon) + '"></i></span>';
					}
					coDiv.innerHTML = "<span>" + tpgbEscHtml(data.copytext) + "</span>" + copyhtml;

					coDiv.addEventListener("click", function () {
						this.innerHTML = "<span>" + tpgbEscHtml(data.copiedText) + "</span>" + copiedhtml;

						setTimeout(() => {
							this.innerHTML = "<span>" + tpgbEscHtml(data.copytext) + "</span>" + copyhtml;
						}, 1000);
					});

				}, 1500);
			}
			if (data.downloadicon != "") {
				setTimeout(function () {
					el.querySelector(".toolbar-item a").innerHTML = tpgbEscHtml(data.downloadtext) + '<span class="code-download-icon"><i class="' + tpgbEscAttr(data.downloadicon) + '"></i></span>';
				}, 50);
			}
		});
	}
	
}