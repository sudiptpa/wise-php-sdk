# Changelog

All notable changes to this project will be documented in this file.

## [0.2.0] - 2026-12-23

### Added
- `UpdateQuoteRequest` takes `targetAccount` and `payOut`, so a quote can be updated with the recipient before the transfer is created. `Quote` exposes `targetAccount` and `payOut`.
- `CreateRecipientAccountRequest` takes `ownedByCustomer`.
- `CreateAuthenticatedQuoteRequest` takes `targetAccount`, `payOut`, `preferredPayIn` and `paymentMetadata`.
- `GetBalanceStatementRequest` takes `statementLocale`.
- `CompareProvidersRequest` accepts the `payInMethod`, `midMarketRate`, `wiseFee`, `wiseEstimatedDelivery` and `wiseQuoteCreatedTime` options.
- `recipientAccount()->requirements()` and `refreshRequirements()` return the recipient account types and fields Wise requires for a quote, and the fields that appear once earlier values are known (for example `address.state` after `address.country` is `US`).
- `recipientAccount()->search()` lists recipients a page at a time with `currency`, `types`, `ownedByCustomer`, `size` and `seekPosition` filters. `recipientAccount()->deactivate()` deactivates a recipient. `recipientAccount()->list()` takes an optional `currency`.
- `transfer()->deliveryEstimate()` returns the time Wise expects a transfer to arrive, with an optional `timezone` for the formatted text.
- `transfer()->payments()` lists the completed payments that funded a transfer. Wise allows personal API tokens to fund transfers only for accounts based in the US, CA, AU, NZ, SG and MY.
- `comparison()->get()` compares price and delivery speed across providers for a route. Build the query with `CompareProvidersRequest::forSendAmount()` or `forRecipientGetsAmount()`. Provider types are `bank`, `moneyTransferProvider` and `travelMoney`, written as Wise accepts them.
- `recipientAccount()->checkCompatibility()` checks a recipient against a quote before a transfer is created, and returns any bank verification result in `ConfirmationResult`. The verification part is built from the Wise docs and is not tested against a live response, because the sandbox does not return one.
- `ClientCredentialsTokenProvider` gets a client credentials token and renews it shortly before it expires.
- `CreateUserTokenRequest::clientCredentials()` and `registrationCodeForEmail()`.
- `UserToken` now has `expiresAt`, `refreshTokenExpiresIn`, `refreshTokenExpiresAt`, `scope` and `createdAt`, and an `accessTokenExpiry()` helper.
- `transfer()->list()` with `ListTransfersRequest` filters, and `transfer()->cancel()`.
- Extra `Transfer` fields: type, reference, source and target amounts, rate, created time, customer transaction id and active issues flag.
- `WebhookSignatureVerifier` for the RSA signature Wise sends in `X-Signature-SHA256`, with `sandbox()` and `production()` key presets and support for several keys during rotation.
- `CreateWebhookSubscriptionRequest::for()` builds the documented `trigger_on` and `delivery` body.
- `WebhookEvent` now reads the subscription id, schema version, resource, profile and account ids, states, `occurred_at` and the schema 4.1.0 `type`. New `sentAtTimestamp()` helper for replay checks.
- `bankAccountDetails()->get()` returns one set of account details by id. Wise supports GB, US and BE for this call.
- `ext-openssl` is now a required extension.

### Changed
- `RecipientAccount::$confirmationOutcome` is replaced by `RecipientAccount::$confirmations`, a `ConfirmationResult` that matches the `confirmations` object Wise returns. The old property read a key Wise never sends, so it was always null. `ConfirmationOutcome` is removed.

### Fixed
- `contact()->create()` sends the `identifier` key Wise expects. It sent `rawIdentifier` before and Wise rejected it with a 400.
- `Contact::$id` is now a string, because Wise returns a UUID. It was always `null` before. `currency` and `rawIdentifier` stay on the model but Wise does not return them.
- `address()->list($profileId)` sends the `profile` query Wise expects. It sent `profileId`, which Wise ignores, so every address came back. `Address::$profileId` and `Address::$country` are filled from Wise's `profile` and `details.country`, and were `null` before.
- `balance()->totalFunds()` reads the overdraft values from the nested `overdraft` object Wise returns. They were `null` before.
- `balance()->capacity()` returns `hasLimit` and `depositLimit`, the fields Wise documents.
- `BankAccountDetail::$currency` reads the currency code from the object Wise returns. It was `null` before.
- `BankAccountDetailsOrder::$id` is now a string, because Wise returns a UUID. It also exposes `currency`, `balanceId` and `accountDetailsId`.
- `rate()->list()` accepts `source` or `target` on its own. Wise returns every rate for that currency.
- `balance()->create()` and `balance()->move()` send the `X-idempotence-uuid` header Wise requires, and take an optional `$idempotenceKey` for safe retries. Both calls failed with a 400 before.
- `balance()->list()` asks for `STANDARD` balances when no type is given, because Wise requires the `types` query.
- `POST /oauth/token` sends the client id and secret as HTTP Basic auth, as Wise requires. The secret is no longer in the form body, and each grant sends only its documented fields.
- OAuth errors use `error_description` as the exception message.
- `quote()->get()` and `quote()->update()` accept UUID quote ids.
- `balance()->capacity()` and `bankAccountDetails()->listOrders()` send the `currency` query Wise requires.
- Webhook subscription ids are strings (UUIDs), not integers.
- `examples/handle_webhook.php` used headers Wise does not send. It now uses `X-Delivery-Id` and `X-Test-Notification`.

### Deprecated
- `CreateUserTokenRequest::registrationCode()`. Wise requires the user's email for this grant, so use `registrationCodeForEmail()`.
- `WebhookVerifier` (HMAC). Wise signs with RSA, so use `WebhookSignatureVerifier`.

## [0.1.0] - 2026-02-23
- Initial production-ready SDK scaffold.
- Transport-agnostic architecture with rich immutable models.
- Quote, Recipient Account, Transfer, Payment, Webhook, Activity, and Profile resources.
- Dual auth support for API token and OAuth2 access-token providers.
- Hardened middleware and exception mapping (sanitized logging, retry-after parsing).
- Added transfer requirements endpoint and stricter transport/error regression tests.
- Added `activity()->iterate()` cursor iterator helper.
- Added webhook replay protection utility (`WebhookReplayProtector`) and in-memory replay store.
- Added `docs/API_REFERENCE.md` endpoint reference.
- Added manual GitHub Actions sandbox check workflow and runbook (`docs/SANDBOX_CHECKS.md`).
