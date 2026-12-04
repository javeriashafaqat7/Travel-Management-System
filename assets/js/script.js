document.addEventListener("DOMContentLoaded",()=>{
 const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add("visible");observer.unobserve(entry.target)}}),{threshold:.12});
 document.querySelectorAll(".reveal").forEach(el=>observer.observe(el));
 document.querySelectorAll("[data-confirm]").forEach(el=>el.addEventListener("click",e=>{if(!confirm(el.dataset.confirm||"Are you sure?"))e.preventDefault()}));
 document.querySelectorAll("form[data-validate]").forEach(form=>form.addEventListener("submit",e=>{if(!form.checkValidity()){e.preventDefault();e.stopPropagation()}form.classList.add("was-validated")}));
});
