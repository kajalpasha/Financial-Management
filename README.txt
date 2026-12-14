# DEBEL Wallet payment integration for Membership Pro

## Packages

- `os_debel-1.0.0.zip`: install through Membership Pro > Payment Plugins > Install.
- `com_debel-5.6.1-osmembership.zip`: upgrade the existing DEBEL 5.6.0 component. It adds the wallet debit service, recurring cron controller/model, and the idempotency table migration.

## Installation

1. Back up the site and database.
2. Install `com_debel-5.6.1-osmembership.zip` as a Joomla component upgrade. Confirm the component schema migration creates `#__debel_osm_charges`.
3. In DEBEL Financial Settings, ensure `enable_osmembership_wallet` is enabled.
4. Install `os_debel-1.0.0.zip` using Membership Pro's payment plugin installer.
5. Edit the new DEBEL Wallet payment method, set a long random **Recurring cron token**, and publish the plugin. The plugin installer marks it as supporting recurring subscriptions.
6. Make sure the membership plan currency matches the member's DEBEL wallet currency. No automatic FX conversion is performed.

## Recurring cron

Run this URL from your server cron (replace the domain and token):

`https://YOUR-DOMAIN/index.php?option=com_debel&task=cronjobs.cron&token=YOUR_SECRET`

Recommended schedule: every 5-15 minutes. Optional `&limit=25` controls the maximum due records per run (1-100).

The endpoint returns JSON. Protect the token as a password and use HTTPS. Do not expose the URL publicly or place it in client-side pages.

## How it works

- Initial payments are debited from `#__debel_financial_balances`.
- Every debit creates a `charge` in `#__debel_internal_transactions` and a `debit` in `#__debel_balance_ledger`.
- `#__debel_osm_charges` provides unique-reference idempotency.
- Recurring schedules are stored in the existing `#__debel_recurrings` table.
- The cron calls Membership Pro's `renewRecurringSubscription()` API so Membership Pro updates its payment count and subscription dates.
- Insufficient wallet funds cause a failed cron item; the recurring agreement remains active and is retried on a later run. A site operator should monitor failed cron output and notify members.

## Important notes

- This is a source-based integration for the supplied DEBEL 5.6.0 and Membership Pro packages. Test in staging before production.
- It assumes the wallet currency and plan currency are identical.
- A wallet charge is not automatically refunded if a Membership Pro renewal fails after the wallet debit. The unique charge reference prevents another debit on retry, but the renewal should be checked and reconciled if the API encounters a database/runtime error.
- The recurring cron controller authenticates with the token stored in the published `os_debel` payment plugin parameters.
