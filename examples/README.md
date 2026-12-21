# Examples

A minimal support desk for a business-software platform. Copy what you need into your app; names like `tenant()`, `is_owner`, `industry_key` are
placeholders for your own models.

| File | What it shows |
|---|---|
| `app/EzAi/SalesSummary.php` | Owner-only report with required/optional arguments and an `invalid` answer |
| `app/EzAi/DueInvoices.php` | Report for owners and staff, `notFound` answer |
| `app/EzAi/ExpiryReport.php` | Report offered to one industry only (`$profiles = ['pharmacy']`) |
| `app/Providers/EzAiServiceProvider.php` | Switching to the account's tenant before each tool; announcing industry types |
| `app/Http/Controllers/SupportController.php` | Starting the chat session for the signed-in user, with context facts |
| `routes/ezai.php`, `resources/views/support.blade.php` | The tools endpoint and the chat widget |
| `config-tools.php` | Listing the tools in `config/ezai.php` |

`partner/` is a separate example: an inbox and channel page for your own tenants (README, section 7).

These tools assume a database per tenant (stancl/tenancy), so the queries need no account filter. The tested version of them used one
shared database and filtered every query by `$ctx->accountId` instead; with a shared database, do the same. That version was run end to
end against a local EZ AI (Laravel 13, sqlite): correct figures per account, the owner-only report refused for staff, the pharmacy
report not offered to a restaurant.
