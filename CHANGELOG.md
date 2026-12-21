# Changelog

## 0.1.0

First public release.

- Support desk: start a chat for your signed-in user (`EzAi::session()`, `<x-ezai-chat>`), signed report tools (`EzAiTool`,
  `Route::ezaiTools()`, `php artisan ezai:sync`), industry profiles, plan usage, and an optional usage check of your own.
- Commerce: guest and signed-in shoppers, standard shop tools, product cards, shop events and order updates.
- Partner platforms: a workspace for each of your tenants (`EzAi::partner()`), with the inbox and the channel page inside your panel
  (`<x-ezai-inbox>`, `<x-ezai-channels>`).
