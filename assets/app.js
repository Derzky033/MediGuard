// Client-side validation, session countdown and small animations. Server-side checks always run too.
document.querySelectorAll('[data-fill]').forEach(b=>b.onclick=()=>{document.querySelector('[name=username]').value=b.dataset.fill;document.querySelector('[name=password]').value='demo123'});
document.querySelectorAll('form[data-validate]').forEach(f=>f.addEventListener('submit',e=>{
  if(!f.checkValidity()){e.preventDefault();f.reportValidity();f.classList.remove('shake');void f.offsetWidth;f.classList.add('shake');}
}));
const err=document.querySelector('.err');if(err&&err.textContent.trim()){const f=document.querySelector('.pane');f&&f.classList.add('shake');}
const st=document.getElementById('st');
if(st){let t=+st.dataset.ttl,max=t;const sb=document.getElementById('sb');
  const draw=()=>{st.textContent='Session '+Math.floor(t/60)+':'+String(t%60).padStart(2,'0');sb.style.width=Math.max(0,t/600*100)+'%';sb.style.background=t<30?'var(--warn)':''};draw();
  setInterval(()=>{t--;draw();if(t<=0)location.href='index.php'},1000);}
document.querySelectorAll('[data-c]').forEach(el=>{const T=+el.dataset.c;let n=0;const s=setInterval(()=>{n+=Math.max(1,Math.ceil(T/20));if(n>=T){n=T;clearInterval(s)}el.textContent=n},35);});
document.querySelectorAll('.bars b').forEach(b=>setTimeout(()=>b.style.width=b.dataset.w+'%',60));
document.querySelectorAll('[data-print]').forEach(b=>b.onclick=()=>print());
