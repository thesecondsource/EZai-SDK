<?php

namespace App\EzAi;

use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiTool;
use EzAi\Laravel\Tools\EzAiToolException;
use Illuminate\Support\Facades\DB;

/**
 * Owner-only sales figures for a date range. Runs after EzAi::resolveAccountUsing() switched to the account's tenant database,
 * so every query here only sees that account's data.
 */
class SalesSummary extends EzAiTool
{
    public string $name = 'sales_summary';
    public string $description = 'Total sales amount, number of invoices, amount paid and amount still due for this business in a date range';
    public array $params = [
        'from' => ['type' => 'string', 'description' => 'Start date, YYYY-MM-DD', 'required' => true],
        'to' => ['type' => 'string', 'description' => 'End date, YYYY-MM-DD (default: today)'],
    ];
    public array $roles = ['owner'];

    public function handle(array $args, EzAiContext $ctx): array
    {
        $from = $args['from'];
        $to = $args['to'] ?? now()->toDateString();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw EzAiToolException::invalid('Dates must look like 2026-11-01.');
        }
        $row = DB::table('invoices')->whereBetween('date', [$from, $to])
            ->selectRaw('count(*) as invoices, coalesce(sum(total),0) as sales, coalesce(sum(paid),0) as paid')->first();

        return [
            'from' => $from, 'to' => $to,
            'invoices' => (int) $row->invoices,
            'sales' => (float) $row->sales,
            'paid' => (float) $row->paid,
            'due' => (float) $row->sales - (float) $row->paid,
            'currency' => $ctx->extra['currency'] ?? 'BDT',
        ];
    }
}
