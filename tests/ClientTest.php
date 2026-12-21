<?php

namespace EzAi\Laravel\Tests;

use EzAi\Laravel\Client;
use EzAi\Laravel\EzAiException;
use EzAi\Laravel\Facades\EzAi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class ClientTest extends TestCase
{
    public function test_a_session_is_started_with_the_key_and_shown_as_a_widget(): void
    {
        Http::fake(['*' => Http::response(['sessionToken' => 'tok"1', 'threadId' => 'sdk-1', 'profile' => 'pharmacy', 'profileReady' => true])]);

        $session = EzAi::session()->user(7, 'Rahim', null, 'owner')->account('t-1', 'Shifa', 'pharmacy')->context(['plan' => 'pro'])->start();

        $this->assertSame('sdk-1', $session->threadId);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'https://shop.ezai.test/api/sdk/v1/sessions'
            && $r->hasHeader('Authorization', 'Bearer ezk_test')
            && $r->data() === [
                'user' => ['id' => '7', 'name' => 'Rahim', 'role' => 'owner'],
                'account' => ['id' => 't-1', 'name' => 'Shifa', 'industry' => 'pharmacy'],
                'context' => ['plan' => 'pro'],
            ]);
        $this->blade('<x-ezai-chat :session="$session" />', compact('session'))
            ->assertSee('src="https://shop.ezai.test/widget.js" data-session="tok&quot;1"', false);
    }

    public function test_shoppers(): void
    {
        $guest = EzAi::session()->guest('g-1')->account('shop')->country('BD')->currency('BDT')->payload();
        $this->assertSame(['user' => ['id' => 'g-1', 'role' => 'customer', 'guest' => true], 'account' => ['id' => 'shop'], 'country' => 'BD', 'currency' => 'BDT'], $guest);

        $customer = EzAi::session()->customer(5, 'Mina', mergeFrom: 'g-1')->account('shop')->payload();
        $this->assertSame(['id' => '5', 'name' => 'Mina', 'role' => 'customer', 'mergeFrom' => 'g-1'], $customer['user']);
    }

    public function test_a_session_needs_a_user_and_an_account(): void
    {
        $this->expectException(EzAiException::class);
        EzAi::session()->user(1)->start();
    }

    public function test_missing_settings_are_named(): void
    {
        $client = new Client(Http::getFacadeRoot(), ['base_url' => 'https://shop.ezai.test/api/sdk/v1']);
        $this->expectExceptionMessage('EZAI_SDK_KEY');
        $client->usage();
    }

    public function test_sync_sends_the_tools_and_the_endpoint(): void
    {
        Http::fake(['*' => Http::response(['synced' => 1])]);

        $this->artisan('ezai:sync')->expectsOutputToContain('Synced 1 tool(s)')->assertSuccessful();

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === 'https://shop.ezai.test/api/sdk/v1/tools'
            && str_ends_with($r['endpoint'], '/ezai/tools')
            && $r['tools'] === [[
                'name' => 'sales_summary',
                'description' => 'Total sales for a date range',
                'parameters' => [['name' => 'from', 'type' => 'string', 'description' => 'Start date', 'required' => true]],
                'profiles' => ['pharmacy'],
                'roles' => ['owner'],
            ]]);
    }

    public function test_a_failed_sync_fails_the_command(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Bad key'], 401)]);
        $this->artisan('ezai:sync')->expectsOutputToContain('Bad key')->assertFailed();
    }
}
