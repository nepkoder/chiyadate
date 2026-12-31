import flatpickr from 'flatpickr';

document.addEventListener('click', (event) => {
  const menu = event.target.closest('[data-menu]');
  if (menu) return document.body.classList.toggle('nav-open');
  if (document.body.classList.contains('nav-open') && !event.target.closest('nav, [data-menu]')) document.body.classList.remove('nav-open');

  const opener = event.target.closest('[data-dialog]');
  if (opener) return document.getElementById(opener.dataset.dialog).showModal();
  if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
});

// Buttons show a spinner while the page works, and a form can only be sent once.
const setBusy = (el, busy) => {
  if (busy) el.setAttribute('aria-busy', 'true');
  else el.removeAttribute('aria-busy');
};
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (form.dataset.sent) return event.preventDefault();
  if (form.dataset.confirm && !form.dataset.agreed) {
    event.preventDefault();
    return askFirst(form, event.submitter);
  }
  delete form.dataset.agreed;
  form.dataset.sent = '1';
  const button = event.submitter ?? form.querySelector('.btn-main');
  if (button?.matches('.btn, .nav')) setBusy(button, true);
  if (form.method === 'get') { // filters change the address, like a link does
    event.preventDefault();
    const url = new URL(form.action);
    url.search = new URLSearchParams([...new FormData(form, event.submitter)].filter(([, value]) => value !== ''));
    return visit(url.href);
  }
  document.body.classList.add('leaving');
  if (!window.Livewire || form.matches('[data-reload]')) return; // signing in or out loads a fresh page
  event.preventDefault();
  send(form, event.submitter);
});

// Saves in the background, then shows the next page with its message.
async function send(form, submitter) {
  try {
    const response = await fetch(form.action, { method: 'POST', body: new FormData(form, submitter), headers: { 'X-In-Place': '1' } });
    if (response.status === 419) return location.reload(); // signed out for too long
    if (!response.ok) throw new Error();
    const { to } = await response.json();
    if (new URL(to).pathname === '/admin/login') return location.assign(to);
    Livewire.navigate(to);
  } catch {
    hideLoading();
    const note = document.getElementById('failed').content.cloneNode(true);
    document.querySelectorAll('.flash').forEach((old) => old.remove());
    document.querySelector('.page').before(note);
    scrollTo({ top: 0, behavior: 'smooth' });
  }
}
// One question box for everything that cannot be undone.
function askFirst(form, submitter) {
  const question = document.getElementById('confirm');
  const yes = question.querySelector('[data-yes]');
  question.querySelector('p').textContent = form.dataset.confirm;
  yes.textContent = form.dataset.yes ?? (submitter?.textContent.trim() || 'Continue');
  yes.classList.toggle('btn-danger', Boolean(submitter?.matches('.btn-bad')));
  yes.onclick = () => {
    question.close();
    form.dataset.agreed = '1';
    form.requestSubmit(submitter);
  };
  question.showModal();
  yes.focus();
}
// Moving around the admin only swaps the page content, so it feels like one app.
let swapping = false;
let next = null; // a click in the moment pages are swapped waits for that to finish
function visit(href) {
  if (!window.Livewire) return location.assign(href);
  if (swapping) return (next = href);
  showLoading(new URL(href));
  Livewire.navigate(href);
}
document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href]');
  if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || link.target || link.matches('[data-drawer], [data-panel-link], [href^="#"]')) return;
  if (link.matches('[data-download]')) {
    if (link.hasAttribute('aria-busy')) return event.preventDefault();
    setBusy(link, true);
    return setTimeout(() => setBusy(link, false), 2500);
  }
  if (link.origin !== location.origin || !link.pathname.startsWith('/admin')) return;
  event.preventDefault();
  if (link.matches('.btn')) setBusy(link, true);
  visit(link.href);
});

// While the next page is on its way: its outline for another page, or shimmering rows for the same one.
// Dashboard and App flow only get the thin line at the top.
let waiting;
function showLoading(url) {
  document.body.classList.add('leaving');
  clearTimeout(waiting);
  if (/^\/admin(\/journeys)?\/?$/.test(url.pathname)) return;
  waiting = setTimeout(() => { // quick answers need no placeholder
    const page = document.querySelector('.page');
    if (!page) return;
    if (url.pathname === location.pathname) return page.classList.add('shimmer');
    page.hidden = true;
    page.after(document.getElementById('table-loading').content.cloneNode(true));
    document.querySelectorAll('.side .nav').forEach((item) => {
      if (item.pathname !== url.pathname) return item.removeAttribute('aria-current');
      item.setAttribute('aria-current', 'page');
      document.querySelector('main h1').textContent = item.dataset.title;
    });
  }, 90);
}
function hideLoading() {
  clearTimeout(waiting);
  document.body.classList.remove('leaving', 'nav-open');
  document.querySelectorAll('.page').forEach((page) => { page.hidden = false; page.classList.remove('shimmer'); });
  document.querySelectorAll('[data-placeholder]').forEach((el) => el.remove());
  document.querySelectorAll('[aria-busy]').forEach((el) => setBusy(el, false));
  document.querySelectorAll('[data-sent]').forEach((form) => delete form.dataset.sent);
}
addEventListener('pageshow', hideLoading);

document.addEventListener('change', (event) => {
  if (event.target.matches('[data-submit]')) event.target.form.requestSubmit();
  if (event.target.matches('[data-audience]')) showAudience(event.target.value);
});

function showAudience(value) {
  document.querySelectorAll('[data-for]').forEach((el) => (el.hidden = el.dataset.for !== value));
}
function setUpAudience() {
  const audience = document.querySelector('[data-audience]');
  if (audience) showAudience(audience.value);
}

// Photo upload box: drag and drop, preview, replace and remove.
const setUpUploads = () => document.querySelectorAll('[data-upload]').forEach((box) => {
  const part = (name) => box.querySelector(`[data-${name}]`);
  const input = box.querySelector('input[type=file]');

  const show = (filled) => {
    part('empty').hidden = filled;
    part('filled').hidden = !filled;
  };

  const choose = (file) => {
    part('problem').textContent = '';
    if (!file) return;
    const problem = !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
      ? 'Please choose a JPG, PNG or WebP picture.'
      : file.size > Number(box.dataset.max) ? 'This picture is larger than 5 MB. Please choose a smaller one.' : '';
    if (problem) {
      input.value = '';
      part('problem').textContent = problem;
      return;
    }
    URL.revokeObjectURL(part('preview').src);
    part('preview').src = URL.createObjectURL(file);
    part('file').textContent = file.name;
    part('size').textContent = `${file.size > 1048576 ? (file.size / 1048576).toFixed(1) + ' MB' : Math.ceil(file.size / 1024) + ' KB'}, not saved yet`;
    part('remove').value = '';
    show(true);
  };

  input.addEventListener('change', () => choose(input.files[0]));
  part('clear').addEventListener('click', () => {
    input.value = '';
    part('remove').value = '1';
    show(false);
  });
  ['dragenter', 'dragover'].forEach((type) => box.addEventListener(type, (event) => {
    event.preventDefault();
    box.classList.add('dragging');
  }));
  ['dragleave', 'drop'].forEach((type) => box.addEventListener(type, () => box.classList.remove('dragging')));
  box.addEventListener('drop', (event) => {
    event.preventDefault();
    if (!event.dataTransfer.files.length) return;
    input.files = event.dataTransfer.files;
    choose(input.files[0]);
  });
});

// Date range filter.
let calendars = [];
const setUpDates = () => document.querySelectorAll('[data-range]').forEach((box) => {
  const [from, to] = ['from', 'to'].map((name) => box.querySelector(`[name=${name}]`));
  const apply = (a, b) => {
    from.value = a;
    to.value = b;
    // Empty fields only make the address longer.
    [from, to].forEach((field) => (field.disabled = !field.value));
    from.form.requestSubmit();
  };
  calendars.push(flatpickr(box.querySelector('[data-range-input]'), {
    mode: 'range',
    showMonths: window.innerWidth > 760 ? 2 : 1,
    defaultDate: from.value ? [from.value, to.value] : [],
    dateFormat: 'j M Y',
    parseDate: (text) => new Date(`${text}T00:00`),
    onClose: (dates, _, picker) => {
      if (dates.length === 0) return;
      const [a, b] = [dates[0], dates[1] ?? dates[0]].map((d) => picker.formatDate(d, 'Y-m-d'));
      if (a !== from.value || b !== to.value) apply(a, b);
    },
  }));
  box.querySelectorAll('[data-quick]').forEach((button) => button.addEventListener('click', () => apply(...button.dataset.quick.split(','))));
});

// People open in a drawer on the same page. Ctrl or middle click still opens the full page.
const showTab = (tab) => {
  tab.parentElement.querySelectorAll('button').forEach((other) => {
    other.setAttribute('aria-selected', other === tab);
    document.getElementById(other.getAttribute('aria-controls')).classList.toggle('on', other === tab);
  });
};
document.addEventListener('keydown', (event) => {
  const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
  const tab = step && event.target.closest('.person-tabs button');
  if (!tab) return;
  const all = [...tab.parentElement.children];
  const next = all[(all.indexOf(tab) + step + all.length) % all.length];
  showTab(next);
  next.focus();
});
document.addEventListener('click', async (event) => {
  const drawer = document.getElementById('drawer');
  if (drawer && event.target === drawer) return drawer.close();
  const tab = event.target.closest('.person-tabs button');
  if (tab) return showTab(tab);
  const link = event.target.closest('a[data-drawer]');
  if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  const body = drawer.querySelector('[data-body]');
  body.replaceChildren(document.getElementById('drawer-loading').content.cloneNode(true));
  const wanted = (drawer.dataset.wanted = link.href); // a slow answer must not replace a newer one
  drawer.querySelector('[data-full]').href = link.href;
  if (!drawer.open) drawer.showModal();
  try {
    const response = await fetch(link.href, { headers: { 'X-Drawer': '1' } });
    if (!response.ok || response.redirected) throw new Error();
    const html = await response.text();
    if (drawer.dataset.wanted !== wanted) return;
    body.innerHTML = html;
    drawer.scrollTop = 0;
  } catch {
    if (drawer.open && drawer.dataset.wanted === wanted) location.href = link.href;
  }
});

// A panel asks another service for its content, so it loads after the page.
async function fillPanel(panel, href) {
  panel.dataset.wanted = href; // a slow answer must not replace a newer one
  setBusy(panel, true);
  let html;
  try {
    const response = await fetch(href, { headers: { 'X-Panel': '1' } });
    if (!response.ok || response.redirected) throw new Error();
    html = await response.text();
  } catch {
    html = '<p class="p-3.5 text-soft">This could not be loaded. <a data-panel-link>Try again</a></p>';
  }
  if (!panel.isConnected || panel.dataset.wanted !== href) return;
  panel.innerHTML = html;
  panel.querySelectorAll('[data-panel-link]:not([href])').forEach((link) => (link.href = href));
  setBusy(panel, false);
}
document.addEventListener('click', (event) => {
  const link = event.target.closest('[data-panel-link]');
  if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  fillPanel(link.closest('[data-panel]'), link.href);
});

// Every page, whether it was opened directly or swapped in.
let menuPosition = 0;
function start() {
  hideLoading();
  setUpAudience();
  setUpUploads();
  setUpDates();
  document.querySelectorAll('[data-panel]').forEach((panel) => fillPanel(panel, panel.dataset.panel));
  // The chart library is only loaded on pages with charts.
  if (document.querySelector('canvas[data-chart]')) import('./charts').then((charts) => charts.draw());
  const menu = document.querySelector('.side');
  if (!menu) return;
  menu.scrollTop = menuPosition;
  menu.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest' });
}
document.addEventListener('livewire:navigated', () => {
  swapping = false;
  start();
  if (next) visit(next);
  next = null;
});
// Leave the old page tidy: the back button shows a copy of it.
document.addEventListener('livewire:navigating', () => {
  swapping = true;
  menuPosition = document.querySelector('.side')?.scrollTop ?? 0;
  document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
  calendars.forEach((calendar) => calendar.destroy());
  calendars = [];
  if (document.querySelector('canvas[data-chart]')) import('./charts').then((charts) => charts.clear());
  hideLoading();
});
if (!document.querySelector('[data-livewire]')) start(); // the sign-in page has no Livewire
