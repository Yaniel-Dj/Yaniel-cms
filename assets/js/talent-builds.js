(() => {
  const cls=document.getElementById('build-filter-class'), cat=document.getElementById('build-filter-category');
  const search=document.getElementById('build-filter-search'), cards=[...document.querySelectorAll('[data-class][data-category][data-search]')];
  const empty=document.getElementById('talent-build-no-results');
  function apply(){let visible=0;cards.forEach(card=>{const ok=(!cls.value||card.dataset.class===cls.value)&&(!cat.value||card.dataset.category===cat.value)&&(!search.value||card.dataset.search.includes(search.value.toLocaleLowerCase()));card.hidden=!ok;if(ok)visible++;});if(empty)empty.hidden=visible!==0;}
  [cls,cat,search].forEach(el=>el&&el.addEventListener('input',apply));
})();