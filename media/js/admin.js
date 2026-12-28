/* Phoca Particles - administration helpers. Changes no stored data by itself and hides no field. */
document.addEventListener('DOMContentLoaded', () => {
  /* export: copy the saved params */
  document.querySelectorAll('.ph-copy').forEach((copy) => {
    const label = copy.querySelector('.ph-copy-label');
    const original = label.textContent;
    let timer;
    const show = (text) => {
      label.textContent = text;
      clearTimeout(timer);
      timer = setTimeout(() => { label.textContent = original; }, 3000);
    };
    // without HTTPS there is no navigator.clipboard: copy the selected textarea instead
    const fallback = (area) => {
      area.focus();
      area.select();
      let ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { /* not supported */ }
      show(ok ? copy.dataset.done : copy.dataset.failed);
    };
    copy.addEventListener('click', () => {
      const area = copy.closest('.controls').querySelector('.ph-export-data');
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(area.value).then(() => show(copy.dataset.done), () => fallback(area));
      } else {
        fallback(area);
      }
    });
  });

  const gallery = document.querySelector('.ph-image-label-box');
  if (!gallery) return;

  const types = Joomla.getOptions('mod_phocaparticles.types', {});
  const T = (k) => Joomla.Text._('MOD_PHOCAPARTICLES_' + k);
  const form = gallery.closest('form');
  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  };
  const button = (text, cls, onClick) => {
    const b = el('button', cls, text);
    b.type = 'button';
    b.addEventListener('click', onClick);
    return b;
  };
  const currentType = () => (gallery.querySelector('input[type=radio]:checked') || {}).value;
  const field = (name) => form.querySelector('[name="jform[params][' + name + ']"]');
  const group = (node) => node && node.closest('.control-group');
  const labelText = (g) => {
    const l = g && g.querySelector('.control-label label');
    return l ? l.firstChild.textContent.trim() : '';
  };

  /* ---------- values, including editors ---------- */
  const editorOf = (input) => input && input.id && window.Joomla.editors && Joomla.editors.instances[input.id];
  const getValue = (input) => {
    const ed = editorOf(input);
    return ed ? ed.getValue() : input.value;
  };
  const setValue = (input, value) => {
    const media = input.closest('joomla-field-media');
    if (value !== '' && media && typeof media.setValue === 'function') {
      try { media.setValue(value); } catch (e) { /* preview not ready, the value is set below */ }
    }
    const ed = editorOf(input);
    if (ed) ed.setValue(value);
    input.value = value;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  };

  /* ---------- 1. search in the type gallery ---------- */
  const search = el('input', 'form-control ph-type-search');
  search.type = 'search';
  search.placeholder = T('UI_SEARCH');
  search.setAttribute('aria-label', T('UI_SEARCH'));
  const noMatch = el('div', 'alert alert-info d-none', T('UI_NOMATCH'));
  gallery.before(search, noMatch);
  search.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());
  search.addEventListener('input', () => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
    let shown = 0;
    gallery.querySelectorAll('.ph-image-label-box-item').forEach((item) => {
      const ok = words.every((w) => item.dataset.search.includes(w));
      item.closest('.form-check').classList.toggle('d-none', !ok);
      if (ok) shown++;
    });
    gallery.querySelectorAll('.ph-type-category').forEach((cat) => {
      let n = cat.nextElementSibling;
      let any = false;
      while (n && !n.classList.contains('ph-type-category')) {
        any = any || !n.classList.contains('d-none');
        n = n.nextElementSibling;
      }
      cat.classList.toggle('d-none', !any);
    });
    noMatch.classList.toggle('d-none', shown > 0);
  });

  /* ---------- 2. panel: what the selected type uses ---------- */
  const panel = el('div', 'ph-uses');
  const layoutBox = el('div', 'ph-layout-box');
  const typeGroup = group(gallery);
  typeGroup.after(panel);
  panel.after(layoutBox);

  const mark = el('input', 'form-check-input');
  mark.type = 'checkbox';
  mark.id = 'ph-mark-unused';
  try { mark.checked = localStorage.getItem('phpMarkUnused') !== '0'; } catch (e) { mark.checked = true; }
  mark.addEventListener('change', () => {
    try { localStorage.setItem('phpMarkUnused', mark.checked ? '1' : '0'); } catch (e) { /* private mode */ }
    refresh();
  });

  const jumpTo = (target) => {
    const row = target.closest('.subform-repeatable-group.ph-collapsed');
    if (row) setCollapsed(row, false);
    const pane = target.closest('joomla-tab-element');
    if (pane) {
      const tab = document.querySelector('[role=tab][aria-controls="' + pane.id + '"]');
      if (tab) tab.click();
    }
    setTimeout(() => {
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      target.classList.add('ph-flash');
      setTimeout(() => target.classList.remove('ph-flash'), 1600);
    }, 60);
  };

  /* ---------- 3. visual layout picker ---------- */
  const drawings = {};
  Object.values(types).forEach((t) => { if (t.layout && t.layout.columns) drawings[t.layout.field] = t.layout.columns; });
  Object.keys(drawings).forEach((name) => {
    const select = field(name);
    if (!select) return;
    const picker = el('div', 'ph-picker');
    Array.from(select.options).forEach((o) => {
      const spec = drawings[name][o.value];
      if (!spec) return;
      const b = button('', 'ph-pick', () => setValue(select, o.value));
      b.title = o.textContent.trim();
      b.setAttribute('aria-label', b.title);
      b.dataset.value = o.value;
      spec.split(' ').forEach((part) => {
        const [kind, width] = part.split(':');
        const col = el('span', 'ph-col ph-col-' + kind);
        col.style.flexGrow = width;
        b.append(col);
      });
      picker.append(b);
    });
    select.closest('.controls').prepend(picker);
    const sync = () => picker.querySelectorAll('.ph-pick').forEach((b) => b.setAttribute('aria-pressed', b.dataset.value === select.value ? 'true' : 'false'));
    select.addEventListener('change', sync);
    sync();
  });

  const home = {};
  const placeLayout = (type) => {
    Object.entries(home).forEach(([name, marker]) => { marker.after(group(field(name))); marker.remove(); delete home[name]; });
    const name = types[type] && types[type].layout && types[type].layout.field;
    const g = name && group(field(name));
    layoutBox.replaceChildren();
    if (!g) return;
    home[name] = document.createComment(name);
    g.before(home[name]);
    layoutBox.append(el('h4', 'ph-uses-title', T('UI_LAYOUT')), g);
  };

  /* ---------- 4. mark fields the type does not use (never hide them) ---------- */
  // A field no type lists is a general setting (Advanced tab, module wrapper...) and is never marked
  const dependent = { p: new Set(), i: new Set() };
  Object.values(types).forEach((t) => {
    t.uses.main.forEach((n) => dependent.p.add(n));
    t.uses.items.forEach((n) => dependent.i.add(n));
    if (t.layout) dependent.p.add(t.layout.field);
  });
  const markGroup = (g, used, filled) => {
    let badge = g.querySelector(':scope > .control-label > .ph-badge');
    const unused = mark.checked && !used;
    g.classList.toggle('ph-unused', unused);
    if (!unused) { if (badge) badge.remove(); return; }
    if (!badge) {
      badge = el('span', 'ph-badge');
      const holder = g.querySelector(':scope > .control-label');
      if (holder) holder.append(badge);
    }
    badge.textContent = filled ? T('UI_FILLED_UNUSED') : T('UI_UNUSED');
    badge.classList.toggle('ph-badge-warn', filled);
  };
  const isFilled = (input) => {
    if (!input || input.tagName === 'SELECT' || input.type === 'radio') return false;
    return String(getValue(input)).trim() !== '' && !/^(560|315|btn btn-(primary|secondary)|0)$/.test(input.value);
  };

  const refresh = () => {
    const type = currentType();
    if (!types[type]) return;
    const use = { p: types[type].uses.main, i: types[type].uses.items };

    form.querySelectorAll('.control-group').forEach((g) => {
      const input = g.querySelector(':scope > .controls [name^="jform[params]["]');
      if (!input) return;
      const item = input.name.match(/\[items\]\[[^\]]+\]\[([a-z_]+)\]/);
      if (item) { if (dependent.i.has(item[1])) markGroup(g, use.i.includes(item[1]), isFilled(input)); return; }
      const m = input.name.match(/^jform\[params\]\[([a-z_]+)\]/);
      if (!m || !dependent.p.has(m[1]) || m[1] === 'main_list') return;
      markGroup(g, use.p.includes(m[1]), isFilled(input));
    });
    const list = group(form.querySelector('joomla-field-subform[name="jform[params][main_list]"]'));
    if (list) markGroup(list, use.p.includes('main_list'), false);

    // panel
    panel.replaceChildren();
    const card = gallery.querySelector('input:checked').closest('.ph-image-label-box-item');
    panel.append(el('h4', 'ph-uses-title', T('UI_USES') + ': ' + card.querySelector('label').textContent.trim()));
    const all = Array.from(form.querySelectorAll('.control-group'));
    const order = (g) => { const i = all.indexOf(g); return i < 0 ? all.length : i; };
    const chips = (title, names, find, empty) => {
      const row = el('div', 'ph-chips');
      row.append(el('strong', '', title));
      const seen = new Set();
      names.filter((n) => !/_animation$|_attributes$|secondaryattributes$/.test(n))
        .map((n) => [n, find(n)])
        .sort((x, y) => order(x[1]) - order(y[1]))
        .forEach(([n, g]) => {
        const text = labelText(g);
        if (!g || !text || seen.has(text)) return;
        seen.add(text);
        row.append(button(text, 'ph-chip', () => jumpTo(g)));
      });
      if (!names.length && empty) row.append(el('span', '', empty));
      panel.append(row);
    };
    // the two descriptions are printed around every type
    chips(T('UI_MAIN'), ['description_top', 'description_bottom'].concat(use.p.filter((n) => /^main_|^secondary_button_t|^secondary_button_l/.test(n))),
      (n) => group(field(n) || form.querySelector('[name="jform[params][' + n + ']"], joomla-field-subform[name="jform[params][' + n + ']"]')));
    chips(T('UI_ITEMS'), use.i.filter((n) => n !== 'item_class').concat(use.i.includes('item_class') ? ['item_class'] : []),
      (n) => {
        const first = form.querySelector('[name*="[items]["][name$="[' + n + ']"]');
        return first ? group(first) : templateGroup(n);
      }, T('UI_NOITEMS'));

    const tools = el('div', 'ph-tools');
    const toggle = el('div', 'form-check');
    const lab = el('label', 'form-check-label', T('UI_MARK'));
    lab.htmlFor = 'ph-mark-unused';
    toggle.append(mark, lab);
    const example = button('', 'btn btn-primary btn-sm ph-example', fillExample);
    example.append(el('span', 'fa fa-wand-magic-sparkles me-2'), T('UI_EXAMPLE'));
    example.firstChild.setAttribute('aria-hidden', 'true');
    tools.append(example, toggle);
    panel.append(tools);
  };

  /* Without any item row there is nothing to jump to: point at the items block */
  const itemsField = () => form.querySelector('joomla-field-subform[name="jform[params][items]"]');
  const templateGroup = (n) => {
    const sub = itemsField();
    const tpl = sub && sub.querySelector('template');
    const node = tpl && tpl.content.querySelector('[name$="[' + n + ']"]');
    if (!node) return null;
    const proxy = group(sub);
    const fake = el('div', 'control-group');
    fake.innerHTML = '<div class="control-label"><label></label></div>';
    fake.querySelector('label').textContent = node.closest('.control-group').querySelector('label').firstChild.textContent.trim();
    fake.scrollIntoView = (o) => proxy.scrollIntoView(o);
    fake.closest = (s) => proxy.closest(s);
    return fake;
  };

  /* ---------- 5. items: titles, collapse, duplicate ---------- */
  const items = itemsField();
  const rows = () => items ? Array.from(items.querySelectorAll('.subform-repeatable-group')).filter((r) => r.closest('joomla-field-subform') === items) : [];
  const rowField = (row, name) => row.querySelector('[name$="[' + name + ']"]');
  const setCollapsed = (row, value) => {
    row.classList.toggle('ph-collapsed', value);
    const t = row.querySelector(':scope > .ph-row-head .ph-row-toggle');
    if (t) t.setAttribute('aria-expanded', value ? 'false' : 'true');
  };
  const addRow = () => {
    const before = rows().length;
    const add = Array.from(items.querySelectorAll('.group-add')).pop();
    if (add) add.click();
    return rows().length > before ? rows()[rows().length - 1] : null;
  };
  const duplicate = (row) => {
    const values = {};
    row.querySelectorAll('[name^="jform[params][items]"]').forEach((i) => {
      const m = i.name.match(/\[([a-z_]+)\]$/);
      if (m) values[m[1]] = getValue(i);
    });
    const copy = addRow();
    if (!copy) return;
    // editors need a moment to initialise in a new row
    setTimeout(() => {
      Object.entries(values).forEach(([n, v]) => { const i = rowField(copy, n); if (i && v !== '' && i.type !== 'radio') setValue(i, v); });
      decorate();
      refresh();
      copy.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 400);
    setCollapsed(copy, false);
    decorate();
  };
  const decorate = () => {
    rows().forEach((row, index) => {
      let head = row.querySelector(':scope > .ph-row-head');
      if (!head) {
        head = el('div', 'ph-row-head');
        const toggle = button('', 'ph-row-toggle', () => setCollapsed(row, !row.classList.contains('ph-collapsed')));
        head.append(toggle, button(T('UI_DUPLICATE'), 'btn btn-sm btn-outline-secondary', () => duplicate(row)));
        row.prepend(head);
        setCollapsed(row, false);
        row.addEventListener('input', () => decorate());
      }
      const title = rowField(row, 'item_title') || rowField(row, 'button_title');
      const text = title && title.value.replace(/<[^>]*>/g, '').trim();
      head.querySelector('.ph-row-toggle').textContent = (index + 1) + '. ' + (text || T('UI_ITEM'));
    });
  };
  if (items) {
    const bar = el('div', 'ph-items-tools');
    bar.append(
      button(T('UI_COLLAPSE'), 'btn btn-sm btn-outline-secondary', () => rows().forEach((r) => setCollapsed(r, true))),
      button(T('UI_EXPAND'), 'btn btn-sm btn-outline-secondary', () => rows().forEach((r) => setCollapsed(r, false)))
    );
    items.classList.add('ph-items');
    const toolbar = items.querySelector(':scope > .btn-toolbar');
    if (toolbar) toolbar.prepend(bar);
    else items.before(bar);
    decorate();
    if (rows().length > 2) rows().forEach((r) => setCollapsed(r, true));
    document.addEventListener('joomla:updated', () => { decorate(); refresh(); });
    items.addEventListener('subform-row-add', () => { decorate(); refresh(); });
    items.addEventListener('subform-row-remove', () => setTimeout(decorate, 50));
  }

  /* ---------- 6. icon picker ---------- */
  const icons = ['star', 'check', 'heart', 'bolt', 'shield-halved', 'cart-shopping', 'basket-shopping', 'tag', 'tags', 'gift', 'truck', 'box',
    'credit-card', 'money-bill', 'file-invoice', 'receipt', 'cash-register', 'store', 'globe', 'language', 'users', 'user', 'envelope', 'phone',
    'comment', 'gear', 'wrench', 'puzzle-piece', 'plug', 'code', 'download', 'upload', 'cloud', 'lock', 'key', 'magnifying-glass', 'filter',
    'chart-line', 'chart-pie', 'calendar', 'clock', 'bell', 'image', 'video', 'camera', 'palette', 'mobile-screen', 'desktop', 'rocket', 'circle-info'];
  const pop = el('div', 'ph-icons d-none');
  let iconTarget = null;
  icons.forEach((name) => {
    const b = button('', 'ph-icon', () => { setValue(iconTarget, 'fa fa-' + name); pop.classList.add('d-none'); });
    b.title = 'fa fa-' + name;
    b.setAttribute('aria-label', name);
    b.append(el('i', 'fa fa-' + name));
    pop.append(b);
  });
  document.body.append(pop);
  document.addEventListener('focusin', (e) => {
    const input = e.target;
    if (!input.matches || !input.matches('input[name$="icon_class]"]') || input.dataset.phIcon) return;
    input.dataset.phIcon = '1';
    const b = button(T('UI_PICK_ICON'), 'btn btn-sm btn-outline-secondary ph-icon-open', () => {
      iconTarget = input;
      const r = b.getBoundingClientRect();
      pop.style.top = (window.scrollY + r.bottom + 4) + 'px';
      pop.style.left = Math.max(8, Math.min(window.scrollX + r.left, window.innerWidth - 390)) + 'px';
      pop.classList.remove('d-none');
    });
    input.after(b);
  });
  document.addEventListener('click', (e) => { if (!pop.contains(e.target) && !e.target.classList.contains('ph-icon-open')) pop.classList.add('d-none'); });
  document.addEventListener('keydown', (e) => e.key === 'Escape' && pop.classList.add('d-none'));

  /* ---------- 7. toast ---------- */
  const toast = (message) => {
    document.querySelectorAll('.ph-toast').forEach((t) => t.remove());
    const box = el('div', 'ph-toast');
    box.setAttribute('role', 'status');
    // the essentials are set here too, so the toast shows even with a stale or overridden stylesheet
    Object.assign(box.style, { position: 'fixed', right: '24px', bottom: '24px', zIndex: '20000', background: '#1c2b45', color: '#fff' });
    const close = button('\u00d7', 'ph-toast-close', () => box.remove());
    close.setAttribute('aria-label', T('UI_CLOSE'));
    const bar = el('div', 'ph-toast-bar');
    box.append(el('span', '', message), close, bar);
    document.body.append(box);

    // own timer: it stops while the pointer or focus is on the toast
    const duration = 6000;
    let left = duration;
    let last = Date.now();
    let paused = false;
    ['mouseenter', 'focusin'].forEach((n) => box.addEventListener(n, () => { paused = true; }));
    ['mouseleave', 'focusout'].forEach((n) => box.addEventListener(n, () => { paused = false; }));
    const timer = setInterval(() => {
      const now = Date.now();
      if (!paused) left -= now - last;
      last = now;
      bar.style.width = Math.max(0, (left / duration) * 100) + '%';
      if (!box.isConnected) clearInterval(timer);
      else if (left <= 0) {
        clearInterval(timer);
        box.classList.add('ph-toast-out');
        setTimeout(() => box.remove(), 400);
      }
    }, 50);
  };

  /* ---------- 8. example content, empty fields only ---------- */
  const fillExample = () => {
    const type = types[currentType()];
    if (!type) return;
    const demo = type.demo;
    let count = 0;
    const fill = (input, value) => {
      try {
        if (input && String(getValue(input)).trim() === '') {
          setValue(input, value);
          count++;
        }
      } catch (e) {
        console.warn('Phoca Particles: example value not set for ' + input.name, e);
      }
    };
    Object.entries(demo.main || {}).forEach(([n, v]) => fill(field(n), v));
    const list = demo.items || [];
    // Rows are added only to an empty list. Existing rows are all completed, none is added.
    let added = false;
    if (items && !rows().length) {
      for (let i = 0; i < list.length; i++) added = !!addRow() || added;
    }
    // new rows need a moment before their editors and media fields are ready
    setTimeout(() => {
      try {
        if (items && list.length) {
          rows().forEach((row, i) => Object.entries(list[i % list.length]).forEach(([n, v]) => fill(rowField(row, n), v)));
          decorate();
        }
        refresh();
      } catch (e) {
        console.warn('Phoca Particles: example data', e);
      }
      toast(count ? T('UI_TOAST_FILLED').replace('%s', count) : T('UI_TOAST_NOTHING'));
    }, added ? 500 : 50);
  };

  const markActive = () => gallery.querySelectorAll('.ph-image-label-box-item').forEach((i) => {
    const on = i.querySelector('input').checked;
    i.classList.toggle('ph-selected', on);
    i.dataset.active = on ? '\u2713 ' + T('UI_ACTIVE') : '';
  });

  gallery.addEventListener('change', (e) => {
    if (e.target.type !== 'radio') return;
    markActive();
    placeLayout(currentType());
    refresh();
  });
  markActive();
  placeLayout(currentType());
  refresh();
});
