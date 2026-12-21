<?php

// A shop (commerce). Include from routes/web.php:  require __DIR__.'/ezai.php';

use EzAi\Laravel\Facades\EzAi;
use Illuminate\Support\Facades\Route;

Route::ezaiTools();   // POST /ezai/tools  - search, See more, detail, related, offers, checkout
Route::ezaiEvents();  // POST /ezai/events - Add to cart and the other shop events from the chat

// The chat on every page (in a controller or a view composer):
//
//   $guestId = request()->cookie('guest_id') ?? (string) Str::uuid();   // queue the cookie for a year
//   $session = auth()->check()
//       ? EzAi::session()->customer(auth()->id(), auth()->user()->name, auth()->user()->email, mergeFrom: $guestId)
//       : EzAi::session()->guest($guestId);
//   $session = $session->account('shop', config('app.name'))->country($country)->currency($currency)->start();
//
//   <x-ezai-chat :session="$session" />
//
// When an order is paid (a payment webhook, a job):
//
//   EzAi::note($order->chat_thread_id, 'order.paid', "Order #{$order->number} is paid. We'll email you at each step.");
