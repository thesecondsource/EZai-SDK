<?php

namespace EzAi\Laravel\Tests;

use EzAi\Laravel\Commerce\EzAiEvent;
use EzAi\Laravel\Commerce\EzAiEventResult;
use EzAi\Laravel\EzAiUsage;
use EzAi\Laravel\Facades\EzAi;
use EzAi\Laravel\Http\VerifyEzAiSignature;
use EzAi\Laravel\Tools\EzAiContext;

/** What EZ AI calls on the partner's app. */
class SignedEndpointsTest extends TestCase
{
    private function send(string $path, array $body, ?string $secret = self::SECRET, int $age = 0)
    {
        $raw = json_encode($body);
        $ts = (string) (time() - $age);
        $headers = $secret === null ? [] : [
            'HTTP_X_EZAI_TIMESTAMP' => $ts,
            'HTTP_X_EZAI_SIGNATURE' => 'v1='.hash_hmac('sha256', $ts.'.'.$raw, $secret),
        ];

        return $this->call('POST', $path, [], [], [], $headers + ['CONTENT_TYPE' => 'application/json'], $raw);
    }

    private function body(array $extra, string $role = 'owner', string $industry = 'pharmacy'): array
    {
        return $extra + ['context' => ['account' => ['id' => 't-1', 'industry' => $industry], 'user' => ['id' => 'u-1', 'role' => $role]]];
    }

    /** A value worked out outside PHP: openssl dgst -sha256 -hmac ezs_test */
    public function test_the_signature_format(): void
    {
        $sig = 'v1=734c73b76938c3f453ae8a45efd965e2f091f64e99f9adb63f6d4c4d8445ef13';
        $this->assertTrue(VerifyEzAiSignature::valid('ezs_test', '1762300000', '{"tool":"x"}', $sig, 300, 1762300300));
        $this->assertFalse(VerifyEzAiSignature::valid('ezs_test', '1762300000', '{"tool":"x"}', $sig, 300, 1762300301));
        $this->assertFalse(VerifyEzAiSignature::valid('ezs_test', '1762300000', '{"tool":"y"}', $sig, 300, 1762300000));
        $this->assertFalse(VerifyEzAiSignature::valid('', '1762300000', '{"tool":"x"}', $sig, 300, 1762300000));
    }

    public function test_unsigned_wrong_and_old_requests_are_refused_everywhere(): void
    {
        foreach (['/ezai/tools', '/ezai/usage', '/ezai/events'] as $path) {
            $body = $this->body(['tool' => 'sales_summary']);
            $this->send($path, $body, null)->assertStatus(401);
            $this->send($path, $body, 'other')->assertStatus(401);
            $this->send($path, $body, age: 400)->assertStatus(401);
        }
    }

    public function test_a_tool_runs_inside_the_account_and_always_leaves_it(): void
    {
        $log = [];
        EzAi::resolveAccountUsing(
            function (EzAiContext $c) use (&$log) { $log[] = 'enter '.$c->accountId; },
            function () use (&$log) { $log[] = 'leave'; },
        );
        $run = fn (string $from) => $this->send('/ezai/tools', $this->body(['tool' => 'sales_summary', 'args' => ['from' => $from]]));

        $run('2026-01-01')->assertOk()->assertExactJson(['data' => ['account' => 't-1', 'from' => '2026-01-01']]);
        $run('none')->assertStatus(404)->assertExactJson(['error' => 'No sales then.']);
        $this->assertStringNotContainsString('secret', $run('crash')->assertStatus(500)->getContent());
        $this->assertSame(['enter t-1', 'leave', 'enter t-1', 'leave', 'enter t-1', 'leave'], $log);
    }

    public function test_a_tool_is_refused_to_other_roles_and_industries(): void
    {
        $this->send('/ezai/tools', $this->body(['tool' => 'sales_summary'], 'staff'))->assertStatus(403);
        $this->send('/ezai/tools', $this->body(['tool' => 'sales_summary'], 'owner', 'grocery'))->assertStatus(403);
        $this->send('/ezai/tools', $this->body(['tool' => 'unknown']))->assertStatus(404);
        $this->send('/ezai/tools', ['tool' => 'sales_summary', 'context' => ['user' => ['id' => 'u-1', 'role' => 'owner']]])->assertStatus(400);
    }

    public function test_the_usage_check(): void
    {
        $body = $this->body(['messageId' => 'm-1']);
        $this->send('/ezai/usage', $body)->assertStatus(500); // no checker set

        EzAi::checkUsageUsing(fn (EzAiContext $c, string $id) => $id === 'm-1' ? EzAiUsage::allow(3) : EzAiUsage::deny("Used up.\nBuy more.", 0));
        $this->send('/ezai/usage', $body)->assertOk()->assertExactJson(['allowed' => true, 'remaining' => 3]);
        $this->send('/ezai/usage', $this->body(['messageId' => 'm-2']))->assertExactJson(['allowed' => false, 'remaining' => 0, 'message' => "Used up.\nBuy more."]);
        $this->send('/ezai/usage', $this->body([]))->assertStatus(400);
    }

    public function test_shop_events(): void
    {
        EzAi::handleEventsUsing(fn (EzAiEvent $e) => $e->variant() === '44'
            ? EzAiEventResult::refuse('Out of stock.')
            : EzAiEventResult::ok()->cart($e->quantity(), 118.5, 'USD')->note('Added'));
        $event = fn (string $size) => $this->body(['event' => 'cart.add', 'eventId' => 'e-1', 'payload' => ['productId' => 'p1', 'variant' => $size, 'qty' => 2]], 'customer');

        $this->send('/ezai/events', $event('42'))->assertOk()->assertExactJson(['cart' => ['count' => 2, 'total' => 118.5, 'currency' => 'USD'], 'note' => 'Added']);
        $this->send('/ezai/events', $event('44'))->assertStatus(422)->assertExactJson(['error' => 'Out of stock.']);
    }
}
