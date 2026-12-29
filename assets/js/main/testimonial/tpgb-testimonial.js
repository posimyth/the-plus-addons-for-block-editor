document.addEventListener('DOMContentLoaded', (event) => {
    testimonialInit(document);
});

// Labels can hold entities such as &amp;. DOMParser decodes them without running or loading anything.
function tpgbTestiLabel(html){
  return new DOMParser().parseFromString(html || '', 'text/html').body.textContent;
}

function testimonialInit(doc){
  let testiDiv = doc.querySelectorAll('.tpgb-testimonials');

  if(testiDiv){
      testiDiv.forEach((el)=>{

          let isoDiv = el.querySelector('.post-loop-inner')
          if( el.classList.contains('tpgb-isotope') || el.classList.contains('tpgb-carousel') ){
              let readBtn = el.querySelectorAll('.testi-readbtn')

              readBtn.forEach((readbtn)=>{
                  readbtn.addEventListener( 'click' , function(btn){
                      let current = btn.currentTarget,
                      moretxt = current.previousSibling,
                      buttonText = JSON.parse(current.dataset.readdata);
                      
                      if(moretxt.style.display != "none") {
                          moretxt.style.display = "none";
                          current.textContent = tpgbTestiLabel(buttonText.readMore)
                      }else {
                          moretxt.style.display = "inline";
                          current.textContent = tpgbTestiLabel(buttonText.readLess)
                      }

                      if(el.classList.contains('tpgb-isotope')){
                            var isotope = new Isotope(isoDiv, {
                                itemSelector: '.grid-item',
                                resizable: true,
                                sortBy: 'original-order'
                            });
                            isotope.layout();
                      }
                      
                  })
              })
          }
      })
  }
}