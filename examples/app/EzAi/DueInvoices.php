<?php

namespace App\EzAi;

use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiTool;
use EzAi\Laravel\Tools\EzAiToolException;
use Illuminate\Support\Facades\DB;

/** Unpaid invoices, largest due first. Owners and staff, every industry. */
class DueInvoices extends EzAiTool
{
    public string $name = 'due_invoices';
    public string $description = 'The unpaid or partly paid invoices of this business, largest due amount first';
    public array $params = [
        'limit' => ['type' => 'integer', 'description' => 'How many invoices to list (1-20, default 5)'],
    ];

    public function handle(array $args, EzAiContext $ctx): array
    {
        $limit = max(1, min(20, (int) ($args['limit'] ?? 5)));
        $rows = DB::table('invoices')->whereColumn('paid', '<', 'total')
            ->selectRaw('number, customer, date, total, paid, total - paid as due')
            ->orderByDesc('due')->limit($limit)->get();
        if ($rows->isEmpty()) {
            throw EzAiToolException::notFound('There are no unpaid invoices.');
        }

        return ['invoices' => $rows->all()];
    }
}
