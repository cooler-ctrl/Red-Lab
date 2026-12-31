document.addEventListener('DOMContentLoaded',()=>{
    const root=document.querySelector('[data-project-manager]');
    if (!root) return;
    root.addEventListener('click',async e=>{
        const btn=e.target.closest('[data-action]'); if(!btn)return;
        const action=btn.dataset.action, id=Number(btn.dataset.id);
        let name;
        if(action==='rename') {name=prompt(window.redlabT?.('Emri i projektit') ?? 'Emri i projektit',btn.dataset.name);if(!name?.trim())return;}
        if(action==='delete'&&!confirm(window.redlabT?.('Fshi projektin dhe historinë e tij përgjithmonë?') ?? 'Fshi projektin dhe historinë e tij përgjithmonë?'))return;
        btn.disabled=true;
        try {
            const res=await fetch(root.dataset.base+'/api/projects.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify({action,id,name})});
            const data=await res.json();if(!res.ok)throw Error(data.error||'Veprimi dështoi.');
            location.reload();
        } catch(err) {root.querySelector('#projectMessage').textContent=window.redlabT?.(err.message) ?? err.message;btn.disabled=false;}
    });
});
