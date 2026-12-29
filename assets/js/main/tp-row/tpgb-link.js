// Open a row or column link, but never a script or data address.
function tpgbOpenLink(url, target) {
    try {
        if (/^(?:javascript|data|vbscript):$/.test(new URL(url, document.baseURI).protocol)) {
            return;
        }
    } catch (e) {
        return;
    }
    window.open(url, target);
}

document.addEventListener('DOMContentLoaded', (event) => {
    rowInit(document);
  });
  
  function rowInit(doc){
    
    var rowDiv = doc.querySelectorAll('.tpgb-section , .tpgb-container-row');
    if(rowDiv){
        rowDiv.forEach(function(obj){
            if(obj.classList.contains('tpgb-row-link')){
                var url = obj.getAttribute('data-tpgb-row-link'),
                    target = obj.getAttribute('data-target');
    
                obj.addEventListener('click', function() {
                    if(url){
                        tpgbOpenLink( url , target );
                    }
                })
            }
        })
    }
    // Add Link to column
    var colDiv = doc.querySelectorAll('.tpgb-column,.tpgb-container-col');
    
    if(colDiv){
        colDiv.forEach(function(col){
            if(col.classList.contains('tpgb-col-link')){
                var colurl = col.getAttribute('data-tpgb-col-link'),
                    coTarget = col.getAttribute('data-target');
                    
                    col.addEventListener('click', function() {
                    if(colurl){
                        tpgbOpenLink( colurl , coTarget );
                    }
                })
            }
        })
    }
  }
  
  