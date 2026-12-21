<?php

namespace EzAi\Laravel\Tests;

use EzAi\Laravel\EzAiException;
use EzAi\Laravel\Facades\EzAi;
use EzAi\Laravel\Partner\Embed;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class PartnerTest extends TestCase
{
    public function test_every_call_goes_to_the_documented_address(): void
    {
        Http::fake(['*' => Http::response(['url' => 'https://ezai.test/go', 'inboxUrl' => 'https://k.ezai.test/embed#session=a'])]);
        $p = EzAi::partner();
        $w = '/workspaces/t%2F1'; // an id can never reach another address
        $calls = [
            [fn () => $p->ping(), 'GET', '/ping', []],
            [fn () => $p->usage(), 'GET', '/usage', []],
            [fn () => $p->createWorkspace('t/1', 'Karim'), 'PUT', $w, ['name' => 'Karim', 'aiAllowed' => false]],
            [fn () => $p->createWorkspace('t/1', 'Karim', 'k@example.com', true), 'PUT', $w, ['name' => 'Karim', 'aiAllowed' => true, 'contactEmail' => 'k@example.com']],
            [fn () => $p->workspace('t/1'), 'GET', $w, []],
            [fn () => $p->workspaces('t9', 20), 'GET', '/workspaces?after=t9&limit=20', ['after' => 't9', 'limit' => 20]],
            [fn () => $p->renameWorkspace('t/1', 'New'), 'PATCH', $w, ['name' => 'New']],
            [fn () => $p->allowAi('t/1', false), 'PATCH', $w, ['aiAllowed' => false]],
            [fn () => $p->suspendWorkspace('t/1'), 'PATCH', $w, ['status' => 'suspended']],
            [fn () => $p->resumeWorkspace('t/1'), 'PATCH', $w, ['status' => 'active']],
            [fn () => $p->embed('t/1', 7, 'Rahim', 'owner'), 'POST', $w.'/embed-session', ['user' => ['id' => '7', 'name' => 'Rahim'], 'role' => 'owner']],
            [fn () => $p->removeUser('t/1', 7), 'DELETE', $w.'/users/7', []],
            [fn () => $p->channels('t/1'), 'GET', $w.'/channels', []],
            [fn () => $p->connectUrl('t/1', 'whatsapp', 'https://a.test/x'), 'POST', $w.'/connect-link', ['channel' => 'whatsapp', 'returnUrl' => 'https://a.test/x']],
            [fn () => $p->disconnect('t/1', 'facebook'), 'DELETE', $w.'/channels/facebook', []],
        ];
        foreach ($calls as [$call]) {
            $call();
        }
        $sent = Http::recorded();
        $this->assertCount(count($calls), $sent);
        foreach ($calls as $i => [, $method, $path, $data]) {
            /** @var Request $r */
            $r = $sent[$i][0];
            $this->assertEquals([$method, 'https://ezai.test/api/partner/v1'.$path, $data], [$r->method(), $r->url(), $r->data()]);
            $this->assertTrue($r->hasHeader('Authorization', 'Bearer ezp_test'));
        }
    }

    public function test_a_refusal_carries_the_status_and_the_reason(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Suspended', 'code' => 'workspace_suspended'], 403)]);
        try {
            EzAi::partner()->embed('t1', 1, 'A');
            $this->fail('no exception');
        } catch (EzAiException $e) {
            $this->assertSame([403, 'workspace_suspended'], [$e->getCode(), $e->reason]);
            $this->assertStringContainsString('Suspended', $e->getMessage());
        }
    }

    public function test_an_error_that_is_not_json(): void
    {
        Http::fake(['*' => Http::response('Bad gateway', 502)]);
        $this->expectExceptionObject(new EzAiException('EZ AI partner usage failed (HTTP 502): Bad gateway', 502));
        EzAi::partner()->usage();
    }

    public function test_the_embedded_pages(): void
    {
        $embed = new Embed('https://k.ezai.test/embed/inbox#session=a', 'https://k.ezai.test/embed/channels#session=a', '2026-12-21T00:00:00Z');

        $this->blade('<x-ezai-inbox :embed="$embed" height="50vh" class="box" />', compact('embed'))
            ->assertSee('src="https://k.ezai.test/embed/inbox#session=a"', false)->assertSee('height:50vh', false)->assertSee('class="box"', false)
            ->assertDontSee('<script>', false);
        $this->blade('<x-ezai-channels :embed="$embed" refresh="https://app.test/inbox" />', compact('embed'))
            ->assertSee('embed/channels#session=a', false)->assertSee('ezai:session-ended')->assertSee('d["channelsUrl"]', false);
        $this->assertSame(['inboxUrl', 'channelsUrl', 'expiresAt'], array_keys(json_decode(json_encode($embed), true)));
    }

    public function test_an_agent_has_no_channel_page(): void
    {
        $embed = Embed::fromArray(['inboxUrl' => 'https://k.ezai.test/embed/inbox#session=a', 'expiresAt' => 'x']);
        $this->assertSame('', trim((string) $this->blade('<x-ezai-channels :embed="$embed" />', compact('embed'))));
    }
}
