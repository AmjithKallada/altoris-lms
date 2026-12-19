document.querySelectorAll('.picker').forEach(picker=>{
  const input=picker.querySelector('.school-query'), select=picker.querySelector('.school-select'), status=picker.querySelector('.picker-status');
  let timer, request;
  input.addEventListener('input',()=>{
    clearTimeout(timer);
    if(request)request.abort();
    const q=input.value.trim();
    status.textContent='Searching…';
    select.replaceChildren(new Option('Select an institution',''));
    timer=setTimeout(async()=>{
      request=new AbortController();
      try {
        const response=await fetch('/company/school-search?q='+encodeURIComponent(q),{signal:request.signal,headers:{Accept:'application/json'}});
        if(!response.ok)throw new Error('Search failed');
        const schools=await response.json();
        schools.forEach(s=>select.add(new Option(s.name+' · #'+s.id,s.id)));
        status.textContent=schools.length===30?'Showing first 30 results. Refine your search.':schools.length+' results';
      } catch(error) { if(error.name!=='AbortError')status.textContent='Search unavailable. Try again.'; }
    },250);
  });
});
