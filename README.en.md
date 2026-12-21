<div align="center">

# malziPROMPT

**Simple questions, a good prompt.**<br>
Teenagers build a request for their own AI step by step, in seven building blocks and without an account.

[![Test chain](https://img.shields.io/github/actions/workflow/status/malziland/malziPROMPT/pruefung.yml?branch=main&style=flat-square&label=Test%20chain&logo=githubactions&logoColor=white)](https://github.com/malziland/malziPROMPT/actions/workflows/pruefung.yml)
[![Version](https://img.shields.io/github/v/release/malziland/malziPROMPT?style=flat-square&label=Version&color=17677f)](https://github.com/malziland/malziPROMPT/releases/latest)
[![License: MIT](https://img.shields.io/badge/License-MIT-17677f?style=flat-square)](LICENSE)
[![Last change](https://img.shields.io/github/last-commit/malziland/malziPROMPT?style=flat-square&label=Last%20change&color=17677f)](https://github.com/malziland/malziPROMPT/commits/main)<br>
[![PHP 8.5 or newer](https://img.shields.io/badge/PHP-8.5%2B-777BB4?style=flat-square&logo=php&logoColor=white)](docs/SELF-HOSTING.md#voraussetzungen)
[![No database](https://img.shields.io/badge/Database-none-17677f?style=flat-square)](docs/ARCHITECTURE.md)
[![PHPStan in the test chain](https://img.shields.io/badge/PHPStan-in%20the%20test%20chain-17677f?style=flat-square)](docs/VERIFICATION.md#die-prüfkette)
[![Secret scan with gitleaks](https://img.shields.io/badge/gitleaks-secret%20scan-17677f?style=flat-square)](docs/VERIFICATION.md#die-prüfkette)
[![Dependabot active](https://img.shields.io/badge/Dependabot-active-17677f?style=flat-square&logo=dependabot&logoColor=white)](.github/dependabot.yml)<br>
[![Code of conduct](https://img.shields.io/badge/Code%20of%20conduct-available-17677f?style=flat-square)](CODE_OF_CONDUCT.md)
[![Citable](https://img.shields.io/badge/citable-CITATION.cff-17677f?style=flat-square)](CITATION.cff)

**[Try it at malziprompt.at](https://malziprompt.at/)** · [Run your own](#run-your-own) · [All guides](docs/README.md) · [FAQ](docs/HAEUFIGE-FRAGEN.md) · [Deutsch](README.md)

<img src="docs/bilder/02-frage.png" width="300" alt="A question from malziPROMPT on a phone: on top why it matters, below three suggestions to tap and a field for a free answer">

</div>

The tool itself, the documentation, code comments and commit messages are in German. This page is the English counterpart of the German README; linked documents are in German.

## Why?

Studies show that teenagers usually give an AI a short one-sentence request and rarely follow up, and common AIs rarely ask back for grade, scope or purpose. malziPROMPT collects these details first. Studies, measurement and their limits: [Why malziPROMPT exists](docs/WARUM-MALZIPROMPT.md).

**Who it is for:** students who use AI at school and for learning, and everyone who works with them: teachers, parents, workshop leaders, youth work. The grade selection offers every school and grade, from primary school to the final exams, because parents and teachers also use the tool for younger children. Who may use it themselves is stated in the privacy policy (see [Security and privacy](#security-and-privacy)).

For now malziPROMPT is meant for Austria: the grade selection knows Austrian schools, suggestions on subject matter come from the Austrian curricula, and the prompt tells the AI that the person goes to school in Austria.

## What it does

**For teenagers**

- **No account, nothing to install:** open the page, tap school and grade, start.
- **Questions with suggestions to tap:** a free answer is always possible. It only asks what changes the result, and nothing twice.
- **A long, fully written prompt** in seven building blocks to copy into their own AI, for example ChatGPT, Gemini, Claude or Le Chat.
- **In the browser, on a phone or a computer.** Waiting, a new question and errors are announced to screen readers; a test with a real screen reader is still pending.

**For teachers and workshop leaders**

- **Matched to the grade:** the AI knows the grade from the start; suggestions on subject matter come from the curricula.
- **Nobody reads along:** no conversation is stored on the server, not for teachers either.
- **Workshop codes:** an installation can admit only groups with a code, each code with a last valid day and its own quota.
- **Booklets as PDF:** a quick guide and a handbook, linked in the page footer.

**For operators**

- **Simple web space is enough:** PHP without a database and without Composer.
- **Costs under control:** limits per day, per sender and per workshop code, emergency switches without a restart.
- **Your details kept apart from the code:** the legal notice and privacy policy get the operator details at build time from a separate file.
- **Verifiable:** every installation states its version and commit at `/version.txt`.

## How it works for the user

1. **Tap school and grade.** This is the first step and works by tapping only. The AI knows the grade from the start and adapts words and sentence length.
2. **The idea.** A few words are enough, for example "presentation on fast fashion".
3. **Questions with suggestions.** The page shows one question at a time, each with a sentence on why it matters and with suggestions from the AI to tap; a free answer is always possible. It only asks what is not yet settled and changes the result, and nothing twice. Key figures come first, as exact values, for example speaking time or time until the test.
4. **The finished prompt.** At the end the AI assigns everything collected to the seven building blocks and writes it out, without inventing anything about the person. The server inserts the fixed sentences and checks that nothing the person stated gets lost.

| | |
|---|---|
| ![Choosing school and grade](docs/bilder/05-handy.png) | ![Idea after choosing the grade](docs/bilder/01-start.png) |
| The start: tap school and grade | After choosing the grade: the idea |
| ![A question with three suggestions](docs/bilder/02-frage.png) | ![FORM with multiple choice](docs/bilder/03-fix.png) |
| A question with three suggestions and a free answer | FORM with multiple choice; the server inserts EHRLICHKEIT as a fixed sentence |
| ![The finished prompt, ready to copy](docs/bilder/04-fertig.png) | ![Info section with questions and answers](docs/bilder/06-infoteil.png) |
| The finished prompt, ready to copy | Info section with questions and answers below the tool |

All screenshots show sample data from the test package with a fake AI, in phone format (re-record: [`werkzeuge/readme_bilder.mjs`](werkzeuge/readme_bilder.mjs)).

**The seven building blocks**

| Building block | Content |
|---|---|
| AUFGABE (task) | what the AI should deliver |
| WOZU (purpose) | occasion and goal |
| HINTERGRUND (context) | grade, school, what the person already knows, where they are stuck, their own material, subject knowledge for the task |
| FORM (format) | length, structure, language, format |
| EHRLICHKEIT (honesty) | fixed sentence: admit uncertainty instead of guessing |
| PASST WENN (acceptance criteria) | short checkpoints that can be answered yes or no |
| ERST FRAGEN (ask first) | fixed sentence: ask first if something important is missing; a wish of the person's own replaces it |

On request an example (BEISPIEL) is added as a model. malziPROMPT never runs the prompt itself: teenagers copy it into their own AI. How the flow works in detail and why: [AI in malziPROMPT](docs/KI.md) and [Decisions](docs/entscheidungen/README.md).

## How it works inside

```
Browser (index.html)  ──POST──>  api.php  ──HTTPS──>  Claude (api.anthropic.com)
   conversation in tab             checks, counts, seals
```

The conversation lives in the browser tab. At each step the browser sends it to `api.php` on your own web space. The server builds exactly one request to the AI from it, checks the answer, counts the cost and seals the history so that nobody can slip in foreign answers. It assembles the finished prompt from the AI's fields and its own fixed sentences. There is no central service in between: every installation talks directly to its AI provider. Flow, seal, counters and limits: [Architecture](docs/ARCHITECTURE.md).

## Run your own

**What you need:** simple web space with PHP 8.5 or newer (with `curl` and `mbstring`), HTTPS and Apache with `.htaccess` support. No database, no Composer. Plus your own API key at Anthropic (or, as the fallback, at Mistral), and on your own computer git, Python 3.9 or newer and PHP on the command line, because building happens there.

| Step | Guide |
|---|---|
| 1. Get it and try it free of charge | [Run it locally in five minutes](#run-it-locally-in-five-minutes) |
| 2. Your own name, icon and address | [Self-hosting, section 2](docs/SELF-HOSTING.md#2-name-adresse-und-betreiber-anpassen) |
| 3. Legal notice and privacy policy | [Legal texts](docs/RECHTSTEXTE.md) |
| 4. AI provider and settings | [Self-hosting, sections 3 and 4](docs/SELF-HOSTING.md#3-ki-anbieter-einrichten) |
| 5. Build, enter the key, upload, verify | [Self-hosting, section 5](docs/SELF-HOSTING.md#5-bauen-schlüssel-eintragen-hochladen), [Operations](docs/RUNBOOK.md) |
| 6. Update later | [Releasing and updating](docs/VEROEFFENTLICHEN.md#eine-installation-aktualisieren) |

Little technical experience? An AI assistant can [guide you step by step](docs/INSTALLATION-MIT-KI.md).

> **Responsibility and trademark:** whoever runs an installation is responsible for its legal notice, privacy policy and the costs at the AI provider. The name and icon of malziPROMPT are not covered by the MIT License: your version gets its own name and its own icon ([TRADEMARK.md](TRADEMARK.md)).

### Run it locally in five minutes

Requirements: git, Python 3.9 or newer and PHP 8.5 or newer on the command line (with `curl` and `mbstring`). No API key, no cost: the test package answers with a fake AI that knows a few fixed examples (such as "Präsentation über London"; the list is at the top of [`lib/ki/schein_ki.php`](lib/ki/schein_ki.php)).

```bash
git clone https://github.com/malziland/malziPROMPT.git
cd malziPROMPT
python3 -I werkzeuge/paket.py --test             # build the test package with the fake AI
php -S localhost:8765 -t dist/malziprompt-test   # open http://localhost:8765/
```

## Security and privacy

Most users are minors. The design reflects that:

- **No account, no cookies, no trackers**, no connections to third parties from the browser.
- **The conversation lives only in the browser tab** (`sessionStorage`) and is gone when the tab is closed. Only a workshop code, if one is required, stays stored in the browser.
- **What is typed goes to the AI via the server**, by default Claude Haiku by Anthropic. The server only passes it on and writes it nowhere. The IP address is not sent to the AI. Mistral via the EU endpoint can be switched on as a fallback ([AI in malziPROMPT](docs/KI.md)).
- **The server stores only counters** (requests and euros per day, per workshop code, finished prompts) and, for per-sender rate limiting, a pseudonymous short value of the IP address (HMAC with a secret key and the date) that the first request on a later day deletes.
- **At Anthropic** the commercial terms with data processing apply; inputs are not used for training. Without Zero Data Retention, Anthropic keeps inputs and outputs for up to 30 days. Sources: [Privacy for operators](docs/DATENSCHUTZ-BETREIBER.md), section 3.
- **The interface protects itself:** it only accepts requests from its own page, checks the seal over the history, reserves costs before each request and limits per sender and day. The pages carry a Content Security Policy with the hash of every script; no script and no font comes from foreign servers.

The privacy policy of each installation is binding. The template is [`web/datenschutz-vorlage.html`](web/datenschutz-vorlage.html); operators read [Privacy for operators](docs/DATENSCHUTZ-BETREIBER.md). Assets, measures and accepted residual risks: [Security model](docs/SECURITY-MODEL.md). Found a vulnerability? Please [report it confidentially](SECURITY.md).

## Technology and quality

PHP 8.5 without a framework and without extra packages, build tools in Python with the standard library only, JavaScript without a framework. The pages are built from templates, with embedded font and a Content Security Policy.

Every change goes through the same test chain, locally as in CI on the smallest and the newest supported PHP version: syntax, guards against growing code and against private content, static analysis with PHPStan, building the test and upload packages, server tests, golden outputs, a key scan with gitleaks and a run in a real browser up to the finished prompt. It costs nothing: a fake AI and a stub instead of a real AI.

```bash
python3 -I werkzeuge/paket.py --test   # build the test package
php tests/lauf_alle.php                # server tests against the test package, free of charge
sh werkzeuge/pruefkette.sh             # everything as in CI: syntax, guards, PHPStan, packages, tests, golden outputs, gitleaks, browser
git config core.hooksPath .githooks    # once: key scan and php -l before each commit
```

`php tests/lauf_alle.php` stops if the test package does not match the source. The upload package is only built when these tests pass. The run itself reports the number of tests. What the test chain proves and what it does not: [Evidence](docs/VERIFICATION.md).

| Location | Content |
|---|---|
| `web/` | page templates, `api.php`, `.htaccess`, icons, booklets as PDF |
| `web/seite/` | styling and script of the page, inserted at build time |
| `web/intern/` | settings template and access lock; on the server, key and counters live here too |
| `lib/server/` | steps of a request to `api.php`: access, counters, cost, evaluation |
| `lib/regeln/` | rule book: answer formats, checks of the answers, building blocks and fixed sentences, by topic |
| `lib/ki/` | connection to Claude, Mistral as the fallback, fake AI for tests |
| `prompts/` | instructions for the AI: questions, assignment, interpretation |
| `assets/` | font and icons embedded at build time |
| `werkzeuge/` | package build, page build with Content Security Policy, key entry, test chain and guards |
| `tests/` | server tests, golden outputs, browser tests, flow simulator with invented cases |
| `docs/` | documentation, decisions, curriculum data, screenshots |

Which file does what and where to change what: [Architecture](docs/ARCHITECTURE.md). All guides and documents by purpose: [docs/README.md](docs/README.md).

## What it is not

- **Not an AI that solves tasks.** malziPROMPT only builds the request. Teenagers get the answer from their own AI.
- **Not a prompt store.** There is no history and no account; what was in the tab is gone once it is closed.
- **Not a tool for reading along.** Teachers, parents and operators do not see what was typed.
- **No ready-made upload file.** Your own installation is built on your own computer, with your own details.

## Limits

- The quality of the questions depends on the AI. It can be wrong, make off-target suggestions or invent things. Fixed sentences, fixed answer formats and the server's checks limit this; they do not prevent it.
- The automated tests run without a real AI (fake AI and stub). Whether the finished prompts lead to better answers from real AIs only a measurement with real AIs can show; the operator's measurement and its limits are in [Why malziPROMPT exists](docs/WARUM-MALZIPROMPT.md).
- There is one shared daily limit for everyone. Once reached, it continues the next day.
- The page is German only and knows only Austrian schools and curricula.
- A trial with a real class and a test with a real screen reader are still pending.

## Is what runs really what is published here?

Every package carries its identifier: version from [`VERSION`](VERSION) and commit.

```bash
curl -s https://malziprompt.at/version.txt   # "malziPROMPT <version>+<commit>"
git rev-parse --short HEAD                   # in the repository, at the tagged state
```

If the commit matches, the package was built from exactly this state. A suffix `.geaendert` would mean: built with uncommitted changes; `--live` refuses that. It does not prove that the files on the server are unchanged since.

malziprompt.at currently still runs a build from before publication; from the next upload on, the site carries an identifier from this repository.

## How it was made

Code and documentation of malziPROMPT were written with the help of the AI assistant Claude Code (Anthropic); every change goes through the same test chain as any other contribution. Why it is built this way is in the [decisions](docs/entscheidungen/README.md), what changed in the [CHANGELOG](CHANGELOG.md). The version number is in [`VERSION`](VERSION).

## Contributing

Bug reports, feedback from the classroom and improvements are welcome: [Contributing](CONTRIBUTING.md) · [Getting help](SUPPORT.md) · [Code of conduct](CODE_OF_CONDUCT.md) · [Changes](CHANGELOG.md)

Please do not report security issues publicly: [SECURITY.md](SECURITY.md). Never post real names or data of students in issues, tests or examples.

## Citing

Citation details are in [CITATION.cff](CITATION.cff); GitHub also shows them under "Cite this repository".

## License and trademark

[MIT](LICENSE) – © 2026 malziland – learning | training | consulting e.U. (Christoph Krieger)

**Name and marks are excluded** ([TRADEMARK.md](TRADEMARK.md)): the code may be reused, the name malziPROMPT, the word mark and the icon may not. The PDF booklets are under CC BY 4.0, third-party font and icons under their own licenses; everything per component in [Licenses](docs/LIZENZEN.md).

ChatGPT, Gemini, Claude and Mistral are trademarks of their respective owners. malziPROMPT is an independent project and not affiliated with any of these companies.

## Disclaimer

malziPROMPT is provided without warranty (see [LICENSE](LICENSE)). What the AI writes may contain errors. Anyone who runs malziPROMPT themselves is responsible for their own operation, their own legal texts and the costs at the AI provider. The documents in this repository describe what the software does; they are not legal advice.
