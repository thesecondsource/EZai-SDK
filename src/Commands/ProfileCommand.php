<?php

namespace EzAi\Laravel\Commands;

use EzAi\Laravel\EzAiManager;
use Illuminate\Console\Command;
use Throwable;

class ProfileCommand extends Command
{
    protected $signature = 'ezai:profile {key : The industry type id} {name : Its display name}';

    protected $description = 'Announce an industry type to EZ AI (its prompt is written in the EZ AI dashboard)';

    public function handle(EzAiManager $ezai): int
    {
        try {
            $p = $ezai->profile($this->argument('key'), $this->argument('name'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Profile {$p['key']} ({$p['name']}): ".($p['promptReady'] ? 'prompt ready' : 'prompt still needed in the EZ AI dashboard'));

        return self::SUCCESS;
    }
}
