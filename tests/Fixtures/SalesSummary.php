<?php

namespace EzAi\Laravel\Tests\Fixtures;

use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiTool;
use EzAi\Laravel\Tools\EzAiToolException;

class SalesSummary extends EzAiTool
{
    public string $name = 'sales_summary';
    public string $description = 'Total sales for a date range';
    public array $params = ['from' => ['type' => 'string', 'description' => 'Start date', 'required' => true]];
    public array $profiles = ['pharmacy'];
    public array $roles = ['owner'];

    public function handle(array $args, EzAiContext $ctx): array
    {
        return match ($args['from'] ?? '') {
            'none' => throw EzAiToolException::notFound('No sales then.'),
            'crash' => throw new \LogicException('secret database detail'),
            default => ['account' => $ctx->accountId, 'from' => $args['from'] ?? null],
        };
    }
}
