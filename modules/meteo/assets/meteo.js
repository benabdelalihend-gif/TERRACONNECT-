(() => {
'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('meteo-module');
  if (!root) return;
  root.querySelectorAll('form[data-meteo-validate]').forEach(initValidation);
  root.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
  initLiveDiagnostic(root);
  initChart(root);
});

function fieldError(field) {
  const value = field.value.trim();
  if (field.required && !value) return 'Ce champ est obligatoire.';
  if (field.validity.badInput) return 'Nombre invalide.';
  if (field.type === 'number' && value) {
    const n = Number(value);
    if (!Number.isFinite(n) || n < Number(field.min) || n > Number(field.max)) {
      return `Valeur attendue entre ${field.min} et ${field.max}.`;
    }
    if (Math.abs(n / Number(field.step) - Math.round(n / Number(field.step))) > 0.000001) return 'Précision numérique incorrecte.';
  }
  if (field.maxLength > 0 && [...value].length > field.maxLength) return `Maximum ${field.maxLength} caractères.`;
  if (field.name === 'coords' && value) {
    const match = value.match(/^([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)$/) || value.match(/^(\d+(?:\.\d+)?)\s*°\s*[NS]\s*,\s*(\d+(?:\.\d+)?)\s*°\s*[EOW]$/);
    if (!match || Math.abs(Number(match[1])) > 90 || Math.abs(Number(match[2])) > 180) return 'GPS attendu : 36.81, 10.18.';
  }
  if ((field.type === 'date' || field.type === 'datetime-local') && Number(value.slice(0, 4)) < 1000) return 'Date invalide.';
  return field.validity.valid ? '' : 'Valeur invalide.';
}

function initValidation(form) {
  const fields = [...form.querySelectorAll('input:not([type="hidden"]), select, textarea')];
  const showError = (field, message) => {
    let box = document.getElementById(`err-${field.name}`);
    if (!box) {
      box = field.parentElement.querySelector('.error-text');
      if (!box) { box = document.createElement('span'); box.className = 'error-text'; box.setAttribute('aria-live', 'polite'); field.after(box); }
    }
    box.textContent = message;
    field.setAttribute('aria-invalid', String(Boolean(message)));
  };
  function validate() {
    let firstInvalid = null;
    for (const field of fields) {
      let message = fieldError(field);
      if (!message && field.name === 'temp_max' && form.elements.temp_min.value && Number(form.elements.temp_min.value) > Number(field.value)) {
        message = 'La température maximale doit être supérieure ou égale à la minimale.';
      }
      showError(field, message);
      if (message && !firstInvalid) firstInvalid = field;
    }
    return firstInvalid;
  }
  form.addEventListener('submit', event => {
    const invalid = validate();
    if (invalid) { event.preventDefault(); invalid.focus(); }
  });
  form.addEventListener('input', event => {
    if (event.target.getAttribute('aria-invalid') === 'true') showError(event.target, fieldError(event.target));
  });
}

function initLiveDiagnostic(root) {
  const form = root.querySelector('form[data-entity="planifications"]');
  const box = root.querySelector('#liveDiagnosticBox');
  if (!form || !box) return;
  let controller;
  let generation = 0;
  async function update() {
    const requestId = ++generation;
    controller?.abort();
    const params = new URLSearchParams();
    for (const name of ['parcelle_id', 'activite', 'date_prev']) {
      const value = form.elements[name].value;
      if (!value) { box.textContent = 'Sélectionnez la parcelle, l’activité et la date.'; return; }
      params.set(name, value);
    }
    controller = new AbortController();
    box.textContent = 'Calcul du diagnostic…';
    try {
      const response = await fetch(`meteo_api.php?${params}`, { signal: controller.signal });
      const data = await response.json();
      if (requestId !== generation) return;
      if (!response.ok) throw new Error(data.error || 'Diagnostic indisponible.');
      const badge = document.createElement('span');
      badge.className = 'status-pill';
      if (['FAVORABLE', 'VIGILANCE', 'DECONSEILLE'].includes(data.statut)) badge.classList.add(data.statut);
      badge.textContent = data.statut;
      box.replaceChildren(badge, document.createTextNode(` — ${data.justification}`));
    } catch (error) {
      if (requestId === generation && error.name !== 'AbortError') box.textContent = 'Diagnostic indisponible. Le serveur recalculera lors de l’enregistrement.';
    }
  }
  form.addEventListener('change', update);
  update();
}

// Responsive, pixel-ratio aware chart. Missing dates interrupt the lines.
function initChart(root) {
  const canvas = root.querySelector('#weatherChart');
  const unitF = !!canvas && canvas.dataset.unite === 'F', U = unitF ? 'F' : 'C', conv = v => unitF ? v*9/5+32 : v; // préférence Paramètres > Température
  const detail = root.querySelector('#chartDetail');
  if (!canvas) return;
  let rows;
  try { rows = JSON.parse(canvas.dataset.previsions); } catch { return; }
  const date = new Date(`${canvas.dataset.start}T00:00:00Z`);
  const data = Array.from({length: 7}, (_, i) => {
    const day = new Date(date.getTime() + i * 86400000).toISOString().slice(0,10);
    return { day, row: rows.find(row => row.date_prev === day) };
  });
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  let dimensions;
  function draw() {
    const width = canvas.clientWidth, height = canvas.clientHeight;
    if (width < 90 || height < 90) return;
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * ratio); canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio,0,0,ratio,0,0);
    const css = getComputedStyle(root);
    const muted = css.getPropertyValue('--muted').trim();
    const line = css.getPropertyValue('--line').trim();
    const accent = css.getPropertyValue('--accent').trim();
    const pad = { left: 37, right: 39, top: 22, bottom: 32 };
    const w = width-pad.left-pad.right, h = height-pad.top-pad.bottom;
    const temps = rows.flatMap(row => [conv(Number(row.temp_min)), conv(Number(row.temp_max))]);
    const low = Math.floor(Math.min(...temps)/5)*5-5, high = Math.ceil(Math.max(...temps)/5)*5+5;
    const rainMax = Math.max(5, Math.ceil(Math.max(...rows.map(row=>Number(row.pluie)))/5)*5);
    const x = i => pad.left+(i+.5)*w/7;
    const y = value => pad.top+h-(value-low)/(high-low)*h;
    dimensions = { pad, w };
    ctx.font = '10px Segoe UI, sans-serif'; ctx.textBaseline='middle';
    for (let i=0;i<=4;i++) {
      const pos = pad.top+i*h/4;
      ctx.strokeStyle=line; ctx.beginPath(); ctx.moveTo(pad.left,pos); ctx.lineTo(width-pad.right,pos); ctx.stroke();
      ctx.fillStyle=muted; ctx.textAlign='right'; ctx.fillText(`${Math.round(high-(high-low)*i/4)}°`,pad.left-6,pos);
      ctx.textAlign='left'; ctx.fillText(`${Math.round(rainMax*(1-i/4))}`,width-pad.right+5,pos);
    }
    ctx.textAlign='center'; ctx.fillStyle=muted; ctx.fillText('°'+U,pad.left-15,7); ctx.fillText('mm',width-pad.right+15,7);
    data.forEach(({day,row},i)=>{
      if (row) { const bar=Number(row.pluie)/rainMax*h; const bw=Math.min(22,w/7*.6); ctx.fillStyle='#68b4df88'; ctx.fillRect(x(i)-bw/2,pad.top+h-bar,bw,bar); }
      ctx.fillStyle=muted; ctx.fillText(day.slice(8)+'/'+day.slice(5,7),x(i),height-13);
    });
    for (const [key,color] of [['temp_max',accent],['temp_min','#b77a29']]) {
      ctx.strokeStyle=color; ctx.lineWidth=2; ctx.beginPath(); let connected=false;
      data.forEach(({row},i)=>{ if (!row) { connected=false; return; } const pos=y(conv(Number(row[key]))); if (connected) ctx.lineTo(x(i),pos); else ctx.moveTo(x(i),pos); connected=true; }); ctx.stroke();
      data.forEach(({row},i)=>{ if (!row) return; ctx.beginPath(); ctx.fillStyle=color; ctx.arc(x(i),y(conv(Number(row[key]))),3,0,Math.PI*2); ctx.fill(); });
    }
  }
  canvas.addEventListener('pointermove', event => {
    if (!dimensions || !detail) return;
    const {pad,w}=dimensions;
    const i=Math.floor((event.clientX-canvas.getBoundingClientRect().left-pad.left)/w*7);
    const entry=data[i]; if (!entry) return;
    const {day,row}=entry;
    detail.textContent=row ? `${day} · min ${Math.round(conv(Number(row.temp_min))*10)/10} °${U} · max ${Math.round(conv(Number(row.temp_max))*10)/10} °${U} · pluie ${row.pluie} mm` : `${day} · aucune prévision renseignée.`;
  });
  if (typeof ResizeObserver !== 'undefined') new ResizeObserver(draw).observe(canvas); else window.addEventListener('resize',draw);
  new MutationObserver(draw).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
  draw();
}
})();
