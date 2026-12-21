# ezai/laravel

Run an EZ AI workspace as the support desk of your Laravel platform. Your server starts each chat for the signed-in user (their
business, its industry, their role), and the AI answers with the prompt written for that industry. It can also call your own report
endpoints ("tools"), and every call is limited to that user's business.

```
Your page ──<x-ezai-chat>──► EZ AI chat widget ──► EZ AI ──signed POST──► /ezai/tools on your app ──► that account's data
   ▲ EzAi::session()->start()  (server to server, SDK key)
```

This package covers two separate uses. Most of this page is about the support desk. To give **your own tenants** an inbox and their
own channels inside your panel, go to [7. An inbox for your tenants](#7-an-inbox-for-your-tenants-partner-platforms); that part has
its own key and needs none of the other settings.

## Install

Needs PHP 8.1 or newer and Laravel 10, 11, 12 or 13.

```bash
composer require ezai/laravel
php artisan vendor:publish --tag=ezai-config
```

`.env` (values from EZ AI > Settings > SDK integration):

```dotenv
EZAI_BASE_URL=https://<workspace>.ezaiautomation.com/api/sdk/v1
EZAI_SDK_KEY=ezk_...
EZAI_SIGNING_SECRET=ezs_...
```

Keep the key and the secret on the server. They must never appear in a page, a JavaScript bundle or a mobile app.

## 1. Start a chat for the signed-in user

```php
use EzAi\Laravel\Facades\EzAi;

$session = EzAi::session()
    ->user($user->id, $user->name, $user->email, $user->isOwner() ? 'owner' : 'staff')
    ->account($tenant->id, $tenant->name, $tenant->industry_key)   // industry id = the support profile
    ->context(['plan' => $tenant->plan, 'city' => $tenant->city])     // optional, up to 10 short facts
    ->start();

return view('support', compact('session'));
```

```blade
<x-ezai-chat :session="$session" />
```

- The same user of the same account always gets the same conversation back.
- The token lasts 12 hours. Start a new session on every page load.
- Roles: map your own roles onto `owner` and `staff`. A shop's shoppers are `customer` (see 6. Commerce).

## 2. Report tools

```php
namespace App\EzAi;

use EzAi\Laravel\Tools\{EzAiTool, EzAiContext, EzAiToolException};

class SalesSummary extends EzAiTool
{
    public string $name = 'sales_summary';
    public string $description = 'Total sales, invoice count and due amount for a date range';
    public array $params = [
        'from' => ['type' => 'string', 'description' => 'Start date, YYYY-MM-DD', 'required' => true],
        'to'   => ['type' => 'string', 'description' => 'End date, YYYY-MM-DD'],
    ];
    public array $profiles = ['*'];        // or ['pharmacy', 'grocery']
    public array $roles = ['owner'];       // staff cannot use it

    public function handle(array $args, EzAiContext $ctx): array
    {
        // Read data for $ctx->accountId only. Return totals and the top rows, not whole tables.
        return Invoice::summary($args['from'], $args['to'] ?? today()->toDateString());
    }
}
```

`config/ezai.php`:

```php
'tools' => [App\EzAi\SalesSummary::class, App\EzAi\DueInvoices::class],
```

Register the endpoint (in `routes/web.php` or `routes/api.php`). The macro removes CSRF from this one route and checks the
signature instead:

```php
Route::ezaiTools();   // POST /ezai/tools
```

Switch to the account's data before each tool runs (multi-tenant apps):

```php
// AppServiceProvider::boot()
EzAi::resolveAccountUsing(
    fn (EzAiContext $ctx) => tenancy()->initialize($ctx->accountId),
    fn () => tenancy()->end(),
);
```

Send the tools and the endpoint to EZ AI (run it on every deploy):

```bash
php artisan ezai:sync            # endpoint = APP_URL + /ezai/tools (or EZAI_TOOLS_ENDPOINT)
php artisan ezai:sync --dry-run  # print what would be sent
```

When the AI should pass something on to the user, throw `EzAiToolException::notFound('No invoice with that number.')`,
`::forbidden(...)` or `::invalid(...)`. Laravel's `ModelNotFoundException`, `AuthorizationException` and
`ValidationException` are handled the same way. Any other error is logged, and the AI says the report is unavailable for now.

## 3. Your EZ AI plan's replies

Your workspace's AI replies are limited by its EZ AI plan, like any other workspace. Read what is left:

```php
$usage = EzAi::usage();   // GET /usage with your SDK key
```

```json
{ "plan": "Growth", "periodEnd": "2026-12-01T00:00:00Z", "included": 1000, "used": 870, "remaining": 130,
  "payAsYouGo": true, "unlimited": false }
```

- `remaining`: included replies left this period (never below 0).
- `payAsYouGo`: replies past `included` are still answered and billed, up to the plan's overage limit and your spending cap.
- When the plan's replies are used up (and pay-as-you-go does not cover more), the chat shows "You've reached your plan limit."
  instead of an answer.
- Limits of your own (chats per customer, packs you sell) are yours to enforce: before you start a session, or with the optional
  usage check below.

## 4. Usage check (optional)

Only for a platform whose accounts buy a plan of chats from it (for example chat packs). An administrator of your EZ AI workspace
turns it on in **Settings > SDK integration > Check the account's plan on the partner platform before each answer**; it is off by
default. When it is on, before the AI answers each user question EZ AI asks your app whether that account's plan still allows
chats:

```php
Route::ezaiUsage();   // POST /ezai/usage (the tools path with /tools replaced by /usage)
```

```php
// AppServiceProvider::boot()
use EzAi\Laravel\EzAiUsage;

EzAi::checkUsageUsing(function (EzAiContext $ctx, string $messageId) {
    // Count each $messageId once: a retry of the same question comes with the same id.
    if (! ChatAllowance::consume($ctx->accountId, $ctx->userId, $messageId)) {
        return EzAiUsage::deny("আপনার চ্যাট শেষ।\nYour chats are used up. Buy a chat pack in Settings.", remaining: 0);
    }

    return EzAiUsage::allow(remaining: ChatAllowance::left($ctx->accountId));
});
```

- `allow($remaining)`: the account's plan still allows chats, and the AI answers as usual. `remaining` is the chats left in it.
- `deny($message, remaining: 0)`: the account's plan is used up. The AI does not run, and the user sees your message exactly as
  written, line breaks included. `remaining` is optional.
- Any other answer (a status other than 200, no checker set, an exception, a bad signature) or no answer within 5 seconds: the
  plan's state is unknown, so the AI does not run, and the user sees "Chat is unavailable right now".
- Only real user questions are checked: not the chat widget's own welcome message, and one question that needs several report
  lookups is still one check.
- Your own EZ AI plan is checked first. When its replies are used up, the user sees "You've reached your plan limit." and your app
  is not asked.
- With the check on, the tools path must end in `/tools` (the default `/ezai/tools` does).

Request your usage endpoint receives (signed like tool requests):

```json
{
  "context": {
    "account": { "id": "t-402", "name": "Shifa Pharmacy", "industry": "pharmacy" },
    "user": { "id": "u-91", "name": "Rahim", "email": "rahim@example.com", "role": "owner" }
  },
  "threadId": "sdk-…", "messageId": "7c9e6679-7425-40de-944b-e07fc1f90ae7", "timestamp": 1762300000
}
```

Answer with HTTP 200 and `{"allowed": true, "remaining": 23}` or `{"allowed": false, "remaining": 0, "message": "…"}`.

## 5. Industry types

Each industry id gets its own support profile in EZ AI. A profile is created automatically the first time a user of a new
industry starts a chat. To create it as soon as your admin adds the type, call:

```php
EzAi::profile($industry->key, $industry->name);    // or: php artisan ezai:profile pharmacy Pharmacy
```

The prompt for each industry is written in the EZ AI dashboard. Until it has one, the profile shows "Prompt needed" and its
chats use the default prompt.

## 6. Commerce: a shop's sales assistant

For a shop instead of a support desk: your shoppers (signed in or guests) chat with the AI, which sells with your own products
through your tools. It shows product cards, a See more list, Add to cart and a "Pay now" button. Your shop keeps the products, carts,
orders and payments; EZ AI stores none of them.

Turn it on in **EZ AI > Settings > SDK integration > Commerce**, and list your shop's sites there (`https://shop.example.com`).
Buttons and product links open only on those sites. The tools path must end in `/tools`.

### Start the shopper's chat

```php
$guestId = request()->cookie('guest_id');                       // the same for this browser on every visit

$session = auth()->check()
    ? EzAi::session()->customer(auth()->id(), auth()->user()->name, auth()->user()->email, mergeFrom: $guestId)
    : EzAi::session()->guest($guestId);

$session = $session->account('shop', 'My Shop')->country('BD')->currency('BDT')->start();
```

```blade
<x-ezai-chat :session="$session" />
```

- `mergeFrom`: the guest id the shopper had before signing in. The chat they started as a guest stays theirs.
- Keep `$session->threadId` with an order you create from the chat, so you can post its updates (below).

### The sales playbook

The AI follows one fixed sequence:

1. Find out what the shopper wants (at most two questions).
2. Show three picks, ranked by your search, with See more.
3. When the shopper adds an item to the cart, congratulate them, then make one cross-sell ask ("a party dress to go with them?").
4. If they say no, make one offer.
5. If they say no again, show the checkout button.

A state machine picks each step from what actually happened: which tools ran, what was shown, and the cart events. The AI only writes
the words. Write your shop's tone and rules as the profile's prompt in the dashboard.

### Standard tools

Extend these base classes. Name, description, parameters and role `customer` are already set; write `handle()`. Return an
`EzAiResult`: the AI reads its data and the chat shows its display.

| Base class | Tool | Returns |
| --- | --- | --- |
| `SearchProducts` | `search_products` (query, max_price, size) | your ranked matches; `EzAiDisplay::products($cards, EzAiDisplay::more($query, $total))` |
| `ListProducts` | `list_products` (query, page) | one See more page (the chat widget calls it, not the AI): `EzAiDisplay::page($cards, $page, $hasMore)` |
| `ProductDetail` | `product_detail` (product_id) | facts for the AI; `EzAiDisplay::product($card)` with images and description |
| `RelatedProducts` | `related_products` (product_id) | what goes with it, for the cross-sell |
| `GetOffers` | `get_offers` | current offers, vendor- or platform-funded |
| `CreateCheckout` | `create_checkout` | the cart summary; `EzAiDisplay::action('Pay now', $checkoutUrl)` |

```php
use EzAi\Laravel\Commerce\{EzAiDisplay, EzAiResult};
use EzAi\Laravel\Commerce\Tools\SearchProducts;

class ShopSearch extends SearchProducts
{
    public function handle(array $args, EzAiContext $ctx): EzAiResult
    {
        $top = Product::search($args['query'])->inStock()->rankedByReviews()->take(10)->get();

        return EzAiResult::make(['top' => $top->map->only('id', 'name', 'price', 'rating')])
            ->display(EzAiDisplay::products($top->map(fn ($p) => [
                'id' => (string) $p->id, 'name' => $p->name, 'price' => $p->price, 'compareAt' => $p->was_price,
                'currency' => $ctx->currency, 'image' => $p->image_url, 'rating' => $p->rating, 'reviews' => $p->reviews_count,
                'variants' => $p->sizes_in_stock, 'url' => route('product', $p),
            ])->all(), EzAiDisplay::more($args['query'])));
    }
}
```

A card: `id`, `name`, `price` (main unit, 59.90), `compareAt`, `currency`, `image` (https), `rating` (0-5), `reviews`, `variants`,
`vendor`, `stock`, `url`, `badge` ("50% off"). A detail adds `images` and `description`. The chat shows three cards per reply.

### Shop events (Add to cart)

A card's Add to cart, a product opened, or See more opened in the chat is sent to you, signed, at `/ezai/events` (the tools path with
`/events`):

```php
Route::ezaiEvents();   // POST /ezai/events
```

```php
use EzAi\Laravel\Commerce\{EzAiEvent, EzAiEventResult};

EzAi::handleEventsUsing(function (EzAiEvent $e) {
    $cart = Cart::forShopper($e->ctx->shopperId());
    if ($e->name === 'cart.add') {
        if (! Product::find($e->productId())?->hasStock($e->variant())) {
            return EzAiEventResult::refuse('Sorry, that size is out of stock.');   // the shopper sees it
        }
        $cart->addOnce($e->eventId, $e->productId(), $e->variant(), $e->quantity()); // count each event id once
    }

    return EzAiEventResult::ok()->cart($cart->count(), $cart->total(), 'USD', route('cart'))->note('Party shoe (42) added to your cart');
});
```

Events: `cart.add`, `cart.remove`, `product.view`, `page.view`, `more.open`, `checkout.open`. The cart shows above the chat's input.
After a cart add, the AI congratulates the shopper and makes the cross-sell ask, if they have chatted.

Your own pages talk to the chat through `widget.js`:

```js
EZAI.event('page.view', { page: 'product', productId: 'p1', name: 'Party shoe' }); // the AI knows what is on screen
EZAI.event('cart.add', { productId: 'p1', variant: '42', qty: 1, name: 'Party shoe' }); // a cart add made on the page
EZAI.ask('Is this true to size?');   // "Ask about this product", or a chat box on the home page
EZAI.open();
```

### Order updates

```php
EzAi::note($threadId, 'order.paid', "Order #1042 is paid. We'll email you at each step.");
```

Kinds: `order.placed`, `order.paid`, `order.shipped`, `order.delivered`, `order.cancelled`, `info`. The shopper sees the note in the
chat. After `order.placed` or `order.paid` the AI stops selling and only answers questions. The chat never asks for an email: your
checkout page does.

A full example is in `examples/commerce`.

## 7. An inbox for your tenants (partner platforms)

Each of your tenants gets its own EZ AI workspace. Its team connects Facebook, Instagram, WhatsApp and a website chat, and answers
the messages in an inbox, all inside your panel. You decide per tenant whether the AI may answer too. Nobody needs an EZ AI login.

EZ AI gives you a partner key. Send us the addresses of your panel (`https://app.example.com`, or `https://*.example.com` for every
subdomain): the inbox opens only inside those sites. Then, in `.env`:

```dotenv
EZAI_PARTNER_URL=https://ezaiautomation.com/api/partner/v1
EZAI_PARTNER_KEY=ezp_...
```

If you published `config/ezai.php` before this feature existed, add its `partner` block (see the package's `config/ezai.php`).

### Create a workspace for each tenant

Do it when the tenant signs up or first opens the inbox. A repeated call returns the existing workspace.

```php
EzAi::partner()->createWorkspace($tenant->id, $tenant->name, contactEmail: $tenant->email, aiAllowed: false);
```

The id is yours: letters, digits and `. _ -`, up to 64 characters, starting with a letter or digit. User ids follow the same rule.

### Show the inbox and the channel page

```php
// GET /inbox, behind your own login
public function __invoke(Request $request)
{
    $user = $request->user();
    $embed = EzAi::partner()->embed($user->tenant_id, $user->id, $user->name, $user->is_owner ? 'owner' : 'agent');

    return $request->expectsJson() ? response()->json($embed) : view('inbox', compact('embed'));
}
```

```blade
<x-ezai-inbox :embed="$embed" :refresh="route('inbox')" height="calc(100vh - 4rem)" />
<x-ezai-channels :embed="$embed" :refresh="route('inbox')" />
```

- Take the tenant and user from your own login, never from the request's input. The addresses in `$embed` sign that person in.
- Call `embed()` on every page load. The role you send applies at once, also to pages that are already open.
- `owner` gets the inbox and the channel page: connecting channels, the website chat's code and look, and the AI switches when you allow
  the AI. `agent` gets the inbox only, and `<x-ezai-channels>` shows nothing.
- `refresh` is a page of yours that answers with `$embed` as JSON, as above. A sign-in lasts up to 12 hours in an open page; the
  component then fetches a new one there. Without `refresh`, the person is asked to reload the page.
- If your panel sends a Content-Security-Policy, allow `frame-src https://*.ezaiautomation.com`. The small `refresh` script is inline.
- Do not add a `sandbox` attribute, and open the page over HTTPS.

### Control it from your admin

```php
EzAi::partner()->allowAi($tenant->id, true);         // the tenant may now switch the AI on; false = its team answers everything
EzAi::partner()->suspendWorkspace($tenant->id);      // locked at once, nothing is deleted
EzAi::partner()->resumeWorkspace($tenant->id);
EzAi::partner()->removeUser($tenant->id, $user->id); // call it when someone leaves the tenant
EzAi::partner()->channels($tenant->id);              // what is connected, and the website chat's script tag
EzAi::partner()->usage();                            // the AI replies all your tenants share this period
```

`channels()` returns:

```json
{
  "facebook": { "connected": true, "pageId": "1029", "pageName": "Karim Store" },
  "instagram": { "connected": true, "username": "karimstore" },
  "whatsapp": { "connected": false },
  "webchat": { "script": "<script src=\"https://karim-store-3f9a.ezaiautomation.com/widget.js\" async></script>" }
}
```

When EZ AI refuses a call it throws `EzAiException`: `getCode()` is the HTTP status and `$e->reason` a short word, such as
`workspace_not_found`, `workspace_suspended`, `return_url_not_allowed` or `partner_suspended`.

A full example is in `examples/partner`.

## Security model

- **The AI never chooses the account.** Each tool request carries the account and user from the session your server
  started. The request is signed: `X-EZAI-Signature: v1=hex(hmac_sha256("<X-EZAI-Timestamp>.<body>", EZAI_SIGNING_SECRET))`.
  Requests older than 5 minutes are refused.
- The AI only sends the arguments you declared, with the declared types. Anything else is dropped before the request is sent.
- Role and industry are checked on both sides: EZ AI offers a tool only to the roles and industries listed on it, and this
  package checks the same rule again before running it.
- A browser can read or continue a conversation only with that conversation's session token.

## Request your endpoint receives

```json
{
  "tool": "sales_summary",
  "args": { "from": "2026-11-01" },
  "context": {
    "account": { "id": "t-402", "name": "Shifa Pharmacy", "industry": "pharmacy" },
    "user": { "id": "u-91", "name": "Rahim", "email": "rahim@example.com", "role": "owner" },
    "profile": "pharmacy", "extra": { "plan": "pro" }
  },
  "threadId": "sdk-…", "requestId": "…", "timestamp": 1762300000
}
```

The AI reads `{"data": …}` on success and `{"error": "…"}` with 404, 403 or 422.

## Changes, questions and license

- What changed in each version: [CHANGELOG.md](CHANGELOG.md). While the version starts with `0.`, a new middle number (0.1 to 0.2) may
  need a change in your code; the changelog says what.
- Report a problem in this repository's issues. Never paste a key, a signing secret or a customer's data there.
- This repository receives a copy of each release, so a pull request cannot be merged here. Open an issue instead.
- [MIT license](LICENSE). Using the package needs an EZ AI account.
