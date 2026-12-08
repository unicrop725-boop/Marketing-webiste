/* Blog editor — admin only. No dependencies.
 * Rich-text surface (contenteditable) + HTML-source toggle, image upload, table/link helpers,
 * live character counters, Google-style SERP preview, repeatable takeaways/FAQ rows.
 * The server sanitises everything again on save, so this only has to be convenient. */
(function () {
  'use strict';
  var form = document.getElementById('postForm');
  var editor = document.getElementById('editor');
  if (!form || !editor) return;

  var surface = document.getElementById('edSurface');
  var source = document.getElementById('edSource');
  var fileInput = document.getElementById('edFile');
  var sourceBtn = document.getElementById('edSourceBtn');
  var sourceMode = false;

  /* ───── load: put the stored HTML in the surface (inert-parsed, scripts/handlers removed) ───── */
  function clean(html) {
    var doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
    doc.querySelectorAll('script,style,iframe,object,embed,form,link,meta').forEach(function (n) { n.remove(); });
    doc.querySelectorAll('*').forEach(function (n) {
      Array.prototype.slice.call(n.attributes).forEach(function (a) {
        if (/^on/i.test(a.name) || /^\s*javascript:/i.test(a.value)) n.removeAttribute(a.name);
      });
    });
    return doc.body.innerHTML;
  }
  surface.innerHTML = clean(source.value);
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* ignore */ }

  function syncToSource() { source.value = surface.innerHTML; }
  function syncToSurface() { surface.innerHTML = clean(source.value); }

  /* ───── toolbar ───── */
  editor.querySelector('.ed-bar').addEventListener('mousedown', function (e) {
    if (e.target.closest('button')) e.preventDefault(); // keep the text selection
  });
  editor.querySelector('.ed-bar').addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    if (sourceMode && b.dataset.action !== 'source') return;
    surface.focus();
    if (b.dataset.cmd) document.execCommand(b.dataset.cmd, false, null);
    else if (b.dataset.block) document.execCommand('formatBlock', false, b.dataset.block);
    else if (b.dataset.action === 'link') addLink();
    else if (b.dataset.action === 'table') insertTable();
    else if (b.dataset.action === 'image') fileInput.click();
    else if (b.dataset.action === 'source') toggleSource();
  });

  function addLink() {
    var url = window.prompt('Link address — https://…, /page, #section, mailto: or tel:', 'https://');
    if (!url || url === 'https://') return;
    if (!/^(https:\/\/|\/(?![\/\\])|#|mailto:|tel:)/i.test(url.trim())) {
      window.alert('Links must start with https://, /, #, mailto: or tel:');
      return;
    }
    document.execCommand('createLink', false, url.trim());
  }

  function insertTable() {
    var html = '<table><thead><tr><th>Heading</th><th>Heading</th></tr></thead><tbody>' +
      '<tr><td>Cell</td><td>Cell</td></tr><tr><td>Cell</td><td>Cell</td></tr></tbody></table><p><br></p>';
    document.execCommand('insertHTML', false, html);
  }

  function toggleSource() {
    sourceMode = !sourceMode;
    if (sourceMode) { syncToSource(); } else { syncToSurface(); }
    editor.classList.toggle('is-source', sourceMode);
    sourceBtn.classList.toggle('on', sourceMode);
  }

  /* ───── image upload (server converts to WebP + returns size) ───── */
  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    fileInput.value = '';
    if (!file) return;
    var alt = window.prompt('Describe this image (alt text — required for accessibility and SEO):', '');
    if (alt === null) return;
    if (!alt.trim()) { window.alert('Alt text is required.'); return; }
    var data = new FormData();
    data.append('image', file);
    data.append('_token', editor.dataset.csrf);
    editor.classList.add('is-busy');
    fetch(editor.dataset.upload, { method: 'POST', body: data, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok) { window.alert((res.j && (res.j.error || res.j.message)) || 'Upload failed.'); return; }
        var esc = function (s) { return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); };
        var img = '<img src="' + esc(res.j.url) + '" alt="' + esc(alt.trim()) + '" width="' + res.j.width + '" height="' + res.j.height + '">';
        if (sourceMode) { source.value += '\n<p>' + img + '</p>'; }
        else { surface.focus(); document.execCommand('insertHTML', false, '<p>' + img + '</p>'); }
      })
      .catch(function () { window.alert('Upload failed — check your connection.'); })
      .then(function () { editor.classList.remove('is-busy'); });
  });

  /* ───── submit: always send what the user sees ───── */
  form.addEventListener('submit', function () {
    if (!sourceMode) syncToSource();
  });

  /* ───── live counters ───── */
  function updateCounters() {
    document.querySelectorAll('[data-count-for]').forEach(function (el) {
      var input = document.getElementById(el.dataset.countFor);
      if (!input) return;
      var n = input.value.length, min = +el.dataset.min, max = +el.dataset.max, hard = +el.dataset.hard || 0;
      var state = 'ok';
      if (n === 0) state = 'empty';
      else if (hard && n > hard) state = 'bad';
      else if (n > max) state = 'warn';
      else if (min && n < min) state = 'low';
      el.dataset.state = state;
      el.textContent = n + (max ? ' / ' + max : '');
    });
  }

  /* ───── SERP preview ───── */
  var brand = form.dataset.brand || '';
  function clip(s, n) { s = s.replace(/\s+/g, ' ').trim(); return s.length > n ? s.slice(0, n - 1).replace(/\s+\S*$/, '') + '…' : s; }
  function get(id) { var el = document.getElementById(id); return el ? el.value : ''; }
  function serp() {
    var title = get('f_seo_title').trim();
    if (!title) {
      title = get('f_title').trim() || 'Your article title';
      var withBrand = title + ' | ' + brand;
      title = withBrand.length > 60 ? title : withBrand;
    }
    var desc = get('f_meta').trim() || get('f_excerpt').trim() || 'Your description will appear here. Write about 140–160 characters that make people want to click.';
    document.getElementById('serpTitle').textContent = clip(title, 60);
    document.getElementById('serpDesc').textContent = clip(desc, 160);
    var slug = get('f_slug').trim() || get('f_title').trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    document.getElementById('serpSlug').textContent = slug || 'your-article';

    var kw = get('f_kw').trim().toLowerCase(), hint = document.getElementById('kwHint');
    if (kw) {
      var inTitle = get('f_title').toLowerCase().indexOf(kw) > -1;
      var inDesc = (get('f_meta') || get('f_excerpt')).toLowerCase().indexOf(kw) > -1;
      hint.textContent = 'Keyword in title: ' + (inTitle ? 'yes' : 'no') + ' · in description: ' + (inDesc ? 'yes' : 'no');
    } else { hint.textContent = ''; }
  }
  form.addEventListener('input', function () { updateCounters(); serp(); });
  updateCounters(); serp();

  /* ───── repeatable rows (takeaways, FAQs) ───── */
  function reindex(box) {
    var name = box.dataset.name;
    Array.prototype.forEach.call(box.querySelectorAll('.rep-row'), function (row, i) {
      row.querySelectorAll('[name]').forEach(function (inp) {
        inp.name = inp.name.replace(new RegExp('^' + name + '\\[\\d+\\]'), name + '[' + i + ']');
      });
    });
  }
  document.querySelectorAll('[data-add]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = document.getElementById(btn.dataset.add), i = box.querySelectorAll('.rep-row').length, row = document.createElement('div');
      row.className = 'rep-row' + (btn.dataset.add === 'faqs' ? ' faq' : '');
      row.innerHTML = btn.dataset.add === 'faqs'
        ? '<div><input type="text" name="faqs[' + i + '][question]" maxlength="300" placeholder="Question"><textarea name="faqs[' + i + '][answer]" rows="2" placeholder="Answer"></textarea></div><button type="button" class="rm-row" aria-label="Remove">✕</button>'
        : '<input type="text" name="takeaways[' + i + ']" maxlength="300" placeholder="One short takeaway"><button type="button" class="rm-row" aria-label="Remove">✕</button>';
      box.appendChild(row);
      row.querySelector('input').focus();
    });
  });
  form.addEventListener('click', function (e) {
    var rm = e.target.closest('.rm-row');
    if (!rm) return;
    var box = rm.closest('.repeat'), rows = box.querySelectorAll('.rep-row');
    if (rows.length > 1) rm.closest('.rep-row').remove();
    else rm.closest('.rep-row').querySelectorAll('input,textarea').forEach(function (i) { i.value = ''; });
    reindex(box);
  });
})();
