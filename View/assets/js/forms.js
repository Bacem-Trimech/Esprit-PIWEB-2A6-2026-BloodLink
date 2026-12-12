(() => {
  const EYE_OPEN_SVG = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  const EYE_OFF_SVG = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  function revealPasswords(){
    document.querySelectorAll('input[type="password"]').forEach(input=>{
      if(input.dataset.eyeReady) return;
      input.dataset.eyeReady='1';
      const wrap=document.createElement('div');
      wrap.className='password-input-wrap';
      input.parentNode.insertBefore(wrap,input);
      wrap.appendChild(input);

      const button=document.createElement('button');
      button.type='button';
      button.className='password-eye-btn';
      button.innerHTML=EYE_OPEN_SVG;
      button.setAttribute('aria-label','Afficher le mot de passe');
      button.setAttribute('title','Afficher / masquer le mot de passe');
      wrap.appendChild(button);

      button.addEventListener('click',()=>{
        const visible=input.type==='text';
        input.type=visible?'password':'text';
        button.innerHTML=visible?EYE_OPEN_SVG:EYE_OFF_SVG;
        button.classList.toggle('is-visible',!visible);
        button.setAttribute('aria-label',visible?'Afficher le mot de passe':'Masquer le mot de passe');
      });
    });
  }

  function enhancePhoneInputs(){
    document.querySelectorAll('input[name="telephone"], input[name="patient_telephone"]').forEach(input=>{
      if(input.type==='hidden'||input.dataset.phoneReady) return;
      input.dataset.phoneReady='1';
      const fieldName=input.name;
      const extractDigits=(raw)=>{
        let d=String(raw||'').replace(/\D/g,'');
        if(d.length>8&&d.startsWith('216')) d=d.slice(3);
        return d.slice(0,8);
      };
      const initDigits=extractDigits(input.value);
      const wrap=document.createElement('div');
      wrap.className='phone-input-wrap';
      const prefix=document.createElement('span');
      prefix.className='phone-prefix';
      prefix.textContent='+216';
      prefix.setAttribute('aria-hidden','true');

      const hidden=document.createElement('input');
      hidden.type='hidden';
      hidden.name=fieldName;
      hidden.value=initDigits?'+216 '+initDigits:'';
      hidden.defaultValue=hidden.value;

      input.removeAttribute('name');
      if(input.id){
        const oldId=input.id;
        const newId=oldId+'-digits';
        input.id=newId;
        document.querySelectorAll(`label[for="${CSS.escape(oldId)}"]`).forEach(lbl=>lbl.setAttribute('for',newId));
      }
      input.type='tel';
      input.inputMode='numeric';
      input.removeAttribute('maxlength');
      input.placeholder='98 123 456';
      input.setAttribute('autocomplete','tel-national');
      input.setAttribute('data-phone-display',fieldName);
      input.value=initDigits;
      input.defaultValue=initDigits;

      input.parentNode.insertBefore(wrap,input);
      wrap.appendChild(prefix);
      wrap.appendChild(input);
      wrap.appendChild(hidden);

      const sync=()=>{
        const digits=extractDigits(input.value);
        if(input.value!==digits) input.value=digits;
        hidden.value=digits?'+216 '+digits:'';
      };
      input.addEventListener('input',sync);
      input.addEventListener('paste',()=>setTimeout(sync,0));
    });
  }

  function showSaveToast(text = 'Modifications enregistrées avec succès'){
    let container=document.getElementById('bloodlink-toast-container');
    if(!container){
      container=document.createElement('div');
      container.id='bloodlink-toast-container';
      container.className='toast-container';
      document.body.appendChild(container);
    }
    const toast=document.createElement('div');
    toast.className='save-toast';
    toast.setAttribute('role','status');
    toast.innerHTML='<span class="save-toast-icon">✓</span><span>'+text+'</span>';
    container.appendChild(toast);
    requestAnimationFrame(()=>toast.classList.add('show'));
    setTimeout(()=>{
      toast.classList.remove('show');
      setTimeout(()=>toast.remove(),260);
    },3200);
  }

  window.bloodlinkShowToast=showSaveToast;
  window.bloodlinkInitPhones=enhancePhoneInputs;
  function bindAvatarPreviews(){
    document.querySelectorAll('input[data-avatar-input]').forEach(input=>{
      if(input.dataset.avatarBound) return;
      input.dataset.avatarBound='1';
      input.addEventListener('change',()=>{
        const file=input.files?.[0];
        const preview=input.closest('form')?.querySelector('[data-avatar-preview]');
        if(file&&preview&&file.type.startsWith('image/')){
          preview.src=URL.createObjectURL(file);
        }
      });
    });
  }
  function enforceDateInputBounds(){
    const now=new Date();
    const fmt=(d)=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    const today=fmt(now);
    const plus1Y=fmt(new Date(now.getFullYear()+1,now.getMonth(),now.getDate()));
    const plus2Y=fmt(new Date(now.getFullYear()+2,now.getMonth(),now.getDate()));
    const plus5Y=fmt(new Date(now.getFullYear()+5,now.getMonth(),now.getDate()));
    const minus5Y=fmt(new Date(now.getFullYear()-5,now.getMonth(),now.getDate()));
    const dobMax=fmt(new Date(now.getFullYear()-18,now.getMonth(),now.getDate()));
    const dobMin=fmt(new Date(now.getFullYear()-100,now.getMonth(),now.getDate()));
    for(const inp of document.querySelectorAll('input[type="date"],input[type="datetime-local"]')){
      const nm=inp.name||inp.dataset.boundSource||'';
      const form=inp.closest('form');
      const isEdit=!!(form?.elements?.namedItem('id')?.value && Number(form.elements.namedItem('id').value)>0);
      if(nm==='date_naissance'){inp.min=dobMin;inp.max=dobMax;}
      else if(nm==='prochain_don_le'){inp.min=today;inp.max=plus5Y;}
      else if(nm==='date_rendezvous'||nm==='date_souhaitee'){inp.min=isEdit?'2020-01-01':today;inp.max=plus1Y;}
      else if(nm==='start_date'||nm==='end_date'){inp.min=isEdit?'2020-01-01':today;inp.max=plus1Y;}
      else if(nm==='date_prelevement'){inp.min=minus5Y;inp.max=today;}
      else if(nm==='expire_le'){
        const plus30D=fmt(new Date(now.getFullYear(),now.getMonth(),now.getDate()+30));
        inp.min=inp.type==='datetime-local'?`${today}T00:00`:today;
        inp.max=inp.type==='datetime-local'?`${plus30D}T23:59`:plus30D;
      }
      else if(nm==='debut'||nm==='fin'){
        if(!inp.min&&!inp.max){
          const minD=isEdit?'2020-01-01':today;
          const maxD=plus2Y;
          inp.min=inp.type==='datetime-local'?`${minD}T00:00`:minD;
          inp.max=inp.type==='datetime-local'?`${maxD}T23:59`:maxD;
        }
        if(inp.type==='date'&&inp.min&&inp.value&&inp.value<inp.min){inp.value=inp.min;inp.dispatchEvent(new Event('change'));}
      }else if(inp.type==='date'){
        inp.min='2020-01-01';inp.max=plus2Y;
      }else{
        inp.min='2020-01-01T00:00';inp.max=`${plus2Y}T23:59`;
      }
    }
  }
  const bootForms=()=>{revealPasswords();enhancePhoneInputs();bindAvatarPreviews();enforceDateInputBounds();};
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',bootForms);
  else bootForms();

  document.addEventListener('submit',async event=>{
    const form=event.target;
    if(!(form instanceof HTMLFormElement)||form.method.toLowerCase()!=='post'||event.defaultPrevented) return;
    event.preventDefault();
    const submitter=event.submitter;
    const previousUrl=location.href;
    const previousScroll=window.scrollY;
    const activeTabBtn=document.querySelector('[data-workspace-tabs] .wtab.active');
    const activeTabTarget=activeTabBtn?.dataset.tabTarget||null;
    if(submitter) submitter.disabled=true;
    try{
      const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});
      const markup=await response.text();
      const next=new DOMParser().parseFromString(markup,'text/html');
      const sameUrl=new URL(response.url).search===new URL(form.action).search;
      if(!response.ok||(!response.redirected&&sameUrl&&next.querySelector('.notice'))){
        const nextCsrf=next.querySelector('input[name="csrf"]')?.value;
        const curCsrf=form.querySelector('input[name="csrf"]');
        if(nextCsrf&&curCsrf) curCsrf.value=nextCsrf;
        const feedbacks=[...next.querySelectorAll('.notice,.empty-state p')].map(n=>n.textContent?.trim()).filter(Boolean);
        const notice=document.createElement('p');
        notice.className='notice';notice.setAttribute('role','alert');
        notice.textContent=feedbacks.length?feedbacks.join(' '):'Vérifiez les informations saisies, puis réessayez.';
        form.querySelectorAll('.notice').forEach(n=>n.remove());
        form.prepend(notice);
        notice.scrollIntoView({block:'nearest'});
        return;
      }
      document.title=next.title;
      document.body.className=next.body.className;
      document.body.innerHTML=next.body.innerHTML;
      history.pushState({},'',response.url);

      window.bloodlinkInitValidation?.();
      window.bloodlinkInitExperience?.();
      window.bloodlinkInitPasskeys?.();
      window.bloodlinkInitFaceId?.();
      window.bloodlinkInitOcr?.();
      window.bloodlinkInitPinPickers?.();
      window.bloodlinkInitShareFlyers?.();
      window.bloodlinkInitWidgets?.();
      window.bloodlinkInitAi?.();
      window.bloodlinkInitA11y?.();
      window.bloodlinkInitUxExtras?.();
      window.bloodlinkInitRealtime?.();
      window.bloodlinkInitHomeSearch?.();
      revealPasswords();
      enhancePhoneInputs();
      bindAvatarPreviews();
      enforceDateInputBounds();

      // Restaure l'onglet actif dans le poste responsable (tout en laissant la fenêtre modale fermée après sauvegarde)
      if(activeTabTarget){
        const restoredTabBtn=document.querySelector(`[data-workspace-tabs] .wtab[data-tab-target="${activeTabTarget}"]`);
        restoredTabBtn?.click();
      }

      const actionUrl=form.getAttribute('action')||'';
      if(!actionUrl.includes('deconnexion')&&!actionUrl.includes('connexion')){
        showSaveToast('Enregistré avec succès');
      }

      window.scrollTo({top:new URL(previousUrl).search===new URL(response.url).search?previousScroll:0,behavior:'instant'});
    }catch(error){
      const notice=document.createElement('p');notice.className='notice';notice.setAttribute('role','alert');
      notice.textContent='Connexion interrompue. Vérifiez le réseau et réessayez.';form.prepend(notice);
    }finally{
      if(submitter&&submitter.isConnected) submitter.disabled=false;
      form.querySelectorAll('button[type="submit"],button:not([type])').forEach(btn=>{if(btn.isConnected) btn.disabled=false;});
    }
  });
})();
