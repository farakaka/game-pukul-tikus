<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Whack-a-Mole</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#0f172a;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1rem}
#wrap{display:flex;flex-direction:column;align-items:center;gap:16px;width:100%;max-width:420px}
h1{font-size:1.6rem;letter-spacing:1px;color:#f8fafc;text-align:center}

#hud{display:flex;gap:10px;flex-wrap:wrap;justify-content:center}
.stat{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:8px 18px;text-align:center;min-width:72px}
.stat label{font-size:11px;color:#64748b;display:block;margin-bottom:2px}
.stat span{font-size:1.5rem;font-weight:700;color:#f8fafc}

#timer-wrap{width:100%;height:10px;background:rgba(255,255,255,0.08);border-radius:99px;overflow:hidden}
#timer-bar{height:100%;width:100%;background:#22c55e;border-radius:99px;transition:width .1s linear,background .3s}

#grid{display:grid;grid-template-columns:repeat(3,110px);grid-template-rows:repeat(3,110px);gap:14px}
.hole{width:110px;height:110px;background:rgba(255,255,255,0.05);border:2px solid rgba(255,255,255,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:3.2rem;cursor:pointer;transition:transform .08s,background .12s;position:relative}
.hole:active{transform:scale(0.89)}
.hole.up{background:rgba(250,204,21,0.15);border-color:#ca8a04;animation:pop .13s ease-out}
.hole.golden{background:rgba(251,191,36,0.25);border-color:#f59e0b;animation:pop .13s ease-out}
.hole.bonk{background:rgba(239,68,68,0.2);border-color:#ef4444}
@keyframes pop{from{transform:scale(.5)}to{transform:scale(1)}}

#controls{display:flex;gap:10px;flex-wrap:wrap;justify-content:center}
.diff-btn{padding:7px 18px;border:1px solid rgba(255,255,255,0.15);border-radius:10px;background:rgba(255,255,255,0.06);color:#94a3b8;font-size:13px;cursor:pointer;transition:background .15s}
.diff-btn.active,.diff-btn:hover{background:rgba(255,255,255,0.14);color:#f8fafc}

#start-btn{width:100%;padding:12px;border:1px solid rgba(99,102,241,0.5);border-radius:12px;background:rgba(99,102,241,0.25);color:#c7d2fe;font-size:15px;font-weight:600;cursor:pointer;transition:background .15s}
#start-btn:hover{background:rgba(99,102,241,0.4)}
#start-btn:disabled{opacity:.35;cursor:default}

#msg{font-size:15px;min-height:24px;text-align:center;font-weight:600;color:#94a3b8}
#msg.win{color:#4ade80}
#msg.lose{color:#f87171}

#combo-flash{position:fixed;top:45%;left:50%;transform:translate(-50%,-50%);font-size:2.2rem;font-weight:700;color:#4ade80;opacity:0;pointer-events:none;transition:opacity .25s;text-shadow:0 0 20px rgba(74,222,128,.5)}

.legend{font-size:12px;color:#475569;text-align:center;line-height:1.8}
</style>
</head>
<body>
<div id="wrap">
  <h1>🔨 Whack-a-Mole!</h1>

  <div id="hud">
    <div class="stat"><label>Skor</label><span id="score">0</span></div>
    <div class="stat"><label>Terbaik</label><span id="best">0</span></div>
    <div class="stat"><label>Combo</label><span id="combo">x1</span></div>
    <div class="stat"><label>Meleset</label><span id="miss">0</span></div>
  </div>

  <div id="timer-wrap"><div id="timer-bar"></div></div>

  <div id="grid">
    <?php for($i=0;$i<9;$i++): ?>
    <div class="hole" id="h<?=$i?>" onclick="whack(<?=$i?>)">🕳️</div>
    <?php endfor; ?>
  </div>

  <div id="msg">Pilih kesulitan lalu tekan Mulai!</div>

  <div id="controls">
    <button class="diff-btn" onclick="setDiff('easy',this)">😊 Mudah</button>
    <button class="diff-btn active" onclick="setDiff('normal',this)">😐 Normal</button>
    <button class="diff-btn" onclick="setDiff('hard',this)">😤 Susah</button>
    <button class="diff-btn" onclick="setDiff('insane',this)">💀 Gila</button>
  </div>

  <button id="start-btn" onclick="startGame()">▶ Mulai Game</button>

  <div class="legend">
    🐭 Tikus biasa = +1 poin &nbsp;|&nbsp; 🐹 Tikus emas = +5 poin<br>
    Combo beruntun = poin berlipat! &nbsp;|&nbsp; Waktu: 30 detik
  </div>
</div>

<div id="combo-flash"></div>

<script>
const HOLES = 9, TOTAL = 30;
const DIFFS = {
  easy:   {interval:1300, show:2000},
  normal: {interval:900,  show:1300},
  hard:   {interval:600,  show:900},
  insane: {interval:380,  show:600},
};

let score=0,best=0,combo=1,misses=0,active={},timers=[],barTimer=null,running=false,timeLeft=TOTAL,diff='normal';

function el(id){return document.getElementById(id)}
function hole(i){return el('h'+i)}

function setDiff(d,btn){
  diff=d;
  document.querySelectorAll('.diff-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');
}

function resetHoles(){
  timers.forEach(clearTimeout); timers=[];
  active={};
  for(let i=0;i<HOLES;i++){hole(i).textContent='🕳️';hole(i).className='hole';}
}

function startGame(){
  if(running)return;
  score=0;combo=1;misses=0;timeLeft=TOTAL;running=true;
  resetHoles();
  el('score').textContent=0;el('combo').textContent='x1';el('miss').textContent=0;
  el('msg').textContent='';el('msg').className='';
  el('start-btn').disabled=true;
  el('timer-bar').style.width='100%';el('timer-bar').style.background='#22c55e';

  const cfg=DIFFS[diff];

  function spawn(){
    if(!running)return;
    const avail=[];
    for(let i=0;i<HOLES;i++) if(!active[i]) avail.push(i);
    if(!avail.length){timers.push(setTimeout(spawn,150));return;}

    const idx=avail[Math.floor(Math.random()*avail.length)];
    const golden=Math.random()<0.12;
    active[idx]=true;
    const h=hole(idx);
    h.className='hole '+(golden?'golden':'up');
    h.textContent=golden?'🐹':'🐭';

    timers.push(setTimeout(()=>{
      if(active[idx]){
        delete active[idx];
        h.textContent='🕳️'; h.className='hole';
        if(running){misses++;combo=1;el('miss').textContent=misses;el('combo').textContent='x1';}
      }
    }, cfg.show));
    timers.push(setTimeout(spawn, cfg.interval));
  }
  spawn();

  const startTs=Date.now();
  barTimer=setInterval(()=>{
    const elapsed=(Date.now()-startTs)/1000;
    timeLeft=Math.max(0,TOTAL-elapsed);
    const pct=timeLeft/TOTAL*100;
    el('timer-bar').style.width=pct+'%';
    el('timer-bar').style.background=pct<30?'#ef4444':pct<60?'#f59e0b':'#22c55e';
    if(timeLeft<=0) endGame();
  },100);
}

function whack(i){
  if(!running||!active[i])return;
  const h=hole(i);
  const golden=h.className.includes('golden');
  delete active[i];
  const pts=golden?combo*5:combo;
  score+=pts; combo++;
  el('score').textContent=score;
  el('combo').textContent='x'+combo;
  if(score>best){best=score;el('best').textContent=best;}
  h.className='hole bonk';
  h.textContent=golden?'💥✨':'💥';
  if(combo>=3) flash('COMBO x'+combo+' 🔥');
  setTimeout(()=>{h.textContent='🕳️';h.className='hole';},280);
}

function flash(txt){
  const f=el('combo-flash');
  f.textContent=txt;f.style.opacity='1';
  setTimeout(()=>f.style.opacity='0',700);
}

function endGame(){
  running=false;
  clearInterval(barTimer);
  timers.forEach(clearTimeout); timers=[]; active={};
  for(let i=0;i<HOLES;i++){hole(i).textContent='🕳️';hole(i).className='hole';}
  el('timer-bar').style.width='0';
  const grade=score>=80?'LUAR BIASA! 🏆':score>=50?'Bagus sekali! 🎉':score>=25?'Lumayan! 👍':'Coba lagi! 💪';
  el('msg').textContent='Selesai! Skor: '+score+' — '+grade;
  el('msg').className=score>=25?'win':'lose';
  el('start-btn').disabled=false;
}
</script>
</body>
</html>