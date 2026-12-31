// End-to-end checks against a running server and a real MySQL database.
// Usage: BASE=http://127.0.0.1:8000 node --test tests/auth.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const email = `test-${Date.now()}@example.com`;
const password = 'correct horse battery';

/** A tiny browser: keeps cookies, doesn't follow redirects. */
function browser() {
  const jar = {};
  const go = async (path, form) => {
    const res = await fetch(`${BASE}/${path}`, {
      redirect: 'manual',
      method: form ? 'POST' : 'GET',
      headers: { cookie: Object.entries(jar).map(([k, v]) => `${k}=${v}`).join('; ') },
      body: form && new URLSearchParams(form)
    });
    for (const c of res.headers.getSetCookie()) {
      const [, k, v] = c.match(/^([^=]+)=([^;]*)/);
      jar[k] = v;
    }
    return { status: res.status, to: res.headers.get('location'), body: await res.text() };
  };
  const submit = async (page, action, form) => {
    const csrf = (await go(page)).body.match(/name="csrf" value="(\w+)"/)[1];
    return go(action, { csrf, ...form });
  };
  return {
    jar, go,
    register: form => submit('index.php?form=register', 'register.php',
      { signUp: 1, firstName: 'Ada', lastName: '<b>Lovelace</b>', email, password, ...form }),
    login: form => submit('index.php', 'register.php', { signIn: 1, email, password, ...form }),
    logout: () => submit('homepage.php', 'logout.php', {})
  };
}

test('signed-out visitors are sent to the login page', async () => {
  const b = browser();
  for (const page of ['chat.php', 'homepage.php']) assert.equal((await b.go(page)).to, 'index.php');
});

test('register, sign in, chat, sign out', async () => {
  const b = browser();
  assert.equal((await b.register()).to, 'index.php');
  assert.match((await b.go('index.php')).body, /Account created/);

  const before = b.jar.PHPSESSID;
  assert.equal((await b.login()).to, 'chat.php');
  assert.notEqual(b.jar.PHPSESSID, before, 'session id must change at login');

  const chat = await b.go('chat.php');
  assert.equal(chat.status, 200);
  assert.match(chat.body, /window\.SENTICHAT_USER = \{"id":\d+\}/);

  const home = (await b.go('homepage.php')).body;
  assert.match(home, /Hello, Ada &lt;b&gt;Lovelace/);          // stored HTML is escaped
  assert.ok(!home.includes('<b>Lovelace'));

  assert.equal((await b.logout()).to, 'index.php');
  assert.equal((await b.go('chat.php')).to, 'index.php');
});

test('a duplicate email is refused, whatever its case', async () => {
  const b = browser();
  assert.equal((await b.register({ email: email.toUpperCase() })).to, 'index.php?form=register');
  assert.match((await b.go('index.php?form=register')).body, /already registered/);
});

test('bad registrations are refused', async () => {
  for (const [form, message] of [
    [{ email: 'nope' }, /valid email/],
    [{ email: 'a@example.com', password: 'short' }, /8 to 72/],
    [{ email: 'a@example.com', firstName: ' ' }, /first and last name/]
  ]) {
    const b = browser();
    await b.register(form);
    assert.match((await b.go('index.php?form=register')).body, message);
  }
});

test('wrong passwords and SQL injection do not sign in', async () => {
  for (const form of [{ password: 'wrong password' }, { email: "' OR 1=1 -- " }]) {
    const b = browser();
    assert.equal((await b.login(form)).to, 'index.php');
    assert.match((await b.go('index.php')).body, /Incorrect email or password/);
    assert.equal((await b.go('chat.php')).to, 'index.php');
  }
});

test('posts without the form token are refused', async () => {
  assert.equal((await browser().go('register.php', { signIn: 1, email, password })).status, 403);
});
