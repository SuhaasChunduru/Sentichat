# SentiChat

**[Live demo →](https://suhaaschunduru.github.io/Sentichat/)** · no sign-up, no API key — it runs in demo mode out of the box.

[![tests](https://github.com/SuhaasChunduru/Sentichat/actions/workflows/test.yml/badge.svg)](https://github.com/SuhaasChunduru/Sentichat/actions/workflows/test.yml)

A web application pairing PHP/MySQL user authentication with a sentiment-aware chat
interface. Every message is scored for sentiment in the browser, a live mood indicator
tracks the conversation, and a coloured ribbon down the thread shows where the mood
changed: **amber** for warm, **indigo** for cool, **stone** for even.

![The sentiment ribbon running down a conversation that goes from good news to bad and back](docs/sentiment-ribbon.png)

| Feature | Where |
|---|---|
| Registration, login and sessions against a MySQL `users` table | [`server/`](server) |
| Duplicate-email validation and server-side redirects | [`server/register.php`](server/register.php) |
| Streamed replies from the OpenRouter API | `askModel()` in [`Sentichat.html`](Sentichat.html) |
| Markdown replies rendered with Marked.js, sanitised with DOMPurify | `messageNode()` |
| Persona switching and light/dark theming | `selectPersona()`, `applyTheme()` |
| Client-side sentiment detection driving the live mood indicator | `scoreDetail()`, `renderGauge()` |

The live demo is the chat page on its own, since GitHub Pages can't run PHP. To use
accounts, [run it with PHP and MySQL](#run-it-with-accounts).

## Origin

SentiChat began as a four-member university project at SRM University-AP (June–July
2025): a PHP/MySQL web application pairing user registration and login with a
sentiment-aware chat page, documented in [`Project Report.pdf`](Project%20Report.pdf).
This repository is my own later rewrite. The chat and sentiment layer was rebuilt
first, and the PHP/MySQL authentication in `server/` was re-implemented in December
2026 from the design in that report. It is not the team's original source code.

## Screenshots

**Sign-up page** — validates the form and refuses an email that is already registered:

<img src="docs/sign-up.png" alt="Create an account form with first name, last name, email and password" width="420">

**Why a message scored the way it did** — the breakdown shows every word that
counted and what modified it. Here the negation rule flips `bad` to positive:

![Scoring breakdown showing the word bad flipped by not, scoring plus one](docs/why-this-tone.png)

**The live mood indicator** — the running temperature of the conversation, cool to warm:

![Sidebar mood indicator reading even plus one point zero](docs/mood-indicator.png)

**The conversation arc** — a summary of how the tone moved across the exchange:

![Conversation arc dialog showing overall tone, the cool-even-warm mix, warmest and coolest messages, and where the mood turned](docs/conversation-arc.png)

## Run it with accounts

Needs PHP 8.2+ with `mysqli`, and MySQL.

```bash
mysql -u root -p < server/schema.sql
```

```bash
DB_USER=root DB_PASS=yourpassword php -S 127.0.0.1:8000 -t server
```

Then open <http://127.0.0.1:8000>. `DB_HOST` and `DB_NAME` can be set the same way;
they default to `127.0.0.1` and `login`.

| File | What it does |
|---|---|
| `schema.sql` | The `users` table. `email` is unique. |
| `index.php` | Registration and login forms. |
| `register.php` | Validates and handles both forms, then redirects. |
| `chat.php` | Serves `Sentichat.html` to signed-in users only. |
| `homepage.php`, `logout.php` | Greeting, account details and sign-out. |
| `connect.php` | Database connection, session settings and shared helpers. |

It keeps the report's structure and fixes the weaknesses the report lists:

| | Original, per the report | Here |
|---|---|---|
| Passwords | MD5 | bcrypt via `password_hash()` |
| SQL | minimal input validation | parameterised queries, validated input |
| Forms | no CSRF tokens | a token checked on every POST |
| Sessions | basic | new session ID at login; `HttpOnly`, `SameSite` cookies |
| `users` table | no primary key | `id` primary key |

Conversations and the API key stay in the browser, separated by account, rather than
in MySQL. There is no login rate limiting, email verification or password reset, so
add those before putting it on the internet.

## Run the chat page on its own

```bash
open Sentichat.html
```

It works immediately in **demo mode**: replies are generated locally and respond to
your tone, so the sentiment features are fully usable with no API key.

To get real model replies, open **Settings** and paste an
[OpenRouter](https://openrouter.ai/keys) key. The key is stored in your browser's
`localStorage` and never leaves the page except in the request to OpenRouter.

> **On keys in a browser page:** anyone with access to this file or this device can
> read the key. Use a spend-limited one, and never commit a key to a repository.
> For anything public, put a small server between the page and the API instead.

Some browsers block `localStorage` on `file://` URLs. If your personas and
conversations don't survive a reload, serve the folder over HTTP:

```bash
python3 -m http.server 8412
```

Then open <http://127.0.0.1:8412/Sentichat.html>.

## Tests

```bash
node --test tests/chat.test.mjs
```

That covers the sentiment scorer and the streamed-reply parser, using the real code
from `Sentichat.html` with a faked network. `tests/auth.test.mjs` runs the login flow
end to end; GitHub Actions runs both on every push, against real PHP and MySQL.

## What it does

**Reading the tone**

- **Sentiment ribbon** — per-message tone, rendered as the spine of the thread.
- **Live preview** — the composer tells you how your message reads *before* you send it.
- **Why this tone?** — the `?` under any message opens the scoring breakdown: every
  word that counted, what it was worth, and which negator or intensifier changed it.
  "not happy" shows `happy · flipped by "not" · −1.0`.
- **Live mood indicator** — running conversation temperature, weighted toward recent messages.
- **Conversation arc** — the chart button summarises the whole exchange: overall tone,
  the warm/even/cool mix, the warmest and coolest lines, and where the mood turned.

**Talking**

- **Streaming replies** — text appears as the model produces it (with a key set).
- **Dictation** — the mic uses the browser's built-in speech recognition,
  which in some browsers sends audio to the browser vendor. The button hides itself
  where it isn't supported.
- **Per-message actions** — copy, delete, and regenerate the latest reply.
- **Personas** — three are included; add, edit (double-click), and delete your own.
  Each one's description becomes its system prompt. `Cmd`/`Ctrl` + `1`–`9` switches.
- **Separate conversations** — each persona keeps its own history, saved locally.
- **Export** — download the conversation as Markdown, tone annotations included.

**Everything else**

- **Light and dark** — follows your system setting, with a manual override.
- **Markdown replies**, sanitised before they touch the page.
- Keyboard navigable, `prefers-reduced-motion` respected, AA contrast in both themes.

## How the sentiment scoring works

`scoreText()` walks the message and adds up hits against a positive/negative word
list, with two corrections that a plain word count gets wrong:

- **Negation** — "not great" scores negative, not positive. The three words before
  each hit are checked for negators.
- **Intensifiers** — "really good" counts for more than "good".

Emoji are matched as substrings, because `\b` word boundaries never match emoji.

Scores are clamped per message so one emphatic sentence can't peg the gauge.
`GAUGE_GAIN` in the script controls how hard the needle swings — raise it if the
gauge feels sluggish, lower it if a single message dominates.

The lexicon is deliberately small and readable. It is not a trained model, and it
will miss sarcasm, idiom, and context.

## Licence

[MIT](LICENSE) © 2026 Chunduru Suhaas — covering the code in this repository.

`Project Report.pdf` is excluded: it is the four-member team's work, included for
reference, with rights reserved by its authors.
