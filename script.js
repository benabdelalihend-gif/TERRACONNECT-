'use strict';

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-validate]').forEach(initValidation);
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
  initLiveDiagnostic();
  initChart();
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

function initLiveDiagnostic() {
  const form = document.querySelector('form[data-entity="planifications"]');
  const box = document.getElementById('liveDiagnosticBox');
  if (!form || !box) return;
  let controller;
  async function update() {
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
      const response = await fetch(`api.php?${params}`, { signal: controller.signal });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Diagnostic indisponible.');
      const badge = document.createElement('span');
      badge.className = 'status-pill';
      if (['FAVORABLE', 'VIGILANCE', 'DECONSEILLE'].includes(data.statut)) badge.classList.add(data.statut);
      badge.textContent = data.statut;
      box.replaceChildren(badge, document.createTextNode(` — ${data.justification}`));
    } catch (error) {
      if (error.name !== 'AbortError') box.textContent = 'Diagnostic indisponible. Le serveur recalculera lors de l’enregistrement.';
    }
  }
  form.addEventListener('change', update);
  update();
}

function initChart() {
  const canvas = document.getElementById('weatherChart');
  if (!canvas) return;
  let data;
  try { data = JSON.parse(canvas.dataset.previsions).slice(-14); } catch { return; }
  if (!data.length) return;
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  const pad = 44, w = canvas.width - pad * 2, h = canvas.height - pad * 2;
  const temps = data.map(d => Number(d.temp_max));
  const rain = data.map(d => Number(d.pluie));
  const min = Math.min(0, ...temps), max = Math.max(1, ...temps), rainMax = Math.max(1, ...rain);
  const x = i => pad + (i + 0.5) * w / data.length;
  const y = value => pad + h - (value - min) / (max - min) * h;
  ctx.strokeStyle = '#cbd5e1'; ctx.strokeRect(pad, pad, w, h);
  ctx.font = '12px Segoe UI'; ctx.fillStyle = '#235732';
  ctx.fillText(`${max}°C`, 4, pad); ctx.fillText(`${min}°C`, 4, pad + h);
  ctx.fillStyle = '#2563eb'; ctx.fillText(`${rainMax} mm`, canvas.width - pad, pad - 8);
  data.forEach((d, i) => {
    const bar = rain[i] / rainMax * h;
    ctx.fillStyle = 'rgba(59,130,246,0.35)';
    const width = Math.min(24, w / data.length * 0.65);
    ctx.fillRect(x(i) - width / 2, pad + h - bar, width, bar);
    ctx.fillStyle = '#334155';
    if (data.length <= 8 || i % 2 === 0) ctx.fillText(d.date_prev.slice(5), x(i) - 15, pad + h + 20);
  });
  ctx.beginPath(); ctx.strokeStyle = '#2e6f40'; ctx.lineWidth = 2;
  temps.forEach((t, i) => i ? ctx.lineTo(x(i), y(t)) : ctx.moveTo(x(i), y(t))); ctx.stroke();
  temps.forEach((t, i) => { ctx.beginPath(); ctx.fillStyle = '#2e6f40'; ctx.arc(x(i), y(t), 3, 0, 2 * Math.PI); ctx.fill(); });
}
