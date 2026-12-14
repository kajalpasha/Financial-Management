# DEBEL Wallet payment for Membership Pro (one-time + recurring)

Two deliverables:

| Package | What it is | Where it goes |
|---|---|---|
| `os_debelwallet.zip` | Membership Pro payment plugin (`os_debelwallet.php` + `.xml`) | Membership Pro > Payment Plugins > Install (or copy both files to `components/com_osmembership/plugins/`, i.e. `site/plugins/` in the package) |
| `com_debel_cron_patch.zip` | Additions to com_debel 5.6.0: wallet debit service, cron controller + model, config fields | Copy `site/src/*` to `components/com_debel/src/` and `administrator/config.xml` to `administrator/components/com_debel/config.xml` |

No database changes: it uses the existing `#__debel_recurrings`, `#__debel_internal_transactions`,
`#__debel_balance_ledger`, `#__debel_financial_balances` and `#__debel_email_templates` tables.

## Setup

1. Copy the com_debel files (above). Open **Components > DEBEL > Options > Cron / Recurring** and set a long random
   **Cron secret key** (24+ chars, e.g. `openssl rand -hex 24`). Save.
2. Install the plugin, then in Membership Pro > Payment Plugins publish **DEBEL Wallet**. Check the "Wallet currency"
   (default MYR). The plugin installer flags it as recurring-capable, so it shows for recurring plans.
3. Make sure your Membership Pro plans / the OSM currency are in the wallet currency (MYR).
4. Server cron (every 15 min is plenty):

```
*/15 * * * * curl -fsS -H "X-Debel-Cron-Key: YOUR_SECRET" "https://your-site.example/index.php?option=com_debel&task=cronjobs.cron" >/dev/null
```

(`...&key=YOUR_SECRET` also works but puts the secret in access logs.) The endpoint answers with counters only:
`{"ok":true,"due":3,"succeeded":2,"retry_scheduled":1,...}`.

## How it behaves

**Checkout (one-time plan)**: wallet debited and subscription activated in one DB transaction. Appears in
Internal Transactions as provider `osmembership`, type `charge`, status `succeeded`, so the existing Refund Request
flow already works for it.

**Checkout (recurring plan)**: first payment debited now (reference `osm-<subscriptionId>-1`), subscription activated,
and a row is written to Recurrings (`provider=osmembership`, regular price, interval from the plan,
`next_due` = now + one period, or now + trial length if the plan has a trial). Free trials charge nothing at signup.

**Cron** (`task=cronjobs.cron`) for every active, due Recurring row, in one DB transaction per row:
lock the row, debit the wallet (idempotent reference `osm-<subscriptionId>-<payment number>`), call the plugin's
`processRecurringRenewal()` (which uses Membership Pro's own recurring renewal code), advance `next_due`.
- Insufficient balance: nothing is debited; retried after N hours (default 24), up to M attempts (default 3), then the
  row is set to `failed`. Emails use the existing `recurring.payment.succeeded` / `recurring.payment.failed` templates.
- Any error during the renewal rolls the debit back too, so a member is never charged without being renewed.
- Cancelling in Membership Pro calls the plugin's `cancelSubscription()` which sets the Recurring row to `cancelled`.
- Plan with a fixed number of payments: row becomes `completed` after the last one.
- If cron was down for several periods, missed periods are skipped, not back-charged.
- To retry a `failed` schedule, set its status back to `active` and `next_due` to now in Administrator > Recurrings.

## Not yet tested

I had no PHP or Joomla available, so none of this has been executed; it was checked against the source of both
components and for balanced syntax only. Please test on staging:

1. One-time plan with enough balance / not enough balance (expect the failure page message, no ledger line).
2. Recurring plan: check the new Recurrings row, then set `next_due` to the past and call the cron URL.
3. Call the cron URL twice quickly: the second call must do nothing (idempotency).
4. Zero balance at renewal: retry scheduled, `failed` email. Top up, set `next_due` to now, run: renewal succeeds.
5. Cancel from the member profile, run cron: row `cancelled`, no charge.
6. Refund Request on a wallet charge still works.

## Limitations and decisions you may want to change

- The member must be **logged in** and be the owner of the subscription at checkout (otherwise anyone holding a
  subscription code could spend someone else's balance). Sign-ups that create the Joomla account at the same time,
  or "create account when membership is active", can't pay by wallet.
- OSM's renewal emails are sent inside the cron transaction (before commit). The failure case is a rollback after an
  email was sent; rare, and the price of atomicity. Your OSM tables must be InnoDB (the Joomla 4/5 default).
- Re-installing the com_debel ZIP overwrites `administrator/config.xml`; merge the cron fieldset into your source
  tree before rebuilding the package.
- After the final failed attempt Membership Pro is not told to cancel; the membership simply lapses at its end date.
