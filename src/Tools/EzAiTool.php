<?php

namespace EzAi\Laravel\Tools;

use EzAi\Laravel\Commerce\EzAiResult;

/**
 * One report the AI may look up. Extend it, list the class in config/ezai.php `tools`, run `php artisan ezai:sync`.
 *
 *     class SalesSummary extends EzAiTool
 *     {
 *         public string $name = 'sales_summary';
 *         public string $description = 'Total sales, invoice count and due amount for a date range';
 *         public array $params = [
 *             'from' => ['type' => 'string', 'description' => 'Start date, YYYY-MM-DD', 'required' => true],
 *             'to'   => ['type' => 'string', 'description' => 'End date, YYYY-MM-DD'],
 *         ];
 *         public array $roles = ['owner'];
 *
 *         public function handle(array $args, EzAiContext $ctx): array
 *         {
 *             return Invoice::summary($args['from'], $args['to'] ?? today());   // already scoped to $ctx->accountId
 *         }
 *     }
 *
 * The AI chooses only the tool and the declared arguments. Which business and user the request is for comes from the signed chat
 * session ($ctx), never from the AI: always read data for $ctx->accountId.
 */
abstract class EzAiTool
{
    /** 3-64 characters: lowercase letters, digits and "_", starting with a letter. */
    public string $name;

    /** What the report returns. The AI reads it to decide when to call the tool, so be specific (10-1000 characters). */
    public string $description;

    /** name => ['type' => string|number|integer|boolean, 'description' => ..., 'required' => bool, 'enum' => [...]] */
    public array $params = [];

    /** Industry type ids this tool is offered for; ['*'] = all. */
    public array $profiles = ['*'];

    /** User roles that may use it: "owner" and/or "staff" (a support desk), or "customer" (a shop's shoppers, commerce). */
    public array $roles = ['owner', 'staff'];

    /**
     * Return the data as an array (it is sent to the AI as JSON; keep it small: totals and the top rows, not whole tables), or - in a
     * shop (commerce) - an EzAiResult that also says what the chat shows (product cards, a button; see EzAiDisplay).
     * Throw EzAiToolException::notFound()/forbidden()/invalid() for an answer the AI should pass on.
     */
    abstract public function handle(array $args, EzAiContext $ctx): array|EzAiResult;

    /** The definition ezai:sync sends. */
    public function definition(): array
    {
        $params = [];
        foreach ($this->params as $name => $p) {
            $def = [
                'name' => (string) $name,
                'type' => $p['type'] ?? 'string',
                'description' => $p['description'] ?? '',
                'required' => (bool) ($p['required'] ?? false),
            ];
            if (! empty($p['enum'])) {
                $def['enum'] = array_values($p['enum']);
            }
            $params[] = $def;
        }

        return [
            'name' => $this->name,
            'description' => $this->description,
            'parameters' => $params,
            'profiles' => array_values($this->profiles),
            'roles' => array_values($this->roles),
        ];
    }

    /** Whether this user may use the tool (EZ AI checks it too; this is the partner side of the same rule). */
    public function allows(EzAiContext $ctx): bool
    {
        $profileOk = in_array('*', $this->profiles, true) || in_array($ctx->industry, $this->profiles, true);

        return $profileOk && in_array($ctx->role, $this->roles, true);
    }
}
