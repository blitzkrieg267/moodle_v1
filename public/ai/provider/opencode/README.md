# OpenCode AI provider (`aiprovider_opencode`)

Lets Moodle's built-in AI subsystem use [OpenCode](https://opencode.ai/docs/zen) as its provider. All you need is an
API key. Supports Moodle's **Generate text**, **Summarise text** and **Explain text** actions, which is what the
KRECK AI Assistant uses.

## Set up (administrator)

1. **Install** the plugin (upload the zip at *Site administration > Plugins > Install plugins*, or copy this folder to
   `ai/provider/opencode`) and run *Site administration > Notifications*.
2. **Get a key.** Sign in at <https://opencode.ai/console>, add credits (pay-as-you-go), then under
   *Account > Personal API keys* click *Add API key*. A key that only calls models can be created as
   *Restricted* with *Models: Request*. The key is shown once; copy it.
3. **Add the provider.** *Site administration > General > AI > AI providers > Create a new provider instance*.
   Choose **OpenCode**, give the instance a name, paste the key, press *Create instance*.
4. **Enable it.** Press *Enable* next to the new instance in the list (Moodle creates instances switched off).
5. **Optional: choose a model.** Use *Settings* beside an action. The **AI model** list is read live from OpenCode and
   grouped as *Recommended*, *Other paid models* and *Free tier*, with prices per 1M tokens. Pick *Custom model ID*
   to type any other ID. Press **Test this model** to send one tiny request and see in plain words whether the key and
   model work, before saving. You can also set the maximum reply length and system instruction there.
   **The default is NOT free**: it is the paid Claude Haiku 5.5 (about $0.10 in / $0.50 out per 1M tokens).
6. Turn on the AI features that use it (for the KRECK assistant: *Site administration > Plugins > Local plugins > KRECK >
   AI Assistant*).

## How it talks to OpenCode

- One endpoint for every model: OpenAI Chat Completions at
  `https://opencode.ai/inference/openai/v1/chat/completions` (pay-as-you-go) or
  `https://opencode.ai/inference/go/openai/v1/chat/completions` (Go plan). OpenCode documents that every paid text
  model also works on this API and translates when needed.
- `Authorization: Bearer <key>`; a stable per-user `x-opencode-session` (a hash, no personal data) and a
  `moodle-aiprovider-opencode` user agent.
- The `user` field is a one-way hash of site and user ids.
- Errors: 401 bad key, 402 no credit, 403 key lacks permission or a free-tier model was chosen, 429 rate limit.

## Things to know

- **Do not use free or "stealth" models with learner data.** OpenCode's privacy page lists some free and trial models
  that keep requests, use them for training, or log them. Pick a paid model and read
  <https://opencode.ai/docs/zen#privacy>: for example, OpenAI and Anthropic models are retained by those providers
  for 30 days; most open models are zero-retention.
- **Free-tier models probably do not work from Moodle.** OpenCode's documentation says they are only available inside
  the OpenCode app and answer HTTP 403 elsewhere, even with a key. They are listed (marked "free tier") so you can try
  them with *Test this model*; this has not been verified with a real key.
- The model list is cached for an hour. If OpenCode cannot be reached, a built-in short list of paid models is shown.
- **Go plan** is designed for coding agents and has its own limits; the pay-as-you-go plan is the default and
  recommended for a school site.
- The API key is stored in the Moodle database, like every other AI provider's key.
- Moodle's own AI log stores prompts and replies in plain text.
- If you set a custom endpoint it must start with `https://`; otherwise it is ignored.

## Tests

`vendor/bin/phpunit --testsuite aiprovider_opencode_testsuite` (41 tests; uses a mocked HTTP client; no key or network needed).
