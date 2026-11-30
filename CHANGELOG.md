# Changelog

All notable changes to this package are documented here. The format follows Keep a Changelog; versions follow SemVer.

## Unreleased

- `rides->tip()`, `rides->rate()`, `rides->receipt()` and `bills->requery()`.

## 1.1.0 - 2026-12-01

Kcabor Connect for platforms. Backwards compatible: nothing changes unless you use the new options.

- `KcaborClient::forAccount('acct_...')` and the `kcabor_account` client option send the `Kcabor-Account` header; the same option works per request (`$options`) on every method of the store, catalogue, order, delivery, quote, billing, event, account and sandbox services.
- New `connectedAccounts` (`all`, `create`, `retrieve`, `update`, `deauthorize`, `createOnboardingLink`) and `connect` (`exchangeCode`, `authorizeUrl`, `pkce`) services.
- `sandbox->advanceConnectedAccount`, `deauthorizeConnectedAccountAsMerchant`, `approveConnectedAccountStore`, `suspendConnectedAccountStore`.
- `ConnectAccountException` (extends `PermissionException`) for `account_not_active`, `account_restricted`, `scope_not_granted`, `platform_not_approved` and `connect_not_enabled`.

## 1.0.0 - 2026-11-28

- First release, covering Kcabor API version 2026-12-01 (api.kcabor.com/v1).
