/* MailKit admin email client */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var base = document.body.getAttribute('data-base');
  var csrf = ($('meta[name=csrf]') || {}).content || '';
  var primary = getComputedStyle(document.documentElement).getPropertyValue('--mk-p').trim() || '#0b3530';

  function post(url, data) {
    var fd = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) { Object.keys(data || {}).forEach(function (k) { var v = data[k]; if (Array.isArray(v)) { v.forEach(function (x) { fd.append(k + '[]', x); }); } else { fd.append(k, v); } }); }
    if (!fd.has('_csrf')) { fd.append('_csrf', csrf); }
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: r.status === 419 ? 'Your session expired. Refresh the page.' : 'Unexpected response (' + r.status + ')' }; }); });
  }
  var toastT;
  function toast(msg, bad, action) {
    var t = $('#mkToast'); if (!t) { return; }
    t.innerHTML = ''; t.appendChild(document.createTextNode(msg));
    if (action) { var b = document.createElement('button'); b.className = 'mk-link'; b.style.color = '#fff'; b.style.marginLeft = '12px'; b.textContent = action[0]; b.onclick = action[1]; t.appendChild(b); t.style.pointerEvents = 'auto'; } else { t.style.pointerEvents = 'none'; }
    t.className = 'mk-toast show' + (bad ? ' bad' : '');
    clearTimeout(toastT); toastT = setTimeout(function () { t.className = 'mk-toast'; }, action ? 7000 : 3500);
  }
  window.mkToast = toast;

  // confirm prompts
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-confirm]');
    if (c && !c.hasAttribute('data-op') && !c.hasAttribute('data-act') && !window.confirm(c.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
  }, true);

  // mobile side drawer
  $$('[data-toggle-side]').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.toggle('side-open'); }); });

  // ------------------------------------------------------------ sync
  function sync(quiet) {
    var btns = $$('[data-sync]'); btns.forEach(function (b) { b.classList.add('spin'); });
    var p = new URLSearchParams(location.search);
    return post(base + '/sync', { a: p.get('a') || '' }).then(function (r) {
      btns.forEach(function (b) { b.classList.remove('spin'); });
      if (r.errors && r.errors.length && !quiet) { toast(r.errors[0], true); }
      else if (r.new > 0) { toast(r.new + ' new message' + (r.new > 1 ? 's' : ''), false, $('[data-list]') ? ['Show', function () { location.reload(); }] : null); }
      else if (!quiet) { toast('No new mail'); }
      updateCounts(r.counts);
      return r;
    }).catch(function () { btns.forEach(function (b) { b.classList.remove('spin'); }); if (!quiet) { toast('Could not check mail', true); } });
  }
  function updateCounts(c) {
    if (!c) { return; }
    var a = $('.mk-folders a[href*="f=inbox"]');
    if (a) { var em = a.querySelector('em'); if (c.inbox) { if (!em) { em = document.createElement('em'); a.appendChild(em); } em.textContent = c.inbox; } else if (em) { em.remove(); } }
  }
  $$('[data-sync]').forEach(function (b) { b.addEventListener('click', function () { sync(false); }); });
  if ($('[data-list]')) { setTimeout(function () { sync(true); }, 1200); setInterval(function () { if (!document.hidden) { sync(true); } }, 90000); }

  // ------------------------------------------------------------ list
  var pane = $('#mkPane'), read = $('#mkRead'), list = $('[data-list]');
  function selected() { return $$('.mk-it input[type=checkbox]:checked').map(function (i) { return i.value; }); }
  function refreshBar() {
    var n = selected().length, bar = $('[data-bulkbar]');
    if (bar) { bar.hidden = !n; }
    $$('.mk-it').forEach(function (li) { var cb = li.querySelector('input'); li.classList.toggle('sel', cb && cb.checked); });
  }
  if (list) {
    list.addEventListener('change', refreshBar);
    var all = $('[data-all]');
    if (all) { all.addEventListener('change', function () { $$('.mk-it input[type=checkbox]').forEach(function (c) { c.checked = all.checked; }); refreshBar(); }); }
    $$('[data-op]').forEach(function (b) {
      b.addEventListener('click', function () {
        var ids = selected(); if (!ids.length) { return; }
        if (b.hasAttribute('data-confirm') && !window.confirm(b.getAttribute('data-confirm'))) { return; }
        act(ids, b.getAttribute('data-op'));
      });
    });
    list.addEventListener('click', function (e) {
      var s = e.target.closest('[data-star]');
      if (s) { e.preventDefault(); var on = !s.classList.contains('on'); s.classList.toggle('on', on); post(base + '/action', { ids: [s.getAttribute('data-star')], op: on ? 'star' : 'unstar' }); return; }
      var a = e.target.closest('[data-open]');
      if (a && !e.metaKey && !e.ctrlKey && !e.shiftKey && read) { e.preventDefault(); openMsg(a.getAttribute('data-open'), a.getAttribute('href')); }
    });
  }
  function act(ids, op) {
    return post(base + '/action', { ids: ids, op: op }).then(function (r) {
      if (!r.ok) { toast(r.error || 'Could not do that', true); return; }
      var gone = ['archive', 'trash', 'junk', 'inbox', 'delete'].indexOf(op) >= 0;
      ids.forEach(function (id) {
        var li = $('.mk-it[data-id="' + id + '"]'); if (!li) { return; }
        if (gone) { li.remove(); } else if (op === 'read' || op === 'unread') { li.classList.toggle('unread', op === 'unread'); }
        var cb = li && li.querySelector('input'); if (cb) { cb.checked = false; }
      });
      refreshBar(); updateCounts(r.counts);
      var labels = { archive: 'Archived', trash: 'Moved to Trash', junk: 'Marked as spam', inbox: 'Moved to Inbox', delete: 'Deleted forever', read: 'Marked read', unread: 'Marked unread', star: 'Starred', unstar: 'Unstarred' };
      toast((ids.length > 1 ? ids.length + ' conversations · ' : '') + labels[op], false, op === 'archive' || op === 'trash' ? ['Undo', function () { act(ids, 'inbox').then(function () { location.reload(); }); }] : null);
      return r;
    });
  }
  function openMsg(id, href) {
    $$('.mk-it.on').forEach(function (x) { x.classList.remove('on'); });
    var li = $('.mk-it[data-id="' + id + '"]'); if (li) { li.classList.add('on'); li.classList.remove('unread'); }
    read.innerHTML = '<div class="mk-empty mk-empty-read"><p class="mk-mute">Loading…</p></div>';
    if (pane) { pane.classList.add('has-msg'); }
    fetch(base + '/m/' + id, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
      read.innerHTML = html; read.scrollTop = 0; initReader(read);
      if (href) { history.pushState({ m: id }, '', href); }
    });
  }
  window.addEventListener('popstate', function () {
    var m = new URLSearchParams(location.search).get('m');
    if (m && read) { openMsg(m, null); } else if (pane) { pane.classList.remove('has-msg'); }
  });

  // ------------------------------------------------------------ reader
  function sizeFrame(f) {
    try {
      var d = f.contentDocument; if (!d || !d.body) { return; }
      f.style.height = '20px';
      var h = Math.max(d.documentElement.scrollHeight, d.body.scrollHeight);
      f.style.height = Math.min(h + 8, 12000) + 'px';
      var blocked = +(d.body.getAttribute('data-blocked') || 0);
      var bar = f.parentNode.querySelector('.mk-imgbar'); if (bar) { bar.hidden = !(blocked > 0 && f.src.indexOf('img=1') < 0); }
      $$('img', d).forEach(function (im) { if (!im.complete) { im.addEventListener('load', function () { sizeFrame(f); }); } });
    } catch (e) {}
  }
  function initFrame(f) { f.addEventListener('load', function () { sizeFrame(f); setTimeout(function () { sizeFrame(f); }, 400); }); if (f.contentDocument && f.contentDocument.readyState === 'complete' && f.src) { sizeFrame(f); } }
  function initReader(root) {
    $$('.mk-frame', root).forEach(initFrame);
    $$('[data-expand]', root).forEach(function (h) {
      h.addEventListener('click', function () {
        var s = h.closest('.mk-msg'); s.classList.toggle('open');
        var f = s.querySelector('.mk-frame'); if (f && !f.getAttribute('src')) { f.src = f.getAttribute('data-src'); }
      });
    });
    $$('[data-images]', root).forEach(function (b) {
      b.addEventListener('click', function () { var f = b.closest('.mk-mb').querySelector('.mk-frame'); f.src = f.getAttribute('data-src') + '?img=1'; b.closest('.mk-imgbar').hidden = true; });
    });
    var th = $('.mk-thread', root) || root.closest('.mk-thread');
    $$('[data-act]', root).forEach(function (b) {
      b.addEventListener('click', function () {
        var op = b.getAttribute('data-act');
        if (b.hasAttribute('data-confirm') && !window.confirm(b.getAttribute('data-confirm'))) { return; }
        var mid = th.getAttribute('data-msg');
        var ids = ['archive', 'trash', 'junk', 'inbox', 'delete'].indexOf(op) >= 0 ? $$('.mk-msg', th).map(function (x) { return x.getAttribute('data-mid'); }) : [mid];
        act(ids, op).then(function (r) {
          if (!r || !r.ok) { return; }
          if (op === 'star' || op === 'unstar') { b.classList.toggle('on', op === 'star'); b.setAttribute('data-act', op === 'star' ? 'unstar' : 'star'); var s = $('[data-star="' + mid + '"]'); if (s) { s.classList.toggle('on', op === 'star'); } }
          else if (op === 'unread') { if (pane) { pane.classList.remove('has-msg'); } read.innerHTML = '<div class="mk-empty mk-empty-read"><p class="mk-mute">Marked unread.</p></div>'; }
          else { if (pane) { pane.classList.remove('has-msg'); } read.innerHTML = '<div class="mk-empty mk-empty-read"><p class="mk-mute">Select a message to read it.</p></div>'; ids.forEach(function (id) { var li = $('.mk-it[data-id="' + id + '"]'); if (li) { li.remove(); } }); }
        });
      });
    });
    var back = $('[data-backlist]', root);
    if (back) { back.addEventListener('click', function () { if (pane) { pane.classList.remove('has-msg'); } var u = new URL(location.href); u.searchParams.delete('m'); history.pushState({}, '', u); }); }
    var ai = $('[data-ai-box]', root);
    if (ai) {
      var go = $('[data-ai-go]', ai), out = $('[data-ai-out]', ai), hint = $('[data-ai-hint]', ai);
      if (go) {
        var run = function () {
          go.disabled = true; var lbl = go.innerHTML; go.innerHTML = 'Writing…';
          out.innerHTML = '<div class="mk-sc"><b>Drafting replies…</b><span>Reading the conversation</span></div>';
          post(base + '/suggest', { id: ai.getAttribute('data-id'), hint: hint ? hint.value : '' }).then(function (r) {
            go.disabled = false; go.innerHTML = lbl;
            if (!r.ok) { out.innerHTML = ''; toast(r.error || 'AI is unavailable', true); return; }
            out.innerHTML = '';
            r.replies.forEach(function (x) {
              var a = document.createElement('a'); a.className = 'mk-sc ai'; a.href = x.url;
              var b = document.createElement('b'); b.textContent = x.label; var s = document.createElement('span'); s.textContent = x.preview + '…';
              a.appendChild(b); a.appendChild(s); out.appendChild(a);
            });
          });
        };
        go.addEventListener('click', run);
        if (hint) { hint.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); run(); } }); }
      }
    }
  }
  if (read) { initReader(read); }
  $$('.mk-orig .mk-frame, .mk-cp .mk-frame').forEach(initFrame);

  // keyboard shortcuts
  document.addEventListener('keydown', function (e) {
    if (e.target.closest('input, textarea, select, [contenteditable]') || e.metaKey || e.ctrlKey || e.altKey) { return; }
    if (e.key === 'c') { location.href = base + '/compose'; }
    else if (e.key === '/') { var s = $('.mk-search input'); if (s) { e.preventDefault(); s.focus(); } }
    else if ((e.key === 'j' || e.key === 'k') && list) {
      var items = $$('.mk-it'), cur = items.indexOf($('.mk-it.on')), nx = items[Math.max(0, Math.min(items.length - 1, cur + (e.key === 'j' ? 1 : -1)))];
      if (nx) { var a = nx.querySelector('[data-open]'); openMsg(a.getAttribute('data-open'), a.getAttribute('href')); nx.scrollIntoView({ block: 'nearest' }); }
    } else if (e.key === 'e' || e.key === '#') { var b = $('[data-act="' + (e.key === 'e' ? 'archive' : 'trash') + '"]'); if (b) { b.click(); } }
    else if (e.key === 'r') { var rp = $('.mk-rbtns a'); if (rp) { location.href = rp.href; } }
  });

  // ------------------------------------------------------------ editor
  function initEditor(ed) {
    var area = $('.mk-area', ed), ta = $('textarea', ed), saved = null;
    function syncTa() { ta.value = area.innerHTML; ed.dispatchEvent(new Event('mk:change', { bubbles: true })); }
    function keep() { var s = window.getSelection(); if (s.rangeCount && area.contains(s.anchorNode)) { saved = s.getRangeAt(0).cloneRange(); } }
    function restore() { area.focus(); if (saved) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(saved); } }
    function insert(html) { restore(); document.execCommand('insertHTML', false, html); syncTa(); keep(); }
    area.addEventListener('input', syncTa); area.addEventListener('keyup', keep); area.addEventListener('mouseup', keep); area.addEventListener('blur', keep);
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    $$('.mk-tb button', ed).forEach(function (b) { b.addEventListener('mousedown', function (e) { e.preventDefault(); }); });
    $$('[data-cmd]', ed).forEach(function (b) {
      b.addEventListener('click', function () { restore(); var v = b.getAttribute('data-val'); document.execCommand(b.getAttribute('data-cmd'), false, v ? v : null); syncTa(); });
    });
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var btnHtml = function (label, url) { return '<p><a class="mk-btn" href="' + esc(url) + '" style="display:inline-block;background:' + primary + ';color:#ffffff;text-decoration:none;font-weight:700;padding:13px 22px;border-radius:12px 0 12px 0">' + esc(label) + '</a></p><p></p>'; };
    var link = $('[data-link]', ed);
    if (link) { link.addEventListener('click', function () {
      var sel = saved ? saved.toString() : '';
      var url = window.prompt('Link address (https://…)', 'https://'); if (!url || url === 'https://') { return; }
      if (!/^(https?:|mailto:|tel:)/i.test(url)) { url = 'https://' + url; }
      if (sel) { restore(); document.execCommand('createLink', false, url); syncTa(); } else { insert('<a href="' + esc(url) + '">' + esc(url.replace(/^https?:\/\//, '')) + '</a>&nbsp;'); }
    }); }
    var bt = $('[data-button]', ed);
    if (bt) { bt.addEventListener('click', function () {
      var label = window.prompt('Button text', 'Book a call'); if (!label) { return; }
      var url = window.prompt('Button link (https://…)', 'https://'); if (!url || url === 'https://') { return; }
      if (!/^(https?:|mailto:|tel:)/i.test(url)) { url = 'https://' + url; }
      insert(btnHtml(label, url));
    }); }
    $$('[data-dd]', ed).forEach(function (b) {
      b.addEventListener('click', function (e) {
        e.stopPropagation(); var dd = b.parentNode, m = $('.mk-ddm', dd), open = m.hidden;
        $$('.mk-ddm').forEach(function (x) { x.hidden = true; x.parentNode.classList.remove('open'); });
        m.hidden = !open; dd.classList.toggle('open', open);
      });
    });
    $$('[data-ql]', ed).forEach(function (b) {
      b.addEventListener('click', function (e) {
        var url = b.getAttribute('data-ql'), label = b.getAttribute('data-ql-label');
        insert(e.shiftKey ? '<a href="' + esc(url) + '">' + esc(label) + '</a>&nbsp;' : btnHtml(label, url));
        closeDd();
      });
    });
    $$('[data-merge]', ed).forEach(function (b) { b.addEventListener('click', function () { insert('{{' + b.getAttribute('data-merge') + '}}'); closeDd(); }); });
    var bodies = $('[data-tpl-bodies]', ed); bodies = bodies ? JSON.parse(bodies.textContent || '{}') : {};
    $$('[data-tpl]', ed).forEach(function (b) {
      b.addEventListener('click', function () {
        var id = b.getAttribute('data-tpl'); insert(bodies[id] || '');
        var form = ed.closest('form'), subj = form && form.querySelector('[name=subject]'), tid = form && form.querySelector('[name=template_id]');
        if (subj && !subj.value && b.getAttribute('data-tpl-subject')) { subj.value = b.getAttribute('data-tpl-subject'); subj.dispatchEvent(new Event('input', { bubbles: true })); }
        if (tid) { tid.value = id; }
        closeDd();
      });
    });
    $$('[data-ai-op]', ed).forEach(function (b) {
      b.addEventListener('click', function () {
        closeDd();
        var op = b.getAttribute('data-ai-op'), form = ed.closest('form'), before = area.innerHTML, data = { op: op, html: area.innerHTML };
        if (op === 'write') {
          var ins = window.prompt('What should this email say?', ''); if (!ins) { return; }
          data.instruction = ins; data.to = form && form.querySelector('[name=to]') ? form.querySelector('[name=to]').value : '';
        } else if (!area.textContent.trim()) { toast('Write something first, then let AI improve it.', true); return; }
        area.style.opacity = '.45'; toast('AI is writing…');
        post(base + '/ai', data).then(function (r) {
          area.style.opacity = '';
          if (!r.ok) { toast(r.error || 'AI is unavailable', true); return; }
          area.innerHTML = r.html || before; syncTa();
          if (op === 'write' && r.subject && form) { var s = form.querySelector('[name=subject]'); if (s && !s.value) { s.value = r.subject; s.dispatchEvent(new Event('input', { bubbles: true })); } }
          toast('Updated by AI', false, ['Undo', function () { area.innerHTML = before; syncTa(); }]);
        });
      });
    });
    function closeDd() { $$('.mk-ddm').forEach(function (x) { x.hidden = true; x.parentNode.classList.remove('open'); }); }
    document.addEventListener('click', function (e) { if (!e.target.closest('.mk-dd')) { closeDd(); } });
    area.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); keep(); link && link.click(); }
    });
  }
  $$('[data-editor]').forEach(initEditor);

  // ------------------------------------------------------------ recipient autocomplete
  $$('input[data-ac]').forEach(function (inp) {
    var box = document.createElement('div'); box.className = 'mk-ac'; box.hidden = true; inp.parentNode.appendChild(box);
    var items = [], idx = -1, t;
    function token() { var v = inp.value, p = v.lastIndexOf(','); return v.slice(p + 1).trim(); }
    function pick(it) {
      var v = inp.value, p = v.lastIndexOf(','), head = p >= 0 ? v.slice(0, p + 1) + ' ' : '';
      inp.value = head + (it.name ? '"' + it.name.replace(/"/g, '') + '" <' + it.email + '>' : it.email) + ', ';
      box.hidden = true; inp.focus(); inp.dispatchEvent(new Event('input', { bubbles: true }));
    }
    function draw() {
      box.innerHTML = '';
      items.forEach(function (it, i) {
        var b = document.createElement('button'); b.type = 'button'; if (i === idx) { b.className = 'on'; }
        var n = document.createElement('b'); n.textContent = it.name || it.email;
        if (it.label) { var em = document.createElement('em'); em.textContent = it.label; n.appendChild(em); }
        var s = document.createElement('small'); s.textContent = it.email;
        b.appendChild(n); b.appendChild(s);
        b.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); });
        box.appendChild(b);
      });
      box.hidden = !items.length;
    }
    inp.addEventListener('input', function () {
      clearTimeout(t); var q = token();
      if (q.length < 2 || q.indexOf('<') >= 0) { items = []; draw(); return; }
      t = setTimeout(function () { fetch(base + '/contacts?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { items = d || []; idx = 0; draw(); }); }, 150);
    });
    inp.addEventListener('keydown', function (e) {
      if (box.hidden) { return; }
      if (e.key === 'ArrowDown') { idx = Math.min(items.length - 1, idx + 1); draw(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { idx = Math.max(0, idx - 1); draw(); e.preventDefault(); }
      else if ((e.key === 'Enter' || e.key === 'Tab') && items[idx]) { e.preventDefault(); pick(items[idx]); }
      else if (e.key === 'Escape') { box.hidden = true; }
    });
    inp.addEventListener('blur', function () { setTimeout(function () { box.hidden = true; }, 150); });
  });

  // ------------------------------------------------------------ preview (compose + bulk)
  function previewer(form, extra) {
    var frame = $('[data-pv-frame]', form), wrap = $('[data-pv-wrap]', form), t;
    if (!frame) { return function () {}; }
    $$('[data-pv]', form).forEach(function (b) {
      b.addEventListener('click', function () { $$('[data-pv]', form).forEach(function (x) { x.classList.toggle('on', x === b); }); wrap.classList.toggle('mobile', b.getAttribute('data-pv') === 'mobile'); setTimeout(function () { sizePv(frame); }, 320); });
    });
    function run() {
      var fd = new FormData(form); fd.delete('files[]');
      Object.keys(extra || {}).forEach(function (k) { fd.set(k, extra[k]); });
      if (!form.querySelector('[name=branded]')) { fd.set('branded', '1'); }
      post(base + '/preview', fd).then(function (r) {
        if (!r.ok) { return; }
        frame.srcdoc = r.html;
        var f = $('[data-pv-from]', form), s = $('[data-pv-subject]', form), n = $('[data-pv-snip]', form);
        if (f) { f.textContent = r.from; } if (s) { s.textContent = r.subject || '(no subject)'; }
        if (n) { n.textContent = r.snippet || ''; }
      });
    }
    frame.addEventListener('load', function () { sizePv(frame); });
    return function (now) { clearTimeout(t); t = setTimeout(run, now ? 10 : 600); };
  }
  function sizePv(f) { try { var d = f.contentDocument; f.style.height = Math.max(420, d.documentElement.scrollHeight + 4) + 'px'; } catch (e) {} }

  // ------------------------------------------------------------ compose
  var cf = $('[data-compose]');
  if (cf) {
    var files = [], dirty = false, sending = false, draftTimer;
    var pv = previewer(cf);
    pv(true);
    var showCc = $('[data-show-cc]', cf);
    if (showCc) { showCc.addEventListener('click', function () { $$('[data-cc]', cf).forEach(function (x) { x.hidden = false; }); showCc.hidden = true; }); }
    cf.addEventListener('input', function () { dirty = true; pv(); });
    cf.addEventListener('mk:change', function () { dirty = true; pv(); });
    cf.addEventListener('change', function () { dirty = true; pv(); });
    var fin = $('#mkFiles'), drop = $('[data-drop]', cf), fl = $('[data-files]', cf);
    function drawFiles() {
      fl.innerHTML = '';
      files.forEach(function (f, i) {
        var li = document.createElement('li'); li.textContent = f.name + ' ';
        var s = document.createElement('small'); s.textContent = f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB'; li.appendChild(s);
        var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Remove ' + f.name); x.textContent = '×'; x.onclick = function () { files.splice(i, 1); drawFiles(); }; li.appendChild(x);
        fl.appendChild(li);
      });
    }
    function addFiles(list) { [].forEach.call(list, function (f) { files.push(f); }); drawFiles(); dirty = true; var tot = files.reduce(function (a, f) { return a + f.size; }, 0); if (tot > 20 * 1048576) { toast('Attachments are over 20 MB. Send big files as a link.', true); } }
    fin.addEventListener('change', function () { addFiles(fin.files); fin.value = ''; });
    ['dragenter', 'dragover'].forEach(function (ev) { cf.addEventListener(ev, function (e) { if (e.dataTransfer && [].indexOf.call(e.dataTransfer.types, 'Files') >= 0) { e.preventDefault(); drop.classList.add('over'); } }); });
    ['dragleave', 'drop'].forEach(function (ev) { cf.addEventListener(ev, function (e) { drop.classList.remove('over'); }); });
    cf.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files.length) { e.preventDefault(); addFiles(e.dataTransfer.files); } });
    function formData(extra) {
      $$('[data-editor]', cf).forEach(function (ed) { $('textarea', ed).value = $('.mk-area', ed).innerHTML; });
      var fd = new FormData(cf); fd.delete('files[]');
      files.forEach(function (f) { fd.append('files[]', f, f.name); });
      Object.keys(extra || {}).forEach(function (k) { fd.set(k, extra[k]); });
      return fd;
    }
    function saveDraft(manual) {
      if (sending || (!dirty && !manual)) { return; }
      var fd = formData(); fd.delete('files[]');
      post(base + '/draft', fd).then(function (r) {
        if (r.ok) { $('[name=draft_id]', cf).value = r.draft_id; $('[data-draft-status]', cf).textContent = 'Draft saved ' + r.saved; dirty = false; if (manual) { toast('Draft saved'); } }
      });
    }
    draftTimer = setInterval(function () { saveDraft(false); }, 10000);
    $('[data-save-draft]', cf).addEventListener('click', function () { saveDraft(true); });
    $('[data-discard]', cf).addEventListener('click', function () {
      if (!window.confirm('Discard this email?')) { return; }
      var id = $('[name=draft_id]', cf).value; dirty = false; clearInterval(draftTimer);
      (id && id !== '0' ? post(base + '/draft', { discard: 1, draft_id: id }) : Promise.resolve()).then(function () { location.href = base; });
    });
    function send(test) {
      var to = $('[name=to]', cf).value.trim(), cc = ($('[name=cc]', cf) || {}).value || '', bcc = ($('[name=bcc]', cf) || {}).value || '';
      if (!test && !to && !cc.trim() && !bcc.trim()) { toast('Add at least one recipient.', true); $('[name=to]', cf).focus(); return; }
      var subj = $('[name=subject]', cf).value.trim();
      if (!test && !subj && !window.confirm('Send without a subject?')) { return; }
      var btn = test ? $('[data-test]', cf) : $('[data-send]', cf), lbl = btn.innerHTML;
      btn.disabled = true; btn.innerHTML = test ? 'Sending test…' : 'Sending…'; sending = !test;
      post(base + '/send', formData(test ? { test: 1 } : {})).then(function (r) {
        btn.disabled = false; btn.innerHTML = lbl;
        if (!r.ok) { sending = false; toast(r.error || 'Could not send', true); return; }
        if (test) { toast(r.message); return; }
        dirty = false; clearInterval(draftTimer); toast('Sent');
        setTimeout(function () { location.href = r.redirect || base; }, 500);
      }).catch(function () { btn.disabled = false; btn.innerHTML = lbl; sending = false; toast('Network error. Your email was not sent.', true); });
    }
    cf.addEventListener('submit', function (e) { e.preventDefault(); send(false); });
    $('[data-test]', cf).addEventListener('click', function () { send(true); });
    cf.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); send(false); } });
    window.addEventListener('beforeunload', function (e) { if (dirty && !sending) { saveDraft(false); e.preventDefault(); e.returnValue = ''; } });
    var first = $('[name=to]', cf); if (first && !first.value) { first.focus(); } else { var ar = $('.mk-area', cf); if (ar) { ar.focus(); } }
  }

  // ------------------------------------------------------------ templates form
  var tf = $('[data-tplform]');
  if (tf) { tf.addEventListener('submit', function () { $$('[data-editor]', tf).forEach(function (ed) { $('textarea', ed).value = $('.mk-area', ed).innerHTML; }); }); }
  $$('form.mk-form').forEach(function (f) { f.addEventListener('submit', function () { $$('[data-editor]', f).forEach(function (ed) { $('textarea', ed).value = $('.mk-area', ed).innerHTML; }); }); });

  // ------------------------------------------------------------ bulk
  var bf = $('[data-bulkform]');
  if (bf) {
    var bpv = previewer(bf, { bulk: 1, sample: 1 }); bpv(true);
    bf.addEventListener('input', function () { bpv(); }); bf.addEventListener('mk:change', function () { bpv(); });
    var aud = $('[data-audience]', bf), audN = $('[data-aud-n]', bf), count = 0;
    aud.addEventListener('change', function () {
      if (!aud.value) { audN.textContent = ''; return; }
      post(base + '/bulk', { count: 1, audience: aud.value }).then(function (r) { count = r.n || 0; audN.textContent = count + ' recipient' + (count === 1 ? '' : 's') + ' (unsubscribed people are skipped)'; });
    });
    function bfd(extra) { $$('[data-editor]', bf).forEach(function (ed) { $('textarea', ed).value = $('.mk-area', ed).innerHTML; }); var fd = new FormData(bf); Object.keys(extra || {}).forEach(function (k) { fd.set(k, extra[k]); }); return fd; }
    $('[data-bulk-test]', bf).addEventListener('click', function () {
      var b = this; b.disabled = true;
      post(base + '/send', bfd({ test: 1, branded: 1 })).then(function (r) { b.disabled = false; toast(r.ok ? r.message : (r.error || 'Could not send'), !r.ok); });
    });
    bf.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!aud.value) { toast('Choose who to send to.', true); return; }
      if (!window.confirm('Send this email to ' + (count || 'everyone in') + (count ? ' people' : ' this group') + '? This cannot be undone.')) { return; }
      var b = $('[data-confirm-bulk]', bf); b.disabled = true; b.textContent = 'Queuing…';
      post(base + '/bulk', bfd()).then(function (r) { if (!r.ok) { b.disabled = false; b.textContent = 'Send to group'; toast(r.error || 'Could not queue', true); return; } location.href = r.redirect; });
    });
  }
  var bv = $('[data-bulk]');
  if (bv) {
    var id = bv.getAttribute('data-bulk'), status = bv.getAttribute('data-status'), tog = $('[data-b-toggle]', bv);
    function paint(r) {
      $('[data-b-sent]', bv).textContent = r.sent; $('[data-b-failed]', bv).textContent = r.failed; $('[data-b-total]', bv).textContent = r.total;
      $('[data-b-bar]', bv).style.width = (r.total ? Math.round((r.sent + r.failed) / r.total * 100) : 100) + '%';
      status = r.status;
      if (r.status === 'done') { $('[data-b-msg]', bv).textContent = 'Finished. ' + r.sent + ' sent' + (r.failed ? ', ' + r.failed + ' failed.' : '.'); if (tog) { tog.remove(); tog = null; } }
      if (tog) { tog.textContent = r.status === 'paused' ? 'Resume' : 'Pause'; }
    }
    function loop() { if (status !== 'queued' && status !== 'sending') { return; } post(base + '/bulk/' + id + '/run', {}).then(function (r) { if (r.ok) { paint(r); setTimeout(loop, 1500); } else { toast(r.error || 'Sending paused', true); } }); }
    if (tog) { tog.addEventListener('click', function () { post(base + '/bulk/' + id + '/run', { do: status === 'paused' ? 'resume' : 'pause' }).then(function (r) { paint(r); loop(); }); }); }
    loop();
  }
  $$('[data-static-preview]').forEach(function (f) {
    post(base + '/preview', { html: f.getAttribute('data-html'), subject: f.getAttribute('data-subject'), bulk: 1, sample: 1, branded: 1 }).then(function (r) { if (r.ok) { f.srcdoc = r.html; f.addEventListener('load', function () { sizePv(f); }); } });
  });
})();
