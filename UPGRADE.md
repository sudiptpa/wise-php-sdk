# Upgrade Guide

## 0.1 to 0.2
- `ext-openssl` is now required.
- Replace `WebhookVerifier` with `WebhookSignatureVerifier::sandbox()` or `::production()`. The old HMAC check never matched Wise deliveries.
- `WebhookSubscription::$id` is now a string. Subscription id arguments accept `int|string`.
- `balance()->capacity()` and `bankAccountDetails()->listOrders()` take an optional currency. Wise rejects calls without it, so pass one.
- Build subscriptions with `CreateWebhookSubscriptionRequest::for()`. The old constructor body is still sent when `triggerOn` is not set.

## 0.x to 0.1
- Initial release; no upgrade actions required.
