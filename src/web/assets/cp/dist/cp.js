/**
 * Parallelogram SEO's control panel pages: the site values page (social profiles recognised from
 * their address, business details for local businesses), the tracking page (guided tracker adding,
 * consent filtered to the trackers added), the root files page (the add-a-file modal) and the
 * profile pages (profile-editor.js).
 *
 * The logic lives in profiles.js, trackers.js and consent.js, which have their own tests; this
 * module only connects them to the page.
 */
import { createModal, countLabel, icon } from '@parallelogram/ui-kit/kit.js';
import { mismatchNotes, prefilledNetwork } from './profiles.js';
import { consentNote, grouped, readId, statusNote } from './trackers.js';
import { neededCategories, typesFor } from './consent.js';
import { initNewProfile, initProfileEditor } from './profile-editor.js';

const t = message => window.Craft?.t?.('p-seo', message) ?? message;

const el = (tag, className = '', text = '') => {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text) node.textContent = text;
  return node;
};

/* Site values */

function initValues() {
  const business = document.querySelector('[data-p-seo-business]');
  const typeSelect = document.querySelector('p-select[name="values[identity][type]"]');

  if (business && typeSelect) {
    const local = JSON.parse(business.dataset.localTypes || '[]');
    const update = () => {
      business.hidden = !local.includes(String(typeSelect.value ?? ''));
    };
    typeSelect.addEventListener('change', update);
    update();
  }

  const repeater = document.getElementById('profiles-repeater');
  const hostsScript = document.querySelector('[data-p-seo-network-hosts]');
  if (!repeater || !hostsScript) return;

  const hosts = JSON.parse(hostsScript.textContent || '{}');
  const labels = {};
  for (const option of repeater.querySelectorAll('select option')) {
    if (option.value) labels[option.value] = option.textContent;
  }

  const previous = new WeakMap();

  repeater.addEventListener('input', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'url') return;

    const select = input.closest('.pk-repeater__row')?.querySelector('select');
    if (!select) return;

    const network = prefilledNetwork(select.value, previous.get(input) ?? '', input.value, hosts);
    previous.set(input, input.value);

    if (network !== select.value) {
      select.value = network;
      select.dispatchEvent(new Event('input', { bubbles: true }));
    }
  });

  const syncLabels = () => {
    let anyOther = false;

    for (const row of repeater.querySelectorAll('.pk-repeater__row')) {
      const select = row.querySelector('select');
      const label = row.querySelector('input[type="text"]')?.closest('.pk-repeater__cell');
      if (!select || !label) continue;

      const other = select.value === 'other';
      anyOther ||= other;
      label.style.visibility = other ? '' : 'hidden';
    }

    const heading = repeater.querySelectorAll('.pk-repeater__head .pk-repeater__label')[1];
    if (heading) heading.style.visibility = anyOther ? '' : 'hidden';
  };

  repeater.addEventListener('change', syncLabels);
  new MutationObserver(syncLabels).observe(repeater, { childList: true, subtree: true });
  syncLabels();

  const notes = document.querySelector('[data-p-seo-profile-notes]');
  repeater.addEventListener('pk-repeater:change', event => {
    if (!notes) return;
    const list = mismatchNotes(event.detail.rows, hosts, labels);
    notes.replaceChildren(...list.map(note => el('p', 'warning with-icon', note)));
  });
}

/* Tracking */

function initTracking() {
  const root = document.querySelector('[data-p-seo-trackers]');
  const payloadScript = root?.querySelector('[data-p-seo-payload]');
  if (!root || !payloadScript) return;

  const payload = JSON.parse(payloadScript.textContent || '{}');
  const types = payload.types ?? [];
  const byName = Object.fromEntries(types.map(type => [type.name, type]));
  const list = root.querySelector('[data-p-seo-tracker-list]');
  const empty = root.querySelector('[data-p-seo-trackers-empty]');
  const count = root.querySelector('[data-p-seo-tracker-count]');
  const flags = {
    ...payload.flags,
    liveEnvironment: root.dataset.liveEnvironment ?? 'production',
  };
  const consentToggle = document.querySelector('#consentEnabled');
  let rows = (payload.rows ?? []).map((row, index) => ({ ...row, key: `r${index}` }));
  let next = rows.length;

  function render() {
    list.replaceChildren(...rows.map(renderRow));
    empty.hidden = rows.length > 0;
    (count.querySelector('.pk-count') ?? count).textContent = rows.length ? countLabel(rows.length, 0, { one: t('tracker'), many: t('trackers') }) : '';
    updateConsent();
  }

  function renderRow(row) {
    const type = byName[row.type];
    const item = el('li', 'p-seo-tracker');

    const main = el('div', 'p-seo-tracker__main');
    const title = el('div', 'p-seo-tracker__title');
    title.append(el('strong', '', type?.label ?? row.type));
    if (type) title.append(el('span', 'pk-badge', type.groupLabel));
    main.append(title);

    if (type) {
      main.append(el('p', 'p-seo-tracker__note light', `${consentNote(type, { ...flags, consentEnabled: consentToggle?.classList.contains('on') ?? flags.consentEnabled })} · ${statusNote(flags)}`));
    } else {
      main.append(el('p', 'p-seo-tracker__note warning', t('This kind of tracker isn’t available any more, so it isn’t output.')));
    }

    const field = el('div', 'p-seo-tracker__id');
    const input = el('input', 'text code fullwidth');
    input.name = `tracking[trackers][${row.key}][id]`;
    input.value = row.id;
    input.placeholder = type?.placeholder ?? '';
    input.setAttribute('aria-label', `${type?.label ?? row.type} ID`);
    const hidden = el('input');
    hidden.type = 'hidden';
    hidden.name = `tracking[trackers][${row.key}][type]`;
    hidden.value = row.type;
    const message = el('p', 'p-seo-tracker__message');
    field.append(input, hidden, message);

    const check = () => {
      if (!type) return;
      const result = readId(input.value, type);
      message.className = `p-seo-tracker__message ${'error' in result ? 'error' : 'light'}`;
      message.textContent = 'error' in result ? result.error : result.note;
      if (!('error' in result)) {
        row.id = result.id;
        if (result.id !== input.value.trim()) input.value = result.id;
      }
    };
    input.addEventListener('change', check);
    if (row.invalid) check();

    const remove = el('button', 'pk-repeater__remove p-seo-tracker__remove');
    remove.type = 'button';
    remove.setAttribute('aria-label', `${t('Remove')} ${type?.label ?? row.type}`);
    remove.append(icon('xmark'));
    remove.addEventListener('click', () => {
      rows = rows.filter(other => other !== row);
      render();
      root.querySelector('[data-p-seo-add-tracker]')?.focus();
    });

    item.append(main, field, remove);
    return item;
  }

  function openAdd() {
    const body = el('div', 'p-seo-add-tracker');
    const kindField = el('div', 'field');
    const kindLabel = el('label', '', t('Tracker'));
    kindLabel.htmlFor = 'p-seo-new-kind';
    const select = el('select');
    select.id = 'p-seo-new-kind';
    select.append(new Option(t('Choose a tracker…'), ''));
    for (const group of grouped(types)) {
      const optgroup = el('optgroup');
      optgroup.label = group.label;
      for (const type of group.types) optgroup.append(new Option(type.label, type.name));
      select.append(optgroup);
    }
    const selectWrap = el('div', 'select fullwidth');
    selectWrap.append(select);
    kindField.append(el('div', 'heading'), selectWrap);
    kindField.firstChild.append(kindLabel);

    const help = el('div', 'p-seo-add-tracker__help');
    const idField = el('div', 'field');
    const idLabel = el('label', '', t('ID'));
    idLabel.htmlFor = 'p-seo-new-id';
    const idInput = el('input', 'text code fullwidth');
    idInput.id = 'p-seo-new-id';
    idInput.disabled = true;
    const idMessage = el('p', 'p-seo-tracker__message light', t('Just the ID, not the whole script. A pasted script is fine too: the ID is taken from it.'));
    idField.append(el('div', 'heading'), idInput, idMessage);
    idField.firstChild.append(idLabel);

    const describe = () => {
      const type = byName[select.value];
      help.replaceChildren();
      idInput.disabled = !type;
      if (!type) return;
      idInput.placeholder = type.placeholder;
      help.append(el('p', '', type.where));
      if (type.helpUrl) {
        const link = el('a', 'go', t('How to find it'));
        link.href = type.helpUrl;
        link.target = '_blank';
        link.rel = 'noopener';
        help.append(link);
      }
      idInput.focus();
    };
    select.addEventListener('change', describe);

    body.append(kindField, help, idField);

    createModal({
      title: t('Add a tracker'),
      body,
      primaryLabel: t('Add tracker'),
      onPrimary: () => {
        const type = byName[select.value];
        if (!type) {
          idMessage.className = 'p-seo-tracker__message error';
          idMessage.textContent = t('Choose a tracker first.');
          return false;
        }
        const result = readId(idInput.value, type);
        if ('error' in result) {
          idMessage.className = 'p-seo-tracker__message error';
          idMessage.textContent = result.error;
          return false;
        }
        rows = [...rows, { type: type.name, id: result.id, key: `r${next++}` }];
        render();
        if (result.note) window.Craft?.cp?.displayNotice?.(result.note);
        return true;
      },
    });
    select.focus();
  }

  root.querySelector('[data-p-seo-add-tracker]')?.addEventListener('click', openAdd);

  function updateConsent() {
    const categories = neededCategories(rows, byName);
    const shown = new Set(typesFor(categories));
    document.querySelector('[data-p-seo-consent-none]')?.toggleAttribute('hidden', categories.length > 0);
    document.querySelector('[data-p-seo-consent-choices]')?.toggleAttribute('hidden', categories.length === 0);
    for (const field of document.querySelectorAll('[data-consent-type]')) {
      field.hidden = !shown.has(field.dataset.consentType);
    }
  }

  const custom = document.querySelector('[data-p-seo-consent-custom]');
  for (const radio of document.querySelectorAll('input[name="tracking[consent][preset]"]')) {
    radio.addEventListener('change', () => {
      if (custom) custom.hidden = radio.value !== 'custom' || !radio.checked;
    });
  }

  if (consentToggle && window.jQuery) window.jQuery(consentToggle).on('change', render);
  render();
}

/* Root files */

function initRootFiles() {
  const form = document.querySelector('[data-p-seo-add-file]');
  if (!form) return;

  const update = () => {
    const kind = form.querySelector('input[name="kind"]:checked')?.value ?? '';
    for (const help of form.querySelectorAll('[data-p-seo-kind-help]')) help.hidden = help.dataset.pSeoKindHelp !== kind;
    for (const fields of form.querySelectorAll('[data-p-seo-kind-fields]')) fields.hidden = fields.dataset.pSeoKindFields !== kind;
  };
  form.addEventListener('change', update);
  update();

  form.closest('p-modal')?.querySelector('[data-pk-primary]')?.addEventListener('click', event => {
    event.preventDefault();
    form.requestSubmit();
  });
}

/* Sortable tables: header buttons sort rows by their data-sort-* values; the other column breaks ties */

function initSortableTables() {
  for (const table of document.querySelectorAll('table[data-p-seo-sortable]')) {
    const headers = [...table.querySelectorAll('th[data-sort-key]')];
    const body = table.tBodies[0];
    if (!body) continue;

    for (const header of headers) {
      header.querySelector('button')?.addEventListener('click', () => {
        const key = header.dataset.sortKey;
        const ascending = header.getAttribute('aria-sort') !== 'ascending';
        const others = headers.map(other => other.dataset.sortKey).filter(other => other !== key);
        const value = (row, name) => (row.dataset[`sort${name[0].toUpperCase()}${name.slice(1)}`] ?? '').toLocaleLowerCase();

        const rows = [...body.rows].sort((a, b) => {
          for (const name of [key, ...others]) {
            const order = value(a, name).localeCompare(value(b, name));
            if (order !== 0) return name === key && !ascending ? -order : order;
          }
          return 0;
        });

        body.append(...rows);
        for (const other of headers) other.setAttribute('aria-sort', other === header ? (ascending ? 'ascending' : 'descending') : 'none');
      });
    }
  }
}

initValues();
initTracking();
initRootFiles();
initNewProfile();
initProfileEditor();
initSortableTables();
