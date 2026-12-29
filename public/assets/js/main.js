(()=>{document.addEventListener("click",function(c){let t=c.target.closest("[data-country-choice]");if(t)try{localStorage.setItem("ffl-country",t.getAttribute("data-country-choice"))}catch{}});})();
