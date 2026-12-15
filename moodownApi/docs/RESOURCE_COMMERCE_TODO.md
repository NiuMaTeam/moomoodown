# Resource commerce TODO

## Security rules

- The client never decides the payable amount, discount, entitlement, or download permission.
- Prices are recalculated from current database records when the order is created.
- Payment callbacks verify the gateway signature, AppID, order number, amount, and current order state.
- Entitlements are issued in a locked transaction and callback processing is idempotent.
- Real download URLs are returned only after a server-side permission check and are never included in the public detail response.
- Refunds revoke the related entitlement before a protected resource can be downloaded again.
- Hidden content is stored separately and is never sent to an unauthorized client.

## Implementation checklist

- [x] Paid downloads query active server-side resource entitlements.
- [x] Download logs retain the entitlement used for the download.
- [x] Centralize resource price and membership-discount calculation.
- [x] Create resource orders using a server-calculated price snapshot.
- [x] Issue entitlements after an idempotent payment callback.
- [x] Support balance payment with a locked wallet transaction.
- [x] Revoke entitlements when a resource order is refunded.
- [x] Add protected hidden-content blocks and an unlock endpoint.
- [x] Add independent content-view and download policies for paid hidden content versus downloadable resources.
- [ ] Add admin controls for per-level discount/free/deny rules.
- [x] Connect the storefront purchase dialog and payment status polling.
- [x] Add repeatable database fixtures and smoke-test authorization, pricing, entitlement, hidden-content, and download boundaries.
