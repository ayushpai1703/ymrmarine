(() => {
  'use strict';
  const form = document.getElementById('yc-form');
  if (!form) return;
  const fields = document.getElementById('yc-fields');
  const type = document.getElementById('yc-type');
  const survey = document.getElementById('yc-survey');
  const service = document.getElementById('yc-service');
  const status = document.getElementById('yc-status');
  function update() {
    const visible = ['survey', 'commercial'].includes(type.value);
    survey.hidden = !visible;
    survey.querySelectorAll('input,select').forEach(control => { control.disabled = !visible; });
  }
  fields.disabled = false;
  type.addEventListener('change', update);
  const aliases = {
    'bunker-survey': 'Bunker Survey / BQS', 'bqs': 'Bunker Survey / BQS',
    'rob-survey': 'ROB Survey', 'pre-purchase-inspection': 'Pre-Purchase Inspection',
    'pre-purchase-inspection-survey': 'Pre-Purchase Inspection', 'cargo-survey': 'Cargo Survey',
    'draft-survey': 'Draft Survey', 'on-hire-survey': 'On-Hire / Off-Hire', 'off-hire-survey': 'On-Hire / Off-Hire',
    'condition-survey': 'Vessel Condition / Technical Inspection', 'port-captaincy': 'Port Captaincy'
  };
  const request = new URLSearchParams(location.search).get('service') || '';
  if (Object.hasOwn(aliases, request)) { type.value = 'survey'; service.value = aliases[request]; }
  update();
  function draft() {
    if (!form.reportValidity()) return null;
    const data = new FormData(form);
    const val = name => String(data.get(name) || '').trim();
    if (!val('name') || !val('message')) {
      status.textContent = 'Please enter your name and enquiry message.';
      return null;
    }
    const heading = type.options[type.selectedIndex].text;
    const subject = 'YMR enquiry — ' + heading + (val('service') ? ' — ' + val('service') : '');
    const body = ['Hello YMR Operations,','',heading,'',
      ...[['Name','name'],['Company','company'],['Email','email'],['Phone','phone'],['Survey','service'],['Vessel / IMO','vessel'],['Port / country','port'],['Expected attendance date','date']].filter(([,key]) => val(key)).map(([label,key]) => label + ': ' + val(key)),
      '', 'Message:', val('message')].join('\r\n');
    return {subject,body};
  }
  let sending = false;
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (sending || !draft()) return;
    const payload = new FormData(form);
    sending = true;
    fields.disabled = true;
    status.textContent = 'Sending…';
    try {
      const response = await fetch(form.action, {
        method: 'POST', body: payload, mode: 'same-origin',
        headers: {'X-YMR-Enquiry': '1', Accept: 'application/json'}
      });
      const result = await response.json();
      if (response.status === 201 && result.message) {
        form.reset();
        update();
      }
      status.textContent = result.message || 'Could not confirm receipt. Please contact operations.';
    } catch {
      status.textContent = 'Could not confirm receipt. Your entries are still here. You can copy them and email operations.';
    } finally {
      sending = false;
      fields.disabled = false;
    }
  });
  document.getElementById('yc-copy').addEventListener('click', async () => {
    const message = draft();
    if (!message) return;
    const text = 'To: ' + form.dataset.recipient + '\nSubject: ' + message.subject + '\n\n' + message.body;
    try {
      await navigator.clipboard.writeText(text);
      status.textContent = 'Enquiry copied. Paste it into your email app and send when ready.';
    } catch {
      status.textContent = 'Clipboard unavailable. Use Send enquiry or email ' + form.dataset.recipient + ' directly.';
    }
  });
})();

(() => {
  const clock = document.getElementById('yc-time');
  if (!clock) return;
  const local = new Intl.DateTimeFormat('en-GB', { timeZone:'Asia/Kolkata', hour:'2-digit', minute:'2-digit', hourCycle:'h23' });
  const tick = () => { clock.textContent = local.format(new Date()) + ' IST'; };
  tick();
  setInterval(tick, 15000);
})();
