<?php

namespace EzAi\Laravel\Commands;

use EzAi\Laravel\EzAiManager;
use EzAi\Laravel\Tools\ToolRegistry;
use Illuminate\Console\Command;
use Throwable;

class SyncCommand extends Command
{
    protected $signature = 'ezai:sync {--endpoint= : The full tools endpoint address, if not APP_URL + tools_path} {--dry-run : Only print what would be sent}';

    protected $description = 'Send the EZ AI report tools (config/ezai.php) and their endpoint to EZ AI';

    public function handle(EzAiManager $ezai, ToolRegistry $tools): int
    {
        $endpoint = $this->option('endpoint') ?: $ezai->toolsEndpoint();
        $defs = $tools->definitions();
        if ($this->option('dry-run')) {
            $this->line(json_encode(['endpoint' => $endpoint, 'tools' => $defs], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }
        try {
            $res = $ezai->sync($endpoint);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Synced {$res['synced']} tool(s) to EZ AI. Endpoint: {$endpoint}");
        foreach ($defs as $d) {
            $this->line(" - {$d['name']} (".implode(', ', $d['roles']).')');
        }

        return self::SUCCESS;
    }
}
