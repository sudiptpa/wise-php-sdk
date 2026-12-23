# Upgrade Guide

## 0.1 to 0.2
- `userTokens()->create()` now sends the client id and secret as a Basic `Authorization` header and leaves the secret out of the form body. No change is needed in your code.
- Replace `CreateUserTokenRequest::registrationCode()` with `registrationCodeForEmail()`. Wise rejects the registration code grant without the user's email.
- `ext-openssl` is now required.
- Replace `WebhookVerifier` with `WebhookSignatureVerifier::sandbox()` or `::production()`. The old HMAC check never matched Wise deliveries.
- `WebhookSubscription::$id` is now a string. Subscription id arguments accept `int|string`.
- `balance()->capacity()` and `bankAccountDetails()->listOrders()` take an optional currency. Wise rejects calls without it, so pass one.
- Build subscriptions with `CreateWebhookSubscriptionRequest::for()`. The old constructor body is still sent when `triggerOn` is not set.

## 0.x to 0.1
- Initial release; no upgrade actions required.
