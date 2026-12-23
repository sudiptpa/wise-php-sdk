# Wise API Status Matrix

Reference sources:
- Wise API reference: https://docs.wise.com/api-reference
- Deprecated APIs: https://docs.wise.com/api-reference/deprecated

Status legend:
- `Implemented`: available in this SDK today.
- `Planned`: current (non-deprecated) Wise API resource, not implemented yet.
- `Skipped (Deprecated)`: listed under Wise deprecated APIs and intentionally excluded.

## Implemented Endpoint Coverage

| Resource | Endpoint | Status | Notes |
|---|---|---|---|
| Profile | `GET /v2/profiles` | Implemented | list |
| Profile | `GET /v2/profiles/{profileId}` | Implemented | get |
| Quote | `POST /v3/quotes` | Implemented | create unauthenticated |
| Quote | `POST /v3/profiles/{profileId}/quotes` | Implemented | create authenticated |
| Quote | `GET /v3/profiles/{profileId}/quotes/{quoteId}` | Implemented | get |
| Quote | `PATCH /v3/profiles/{profileId}/quotes/{quoteId}` | Implemented | update |
| Recipient Account | `POST /v1/accounts` | Implemented | create |
| Recipient Account | `GET /v1/accounts` | Implemented | list, optional currency filter |
| Recipient Account | `GET /v2/accounts` | Implemented | paged search with filters, leaves out the profile's own balance accounts |
| Recipient Account | `DELETE /v1/accounts/{accountId}` | Implemented | deactivate |
| Recipient Account | `GET /v1/accounts/{accountId}` | Implemented | get |
| Recipient Account | `POST /v1/accounts/{accountId}/quotes/{quoteId}/compatibility` | Implemented | check a recipient against a quote. Confirmation results are untested live, the sandbox returns none |
| Recipient Account | `GET /v1/quotes/{quoteId}/account-requirements` | Implemented | fields needed for a route |
| Recipient Account | `POST /v1/quotes/{quoteId}/account-requirements` | Implemented | refresh fields from values entered so far |
| Transfer | `POST /v1/transfers` | Implemented | create |
| Transfer | `GET /v1/transfers/{transferId}` | Implemented | get |
| Transfer | `GET /v1/transfers` | Implemented | list with filters |
| Transfer | `PUT /v1/transfers/{transferId}/cancel` | Implemented | cancel |
| Transfer | `GET /v1/delivery-estimates/{transferId}` | Implemented | expected arrival time |
| Transfer | `POST /v1/transfer-requirements` | Implemented | requirements |
| Payment | `POST /v3/profiles/{profileId}/transfers/{transferId}/payments` | Implemented | fund transfer |
| Webhook | `POST /v3/applications/{clientKey}/subscriptions` | Implemented | create app subscription |
| Webhook | `GET /v3/applications/{clientKey}/subscriptions` | Implemented | list app subscriptions |
| Webhook | `GET /v3/applications/{clientKey}/subscriptions/{subscriptionId}` | Implemented | get app subscription |
| Webhook | `DELETE /v3/applications/{clientKey}/subscriptions/{subscriptionId}` | Implemented | delete app subscription |
| Webhook | `POST /v3/applications/{clientKey}/subscriptions/{subscriptionId}/test-notifications` | Implemented | app test notification |
| Webhook | `POST /v3/profiles/{profileId}/subscriptions` | Implemented | create profile subscription |
| Webhook | `GET /v3/profiles/{profileId}/subscriptions` | Implemented | list profile subscriptions |
| Webhook | `GET /v3/profiles/{profileId}/subscriptions/{subscriptionId}` | Implemented | get profile subscription |
| Webhook | `DELETE /v3/profiles/{profileId}/subscriptions/{subscriptionId}` | Implemented | delete profile subscription |
| Activity | `GET /v1/profiles/{profileId}/activities` | Implemented | list and iterate |
| Contact | `POST /v2/profiles/{profileId}/contacts` | Implemented | direct identifier creation |
| Currencies | `GET /v1/currencies` | Implemented | list supported currencies |
| Address | `POST /v1/addresses` | Implemented | create address |
| Address | `GET /v1/addresses` | Implemented | list addresses |
| Address | `GET /v1/addresses/{addressId}` | Implemented | get address |
| Address | `GET /v1/address-requirements` | Implemented | generic requirements |
| Address | `POST /v1/address-requirements` | Implemented | resolve requirements by payload |
| Balance Statement | `GET /v1/profiles/{profileId}/balance-statements/{balanceId}/statement.json` | Implemented | statement export in json |
| Bank Account Details | `POST /v1/profiles/{profileId}/account-details-orders` | Implemented | create account details order |
| Bank Account Details | `POST /v3/profiles/{profileId}/bank-details` | Implemented | create bank details |
| Bank Account Details | `GET /2026Q4/balances/account-details/{id}` | Implemented | get by id (GB, US, BE only) |
| Bank Account Details | `GET /v1/profiles/{profileId}/account-details` | Implemented | list account details |
| Bank Account Details | `GET /v3/profiles/{profileId}/account-details-orders` | Implemented | list orders |
| Bank Account Details | `POST /v1/profiles/{profileId}/account-details/payments/{paymentId}/returns` | Implemented | mark payment return |
| Balance | `POST /v4/profiles/{profileId}/balances` | Implemented | create |
| Balance | `GET /v4/profiles/{profileId}/balances` | Implemented | list |
| Balance | `GET /v4/profiles/{profileId}/balances/{balanceId}` | Implemented | get |
| Balance | `DELETE /v4/profiles/{profileId}/balances/{balanceId}` | Implemented | close |
| Balance | `POST /v2/profiles/{profileId}/balance-movements` | Implemented | move between balances |
| Balance | `GET /v1/profiles/{profileId}/balance-capacity` | Implemented | capacity |
| Balance | `POST /v1/profiles/{profileId}/excess-money-account` | Implemented | add excess money account |
| Balance | `GET /v1/profiles/{profileId}/total-funds/{currency}` | Implemented | total funds |
| Comparison | `GET /v4/comparisons` | Implemented | price and speed across providers |
| Rate | `GET /v1/rates` | Implemented | list rates with optional filters |
| User | `GET /v1/me` | Implemented | current user |
| User | `GET /v1/users/{userId}` | Implemented | get user |
| User | `POST /v1/users/exists` | Implemented | user exists check |
| User | `POST /v1/user/signup/registration_code` | Implemented | create registration code |
| User | `PUT /v1/users/{userId}/contact-email` | Implemented | update contact email |
| User | `GET /v1/users/{userId}/contact-email` | Implemented | get contact email |
| User Tokens | `POST /oauth/token` | Implemented | client credentials, authorization code, refresh and registration code grants |

## Out of Scope For Current Phase (Non-Deprecated)

These resources are available in Wise's current API reference, but are intentionally deferred in this phase while we focus on payment-core reliability and operational safety.

| Resource | Status | Reason |
|---|---|---|
| Recipient confirmation acceptance (`PATCH /accounts/{accountId}/confirmations`) | Planned | the sandbox never creates a confirmation, so it cannot be tested yet |
| List transfer payments (`GET /transfers/{transferId}/payments`) | Planned | personal tokens cannot fund transfers outside US, CA, AU, NZ, SG and MY (SCA applies), so a populated response cannot be tested yet |
| 3D Secure Authentication | Planned | not in current payment-core SDK scope |
| Additional Customer Verification | Planned | not in current payment-core SDK scope |
| Batch Group | Planned | not in current payment-core SDK scope |
| Bulk Settlement | Planned | not in current payment-core SDK scope |
| Card | Planned | not in current payment-core SDK scope |
| Card Kiosk Collection | Planned | not in current payment-core SDK scope |
| Card Order | Planned | not in current payment-core SDK scope |
| Card Transaction | Planned | not in current payment-core SDK scope |
| Claim Account | Planned | not in current payment-core SDK scope |
| Comparison | Planned | not in current payment-core SDK scope |
| Delivery Estimate | Planned | not in current payment-core SDK scope |
| Direct Debit Account | Planned | not in current payment-core SDK scope |
| Disputes | Planned | not in current payment-core SDK scope |
| FaceTec | Planned | not in current payment-core SDK scope |
| JOSE | Planned | not in current payment-core SDK scope |
| KYC Review | Planned | not in current payment-core SDK scope |
| Multi Currency Account | Planned | not in current payment-core SDK scope |
| One Time Token | Planned | not in current payment-core SDK scope |
| Partner Cases | Planned | not in current payment-core SDK scope |
| Payin Deposit Detail | Planned | not in current payment-core SDK scope |
| Push Provisioning | Planned | not in current payment-core SDK scope |
| Simulation | Planned | not in current payment-core SDK scope |
| Spend Controls | Planned | not in current payment-core SDK scope |
| Spend Limits | Planned | not in current payment-core SDK scope |
| Strong Customer Authentication | Planned | not in current payment-core SDK scope |
| User Security | Planned | not in current payment-core SDK scope |

## Deprecated API Groups (Intentionally Skipped)

| Deprecated Group | Status | Reason |
|---|---|---|
| Account (deprecated group) | Skipped (Deprecated) | excluded by SDK policy |
| Payment (deprecated group) | Skipped (Deprecated) | excluded by SDK policy |
| Quote (deprecated group) | Skipped (Deprecated) | excluded by SDK policy |
| Recipients (deprecated group) | Skipped (Deprecated) | excluded by SDK policy |
