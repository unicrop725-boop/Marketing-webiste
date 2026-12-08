(function () {
  'use strict';
  // HTML helper toolbar: wraps the selected text of a textarea with a tag.
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.toolbar button');
    if (!b) return;
    var ta = document.getElementById(b.dataset.target);
    if (!ta) return;
    var tag = b.dataset.tag.replace(/[<>]/g, '');
    var s = ta.selectionStart, en = ta.selectionEnd, sel = ta.value.substring(s, en);
    var out;
    if (tag === 'a') {
      var url = window.prompt('Link URL', 'https://');
      if (!url) return;
      out = '<a href="' + url + '">' + (sel || 'link text') + '</a>';
    } else if (tag === 'img') {
      var src = window.prompt('Image URL', 'https://');
      if (!src) return;
      out = '<img src="' + src + '" alt="">';
    } else if (tag === 'ul') {
      var items = (sel || 'Item one\nItem two').split('\n').map(function (l) { return '  <li>' + l + '</li>'; }).join('\n');
      out = '<ul>\n' + items + '\n</ul>';
    } else {
      out = '<' + tag + '>' + (sel || 'Text') + '</' + tag + '>';
    }
    ta.value = ta.value.substring(0, s) + out + ta.value.substring(en);
    ta.focus();
    ta.selectionStart = ta.selectionEnd = s + out.length;
  });

  // Warn before leaving a form with unsaved edits.
  var dirty = false;
  document.querySelectorAll('.content form').forEach(function (f) {
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
