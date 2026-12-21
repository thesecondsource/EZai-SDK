<?php

namespace App\EzAi;

use EzAi\Laravel\Tools\EzAiContext;
use EzAi\Laravel\Tools\EzAiTool;
use EzAi\Laravel\Tools\EzAiToolException;
use Illuminate\Support\Facades\DB;

/** Pharmacy-only: batches expiring soon. Not offered to other industries. */
class ExpiryReport extends EzAiTool
{
    public string $name = 'expiry_report';
    public string $description = 'Medicines of this pharmacy whose batch expires within the next N days, with batch number and stock';
    public array $params = [
        'days' => ['type' => 'integer', 'description' => 'Days ahead to look (1-365)', 'required' => true],
    ];
    public array $profiles = ['pharmacy'];

    public function handle(array $args, EzAiContext $ctx): array
    {
        $days = max(1, min(365, (int) $args['days']));
        $until = now()->addDays($days)->toDateString();
        $rows = DB::table('medicines')->where('expiry_date', '<=', $until)
            ->orderBy('expiry_date')->limit(50)->get(['name', 'batch', 'expiry_date', 'stock']);
        if ($rows->isEmpty()) {
            throw EzAiToolException::notFound("No medicine expires in the next {$days} days.");
        }

        return ['until' => $until, 'medicines' => $rows->all()];
    }
}
