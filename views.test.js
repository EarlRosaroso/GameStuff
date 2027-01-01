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
    for (const [, href] of html.matchAll(/href="([^"]*)"/g)) assert.match(href, /^(\/(user|auction|auction-item|market\/history|market-listings|cashout\/history)\b[^?]*|(\/admin)?\/reports|\/admin\/cashouts|#|{{.*}})$/, name);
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
    addEventListener(event, handler) { // all listeners run, in the order they were added
      const first = this[event];
      this[event] = first ? function (e) { first.call(this, e); handler.call(this, e); } : handler;
    },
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
  'report_id', 'reporter_id', 'reporter_name', 'report_type', 'report_link', 'listing',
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
      'auction_end', 'auction_end_seller', 'auction_purchase', 'auction_cancelled', 'listing_taken_down', 'user_report', 'report_closed', 'cashout', 'cashout_request', 'system', 'something_else'];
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
      { type: 'user_report', report_link: 'javascript:alert(1)', created_at: 'x' },
      { type: 'report_closed', message: 'closed', created_at: 'x' },
      { type: 'cashout', message: 'approved', created_at: 'x' },
      { type: 'cashout_request', message: 'asked', created_at: 'x' },
      { type: 'auction_cancelled', item_id: 5, message: 'x', created_at: 'x' },
      { type: 'listing_taken_down', listing: 'auction', message: 'x', created_at: 'x' },
      { type: 'listing_taken_down', listing: 'market', message: 'x', created_at: 'x' },
    ]);
    assert.deepStrictEqual(list.children.map((item) => item.innerHTML.match(/href="(.*?)"/)[1]),
      ['/user/7/message', '/auction/5/receive', '/auction-item/730/1/2/3', '/admin/reports', '/reports', '/cashout/history', '/admin/cashouts',
        '/auction/5', '/user/auction-listings', '/market-listings']);
  });
}

test('components/header-script: mark all as read', async () => {
  for (const ok of [true, false]) {
    const button = { ...element(), innerHTML: 'Mark all as read', disabled: false };
    const count = { ...part(), textContent: '3' };
    const list = element();
    const [sent, later] = [[], []];
    const context = {
      console: { log() {}, error() {} }, setTimeout: (run) => later.push(run),
      document: { getElementById: (id) => ({ markAllRead: button, 'notif-count': count })[id], querySelector: () => list },
      fetch: async (url, { method }) => { sent.push([method, url, button.innerHTML, button.disabled]); return { ok, status: 500, json: async () => ({}) }; },
    };
    vm.runInNewContext(block(view('components/header-script'), 'async function markAllNotificationsAsRead()'), context);
    await context.markAllNotificationsAsRead();
    assert.deepStrictEqual(sent, [['POST', '/api/notifications/mark-all-read', 'Marking...', true]]);
    assert.deepStrictEqual([button.innerHTML, count.textContent, count.classList.contains('hidden'), list.innerHTML.includes('marked as read')],
      ok ? ['All marked read!', '0', true, true] : ['Failed!', '3', false, false]);
    later.forEach((run) => run());
    assert.deepStrictEqual([button.innerHTML, button.disabled], ['Mark all as read', ok]); // after a failure it can be tried again
  }
});

test('admin/dashboard: a new report or cash-out request reloads the bell, and the page works without the chat server', () => {
  let loads = 0;
  let receive;
  const run = (window) => vm.runInNewContext(scripts('admin/dashboard')[0], {
    window, loadNotifications: () => { loads++; }, connectChat: () => ({ on: (event, handler) => { receive = [event, handler]; } }),
  });
  run({});
  assert.strictEqual(receive, undefined);
  run({ io() {} });
  assert.strictEqual(receive[0], 'notification:new');
  for (const type of ['message', 'user_report', 'cashout_request']) receive[1]({ type });
  assert.strictEqual(loads, 2);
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

// --- SIGN-IN PAGES: whole scripts run, in the order of the page, with a fake DOM and clock ---
const scripts = (name) => [...view(name).matchAll(/<script(?: src="{{ asset\('(.*?)'\) }}")?>(.*?)<\/script>/gs)]
  .map(([, file, code]) => (file ? read(`public/${file}`) : code.replace(/{{ route\('(.*?)'\) }}/g, '/$1').replace('@json($seller->id)', '7').replace(/@if .*?@endif/gs, '')));

function field(id, pattern) {
  return {
    ...element(), id, value: '', dataset: { error: `Wrong ${id}` }, attributes: {}, validationMessage: '',
    get validity() { return { customError: this.validationMessage !== '', valid: !this.validationMessage && pattern.test(this.value) }; },
    setCustomValidity(message) { this.validationMessage = message; },
    setAttribute(name, value) { this.attributes[name] = value; },
    focus() { this.focused = true; },
  };
}

function fakeForm(inputs, button) {
  const form = {
    ...element(), sent: 0, elements: Object.fromEntries(inputs.map((input) => [input.id, input])),
    querySelector: (selector) => (selector === '[aria-invalid=true]' ? inputs.find((input) => input.attributes['aria-invalid'] === 'true') : button),
    querySelectorAll: () => inputs.filter((input) => !input.disabled),
    requestSubmit(submitter = null) {
      let defaultPrevented = false;
      form.submit({ submitter, get defaultPrevented() { return defaultPrevented; }, preventDefault() { defaultPrevented = true; } });
      if (!defaultPrevented) form.sent++;
    },
  };
  return form;
}

// fields: the pattern of each field by its id. ids: the other elements that the test looks at. more: other elements by selector
function signInPage(sources = [read('public/js/sign-in.js')], fields = { code: /^\d{6}$/, password: /./ }, ids = {}, more = {}) {
  const inputs = Object.entries(fields).map(([id, pattern]) => field(id, pattern));
  const button = { disabled: false, textContent: 'Verify', dataset: { busy: 'Verifying...' } };
  const reveal = { ...element(), textContent: 'Show', dataset: { reveals: 'password' } };
  const form = fakeForm(inputs, button);
  const elements = { registerForm: form, reportForm: form, ...Object.fromEntries(inputs.map((input) => [input.id, Object.assign(input, { form })])), ...ids };
  const main = element();
  const timers = [];
  const context = vm.createContext({
    now: 0, window: element(), setTimeout: (run, _, ...args) => timers.push(() => run(...args)), localStorage: { getItem: () => null },
    document: {
      querySelector: () => main,
      getElementById: (id) => (elements[id] ??= element()),
      querySelectorAll: (selector) => ({ '[data-error]': inputs, '[data-reveals]': [reveal], 'main form': [form], ...more })[selector],
    },
  });
  vm.runInContext('Date.now = () => now', context);
  sources.forEach((source) => vm.runInContext(source, context));
  return {
    context, ...elements, button, reveal, form, main, timers,
    message: (id) => elements[`${id}Error`].textContent,
    type(value, input = elements.code) { input.value = value; input.input(); },
  };
}

test('sign-in: a wrong field shows its message until it is right', () => {
  const { code, password, button, form, message, type } = signInPage();
  code.blur();
  assert.deepStrictEqual([message('code'), code.attributes['aria-invalid']], ['Wrong code', 'true']);
  type('12345');
  assert.strictEqual(message('code'), 'Wrong code');

  code.focused = false;
  form.requestSubmit(button);
  assert.deepStrictEqual([form.sent, button.disabled, code.focused, password.focused], [0, false, true, undefined]); // the first wrong field
  assert.strictEqual(message('password'), 'Wrong password');

  type('123456');
  assert.deepStrictEqual([message('code'), code.attributes['aria-invalid']], ['', 'false']);
  password.setCustomValidity('Passwords do not match');
  password.blur();
  assert.strictEqual(message('password'), 'Passwords do not match');
});

test('sign-in: the code keeps only digits and is sent once, on the 6th', () => {
  const { context, password, code, button, form, type } = signInPage();
  password.value = 'x';
  type('12 3a45');
  assert.deepStrictEqual([code.value, form.sent], ['12345', 0]);
  type('123456');
  assert.deepStrictEqual([form.sent, button.disabled, button.textContent], [1, true, 'Verifying...']);
  type('123457');
  form.requestSubmit(button);
  assert.strictEqual(form.sent, 1);

  context.window.pageshow({ persisted: false });
  assert.strictEqual(button.disabled, true);
  context.window.pageshow({ persisted: true }); // the Back button
  assert.deepStrictEqual([button.disabled, button.textContent], [false, 'Verify']);
  form.requestSubmit(button);
  assert.strictEqual(form.sent, 2);
});

test('sign-in: show password, and clicks that keep the focus', () => {
  const { password, reveal, main } = signInPage();
  password.type = 'password';
  reveal.click();
  assert.deepStrictEqual([password.type, reveal.textContent], ['text', 'Hide']);
  reveal.click();
  assert.deepStrictEqual([password.type, reveal.textContent], ['password', 'Show']);

  for (const found of [{}, null]) {
    let prevented = false;
    main.mousedown({ target: { closest: () => found }, preventDefault() { prevented = true; } });
    assert.strictEqual(prevented, found !== null);
  }
});

test('sign-in: the resend countdown follows the clock', () => {
  const { context, timers } = signInPage();
  context.button = {};
  vm.runInContext('waitToResend(button, 60000)', context);
  assert.deepStrictEqual({ ...context.button }, { disabled: true, textContent: 'Resend in 60s' });
  context.now = 45000; // a tab in the background gets few timers
  timers.shift()();
  assert.strictEqual(context.button.textContent, 'Resend in 15s');
  context.now = 60000;
  timers.shift()();
  assert.deepStrictEqual({ ...context.button }, { disabled: false, textContent: 'Resend code' });
  assert.strictEqual(timers.length, 0);
});

test('auth/2fa-verify: resending a code', async () => {
  const { context } = signInPage();
  const text = () => ({ set innerHTML(html) { throw new Error(`HTML written: ${html}`); } });
  const [button, status, problem, stored] = [{}, text(), text(), {}];
  Object.assign(context, {
    resendButton: button, resendStatus: status, resendError: problem, verifyForm: { elements: { _token: { value: 'token' } } },
    localStorage: { getItem: (key) => stored[key] ?? null, setItem: (key, value) => { stored[key] = String(value); } }, console: { error() {} },
  });
  context.lastResend = 0;
  const source = view('auth/2fa-verify').replace("{{ route('2fa.resend') }}", '/2fa/resend');
  vm.runInContext(block(source, 'function continueCountdown') + block(source, 'async function resendCode'), context);
  context.now = 1000000;

  const answer = (json) => async () => ({ json });
  const failed = 'Failed to resend code. Please try again.';
  for (const [fetch, message] of [
    ...HOSTILE.map((text) => [answer(async () => ({ success: false, message: text })), text]),
    [answer(async () => ({ message: 'CSRF token mismatch.' })), failed],
    [answer(async () => JSON.parse('<html>')), failed],
    [async () => { throw new TypeError('offline'); }, failed],
  ]) {
    context.fetch = fetch;
    const done = context.resendCode();
    assert.deepStrictEqual([button.disabled, problem.textContent], [true, '']);
    await done;
    assert.deepStrictEqual([problem.textContent, status.textContent, stored], [message, '', {}]);
    assert.deepStrictEqual({ ...button }, { disabled: false, textContent: 'Resend code' }); // can be tried again
  }

  context.fetch = async (url, { method, headers, body }) => {
    assert.deepStrictEqual([url, method, headers['X-CSRF-TOKEN'], body], ['/2fa/resend', 'POST', 'token', undefined]);
    return { json: async () => ({ success: true, message: 'sent' }) };
  };
  await context.resendCode();
  assert.deepStrictEqual([problem.textContent, status.textContent, stored], ['', 'New verification code sent!', { '2fa_last_resend': '1000000' }]);
  assert.deepStrictEqual({ ...button }, { disabled: true, textContent: 'Resend in 60s' });

  context.now += 20000; // a reload continues the countdown
  context.continueCountdown();
  assert.strictEqual(button.textContent, 'Resend in 40s');
});

for (const [name, storage] of [['blocks storage', () => { throw new Error('blocked'); }],
  ['has no room left', () => ({ getItem: () => null, setItem() { throw new Error('full'); } })]]) test(`auth/2fa-verify: works when the browser ${name}`, async () => {
  const { context } = signInPage([], { code: /^\d{6}$/, recovery_code: /\S/ }, { verifyForm: { elements: { _token: { value: 'token' } } } });
  Object.defineProperty(context, 'localStorage', { get: storage });
  Object.assign(context, { now: 1000000, console: { error() {} }, fetch: async () => ({ json: async () => ({ success: true }) }) });
  scripts('auth/2fa-verify').forEach((source) => vm.runInContext(source, context));
  const get = context.document.getElementById;

  assert.strictEqual(typeof get('backToLogin').click, 'function'); // the script ran to its end
  assert.strictEqual(get('resendButton').disabled, false);
  await get('resendButton').click();
  assert.deepStrictEqual([get('resendStatus').textContent, get('resendError').textContent], ['New verification code sent!', '']);
  assert.deepStrictEqual([get('resendButton').disabled, get('resendButton').textContent], [true, 'Resend in 60s']);
});

test('auth/2fa-verify: only the visible field is enabled', () => {
  const groups = { 'code-group': { hidden: false }, 'recovery-group': { hidden: true } };
  const page = signInPage(scripts('auth/2fa-verify'), { code: /^\d{6}$/, recovery_code: /\S/ }, groups);
  const { code, recovery_code: recovery, recoveryToggle, message } = page;
  const assertVisible = (shown, hidden, label) => {
    assert.deepStrictEqual([shown, hidden].map((input) => input.disabled), [false, true]);
    assert.deepStrictEqual([groups['code-group'].hidden, groups['recovery-group'].hidden], [shown !== code, shown !== recovery]);
    assert.deepStrictEqual([shown.focused, recoveryToggle.textContent, message(shown.id)], [true, label, '']);
    shown.focused = false;
  };

  assertVisible(code, recovery, 'Use a recovery code');
  code.blur(); // its message is gone when the field comes back
  recoveryToggle.click();
  assertVisible(recovery, code, 'Use the emailed code');
  recoveryToggle.click();
  assertVisible(code, recovery, 'Use a recovery code');
});

test('auth/verify-account-change: a new code can be requested after 60 seconds', () => {
  const { resendButton } = signInPage(scripts('auth/verify-account-change'), { code: /^\d{6}$/ }, { resendButton: {} });
  assert.deepStrictEqual({ ...resendButton }, { disabled: true, textContent: 'Resend in 60s' });
});

function registerPage() {
  const classes = new Set(['hidden']);
  const classList = { add: (name) => classes.add(name), remove: (name) => classes.delete(name) };
  const page = signInPage(scripts('auth/register'), { password: /./, password_confirmation: /./ }, {
    agreeButton: { classList, disabled: false, textContent: 'I agree', dataset: { busy: 'Creating account...' } },
    termsText: { ...element(), scrollTop: 0, clientHeight: 300, scrollHeight: 900 },
    strengthText: element(),
    termsModal: { opened: 0, showModal() { this.opened++; } },
  });
  return { ...page, confirmation: page.password_confirmation, agreeHidden: () => classes.has('hidden') };
}

test('auth/register: the passwords must match', () => {
  const { password, confirmation, button, form, termsModal, message, type } = registerPage();
  type('secret12', password);
  type('secret1', confirmation);
  form.requestSubmit(button);
  assert.deepStrictEqual([form.sent, termsModal.opened, confirmation.focused], [0, 0, true]);
  assert.strictEqual(message('password_confirmation'), 'Passwords do not match');
  type('secret12', confirmation);
  assert.strictEqual(message('password_confirmation'), '');
  form.requestSubmit(button);
  assert.strictEqual(termsModal.opened, 1);

  type('secret123', password); // changed after the confirmation
  assert.strictEqual(message('password_confirmation'), 'Passwords do not match');
});

test('auth/register: the terms must be read to the end before the form is sent, once', () => {
  const { password, confirmation, button, form, termsText, termsModal, agreeButton, agreeHidden, strengthText, type } = registerPage();
  type('secret12', password);
  type('secret12', confirmation);
  form.requestSubmit(button);
  assert.deepStrictEqual([form.sent, termsModal.opened, agreeHidden()], [0, 1, true]);
  assert.deepStrictEqual([button.disabled, button.textContent], [false, 'Verify']); // not marked as sent
  termsText.scrollTop = 595;
  termsText.scroll();
  assert.strictEqual(agreeHidden(), false);

  form.requestSubmit(button); // opened again: from the top
  assert.deepStrictEqual([termsText.scrollTop, agreeHidden()], [0, true]);
  termsText.clientHeight = 900; // everything fits, so there is nothing to scroll
  form.requestSubmit(button);
  assert.strictEqual(agreeHidden(), false);

  form.requestSubmit(agreeButton);
  form.requestSubmit(agreeButton);
  assert.deepStrictEqual([form.sent, agreeButton.disabled, agreeButton.textContent], [1, true, 'Creating account...']);

  for (const [value, text] of [['', 'Weak'], ['abcdefgh', 'Weak'], ['Abcdefgh', 'Fair'], ['Abcdefg1', 'Good'], ['Abcdef1!', 'Strong'], ['aB1!', 'Good']]) {
    type(value, password);
    assert.strictEqual(strengthText.textContent, `${text} password`);
  }
});

test('2fa-setup: sending, resending and the countdown', async () => {
  const text = () => ({ set innerHTML(html) { throw new Error(`HTML written: ${html}`); } });
  const [sendButton, startButton, email] = [{ textContent: 'Send' }, field('startButton'), field('email', /^\S+@\S+$/)];
  const emailForm = fakeForm([email], sendButton);
  const page = signInPage(scripts('user/profile/2fa-setup'), { code: /^\d{6}$/ },
    { sendButton, startButton, email, emailForm, targetEmail: text(), sendError: text(), resendError: text() }, { 'main form': [emailForm] });
  const { context, code, sendError, resendError, targetEmail, timers } = page;
  const get = context.document.getElementById;
  const resendButton = get('resendButton');
  resendButton.textContent = 'Resend code';
  const settled = () => new Promise(setImmediate);
  const shown = () => [1, 2, 3].filter((step) => !get(`step${step}`).hidden);
  const requests = [];
  const answer = (json) => async (url, { method, headers, body }) => {
    assert.deepStrictEqual([method, headers.Accept, body.form], ['POST', 'application/json', emailForm]); // the form holds the token and the email
    requests.push(url);
    return { json };
  };
  Object.assign(context, { now: 1000000, console: { error() {} }, FormData: class { constructor(form) { this.form = form; } } });

  context.showStep(2);
  assert.deepStrictEqual([shown(), get('stepText').textContent, email.focused], [[2], 'Step 2 of 3', true]);
  emailForm.requestSubmit(); // Enter in an empty field
  assert.deepStrictEqual([requests, emailForm.sent, page.message('email')], [[], 0, 'Wrong email']);

  email.value = ' Me@Example.com ';
  const failed = 'Failed to send verification code. Please try again.';
  const refused = [
    ...HOSTILE.map((message) => [answer(async () => ({ success: false, message })), message]),
    [answer(async () => ({ message: 'CSRF token mismatch.' })), failed],
    [answer(async () => JSON.parse('<html>')), failed],
    [async () => { throw new TypeError('offline'); }, failed],
  ];
  for (const [submit, button, problem, label] of [[() => emailForm.requestSubmit(), sendButton, sendError, 'Send'], [() => resendButton.click(), resendButton, resendError, 'Resend code']]) {
    for (const [fetch, message] of refused) {
      context.fetch = fetch;
      submit();
      assert.deepStrictEqual([button.disabled, button.textContent, problem.textContent], [true, 'Sending...', '']);
      await settled();
      assert.deepStrictEqual([problem.textContent, button.disabled, button.textContent, shown()], [message, false, label, [2]]);
    }
  }

  requests.length = 0;
  context.fetch = answer(async () => ({ success: true, email: HOSTILE[0] }));
  emailForm.requestSubmit();
  await settled();
  assert.deepStrictEqual([requests, emailForm.sent, email.value], [['/two-factor.send-code'], 0, 'me@example.com']); // once, and not by the browser
  assert.deepStrictEqual([shown(), code.focused, targetEmail.textContent], [[3], true, HOSTILE[0]]);
  assert.deepStrictEqual([sendButton.disabled, resendButton.disabled, resendButton.textContent], [false, true, 'Resend in 60s']);

  context.now += 20000; // back, and sent again: both countdowns show the new end
  emailForm.requestSubmit();
  await settled();
  context.now += 45000;
  timers.splice(0).forEach((run) => {
    run();
    assert.deepStrictEqual([resendButton.disabled, resendButton.textContent], [true, 'Resend in 15s']);
  });
  context.now += 15000;
  timers.splice(0).forEach((run) => run());
  assert.deepStrictEqual([resendButton.disabled, timers.length], [false, 0]);

  await resendButton.click();
  assert.deepStrictEqual([requests.at(-1), get('resendStatus').textContent, resendButton.textContent], ['/two-factor.resend-code', 'New verification code sent!', 'Resend in 60s']);
});

test('profile: the picture check, the preview and Cancel', () => {
  const picture = { ...field('profile_picture', /./), accept: 'image/jpeg,image/png,image/gif' };
  const { context, picturePreview, cancelStatus, editProfileForm, message } = signInPage(scripts('user/profile/profile'), {},
    { profile_picture: picture, picturePreview: { hidden: true }, cancelStatus: element(), editProfileForm: element() });
  context.URL = { createObjectURL: (file) => `blob:${file.type}` };
  const choose = (type, size = 5 * 1024 * 1024) => {
    Object.assign(picture, { value: 'x', files: type ? [{ type, size }] : [] });
    picture.change();
    return [message('profile_picture'), picture.value, picturePreview.hidden];
  };
  assert.deepStrictEqual(choose('image/png'), ['', 'x', false]);
  assert.strictEqual(picturePreview.src, 'blob:image/png');
  assert.deepStrictEqual(choose('image/png', 5 * 1024 * 1024 + 1), ['File size must be less than 5MB', '', true]);
  assert.deepStrictEqual(choose('image/svg+xml'), ['Please select a valid image file (JPG, PNG, GIF)', '', true]);
  editProfileForm.reset();
  assert.deepStrictEqual([message('profile_picture'), cancelStatus.textContent], ['', 'Changes cancelled. Form has been reset to original values.']);
  choose('image/gif');
  editProfileForm.reset();
  assert.strictEqual(picturePreview.hidden, true);
  assert.deepStrictEqual(choose(null), ['', 'x', true]); // the choice was cancelled
});

function reportPage() {
  const dialog = { ...element(), dataset: { next: '/reports' }, shown: 0 };
  const page = signInPage(scripts('components/report-form'), { type: /./, description: /./, image: /^/ }, { reportSent: dialog });
  const { context, form, image } = page;
  dialog.showModal = () => { dialog.shown++; image.blur(); }; // it takes the focus
  image.accept = 'image/jpeg,image/png,image/gif';
  form.action = '/reports';
  const clear = form.reset;
  form.reset = () => { for (const input of Object.values(form.elements)) input.value = ''; clear(); };
  Object.assign(context, { console: { error() {} }, location: {}, FormData: function (from) { this.from = from; } });
  const choose = (type, size = 2 * 1024 * 1024) => {
    Object.assign(image, { value: type ? 'x' : '', files: type ? [{ type, size }] : [] });
    image.input();
    image.change();
    image.blur();
    return page.message('image');
  };
  return {
    ...page, dialog, choose, requests: [],
    errors: () => ['type', 'description', 'image'].map(page.message),
    fill() { page.type('bugs', form.elements.type); page.type('It broke', form.elements.description); choose('image/png'); },
    async send(reply) {
      context.fetch = async (url, options) => { this.requests.push([url, options]); const [status, body] = reply(); return { status, ok: status < 300, json: async () => JSON.parse(body) }; };
      form.requestSubmit();
      const busy = [page.button.disabled, page.button.textContent];
      await new Promise(setImmediate);
      assert.deepStrictEqual([page.button.disabled, page.button.textContent, form.sent], [false, 'Verify', 0]);
      return busy;
    },
  };
}

test('report: every field is checked before sending, and Reset clears the messages', async () => {
  const page = reportPage();
  const { form, type, choose, errors, requests } = page;
  const { type: kind, description, image } = form.elements;
  assert.deepStrictEqual(await page.send(), [false, 'Verify']);
  assert.deepStrictEqual([errors(), kind.focused, description.focused], [['Wrong type', 'Wrong description', ''], true, undefined]);

  page.fill();
  type('  \n', description);
  await page.send();
  assert.deepStrictEqual([errors(), description.focused], [['', 'Wrong description', ''], true]);
  type('x', description);
  assert.deepStrictEqual(errors(), ['', '', '']);

  assert.strictEqual(choose('image/svg+xml'), 'Please select a JPG, PNG or GIF image');
  await page.send();
  assert.ok(image.focused);
  assert.strictEqual(choose('image/png', 2 * 1024 * 1024 + 1), 'The image is larger than 2 MB. Please select a smaller one');
  assert.strictEqual(choose(null), '');
  assert.strictEqual(choose('image/gif'), '');
  assert.deepStrictEqual(requests, []);

  choose('text/plain');
  form.reset();
  assert.deepStrictEqual([errors(), image.validationMessage], [['', '', ''], '']);
});

test('report: sending, also when it fails', async () => {
  const page = reportPage();
  const { form, dialog, context, errors } = page;
  const get = context.document.getElementById;
  page.fill();
  page.choose(null); // the image is optional
  const failures = [
    [() => [419, '{"message":"CSRF token mismatch."}'], 'Your session has expired. Copy your text, reload the page and try again.'],
    [() => [500, '<html>'], 'Please try again.'],
    [() => [200, '<html>'], 'Please try again.'],
    [() => { throw new TypeError('offline'); }, 'Network error. Please try again.'],
    [() => [422, JSON.stringify({ errors: { reported_user_id: [HOSTILE[0]] } })], HOSTILE[0]],
  ];
  for (const [reply, problem] of failures) {
    assert.deepStrictEqual(await page.send(reply), [true, 'Sending...']);
    assert.deepStrictEqual([get('reportError').textContent, form.elements.description.value], [`Your report was not sent. ${problem}`, 'It broke']);
  }
  await page.send(() => [422, JSON.stringify({ errors: { description: [HOSTILE[0]], image: ['Too big.', 'x'] } })]);
  assert.deepStrictEqual([errors(), get('descriptionError').innerHTML, get('reportError').textContent], [['', HOSTILE[0], 'Too big.'], '', '']);
  assert.deepStrictEqual([form.elements.description.focused, form.elements.image.focused, dialog.shown], [true, undefined, 0]);

  await page.send(() => [200, JSON.stringify({ success: true, message: HOSTILE[0] })]);
  const [url, { method, headers, body }] = page.requests.at(-1);
  assert.deepStrictEqual([url, method, headers['X-Requested-With'], body.from === form], ['/reports', 'POST', 'XMLHttpRequest', true]);
  assert.deepStrictEqual([dialog.shown, get('reportMessage').textContent, get('reportMessage').innerHTML], [1, HOSTILE[0], '']);
  assert.deepStrictEqual([form.elements.description.value, errors()], ['', ['', '', '']]);

  assert.ok(!('href' in context.location));
  dialog.close();
  assert.strictEqual(context.location.href, '/reports');
});

test('seller-rating: a rating is sent once and the new average is shown', async () => {
  const stars = [1, 2].map((rating) => ({ ...element(), dataset: { rating } }));
  const { context } = signInPage(scripts('components/seller-rating'), {}, {}, { '.item-rate-star': stars });
  const get = context.document.getElementById;
  const rate = async (reply) => {
    const requests = [];
    context.fetch = async (url, options) => { requests.push([url, options?.body]); return { json: async () => (options ? reply() : { average_rating: 4.5, total_ratings: 2 }) }; };
    stars[1].click();
    assert.ok(stars.every((star) => star.disabled));
    await new Promise(setImmediate);
    assert.ok(stars.every((star) => !star.disabled));
    return requests;
  };
  context.console = { error() {} };
  assert.strictEqual((await rate(() => JSON.parse('<html>'))).length, 1);
  assert.strictEqual(get('ratingStatus').textContent, 'Error submitting rating.');
  assert.deepStrictEqual(await rate(() => ({ success: true, message: HOSTILE[0] })), [['/user.rate', '{"rating":2,"seller_id":7}'], ['/user/7/average-rating', undefined]]);
  assert.deepStrictEqual([get('ratingStatus').textContent, get('ratingStatus').innerHTML], [HOSTILE[0], '']);
  assert.deepStrictEqual([get('sellerRating').textContent, get('sellerStars').style.width], ['4.5/5 (2 ratings)', '90%']);
});

// --- DASHBOARD SEARCH: the real code, with a fake $.get, DOM and timers ---
// hidden: the names that the market filter hides
function searchPage(hidden = []) {
  const card = (name) => ({ name, style: {}, querySelector: () => ({ textContent: name }) });
  const sections = Object.entries({ listed: ['AK-47 Redline', 'Dragon Hook'], auction: ['Dragon Lore', 'Karambit'] })
    .map(([id, names]) => {
      const section = { id, active: id === 'listed', cards: names.map(card), querySelectorAll: () => section.cards, scrollIntoView() {} };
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
  const tabs = { scrolled: 0, scrollIntoView() { this.scrolled++; } };
  const context = vm.createContext({
    applyMarketFilters: () => sections[0].cards.forEach((item) => { if (hidden.includes(item.name)) item.style.display = 'none'; }), applyAuctionFilters() {},
    $, location, console, window: { addEventListener() {} }, history: { pushState(_, __, hash) { location.hash = hash; } },
    setTimeout: (run) => { timers.set(++timer, run); return timer; },
    clearTimeout: (id) => timers.delete(id),
    document: {
      getElementById: (id) => ({ searchBox, searchResults })[id],
      querySelector: (selector) => (selector === '.nav-row' ? tabs : active()),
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
    requests, searchBox, searchResults, location, tabs, wait, type,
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

test('search: without a search, the filters decide what shows', () => {
  const page = searchPage(['Dragon Hook']);
  page.search('dragon');
  page.type('');
  assert.deepStrictEqual(page.shown(), ['AK-47 Redline', 'Dragon Lore', 'Karambit']);
  page.search('dragon').error({});
  assert.deepStrictEqual(page.shown(), ['AK-47 Redline', 'Dragon Lore', 'Karambit']);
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
  assert.strictEqual(page.tabs.scrolled, 1); // the items are below the auctions and the banners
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

test('guest search: the dropdown opens only when nothing matches', () => {
  const cards = ['Cape of the Hunter', 'AK-47 Redline'].map((name) => ({ style: {}, querySelector: () => ({ textContent: name }) }));
  const searchBox = { ...element(), contains: (target) => target === searchBox };
  const searchResults = { ...element(), contains: (target) => target === searchResults };
  const document = { getElementById: (id) => ({ searchBox, searchResults })[id], querySelectorAll: () => cards, addEventListener(event, handler) { this[event] = handler; } };
  const source = view('guest/dashboard');
  const from = source.indexOf('// Search functionality');
  vm.runInNewContext(source.slice(from, source.indexOf('// Close modals', from)).replace(/\}\);\s*$/, ''), { document, setTimeout: (run) => run(), clearTimeout() {} });
  const search = (value) => {
    searchBox.value = value;
    searchBox.input();
    return [cards.map((card) => card.style.display !== 'none'), searchResults.style.display === 'block'];
  };

  assert.deepStrictEqual(search('cape'), [[true, false], false]);
  assert.deepStrictEqual(search('<img>'), [[false, false], true]);
  assert.strictEqual(searchResults.innerHTML, '<div class="result-item">No items found matching your search</div>');
  assert.deepStrictEqual(search('redline'), [[false, true], false]);
  assert.deepStrictEqual(search(''), [[true, true], false]);

  search('nothing');
  for (const [target, open] of [[searchBox, true], [searchResults, true], [{}, false]]) {
    document.click({ target });
    assert.strictEqual(searchResults.style.display === 'block', open);
  }
});

test('market: a game banner sets the game of the market filter, a second click shows all games', () => {
  const card = (appid, price) => ({ style: {}, getAttribute: (name) => ({ 'data-appid': appid, 'data-price': price })[name] });
  const cards = [card('730', '10'), card('570', '20'), card('730', '30')];
  const banners = ['730', '570'].map((game) => ({ dataset: { game }, setAttribute(_, value) { this.pressed = value; } }));
  const allGames = { classList: { toggle(_, hidden) { allGames.hidden = hidden; } } };
  const title = {};
  const elements = { marketGame: { value: 'all' }, marketPriceRange: { value: '' }, marketSortBy: { value: 'newest' }, allGamesBtn: allGames };
  const context = vm.createContext({
    console: { log() {} }, opened: [], sortMarketItems() {}, closeMarketFilterModal() {}, openSection(hash) { context.opened.push(hash); },
    document: { getElementById: (id) => elements[id], querySelector: () => title, querySelectorAll: (selector) => (selector === '.game-banner' ? banners : cards) },
  });
  const source = view('user/dashboard');
  vm.runInContext(['showGame', 'applyMarketFilters', 'updateMarketFilterResults'].map((name) => block(source, `function ${name}(`)).join('\n'), context);
  const state = () => [cards.map((item) => item.style.display !== 'none'), banners.map((banner) => banner.pressed), allGames.hidden, title.textContent];

  context.showGame('730');
  assert.deepStrictEqual(state(), [[true, false, true], [true, false], false, 'Market items (2 of 3)']);
  context.showGame('570');
  assert.deepStrictEqual(state(), [[false, true, false], [false, true], false, 'Market items (1 of 3)']);
  context.showGame('570');
  assert.deepStrictEqual(state(), [[true, true, true], [false, false], true, 'Market items']);
  elements.marketPriceRange.value = '15-40'; // the banner keeps the other filters
  context.showGame('730');
  assert.deepStrictEqual(state(), [[false, false, true], [true, false], false, 'Market items (1 of 3)']);
  context.showGame('all');
  assert.deepStrictEqual(state()[0], [false, true, true]);
  assert.deepStrictEqual([...new Set(context.opened)], ['#listed']);
});

// --- CHAT AND NOTIFICATIONS: the whole script runs ---
const settle = () => new Promise(setImmediate);
// An element that refuses HTML, with classes that work
function part(...names) {
  const list = new Set(names);
  return {
    ...element(), textContent: '', set innerHTML(html) { throw new Error(`HTML written: ${html}`); },
    classList: { contains: (name) => list.has(name), add: (name) => list.add(name), remove: (name) => list.delete(name), toggle: (name, on) => list[on ? 'add' : 'delete'](name) },
  };
}

function chatPage(olderBtn) {
  const template = (type) => ({ content: { firstElementChild: { cloneNode() {
    const parts = { '.bubble-text': part(), '.timestamp': part(), '.seen-indicator': part() };
    return { ...part(type), type, parts, dataset: {}, querySelector: (selector) => parts[selector] };
  } } } });
  const messages = {
    rows: [], scrollHeight: 500, querySelector: () => null, get lastElementChild() { return this.rows.at(-1); },
    get children() { return this.rows; }, setAttribute() {}, removeAttribute() {}, focus() { this.focused = true; },
    insertBefore(row, next) {
      row.remove = () => this.rows.splice(this.rows.indexOf(row), 1);
      this.rows.splice(next ? this.rows.indexOf(next) : this.rows.length, 0, row);
      return row;
    },
    appendChild(row) { return this.insertBefore(row, null); },
  };
  const page = {
    messages, olderBtn, sentTemplate: template('sent'), receivedTemplate: template('received'), sendError: part(), typingIndicator: { hidden: true },
    messageInput: { ...element(), value: '', focus() {} }, sendBtn: element(), blockBtn: {}, blockForm: element(),
    requests: [], emitted: [], socket: {}, reply: () => [200, '{"success":true}'],
    stored: [], asked: [], history: null, // what the server has, the ids asked after, and a failing answer
    arrive(text, mine = false) { page.stored.push({ id: page.stored.length + 1, mine, text, time: 'Today 10:00', seen: '' }); },
    shown: () => messages.rows.map(({ type, parts }) => [type, parts['.bubble-text'].textContent, parts['.seen-indicator'].textContent]),
    enter(value, shiftKey = false) {
      let sent = false;
      page.messageInput.value = value;
      page.messageInput.keydown({ key: 'Enter', shiftKey, preventDefault() { sent = true; } });
      return sent;
    },
  };
  page.document = { addEventListener: (_, run) => run(), getElementById: (id) => page[id], querySelector: () => ({ content: 'token' }) };
  vm.runInNewContext(scripts('user/message')[0].replace(/@js\(\$me.*?\)\);/, "{ id: 1, username: 'ann' };").replace('@js($chatUser->id)', '2').replace("@js($messages->last()['id'] ?? 0)", '0'), {
    document: page.document, console: { error() {} }, setTimeout: (run) => { page.timer = run; }, clearTimeout() {},
    connectChat: () => ({ on: (event, handler) => { page.socket[event] = handler; }, emit: (event, data) => page.emitted.push([event, data?.otherUserId]) }),
    fetch: async (url, { body }) => {
      if (!body) { // the history of the conversation, two rows at a time
        if (page.history) page.asked.push(url);
        if (page.history) return page.history();
        const after = Number(url.match(/^\/user\/2\/messages\?after=(\d+)$/)[1]);
        page.asked.push(after);
        const rows = page.stored.filter((row) => row.id > after);
        return { ok: true, json: async () => ({ messages: rows.slice(0, 2), more: rows.length > 2 }) };
      }
      page.requests.push([url, JSON.parse(body)]);
      const [status, json] = page.reply();
      return { status, json: async () => JSON.parse(json) };
    },
  });
  return page;
}

test('message: sending, also when it fails', async () => {
  const page = chatPage();
  const { messageInput: input, sendError, requests, shown, enter } = page;
  assert.strictEqual(enter('hi', true), false); // Shift+Enter makes a new line
  assert.strictEqual(enter(' \n'), true);
  assert.deepStrictEqual(requests, []);
  for (const text of HOSTILE) {
    enter(text);
    assert.deepStrictEqual([input.value, shown().at(-1)], ['', ['sent', text, '']]);
    await settle();
    assert.deepStrictEqual([requests.at(-1), input.value, sendError.textContent], [['/messages/store', { receiver_id: 2, message: text }], '', '']);
  }

  const failures = [
    [() => [403, JSON.stringify({ success: false, error: HOSTILE[0] })], HOSTILE[0]],
    [() => [422, '{"message":"x","errors":{"message":["Too long."]}}'], 'Too long.'],
    [() => [419, '{}'], 'Your session has expired. Reload the page and try again.'],
    [() => [500, '<html>'], 'Please try again.'],
    [() => { throw new TypeError('offline'); }, 'Network error. Please try again.'],
  ];
  for (const [reply, problem] of failures) {
    page.reply = reply;
    enter(' lost');
    await settle();
    assert.deepStrictEqual([input.value, shown().length, sendError.textContent], [' lost', HOSTILE.length, `Your message was not sent. ${problem}`]);
  }
  enter('lost');
  assert.strictEqual(sendError.textContent, '');
  input.value = 'something new';
  await settle();
  assert.deepStrictEqual([input.value, shown().at(-1)], ['something new', ['sent', 'lost', '· Not sent']]);
});

test('message: typing, receiving, seen and blocking', async () => {
  const page = chatPage();
  const { messageInput: input, socket, requests, shown, typingIndicator } = page;
  socket.connect();
  input.input();
  page.timer();
  assert.deepStrictEqual(page.emitted, [['chat:join', 2], ['chat:typing', undefined], ['chat:stop_typing', undefined]]);
  const typing = (event, username) => { socket[event]({ username }); return !typingIndicator.hidden; };
  assert.deepStrictEqual([typing('chat:typing', 'ann'), typing('chat:typing', 'bob'), typing('chat:stop_typing'), typing('chat:typing', 'bob')], [false, true, false, true]);

  await settle();
  for (const message of HOSTILE) {
    page.arrive(message);
    socket['chat:receive']({ senderId: 2, message });
    await settle();
    assert.deepStrictEqual(shown().at(-1), ['received', message, '']);
  }
  socket['chat:receive']({ senderId: 1, message: 'my own, from another tab' });
  assert.deepStrictEqual([shown().length, typingIndicator.hidden, page.messages.scrollTop, requests], [HOSTILE.length, true, 500, []]);

  const seen = ['/messages/mark-seen', { otherUserId: 2 }];
  input.focus();
  input.focus();
  assert.deepStrictEqual(requests, [seen]); // once per message
  page.document.activeElement = input;
  page.arrive('hi');
  socket['chat:receive']({ senderId: 2, message: 'hi' });
  await settle();
  assert.deepStrictEqual(requests, [seen, seen]);

  page.enter('hello');
  socket['chat:seen']({ seenBy: 1, seenAt: new Date() });
  assert.strictEqual(shown().at(-1)[2], '');
  socket['chat:seen']({ seenBy: 2, seenAt: new Date() });
  assert.match(shown().at(-1)[2], /^· Seen at Today \d\d:\d\d$/);

  page.blockForm.submit();
  assert.deepStrictEqual([page.blockBtn.disabled, input.disabled, page.sendBtn.disabled], [true, true, true]);
});

test('message: a reconnect adds the missed messages once, in order', async () => {
  const page = chatPage();
  const { socket, shown, asked, enter, arrive } = page;
  const texts = () => shown().map(([, text]) => text);
  const reconnect = async () => { socket.connect(); await settle(); };

  arrive('one');
  await reconnect();
  arrive('missed');
  arrive('from another tab', true);
  arrive('missed too');
  page.reply = () => [200, '{"success":true,"message_id":6}'];
  arrive('missed three');
  enter('sent in between');
  arrive('sent in between', true);
  await settle();
  arrive('after it');
  await reconnect();
  await reconnect();
  assert.deepStrictEqual(texts(), ['one', 'missed', 'missed too', 'missed three', 'sent in between', 'after it']);
  assert.deepStrictEqual(asked, [0, 1, 3, 5, 7]);

  arrive('later');
  page.timer = null;
  page.history = () => ({ ok: false, status: 401 });
  await reconnect();
  assert.strictEqual(page.timer, null);
  page.history = () => { throw new TypeError('offline'); };
  await reconnect();
  page.history = null;
  page.timer();
  await settle();
  assert.strictEqual(texts().at(-1), 'later');
});

test('message: older messages go in front, and a failure can be retried', async () => {
  let click;
  const front = [];
  const button = {
    disabled: false, isConnected: true, focused: 0, focus() { this.focused++; }, nextElementSibling: { dataset: { id: '9' } },
    addEventListener: (_, handler) => { click = handler; }, after: (...rows) => front.push(...rows), remove() { this.isConnected = false; },
  };
  const page = chatPage(button);
  page.document.activeElement = button;
  page.history = () => ({ ok: false, status: 500 });
  await click();
  assert.deepStrictEqual([button.disabled, button.focused, page.sendError.textContent], [false, 1, 'Older messages could not be loaded. Please try again.']);
  page.history = () => ({ ok: true, json: async () => ({ messages: [{ id: 7, mine: true, text: 'a', time: 't', seen: 's' }, { id: 8, mine: false, text: 'b', time: 't', seen: '' }], more: false }) });
  await click();
  assert.deepStrictEqual(front.map(({ type, dataset }) => [type, dataset.id]), [['sent', 7], ['received', 8]]);
  assert.deepStrictEqual([button.isConnected, page.messages.focused, page.sendError.textContent], [false, true, '']);
});

test('view-item: the number of viewers, also when the connection drops', () => {
  const viewerCount = { hidden: true };
  const [socket, joined] = [{}, []];
  const run = (window) => vm.runInNewContext(scripts('user/view-item').at(-1).replace('@js($item->id)', '7'), {
    window, document: { getElementById: (id) => ({ viewerCount })[id] },
    connectChat: () => ({ on: (event, handler) => { socket[event] = handler; }, emit: (event, data) => joined.push([event, data.itemId]) }),
  });
  run({}); // socket.io could not be loaded
  assert.deepStrictEqual(socket, {});

  run({ io() {} });
  assert.deepStrictEqual(joined, []);
  socket.connect();
  const shown = (count) => { socket['item:viewers']({ count }); return !viewerCount.hidden; };
  assert.deepStrictEqual([shown(1), shown(2), viewerCount.textContent], [false, true, '2 people viewing this item']);
  assert.deepStrictEqual([shown(1), shown(3)], [false, true]);
  socket.disconnect();
  assert.strictEqual(viewerCount.hidden, true);
  socket.connect();
  assert.deepStrictEqual([joined, viewerCount.hidden], [[['item:join', 7], ['item:join', 7]], true]);
  assert.strictEqual(shown(2), true);
});

function notificationsPage(...rows) {
  const items = rows.map(([type, unread], id) => {
    const parts = { a: element() };
    if (unread) for (const selector of ['.btn', '.tag']) parts[selector] = { ...element(), remove() { delete parts[selector]; } };
    return { ...part(unread ? 'unread' : ''), dataset: { type, id }, parts, querySelector: (selector) => parts[selector] ?? null };
  });
  const filters = Object.fromEntries(['all', 'unread', 'message', 'purchase', 'auction', 'user_report'].map((filter) => [filter,
    { ...element(), dataset: { filter, title: `No ${filter}`, text: 'None.' }, setAttribute() { this.current = true; }, removeAttribute() { this.current = false; } }]));
  const elements = { readError: part(), markAllBtn: element(), emptyState: part('hidden'), emptyTitle: part(), emptyText: part() };
  const page = { items, filters, ...elements, requests: [], ok: true, confirmed: true, reloads: 0 };
  vm.runInNewContext(scripts('user/view-notifications')[0], {
    console: { error() {} }, confirm: () => page.confirmed, loadNotifications: () => { page.reloads++; },
    fetch: async (url, { method }) => { page.requests.push(`${method} ${url}`); return { ok: page.ok }; },
    document: {
      getElementById: (id) => elements[id], querySelector: () => ({ content: 'token' }),
      querySelectorAll: (selector) => (selector === '.news-item' ? items : Object.values(filters)),
    },
  });
  // Unread, with its button, with its label
  page.unread = () => items.map((item) => [item.classList.contains('unread'), '.btn' in item.parts, '.tag' in item.parts]);
  return page;
}

test('notifications: marking as read', async () => {
  const [yes, no] = [[true, true, true], [false, false, false]];
  const page = notificationsPage(['message', true], ['purchase', false], ['auction_won', true], ['system', true]);
  const { items, requests, unread, markAllBtn, readError } = page;

  page.ok = false;
  items[0].parts['.btn'].click();
  await settle();
  assert.deepStrictEqual([unread(), readError.textContent, page.reloads], [[yes, no, yes, yes], 'Could not mark as read. Reload the page and try again.', 0]);

  page.ok = true;
  items[0].parts['.btn'].click();
  await settle();
  assert.deepStrictEqual([unread(), readError.textContent, page.reloads], [[no, no, yes, yes], '', 1]);
  items[1].parts.a.click(); // read already
  items[2].parts.a.click();
  await settle();
  assert.deepStrictEqual(unread(), [no, no, no, yes]);

  page.confirmed = false;
  markAllBtn.click();
  page.confirmed = true;
  markAllBtn.click();
  await settle();
  assert.deepStrictEqual(unread(), [no, no, no, no]);
  assert.deepStrictEqual(requests, ['POST /notifications/read/0', 'POST /notifications/read/0', 'POST /notifications/read/2', 'POST /notifications/mark-all-read']);
});

test('notifications: the filters', () => {
  const auctions = ['auction_bid', 'auction_outbid', 'auction_won', 'auction_lost', 'auction_closed', 'auction_end', 'auction_end_seller', 'auction_purchase'];
  const { items, filters, emptyState, emptyTitle, emptyText } = notificationsPage(['message', true], ['purchase', false], ...auctions.map((type) => [type, false]));
  const show = (filter) => {
    filters[filter].click();
    assert.deepStrictEqual(Object.keys(filters).filter((name) => filters[name].current), [filter]);
    return [items.filter((item) => !item.classList.contains('hidden')).map((item) => item.dataset.type), !emptyState.classList.contains('hidden')];
  };
  assert.deepStrictEqual(show('unread'), [['message'], false]);
  assert.deepStrictEqual(show('message'), [['message'], false]);
  assert.deepStrictEqual(show('purchase'), [['purchase'], false]);
  assert.deepStrictEqual(show('auction'), [auctions, false]);
  assert.deepStrictEqual(show('user_report'), [[], true]);
  assert.deepStrictEqual([emptyTitle.textContent, emptyText.textContent], ['No user_report', 'None.']);
  assert.deepStrictEqual(show('all'), [['message', 'purchase', ...auctions], false]);
});

// --- AUCTION PAGE: the whole script runs ---
function auctionPage(buyoutPrice, signedIn = true) {
  const ids = {
    'auction-bidHistory': element(), 'auction-leaderboard-rows': element(), 'auction-current-bid': part(),
    ...(signedIn && {
      'auction-bidForm': { ...element(), action: '/bid', querySelectorAll: () => [], reset() { ids['auction-bidAmount'].value = ''; ids['auction-ackCheckbox'].checked = false; } },
      'auction-bidAmount': { value: '' }, 'auction-ackCheckbox': { ...element(), checked: true }, 'auction-confirmBidBtn': { id: 'auction-confirmBidBtn' },
      'auction-bidStatus': part(), 'auction-minBid': part(),
    }),
    ...(signedIn && buyoutPrice && { 'auction-buyoutModal': { open: false, showModal() { this.open = true; }, close() { this.open = false; } } }),
  };
  const page = { ids, requests: [], reply: () => ({ success: true, amount: page.requests.at(-1), closed: page.requests.at(-1) === buyoutPrice }) };
  vm.runInNewContext(scripts('user/view-auction').at(-1).replace(/@js\(\$user.*?\)\);/, signedIn ? "{ id: 1, username: 'ann' };" : 'null;')
    .replace('@json($item->id)', '7').replace('@json($buyoutPrice)', JSON.stringify(buyoutPrice)).replace('@json($currentBid)', '10'), {
    document: { addEventListener: (_, run) => run(), getElementById: (id) => ids[id] ?? null, querySelector: () => ({ content: 'token' }), createElement: element },
    setInterval() {}, connectChat: () => ({ on() {}, emit() {} }),
    fetch: async (url, { body } = {}) => {
      if (url === '/auctions/7/leaderboard') return { ok: true, json: async () => [] };
      page.requests.push(JSON.parse(body).amount);
      const data = page.reply();
      return { ok: data.success, status: 200, text: async () => JSON.stringify(data) };
    },
  });
  page.submit = (id = 'auction-confirmBidBtn') => ids['auction-bidForm'].submit({ submitter: { id }, preventDefault() {} });
  page.bid = (amount) => { ids['auction-bidAmount'].value = String(amount); return page.submit(); };
  page.status = () => ids['auction-bidStatus'].textContent;
  return page;
}

test('view-auction: the leaderboard loads when the chat server never connects', async () => {
  const page = auctionPage(null);
  await new Promise(setImmediate);
  assert.strictEqual(page.ids['auction-leaderboard-rows'].innerHTML, '<p class="muted">No bids yet.</p>');
});

test('view-auction: a bid below the buyout price, or without one, is sent at once', async () => {
  for (const [buyoutPrice, amount] of [[80, 79], [null, 5000]]) {
    const page = auctionPage(buyoutPrice);
    await page.bid(amount);
    assert.deepStrictEqual([page.requests, page.ids['auction-buyoutModal']?.open ?? false], [[amount], false]);
    assert.strictEqual(page.status(), `Bid placed. ${amount.toLocaleString()} GSCoins are now locked.`);
  }
  auctionPage(80, false); // a guest has no form
});

test('view-auction: a bid that reaches the buyout price is sent only after confirming, once', async () => {
  for (const amount of [80, 500]) {
    const page = auctionPage(80);
    const { 'auction-buyoutModal': modal, 'auction-bidAmount': input, 'auction-ackCheckbox': ack } = page.ids;
    ack.checked = false;
    await page.bid(amount);
    assert.strictEqual(modal.open, false);

    ack.checked = true;
    await page.bid(amount);
    assert.deepStrictEqual([page.requests, modal.open], [[], true]);

    modal.close(); // Cancel, Escape and a click outside
    assert.deepStrictEqual([page.requests, input.value], [[], String(amount)]);

    page.reply = () => ({ success: false, message: 'Insufficient GSCoins.' });
    await page.submit();
    await page.submit('auction-buyoutBtn');
    assert.deepStrictEqual([page.requests, modal.open, input.value, page.status()], [[80], false, String(amount), 'Insufficient GSCoins.']);

    page.reply = () => ({ success: true, amount: 80, closed: true });
    await page.submit(); // asks again
    assert.deepStrictEqual([page.requests, modal.open], [[80], true]);
    await Promise.all([page.submit('auction-buyoutBtn'), page.submit('auction-buyoutBtn')]);
    assert.deepStrictEqual([page.requests, modal.open, page.status()], [[80, 80], false, 'Item bought. 80 GSCoins are now locked.']);
  }
});

// --- ADMIN PAGES: the whole script of the page runs ---
function adminPage(name, lists, elements = {}) {
  const get = (id) => (elements[id] ??= { ...part(), value: '', shown: 0, showModal() { this.shown++; }, reset() {} });
  const context = { document: { getElementById: get, querySelectorAll: (selector) => lists[selector] }, showFieldError() {}, confirm: () => context.sure, sure: true };
  vm.runInNewContext(scripts(name)[0], context);
  return { get, context };
}

test('admin/view-reports: the filters, and a reply stays with its report', () => {
  const rows = [['bugs', 'open', 'Ann'], ['inappropriate_content', 'open', 'Bob'], ['inappropriate_content', 'closed', 'Ann']]
    .map(([type, status, textContent]) => ({ ...part(), textContent, dataset: { type, status } }));
  const button = (action, id) => ({ ...element(), dataset: { action, id, url: `/${id}/${action}`, from: HOSTILE[0] } });
  const [reply1, reply2, close2] = [button('reply', '1'), button('reply', '2'), button('close', '2')];
  const replyForm = { elements: { report_id: { value: '1' } } }; // the last reply was refused
  const message = { value: 'Hello Ann' };
  const { get } = adminPage('admin/view-reports', { '#reports tbody tr': rows, '[data-description]': [], '[data-action]': [reply1, reply2, close2] }, { replyForm, message });

  assert.deepStrictEqual([get('reply').shown, message.value, replyForm.action], [1, 'Hello Ann', '/1/reply']);
  reply2.click();
  assert.deepStrictEqual([get('reply').shown, message.value, replyForm.action, get('replyReport').textContent], [2, '', '/2/reply', `Report #2 from ${HOSTILE[0]}`]);
  close2.click();
  assert.deepStrictEqual([get('close').shown, get('closeForm').action], [1, '/2/close']);

  const show = (search, status, type) => {
    Object.entries({ search, status, type }).forEach(([id, value]) => { get(id).value = value; });
    get('type').change();
    return [...rows.map((row) => !row.classList.contains('hidden')), !get('noMatches').classList.contains('hidden')];
  };
  assert.deepStrictEqual(show('', '', 'inappropriate_content'), [false, true, true, false]);
  assert.deepStrictEqual(show(' ann', 'closed', ''), [false, false, true, false]);
  assert.deepStrictEqual(show('bob', 'closed', ''), [false, false, false, true]);
});

test('admin/account-manage: only the bans of the user can be reversed, and one must be chosen', () => {
  const boxes = ['mute', 'trade'].map((value) => ({ value, label: part(), closest() { return this.label; } }));
  let chosen = null;
  const reverseForm = { ...element(), reset() {}, querySelectorAll: () => boxes, querySelector: () => chosen };
  const reverse = { ...element(), dataset: { dialog: 'reverse', user: HOSTILE[0], url: '/5/reverse', trade: HOSTILE[1] } };
  const { get, context } = adminPage('admin/account-manage', { '[data-dialog]': [reverse] }, { reverseForm });
  reverse.click();
  assert.deepStrictEqual(boxes.map((box) => [box.disabled, box.label.classList.contains('hidden')]), [[true, true], [false, false]]);
  assert.deepStrictEqual([get('reverseUser').textContent, get('tradeDetails').textContent, reverseForm.action, get('reverse').shown], [HOSTILE[0], HOSTILE[1], '/5/reverse', 1]);

  const send = () => {
    let sent = true;
    reverseForm.submit({ target: reverseForm, preventDefault() { sent = false; } });
    return [sent, get('reverseError').textContent];
  };
  assert.deepStrictEqual(send(), [false, 'Please select at least one ban.']);
  chosen = boxes[1];
  assert.deepStrictEqual(send(), [true, '']);
  context.sure = false;
  assert.deepStrictEqual(send(), [false, '']);
});

for (const name of ['admin/view-cashouts', 'admin/gamestuff-inventory']) test(`${name}: a decision is sent only after a yes to its own question`, () => {
  const forms = ['Approve PHP 100.00 for', 'Reject PHP 200.00 for'].map((text) => ({ ...element(), dataset: { confirm: `${text} ${HOSTILE[0]}?` } }));
  const { context } = adminPage(name, { '[data-confirm]': forms, '[data-details]': [] });
  const asked = [];
  const send = (form, sure) => {
    let sent = true;
    context.confirm = (text) => { asked.push(text); return sure; };
    form.submit({ target: form, preventDefault() { sent = false; } });
    return sent;
  };
  assert.deepStrictEqual([send(forms[0], false), send(forms[0], true), send(forms[1], false), send(forms[1], true)], [false, true, false, true]);
  assert.deepStrictEqual(asked, [0, 0, 1, 1].map((i) => forms[i].dataset.confirm));
});

test('admin/view-cashouts: the status filter', () => {
  const rows = ['pending', 'pending', 'completed'].map((status) => ({ ...part(), dataset: { status } }));
  const { get } = adminPage('admin/view-cashouts', { '[data-confirm]': [], '#cashouts tbody tr': rows });
  const show = (value) => {
    get('status').change({ target: { value } });
    return [...rows, get('cashouts'), get('noMatches')].map((shown) => !shown.classList.contains('hidden'));
  };
  assert.deepStrictEqual(show('pending'), [true, true, false, true, false]);
  assert.deepStrictEqual(show('rejected'), [false, false, false, false, true]);
  assert.deepStrictEqual(show(''), [true, true, true, true, false]);
});

test('admin/gamestuff-inventory: the search updates every section, and the details are plain text', () => {
  const card = (name, game) => ({ ...part(), querySelectorAll: (selector) => (selector === '.item-name, .tag' ? [name, game] : []).map((textContent) => ({ textContent })) });
  const section = (id, cards, noMatches) => ({ id, cards, noMatches, querySelectorAll: () => cards, querySelector: () => noMatches });
  assert.match(view('admin/gamestuff-inventory'), /<div role="status"><p class="empty-state hidden">/); // the script finds the text by this role
  const sections = [
    section('marketTradable', [card('AK-47 | Redline', 'Counter-Strike 2'), card('Arcana', ' Dota 2 ')], part('hidden')),
    section('auctionListed', [card('Karambit', 'Counter-Strike 2')], part('hidden')),
    section('marketLocked', [], null), // no items at all: it has its own text
  ];
  const facts = { ID: 5, 'Listed by': HOSTILE[0] };
  const button = { ...element(), dataset: { name: HOSTILE[3], details: JSON.stringify(facts) } };
  const detailsList = { replaceChildren(...rows) { this.rows = rows; } };
  const { get, context } = adminPage('admin/gamestuff-inventory', { '.listing-section': sections, '[data-details]': [button], '[data-confirm]': [] }, { detailsList });
  context.document.createElement = () => ({ ...part(), append(...children) { this.children.push(...children); } });

  const search = (text) => {
    get('search').value = text;
    get('search').input();
    return sections.map(({ id, cards, noMatches }) => [cards.map((item) => !item.classList.contains('hidden')), get(`${id}-count`).textContent, !(noMatches?.classList.contains('hidden') ?? true)]);
  };
  assert.deepStrictEqual(search(' redline '), [[[true, false], 1, false], [[false], 0, true], [[], 0, false]]);
  assert.deepStrictEqual(search('DOTA'), [[[false, true], 1, false], [[false], 0, true], [[], 0, false]]);
  assert.deepStrictEqual(search(''), [[[true, true], 2, false], [[true], 1, false], [[], 0, false]]);

  for (let i = 0; i < 2; i++) button.click(); // the second time replaces the first
  assert.deepStrictEqual([get('detailsTitle').textContent, get('details').shown], [HOSTILE[3], 2]);
  assert.deepStrictEqual(detailsList.rows.map((row) => row.children.map((child) => child.textContent)), Object.entries(facts));
});

// --- OTHER PAGES: only the expression that builds the HTML runs ---
const expressions = [
  // file, the code before the expression, its variables, how often it occurs
  ['user/view-auction', 'div.innerHTML = ', (v) => ({ msg: v, row: { username: v }, rankClass: '', rankIcon: '', bidValue: '' }), 2],
  ['user/view-auction', 'wrapper.innerHTML = ', (v) => ({ username: v, bidDisplay: '', time: '', formatTime: String }), 1],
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
