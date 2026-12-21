<?php

namespace EzAi\Laravel\Tools;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/** The tools listed in config/ezai.php, built through the container (so they can have constructor dependencies). */
class ToolRegistry
{
    /** @var array<string, EzAiTool>|null */
    private ?array $tools = null;

    public function __construct(private Container $app, private array $classes)
    {
    }

    /** @return array<string, EzAiTool> */
    public function all(): array
    {
        if ($this->tools === null) {
            $this->tools = [];
            foreach ($this->classes as $class) {
                $tool = $this->app->make($class);
                if (! $tool instanceof EzAiTool) {
                    throw new InvalidArgumentException("{$class} must extend ".EzAiTool::class);
                }
                if (isset($this->tools[$tool->name])) {
                    throw new InvalidArgumentException("Two EZ AI tools are named {$tool->name}");
                }
                $this->tools[$tool->name] = $tool;
            }
        }

        return $this->tools;
    }

    public function find(string $name): ?EzAiTool
    {
        return $this->all()[$name] ?? null;
    }

    public function definitions(): array
    {
        return array_map(fn (EzAiTool $t) => $t->definition(), array_values($this->all()));
    }
}
