// Runs the real functions out of Sentichat.html. Usage: node --test tests/chat.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const html = readFileSync(new URL('../Sentichat.html', import.meta.url), 'utf8');
const between = (from, to) => {
  const start = html.indexOf(from), end = html.indexOf(to, start);
  assert.ok(start >= 0 && end > start, `markers not found: ${from}`);
  return html.slice(start, end);
};

const { scoreText, scoreDetail, toneOf, conversationTone } = new Function(
  between('const POSITIVE = new Set', '/* ------------------------------------------------------------- 3. rendering')
  + 'return { scoreText, scoreDetail, toneOf, conversationTone };')();

test('negation flips a word', () => {
  assert.equal(scoreText('good'), 1);
  assert.equal(scoreText('not good'), -1);
  assert.equal(scoreText("it's not bad"), 1);
});

test('negation only reaches three words back', () => {
  assert.equal(scoreText('not a very good day'), -1.6);
  assert.equal(scoreText('no one there said good'), 1);
});

test('intensifiers add weight', () => assert.equal(scoreText('really good'), 1.6));
test('emoji count', () => assert.equal(scoreText('🎉🎉 😢'), 1));
test('unknown words are even', () => assert.equal(toneOf(scoreText('the train leaves at nine')).key, 'even'));
test('one message is capped at 4', () => assert.equal(scoreText('good '.repeat(50)), 4));

test('the breakdown names what changed the score', () => {
  const [hit] = scoreDetail('not happy').hits;
  assert.deepEqual(hit, { token: 'happy', value: -1, negator: 'not', booster: null });
});

test('recent messages move the gauge more', () => {
  assert.ok(conversationTone([{ score: -1 }, { score: 1 }]) > 0);
  assert.equal(conversationTone([]), 0);
});

// The network is faked; the request building and stream parsing are the real code.
function loadAskModel(fetch) {
  return new Function('fetch', 'apiKey', 'settings', 'MAX_CONTEXT',
    between('async function askModel', '/** Demo replies.') + 'return askModel;'
  )(fetch, 'test-key', { model: 'test/model' }, 20);
}
const speaker = { name: 'Alex', prompt: 'p' };
const history = Array.from({ length: 30 }, (_, i) => ({ role: 'user', text: `m${i}` }));

test('streamed replies survive being split mid-line and mid-character', async () => {
  const sse = ': keep-alive\n\n'
    + ['Hel', 'lo ', '🎉'].map(c => `data: ${JSON.stringify({ choices: [{ delta: { content: c } }] })}\n\n`).join('')
    + 'data: [DONE]\n\n';
  const bytes = new TextEncoder().encode(sse);
  let sent;
  const ask = loadAskModel(async (_url, options) => {
    sent = JSON.parse(options.body);
    return new Response(new ReadableStream({
      start(c) { for (const b of bytes) c.enqueue(Uint8Array.of(b)); c.close(); }
    }));
  });
  const seen = [];
  assert.equal(await ask(speaker, history, undefined, t => seen.push(t)), 'Hello 🎉');
  assert.deepEqual(seen, ['Hel', 'Hello ', 'Hello 🎉']);
  assert.equal(sent.stream, true);
  assert.equal(sent.messages.length, 21);            // system prompt + last 20
  assert.equal(sent.messages.at(-1).content, 'm29');
});

test('API errors surface the provider message', async () => {
  const ask = loadAskModel(async () => new Response('{"error":{"message":"No auth"}}', { status: 401 }));
  await assert.rejects(ask(speaker, history, undefined, () => {}), /No auth/);
});
