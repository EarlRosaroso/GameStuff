// Run with: node --test views.test.js. Runs the HTML-building code of the Blade pages with hostile values.
const { test } = require('node:test');
const assert = require('node:assert');
const vm = require('node:vm');
const { readFileSync } = require('node:fs');

const read = (file) => readFileSync(`${__dirname}/GameStuff/${file}`, 'utf8').replaceAll('\r\n', '\n');
const view = (name) => read(`resources/views/${name}.blade.php`);
const helper = read('public/js/escape-html.js');

const HOSTILE = [
  '"><img src=x onerror=alert(1)>', "'-alert(1)-'", "' onmouseover='alert(1)", '</script><script>alert(1)</script>',
  '`" onfocus=alert(1) x="', 'javascript:alert(1)', '../../logout?', "Tom & Jerry's", '&lt;b&gt;',
];

const decode = (html) => html.replace(/&#(\d+);/g, (_, code) => String.fromCharCode(code));
// The tags and attribute names, without the attribute values: user text may never change these
const structure = (html) => (html.match(/<(?:"[^"]*"|'[^']*'|[^'">])*>/g) || []).map((tag) => tag.replace(/"[^"]*"|'[^']*'/g, '""'));

// render(value) returns the HTML made when every user-controlled field holds that value
function assertSafe(name, render) {
  const expected = structure(render('plain'));
  assert.ok(render('plain').includes('plain'), `${name}: the value is not shown`);
  for (const value of HOSTILE) {
    const html = render(value);
    assert.deepStrictEqual(structure(html), expected, `${name}: ${value}`);
    assert.ok(decode(html).includes(value), `${name}: not shown as typed: ${value}`); // also catches double escaping
    for (const [, href] of html.matchAll(/href="([^"]*)"/g)) assert.match(href, /^(\/(user|auction|auction-item|market-history)\b[^?]*|#|{{.*}})$/, name);
  }
}

test('escapeHtml also works inside quoted attributes', () => {
  const escape = (value) => vm.runInNewContext(`${helper};escapeHtml(value)`, { value });
  assertSafe('helper', (value) => `<a title="${escape(value)}" class='${escape(value)}'>${escape(value)}</a>`);
  assert.deepStrictEqual([null, undefined, 0].map(escape), ['', '', '0']);
});

// --- NOTIFICATION LISTS: the whole function runs ---
function element() {
  return {
    innerHTML: '', textContent: '0', style: {}, children: [], classList: { add() {}, remove() {}, toggle() {} },
    appendChild(child) { this.children.push(child); },
    prepend(child) { this.children.push(child); },
    addEventListener(event, handler) { this[event] = handler; },
  };
}

// Code from its first line to the closing line with the same indentation
function block(source, start) {
  const from = source.indexOf(start);
  assert.notStrictEqual(from, -1, start);
  const indent = source.slice(source.lastIndexOf('\n', from) + 1, from);
  return source.slice(from, source.indexOf(`\n${indent}}`, from)) + `\n${indent}}`;
}

function page(rows) {
  const list = element();
  const errors = [];
  const context = vm.createContext({
    list, errors, window: { location: {} }, console: { log() {}, error: (...args) => errors.push(args) },
    document: { querySelector: () => list, getElementById: element, createElement: element },
    fetch: async () => ({ ok: true, json: async () => rows }),
  });
  vm.runInContext(helper, context);
  return context;
}

const FIELDS = [
  'from_user_id', 'from_username', 'message', 'link', 'item_name', 'buyer_username', 'price', 'bidder', 'amount', 'item', 'item_id',
  'appid', 'classid', 'instanceid', 'steam_asset_id', 'new_bidder', 'new_amount', 'prev_amount', 'winner', 'seller', 'created_at',
  'report_id', 'reporter_id', 'reporter_name', 'report_type', 'report_link',
];
const notification = (type, value) => ({ ...Object.fromEntries(FIELDS.map((field) => [field, value])), type });

async function renderList(name, rows) {
  const context = page(rows);
  const source = view(name);
  vm.runInContext(block(source, 'function formatTimeAgo') + block(source, 'async function loadNotifications'), context);
  await vm.runInContext('loadNotifications()', context);
  assert.deepStrictEqual(context.errors, []);
  assert.strictEqual(context.list.children.length, rows.length);
  return context;
}

for (const name of ['components/header-script']) {
  test(`${name}: notifications`, async () => {
    const types = ['message', 'purchase', 'auction_bid', 'auction_outbid', 'auction_closed', 'auction_won', 'auction_lost',
      'auction_end', 'auction_end_seller', 'auction_purchase', 'system', 'something_else'];
    for (const type of types) {
      for (const message of [undefined, null]) { // null: the page builds the text itself
        if (message === null && !type.includes('purchase')) continue;
        const html = {};
        for (const value of ['plain', ...HOSTILE]) {
          const row = notification(type, value);
          if (message === null) row.message = null;
          html[value] = (await renderList(name, [row])).list.children[0].innerHTML;
        }
        assertSafe(`${name} ${type}`, (value) => html[value]);
      }
    }

    const { list } = await renderList(name, [
      { type: 'message', from_user_id: 7, from_username: 'ann', message: 'hi', created_at: 'x' },
      { type: 'auction_won', item_id: 5, created_at: 'x' },
      { type: 'auction_bid', appid: 730, classid: '1', instanceid: '2', steam_asset_id: '3', created_at: 'x' },
    ]);
    assert.deepStrictEqual(list.children.map((item) => item.innerHTML.match(/href="(.*?)"/)[1]),
      ['/user/7/message', '/auction/5/receive', '/auction-item/730/1/2/3']);
  });
}

test('admin/dashboard: reports, loaded and live', async () => {
  const html = {};
  const live = {};
  const receive = (row) => {
    const context = page([]);
    vm.runInContext('const socket = { on: (event, handler) => { socket.handler = handler; } };'
      + block(view('admin/dashboard'), "socket.on('notification:new'") + ');', context);
    context.row = row;
    vm.runInContext('socket.handler(row)', context);
    return context;
  };
  for (const value of ['plain', ...HOSTILE]) {
    html[value] = (await renderList('admin/dashboard', [notification('user_report', value)])).list.children[0].innerHTML;
    live[value] = receive(notification('user_report', value)).list.children[0].innerHTML;
  }
  assertSafe('loaded', (value) => html[value]);
  assertSafe('live', (value) => live[value]);

  for (const [link, target] of [['javascript:alert(1)', undefined], ['data:text/html,x', undefined], ['/admin/reports/5', '/admin/reports/5']]) {
    const row = { ...notification('user_report', 'x'), report_link: link };
    for (const context of [receive(row), await renderList('admin/dashboard', [row])]) {
      context.list.children[0].click?.();
      assert.strictEqual(context.window.location.href, target);
    }
  }
});

test('user/inventory: messages of the server are shown as plain text', () => {
  const writes = [];
  const listingErrors = {
    textContent: '', scrollIntoView() {},
    set innerHTML(html) { writes.push(html); },
    insertAdjacentHTML(_, html) { writes.push(html); },
  };
  const context = vm.createContext({ listingErrors, messages: HOSTILE });
  vm.runInContext(`${block(view('user/inventory'), 'function showErrors')};showErrors(messages)`, context);
  assert.strictEqual(listingErrors.textContent, HOSTILE.join('\n'));
  assert.deepStrictEqual(writes, []);
});

test('user/topup-page: a refused payment is shown as plain text and can be retried', async () => {
  const button = {};
  const payError = { set innerHTML(html) { throw new Error(`HTML written: ${html}`); } };
  const elements = { amount: { value: '1000' }, agree: { checked: true }, _token: { value: 'token' } };
  const context = vm.createContext({
    form: { ...element(), action: '/pay', elements }, payButton: button, payError, window: { location: {} }, console: { error() {} },
  });
  const source = view('user/topup-page');
  vm.runInContext(`let sending = false;${block(source, 'function updateButton')}${block(source, 'async function pay')}
    ${block(source, "form.addEventListener('submit'")});`, context);

  const answer = (status, json) => async () => ({ status, ok: status === 200, json });
  const refused = [
    ...HOSTILE.map((message) => [answer(500, async () => ({ success: false, message })), message]),
    [answer(419, async () => ({ message: 'CSRF token mismatch.' })), /session has expired/],
    [answer(500, async () => JSON.parse('<html>')), /could not be started/],
    [answer(200, async () => null), /could not be started/],
    [async () => { throw new TypeError('offline'); }, /Network error/],
  ];
  for (const [fetch, message] of refused) {
    context.fetch = fetch;
    const done = context.form.submit({ preventDefault() {} });
    assert.strictEqual(button.disabled, true);
    await done;
    if (typeof message === 'string') assert.strictEqual(payError.textContent, message);
    else assert.match(payError.textContent, message);
    assert.deepStrictEqual({ ...button }, { disabled: false, textContent: 'Pay PHP 1,000 with GCash' });
  }

  context.fetch = async (url, { method, headers, body }) => {
    assert.deepStrictEqual([url, method, headers['X-CSRF-TOKEN'], JSON.parse(body)], ['/pay', 'POST', 'token', { amount: 1000, payment_method: 'gcash' }]);
    return { status: 200, ok: true, json: async () => ({ success: true, redirect_url: 'https://pay.test' }) };
  };
  await context.form.submit({ preventDefault() {} });
  assert.deepStrictEqual([context.window.location.href, payError.textContent, button.disabled], ['https://pay.test', '', true]);
});

test('user-listings: relisting uses the starting bid that was just saved', async () => {
  const relistButton = {
    ...element(), dataset: { itemId: '7', itemName: 'AK-47', startingBid: '100' },
    setAttribute(name, value) { if (name === 'data-starting-bid') this.dataset.startingBid = String(value); },
  };
  const price = element();
  const card = { querySelector: (selector) => ({ '.listing-price': price, '.open-relist-modal': relistButton })[selector] };
  const form = { ...element(), querySelector: () => ({ disabled: false }), closest: () => card };
  const relistForm = { elements: { item_id: {}, starting_bid: {}, end_time: {} } };
  const context = vm.createContext({
    relistForm, relistModal: { showModal() {} }, showResult() {}, send: async () => ({ data: { starting_bid: 4321 } }),
    document: { getElementById: element, querySelectorAll: (selector) => ({ '.price-form': [form], '.open-relist-modal': [relistButton] })[selector] },
  });
  const source = view('components/user-listings').replaceAll('{{ $field }}', 'starting_bid').replace(/{{ now.*?}}/, '0');
  for (const selector of ['.price-form', '.open-relist-modal']) {
    vm.runInContext(`${block(source, `document.querySelectorAll('${selector}')`)}));`, context);
  }

  await form.submit({ preventDefault() {} });
  relistButton.click();
  assert.strictEqual(price.textContent, '4,321');
  assert.strictEqual(relistForm.action, '/user/auction/relist/7');
  assert.strictEqual(relistForm.elements.item_id.value, '7');
  assert.strictEqual(relistForm.elements.starting_bid.value, '4321');
});

// --- DASHBOARD SEARCH: the real code, with a fake $.get, DOM and timers ---
function searchPage() {
  const card = (name) => ({ name, style: {}, querySelector: () => ({ textContent: name }) });
  const sections = Object.entries({ listed: ['AK-47 Redline', 'Dragon Hook'], auction: ['Dragon Lore', 'Karambit'] })
    .map(([id, names]) => {
      const section = { id, active: id === 'listed', cards: names.map(card), querySelectorAll: () => section.cards };
      section.classList = { toggle: (_, on) => { section.active = on; } };
      return section;
    });
  const active = () => sections.find((section) => section.active);
  const cards = (selector) => (selector.includes('.active') ? active().cards : sections.flatMap((section) => section.cards));
  const $ = (target) => (typeof target === 'string' ? {
    show: () => cards(target).forEach((item) => { item.style.display = 'block'; }),
    each: (run) => cards(target).forEach((item) => run.call(item)),
  } : {
    find: () => ({ text: () => target.name }),
    toggle: (on) => { target.style.display = on ? 'block' : 'none'; },
  });
  const requests = [];
  $.get = (url, data, done) => {
    const request = { url, query: data.query, done, fail(handler) { request.error = handler; return request; } };
    requests.push(request);
    return request;
  };
  const timers = new Map();
  let timer = 0;
  const searchBox = { ...element(), value: '', contains: () => false };
  const searchResults = { ...element(), contains: () => false };
  const location = { hash: '' };
  const context = vm.createContext({
    $, location, console, window: { addEventListener() {} },
    setTimeout: (run) => { timers.set(++timer, run); return timer; },
    clearTimeout: (id) => timers.delete(id),
    document: {
      getElementById: (id) => ({ searchBox, searchResults })[id],
      querySelector: active,
      querySelectorAll: (selector) => (selector === '.listing-section' ? sections : []),
      addEventListener(event, handler) { this[event] = handler; },
    },
  });
  const source = view('user/dashboard');
  const between = (from, to) => source.slice(source.indexOf(from), source.indexOf(to, source.indexOf(from)));
  vm.runInContext(helper + between('// Search functionality', '// Filter Modal functions').replace(/\}\);\s*$/, '')
    + between('// Helper functions', '</script>'), context);

  const wait = () => { const due = [...timers.values()]; timers.clear(); due.forEach((run) => run()); };
  const type = (value) => { searchBox.value = value; searchBox.input.call(searchBox); };
  return {
    requests, searchBox, searchResults, location, wait, type,
    search(value) { type(value); wait(); return requests.at(-1); },
    lines: () => [...searchResults.innerHTML.matchAll(/<(?:div|button)[^>]*>(.*?)<\/(?:div|button)>/gs)].map(([, html]) => decode(html.replace(/<[^>]*>/g, '')).replace(/\s+/g, ' ').trim()),
    shown: () => sections.flatMap((section) => section.cards).filter((item) => item.style.display !== 'none').map((item) => item.name),
    open: () => searchResults.style.display === 'block',
    clickOutside: () => context.document.click({ target: {} }),
    // Clicks a child of the nth row
    pick(n) {
      const [tag] = [...searchResults.innerHTML.matchAll(/<(?:div|button)[^>]*>/g)][n];
      const name = tag.match(/data-name="([^"]*)"/)?.[1];
      const row = { dataset: { name: name && decode(name), type: tag.match(/data-type="([^"]*)"/)?.[1] } };
      searchResults.click({ target: { closest: (selector) => (selector.includes('[data-name]') && name === undefined ? null : row) } });
    },
  };
}

const found = (name, type = 'market') => ({ name, type });
const ALL = ['AK-47 Redline', 'Dragon Hook', 'Dragon Lore', 'Karambit'];

test('search: the dropdown lists what the service returns', () => {
  const page = searchPage();
  const request = page.search(' dragon ');
  assert.strictEqual(request.url, 'http://127.0.0.1:8001/search-ai');
  assert.strictEqual(request.query, 'dragon');
  assert.deepStrictEqual(page.lines(), ['Searching...']);
  assert.ok(page.open());
  request.done({ success: true, results: [found('Dragon Lore', 'auction'), found('Dragon Hook'), found('Not on this page')] });
  assert.deepStrictEqual(page.lines(), ['Dragon Lore Auction', 'Dragon Hook Market', 'Not on this page Market']);
  assert.strictEqual(page.searchResults.innerHTML.match(/<button type="button"/g).length, 3); // reachable with the keyboard
});

test('search: item names are escaped', () => {
  assertSafe('search row', (value) => {
    const page = searchPage();
    page.search('dragon').done({ success: true, results: [found(value)] });
    return page.searchResults.innerHTML;
  });
});

test('search: cards are filtered by name at once, then by the matches in the active section', () => {
  const page = searchPage();
  const request = page.search('dragon');
  assert.deepStrictEqual(page.shown(), ['Dragon Hook', 'Dragon Lore', 'Karambit']);
  request.done({ success: true, results: [found('ak-47')] });
  assert.deepStrictEqual(page.shown(), ['AK-47 Redline', 'Dragon Lore', 'Karambit']);
  page.type('d');
  assert.deepStrictEqual(page.shown(), ALL);
  assert.ok(!page.open());
});

test('search: no match, a failed request and success:false', () => {
  const page = searchPage();
  page.search('dragon').done({ success: true, results: [] });
  assert.deepStrictEqual(page.lines(), ['No results found']);
  assert.deepStrictEqual(page.shown(), ['Dragon Lore', 'Karambit']);
  for (const answer of [(request) => request.error({}), (request) => request.done({ success: false, error: 'secret' })]) {
    const request = page.search('hook');
    answer(request);
    assert.deepStrictEqual(page.lines(), ['Search is unavailable right now']);
    assert.deepStrictEqual(page.shown(), ALL);
  }
});

test('search: late answers are ignored and do not reopen the dropdown', () => {
  const page = searchPage();
  const old = page.search('dragon');
  const current = page.search('hook');
  current.done({ success: true, results: [found('Dragon Hook')] });
  for (const late of [() => old.done({ success: true, results: [] }), () => old.done({ success: false }), () => old.error({})]) {
    late();
    assert.deepStrictEqual(page.lines(), ['Dragon Hook Market']);
    assert.deepStrictEqual(page.shown(), ['Dragon Hook', 'Dragon Lore', 'Karambit']);
  }
  const waiting = page.search('karam');
  page.clickOutside();
  waiting.done({ success: true, results: [found('Karambit', 'auction')] });
  assert.ok(!page.open());
  const cleared = page.search('dragon');
  page.type('');
  cleared.done({ success: true, results: [] });
  assert.deepStrictEqual(page.shown(), ALL);
});

test('search: picking an item opens its section and filters by name', () => {
  const page = searchPage();
  page.search('dragon').done({ success: true, results: [found('Dragon Lore', 'auction'), found('Dragon Hook')] });
  page.type('dragon l'); // a timer is now pending
  page.pick(0);
  page.wait();
  assert.strictEqual(page.requests.length, 1);
  assert.strictEqual(page.searchBox.value, 'Dragon Lore');
  assert.strictEqual(page.location.hash, '#auction');
  assert.deepStrictEqual(page.shown(), ['Dragon Hook', 'Dragon Lore']); // Dragon Hook: the other section keeps its filter
  assert.ok(!page.open());
  page.pick(1);
  assert.strictEqual(page.location.hash, '#listed');
  assert.deepStrictEqual(page.shown(), ['Dragon Hook', 'Dragon Lore']);
});

test('search: clicking a message does nothing', () => {
  const page = searchPage();
  const request = page.search('dragon');
  for (const answer of [() => {}, () => request.done({ success: true, results: [] }), () => request.error({})]) {
    answer();
    page.pick(0);
    assert.strictEqual(page.searchBox.value, 'dragon');
    assert.strictEqual(page.location.hash, '');
    assert.ok(page.open());
  }
});

// --- OTHER PAGES: only the expression that builds the HTML runs ---
const user = (v) => ({ id: 1, username: v, email: v, steam_id: v });
const report = (v) => ({ isUserReport: true, report: { id: 1, type: v, user: user(v), reportedUser: user(v), created_at: 0 } });
const expressions = [
  // file, the code before the expression, its variables, how often it occurs
  ['user/message', 'div.innerHTML = ', (v) => ({ msg: v, message: v, senderUsername: v, sentAt: '', receivedAt: '' }), 2],
  ['user/message', 'div.innerHTML = ', (v) => ({ msg: v, message: 'x', senderUsername: null, recipient: { username: v }, sentAt: '', receivedAt: '' }), 2],
  ['user/view-auction', 'div.innerHTML = ', (v) => ({ msg: v, row: { username: v }, rankClass: '', rankIcon: '', bidValue: '' }), 2],
  ['user/view-auction', 'wrapper.innerHTML = ', (v) => ({ username: v, bidDisplay: '', time: '', formatTime: String }), 1],
  ['admin/account-manage', 'odalUserInfo.innerHTML = ', (v) => ({ user: user(v) }), 2],
  ['admin/account-manage', 'reverseBanCheckboxes.innerHTML += ', (v) => ({ mute: { reason: v }, trade: { reason: v } }), 4],
  ['admin/view-reports', 'ModalUserInfo.innerHTML = ', report, 2],
  ['admin/gamestuff-inventory', 'emptyState.innerHTML = ', (v) => ({ searchTerm: v }), 1],
  ['guest/dashboard', 'searchResults.innerHTML = ', (v) => ({ query: v }), 2],
];
for (const [name, before, scope, count] of expressions) {
  test(`${name}: ${before.trim()}`, () => {
    const found = view(name).split(before).slice(1).map((code) => code.match(/^`[^`]*`|^[^\n]*?(?=;\n)/)[0]);
    assert.strictEqual(found.length, count);
    const run = (code, value) => vm.runInNewContext(`${helper};(${code})`, scope(value));
    const dynamic = found.filter((code) => run(code, 'plain').includes('plain'));
    assert.ok(dynamic.length);
    for (const code of dynamic) assertSafe(`${name} ${code}`, (value) => run(code, value));
  });
}
