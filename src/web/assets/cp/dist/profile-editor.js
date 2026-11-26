/**
 * The profile pages: the New profile modal on the list, and the editor's fallback lists (built
 * from the fields on the profile's pages, dragged into order), its live sample, and its schema.org
 * properties as rows, nested for properties that hold their own details.
 *
 * What the lists and rows mean lives in profile-model.js, google-properties.js and
 * schema-vocabulary.js, which have their own tests; this module only connects them to the page.
 * The hidden inputs it writes hold the same text the Advanced "As text" fields show, so a profile
 * saves exactly as before.
 */
import { Sortable } from '@parallelogram-js/core/draggable.js';
import { icon } from '@parallelogram/ui-kit/kit.js';
import {
  assetStep,
  chainText,
  chainToList,
  fieldsFor,
  listToChain,
  ordinal,
  parsePropertiesText,
  propertiesText,
  propertiesToRows,
  rowsToProperties,
  splitChain,
} from './profile-model.js';
import { AUTOMATIC, googleFor, missingRequired, plainProperty } from './google-properties.js';
import { ancestors, objectType, propertiesFor } from './schema-vocabulary.js';
import { recommendedPaths, rowsWithPaths } from './property-rows.js';

const t = (message, params) => window.Craft?.t?.('p-seo', message, params) ?? message.replace(/\{(\w+)\}/g, (_, key) => params?.[key] ?? '');

const el = (tag, className = '', text = '') => {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text) node.textContent = text;
  return node;
};

const selectBox = select => {
  const wrap = el('div', 'select');
  wrap.append(select);
  return wrap;
};

const option = (value, label) => new Option(label, value);

/* New profile */

export function initNewProfile() {
  const form = document.querySelector('[data-p-seo-new-profile]');
  if (!form) return;

  const primary = form.closest('p-modal')?.querySelector('[data-pk-primary]');
  const error = form.querySelector('[data-p-seo-new-error]');

  const go = event => {
    event?.preventDefault();
    const value = String(form.querySelector('p-select')?.value ?? '');
    if (error) error.hidden = value !== '';
    if (value === '') return;

    const url = new URL(form.dataset.url, window.location.href);
    url.searchParams.set('target', value);
    window.location.href = url.toString();
  };

  primary?.addEventListener('click', go);
  form.addEventListener('submit', go);
}

/* Fallback lists */

function initFallback(section, fields, changed) {
  const slot = section.dataset.pSeoFallback;
  const list = section.querySelector('[data-p-seo-fallback-list]');
  const tail = section.querySelector('[data-p-seo-fallback-tail]');
  const hidden = section.querySelector('[data-p-seo-chain]');
  const raw = section.querySelector('[data-p-seo-chain-text]');
  const byHandle = new Map(fields.map(field => [field.handle, field]));
  const hasDefault = slot !== 'title';
  const defaultSet = section.dataset.defaultSet === '1';
  const suited = fieldsFor(fields, slot);

  let { items, useDefault } = chainToList(splitChain(hidden.value));

  const write = () => {
    const text = chainText(listToChain(items, useDefault));
    hidden.value = text;
    if (raw) raw.value = text;
    changed();
  };

  const item = (entry, index) => {
    const field = byHandle.get(entry.handle);
    const li = el('li', 'p-seo-fallback__item');
    li.dataset.index = String(index);

    const grip = el('span', 'p-seo-fallback__grip');
    grip.title = t('Drag to reorder');
    grip.append(icon('grip-dots-vertical'));

    const label = el('span', 'p-seo-fallback__label');
    const chosen = entry.asset ? window.pSeoProfile?.images?.[entry.asset] : null;
    if (chosen) {
      if (chosen.thumb) {
        const thumb = document.createElement('img');
        thumb.className = 'p-seo-fallback__thumb';
        thumb.src = chosen.thumb;
        thumb.alt = '';
        label.append(thumb);
      }
      label.append(el('span', 'p-seo-fallback__name', chosen.title));
      label.append(el('span', 'p-seo-pill', t('Chosen image')));
    } else if (field) {
      label.append(el('span', 'p-seo-fallback__name', field.name));
      label.append(el('span', 'p-seo-pill', t(kindLabel(field.kind))));
    } else {
      label.append(el('code', 'p-seo-fallback__name', entry.raw ?? entry.handle));
      label.title = t('Not a field on these pages; kept as written.');
    }

    li.append(grip, label);

    if (field?.kind === 'asset') {
      const which = document.createElement('select');
      which.setAttribute('aria-label', t('Which image'));
      for (let i = 0; i < 5; i++) which.append(option(String(i), t(`${ordinal(i)} image`)));
      which.value = String(entry.index ?? 0);
      which.addEventListener('change', () => {
        items = items.map((each, i) => (i === index ? { ...each, index: Number(which.value) } : each));
        write();
      });
      li.append(selectBox(which));
    }

    const remove = el('button', 'p-seo-fallback__remove');
    remove.type = 'button';
    remove.setAttribute('aria-label', t('Remove {name}', { name: chosen?.title ?? field?.name ?? entry.handle }));
    remove.append(icon('xmark'));
    remove.addEventListener('click', () => {
      items = items.filter((_, i) => i !== index);
      render();
      write();
    });
    li.append(remove);

    return li;
  };

  function render() {
    list.replaceChildren(...items.map(item));
    tail.replaceChildren();

    const used = new Set(items.map(each => each.handle));
    const available = suited.filter(field => !used.has(field.handle) || field.kind === 'asset');

    if (available.length) {
      const add = document.createElement('select');
      add.className = 'p-seo-fallback__add';
      add.setAttribute('aria-label', t('Add a field'));
      add.append(option('', t('+ Add a field…')));
      for (const field of available) add.append(option(field.handle, field.name));
      add.addEventListener('change', () => {
        if (!add.value) return;
        items = [...items, { handle: add.value, index: 0 }];
        render();
        write();
      });
      tail.append(selectBox(add));
    } else if (!items.length && slot !== 'image') {
      tail.append(el('p', 'light', t('These pages have no fields that suit this list.')));
    }

    if (slot === 'image' && window.Craft?.createElementSelectorModal) {
      const choose = el('button', 'btn small p-seo-fallback__choose', t('Choose an image…'));
      choose.type = 'button';
      choose.addEventListener('click', () => chooseImage(chosen => {
        items = [...items, { handle: assetStep(chosen.uid), index: 0, raw: assetStep(chosen.uid), asset: chosen.uid }];
        render();
        write();
      }));
      tail.append(choose);
    }

    if (hasDefault) {
      const row = el('label', 'p-seo-fallback__default');
      const box = document.createElement('input');
      box.type = 'checkbox';
      box.className = 'checkbox';
      box.checked = useDefault;
      box.addEventListener('change', () => {
        useDefault = box.checked;
        write();
      });
      row.append(box, el('span', '', t('Then the {thing}', { thing: section.dataset.defaultLabel.toLowerCase() })));
      if (!defaultSet) {
        row.append(el('span', 'pk-badge pk-badge--warning', t('Not set')));
        const link = el('a', 'p-seo-fallback__set', t('Set it in Site values'));
        link.href = window.pSeoProfile?.valuesUrl ?? '#';
        row.append(link);
      }
      tail.append(row);
    }
  }

  new Sortable([list], {
    draggable: '.p-seo-fallback__item',
    handle: '.p-seo-fallback__grip',
    mirror: { appendTo: document.body, constrainDimensions: true },
  }).on('sortable:stop', ({ oldIndex, newIndex }) => {
    if (oldIndex === newIndex) return;
    const next = [...items];
    const [moved] = next.splice(oldIndex, 1);
    next.splice(newIndex, 0, moved);
    items = next;
    requestAnimationFrame(() => {
      render();
      write();
    });
  });

  raw?.addEventListener('change', () => {
    ({ items, useDefault } = chainToList(splitChain(raw.value)));
    render();
    write();
  });

  render();
}

/**
 * Opens Craft's asset chooser and names the image picked, so its item can show it.
 */
function chooseImage(done) {
  window.Craft.createElementSelectorModal('craft\\elements\\Asset', {
    multiSelect: false,
    criteria: { kind: ['image'] },
    onSelect: async ([element]) => {
      if (!element) return;
      const { data } = await window.Craft.sendActionRequest('POST', 'p-seo/images/describe', { data: { assetId: element.id } });
      window.pSeoProfile.images = { ...(window.pSeoProfile.images ?? {}), [data.uid]: data };
      done(data);
    },
  });
}

const KINDS = { text: 'Text', asset: 'Image', number: 'Number', date: 'Date', relation: 'Related', other: 'Other' };
const kindLabel = kind => KINDS[kind] ?? 'Other';

/* Live sample */

function initSample(config) {
  const panel = document.querySelector('[data-p-seo-sample]');
  const form = document.getElementById('main-form');
  if (!panel || !form) return () => {};

  const id = panel.querySelector('[data-p-seo-sample-id]');
  const name = panel.querySelector('[data-p-seo-sample-name]');
  const card = panel.querySelector('[data-p-seo-sample-card]');
  const notes = panel.querySelector('[data-p-seo-sample-notes]');
  let timer = 0;
  let latest = 0;

  const show = data => {
    panel.querySelector('[data-p-seo-sample-loading]')?.remove();
    card.hidden = false;
    panel.querySelector('[data-p-seo-sample-title]').textContent = data.title || t('(no title)');
    panel.querySelector('[data-p-seo-sample-url]').textContent = data.url || '';
    panel.querySelector('[data-p-seo-sample-description]').textContent = data.description || t('(no description)');

    const image = panel.querySelector('[data-p-seo-sample-image]');
    if (data.share?.image) {
      const img = el('img');
      img.src = data.share.image;
      img.alt = '';
      image.replaceChildren(img);
    } else {
      image.replaceChildren(icon('image'));
    }

    const lines = [];
    if (data.titleState === 'long') lines.push(t('The title is longer than {limit} characters, so search results may cut it short.', { limit: data.titleLimit }));
    if (data.descriptionState === 'empty') lines.push(t('This page has no description; search engines will pick their own text.'));
    if (!data.share?.image) lines.push(t('This page has no share image.'));
    notes.textContent = lines.join(' ');
  };

  const refresh = () => {
    if (!id.value) return;
    window.clearTimeout(timer);
    timer = window.setTimeout(async () => {
      const ticket = ++latest;
      const data = new FormData(form);
      data.delete('action');
      data.delete('redirect');
      try {
        const response = await window.Craft.sendActionRequest('POST', 'p-seo/profiles/sample', { data });
        if (ticket === latest) show(response.data);
      } catch {
        if (ticket === latest) notes.textContent = t('The sample couldn’t be worked out.');
      }
    }, 350);
  };

  panel.querySelector('[data-p-seo-sample-choose]')?.addEventListener('click', () => {
    window.Craft.createElementSelectorModal(config.target.elementType, {
      multiSelect: false,
      criteria: { ...config.target.criteria, status: null },
      onSelect: elements => {
        const [chosen] = elements;
        if (!chosen) return;
        id.value = String(chosen.id);
        name.textContent = chosen.label;
        refresh();
      },
    });
  });

  refresh();
  return refresh;
}

/* Schema properties */

function propertyPicker(choices, value) {
  const picker = document.createElement('p-select');
  picker.setAttribute('aria-label', t('Property'));
  picker.setAttribute('placeholder', t('Choose a property'));
  picker.dataset.pkCustom = '';

  const groups = new Map();
  for (const choice of choices) {
    if (!groups.has(choice.group)) groups.set(choice.group, []);
    groups.get(choice.group).push(choice);
  }

  if (value && !choices.some(choice => choice.name === value)) {
    const kept = option(value, value);
    kept.selected = true;
    picker.append(kept);
  }

  for (const [group, members] of groups) {
    const optgroup = document.createElement('optgroup');
    optgroup.label = group;
    for (const choice of members) {
      const plain = plainProperty(choice.name);
      const opt = option(choice.name, plain.charAt(0).toUpperCase() + plain.slice(1));
      opt.dataset.secondary = choice.name;
      if (choice.comment) opt.dataset.description = choice.comment;
      if (choice.name === value) opt.selected = true;
      optgroup.append(opt);
    }
    picker.append(optgroup);
  }

  if (value) picker.setAttribute('value', value);
  return picker;
}

function initSchema(config, changed) {
  const root = document.querySelector('[data-p-seo-schema]');
  if (!root) return;

  const container = root.querySelector('[data-p-seo-properties]');
  const hidden = root.querySelector('[data-p-seo-properties-input]');
  const raw = root.querySelector('[data-p-seo-properties-text]');
  const typeSelect = root.querySelector('p-select[name="schemaType"]');
  const google = root.querySelector('[data-p-seo-google]');
  const recommended = root.querySelector('[data-p-seo-add-recommended]');
  const fields = fieldsFor(config.fields, 'schema');

  let vocabulary = { types: {}, properties: {} };
  let rows = propertiesToRows(parsePropertiesText(hidden.value));
  const type = () => String(typeSelect?.value ?? '') || 'WebPage';

  const write = () => {
    const text = propertiesText(rowsToProperties(rows));
    hidden.value = text;
    if (raw) raw.value = text;
    updateGoogle();
    changed();
  };

  const choicesFor = (forType, path) => {
    const advice = googleFor(ancestors(vocabulary, forType));
    const wanted = new Set(
      advice ? [...advice.required, ...advice.recommended, ...advice.oneOf.flat()].map(each => (path ? each.slice(path.length + 1) : each)).filter(each => each && !each.includes('.')) : [],
    );
    if (path && advice) {
      for (const each of [...advice.required, ...advice.recommended]) {
        if (each.startsWith(`${path}.`)) wanted.add(each.slice(path.length + 1).split('.')[0]);
      }
    }

    return propertiesFor(vocabulary, forType)
      .filter(property => !(path === '' && AUTOMATIC.includes(property.name)))
      .map(property => ({ ...property, group: wanted.has(property.name) ? t('Recommended by Google') : t('All properties') }))
      .sort((a, b) => (a.group === b.group ? 0 : a.group === t('Recommended by Google') ? -1 : 1));
  };

  const rowElement = (row, list, forType, path) => {
    const wrap = el('div', 'p-seo-property');
    const line = el('div', 'p-seo-property__line');
    const childType = row.property ? objectType(vocabulary, row.property) : null;

    const picker = propertyPicker(choicesFor(forType, path), row.property);
    picker.addEventListener('change', () => {
      row.property = String(picker.value ?? '');
      row.children = row.children ?? [];
      render();
      write();
    });
    line.append(picker);

    if (!childType) {
      const from = document.createElement('select');
      from.setAttribute('aria-label', t('Where the value comes from'));
      from.append(option('field', t('From a field')), option('fixed', t('A fixed value')));
      from.value = row.from;
      line.append(selectBox(from));

      let value;
      if (row.from === 'fixed') {
        value = el('input', 'text fullwidth');
        value.type = 'text';
        value.placeholder = t('e.g. AUD');
        value.value = row.value;
        value.addEventListener('input', () => {
          row.value = value.value;
          write();
        });
        line.append(value);
      } else {
        value = document.createElement('select');
        value.setAttribute('aria-label', t('Field'));
        value.append(option('', t('Choose a field')));
        for (const field of fields) value.append(option(field.handle, field.name));
        if (row.value && !fields.some(field => field.handle === row.value)) value.append(option(row.value, row.value));
        value.value = row.value;
        value.addEventListener('change', () => {
          row.value = value.value;
          write();
        });
        line.append(selectBox(value));
      }

      from.addEventListener('change', () => {
        row.from = from.value;
        row.value = '';
        render();
        write();
      });
    } else {
      line.append(el('span', 'p-seo-property__object light', t('{type} details below', { type: childType })));
    }

    const remove = el('button', 'p-seo-fallback__remove');
    remove.type = 'button';
    remove.setAttribute('aria-label', t('Remove'));
    remove.append(icon('xmark'));
    remove.addEventListener('click', () => {
      list.splice(list.indexOf(row), 1);
      render();
      write();
    });
    line.append(remove);
    wrap.append(line);

    if (childType) {
      row.children = row.children ?? [];
      const nested = el('div', 'p-seo-property__children');
      const childPath = path ? `${path}.${row.property}` : row.property;
      for (const child of row.children) nested.append(rowElement(child, row.children, childType, childPath));
      const add = el('button', 'btn dashed add icon small', t('Add a property to {type}', { type: childType }));
      add.type = 'button';
      add.addEventListener('click', () => {
        row.children.push({ property: '', from: 'field', value: '', rest: [], children: [] });
        render();
      });
      nested.append(add);
      wrap.append(nested);
    }

    return wrap;
  };

  function render() {
    container.replaceChildren(...rows.map(row => rowElement(row, rows, type(), '')));
  }

  function updateGoogle() {
    const advice = googleFor(ancestors(vocabulary, type()));
    google.replaceChildren();
    recommended.hidden = !advice;
    google.hidden = !advice;
    if (!advice) return;

    const mapped = Object.keys(rowsToProperties(rows));
    const missing = missingRequired(advice, mapped);
    const intro = el('p', '', t('Google shows {type} pages with extra detail when these are filled in.', { type: advice.type }));
    if (advice.docs) {
      const link = el('a', '', t('Google’s guide'));
      link.href = advice.docs;
      link.target = '_blank';
      link.rel = 'noopener';
      intro.append(' ', link);
    }
    google.append(intro);
    if (missing.length) {
      google.append(el('p', 'warning with-icon', t('Google needs {list}.', { list: missing.join(', and ') })));
    }
  }

  recommended?.addEventListener('click', () => {
    const advice = googleFor(ancestors(vocabulary, type()));
    rows = rowsWithPaths(rows, recommendedPaths(advice, AUTOMATIC));
    render();
    write();
  });

  root.querySelector('[data-p-seo-add-property]')?.addEventListener('click', () => {
    rows.push({ property: '', from: 'field', value: '', rest: [], children: [] });
    render();
  });

  typeSelect?.addEventListener('change', () => {
    render();
    write();
  });

  raw?.addEventListener('change', () => {
    rows = propertiesToRows(parsePropertiesText(raw.value));
    render();
    write();
  });

  fetch(config.vocabularyUrl)
    .then(response => response.json())
    .then(data => {
      vocabulary = data;
      render();
      updateGoogle();
    })
    .catch(() => {
      google.hidden = false;
      google.replaceChildren(el('p', 'error', t('The schema.org list couldn’t be loaded; the properties can still be edited as text in Advanced mode.')));
    });

  render();
}

export function initProfileEditor() {
  const script = document.querySelector('[data-p-seo-profile-config]');
  if (!script) return;

  const config = JSON.parse(script.textContent || '{}');
  window.pSeoProfile = config;

  let refresh = () => {};
  const changed = () => refresh();

  for (const section of document.querySelectorAll('[data-p-seo-fallback]')) initFallback(section, config.fields ?? [], changed);
  initSchema(config, changed);
  refresh = initSample(config);
}

