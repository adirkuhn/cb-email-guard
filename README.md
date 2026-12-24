# CB Email Guard

WooCommerce plugin that checks the email address customers type at checkout, at registration and when they
change it in My account.

- **Typos:** "Did you mean ana@gmail.com?" for mistyped domains (`gamil.com`, `hotmail.con`, `gmail.om`,
  `yahoo.br`…), shown live under the field with a one-click fix. Modes: off, suggest (the address as typed
  is accepted on the next submit), or require the fix. Extra domains can be added.
- **Disposable addresses:** blocked with the bundled
  [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) list (CC0).
  Listed domains that are a typo of a known provider (`hotmai.com`) are treated as typos, not blocked.
- **Test domains:** always blocked: `example.com`, `example.net`, `example.org` and anything under `.test`,
  `.example`, `.invalid` or `localhost` (RFC 2606 / RFC 6761). They never receive mail; test bots use them
  (`checkout.test@example.com`). An allow rule still admits them.
- **Relay services** (duck.com, Firefox Relay, SimpleLogin, addy.io, Proton Pass…): optional block.
- **`+tag` addresses:** allow all, block suspicious tags (only digits, or a dot: typical of spam sign-ups such
  as `john+12345@example.com`) or block all.
- **Own rules:** one per line; a domain covers its subdomains; in an address `*` = any text, `?` = one
  character, `#` = one or more digits (`*+#@example.org`). An allow list wins over every block.
- Modes off / test (shop managers only) / live; each form can be switched on or off; editable messages
  (empty = translated default).
- Admin: WooCommerce → Proteção de e-mail: settings with a live address tester, and the last 200 refused
  addresses with "Allow".
- Checks run on the classic checkout, the Store API checkout, WooCommerce and WordPress registration, and
  account email changes.

Requirements: PHP 8.1+, WooCommerce 8.0+ (HPOS compatible).

## API

`POST /wp-json/cb-email-guard/v1/check` — live hint for a typed address. Contract: [`openapi.yaml`](openapi.yaml).

## Data

Options: `cb_email_guard_settings` (settings), `cb_email_guard_log` (last refused addresses, not autoloaded).
Transients `cbeg_w_<md5>`: addresses whose typo suggestion was shown (2 hours).

## Development

    phpunit            # domain tests, no WordPress needed

Refresh `data/disposable-domains.txt` before a release (see `data/README.md`). Releases: push a tag equal to the
`Version` header (`v0.1.0`); the workflow tests, builds `cb-email-guard.zip` + `cb-hub.json` and publishes them.
