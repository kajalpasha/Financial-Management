com_debel 5.2.0 - Financial administrator foundation

Included in this release
- Financial administrator menu with Dashboard, External Transactions, Internal Transactions,
  Virtual cards, Escrows, Recurrings, User payment methods, Email content and Settings.
- External and internal transaction tables, user balances and an idempotency-keyed balance ledger.
- Virtual card application, escrow, recurring subscription and user payout-method tables.
- Dynamic email template management: admins can add as many event templates as required,
  edit or delete templates, enable or disable a template, and use {{placeholder}} variables.
- Starter templates for payment pending/succeeded/failed/cancelled/refunded, refunds,
  withdrawals, escrows, Didit identity verification, recurring payments, virtual card
  applications and balance changes. These are editable and can be removed by admins.
- Placeholder reference in the email editor, including customer, transaction, gateway,
  amount/currency/fees, receipt/retry/status URLs, refund, escrow, Didit, withdrawal,
  recurring, and site/support variables.
- Dashboard metrics: successful volume grouped by currency, success/failure rate,
  refund totals grouped by currency, email notifications sent, active escrows, Didit
  verification totals, gateway distribution, transaction status breakdown, and a 30-day
  trend for the configured default currency plus notification volume.
- Notification event log table and Didit identity-verification table for integrations to populate.
- CSV and basic text-PDF export for external and internal transaction lists.
- Tabbed Financial Settings page with default values and provider toggles.

Dashboard notes
- The dashboard does not sum different currencies together. KPI volumes and refunds are
  grouped by currency. The 30-day trend uses the Financial Settings default_currency.
- The email activity metric reads sent/delivered/opened records from
  #__debel_financial_email_log. No email is sent by this administrator scaffold itself.
- Didit metrics read #__debel_identity_verifications. The Didit API/webhook connector must
  write verification events to this table before live verification counts appear.
- Gateway counts are based on the gateway/provider values written by payment integrations.

Integration boundaries
- SecurePay, Xendit and Airwallex API/webhook integrations are not included in this release.
- Didit identity verification and LiquidTrust escrow API/webhook integrations are not included.
- JoomBri, EventBooking and OS Membership frontend payment plugins are not included.
- Approving a row currently changes its local administrative status only. It does not post
  funds to a user's balance or call provider APIs. Implement balance posting with atomic,
  idempotent ledger operations and provider callbacks in the integration phase.
- Airwallex card approval is not sent to Airwallex yet; escrow approval is not sent to
  JoomBri or LiquidTrust yet.
- The PDF export is a small built-in text PDF (first 65 rows, ASCII-safe). For branded,
  multilingual or large exports, integrate a maintained PDF library.
- Payout details must be encrypted by the application before storing in details_encrypted.
  Never store full card numbers or CVV values.
- Provider credentials must be stored encrypted; do not put API secrets in plaintext settings.

Upgrade and testing
- Back up the website and database, then install this ZIP over the existing com_debel
  component using Joomla Extension Installer. The 5.2.0 SQL update creates the notification
  log and Didit verification tables and seeds editable starter email templates.
- The package has been checked for PHP syntax and ZIP integrity. It has not been installed
  against a live Joomla 4/5 site here; test on a staging copy before production deployment.
