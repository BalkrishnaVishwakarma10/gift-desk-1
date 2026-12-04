<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Ensures the target project matches the active project in session when one is selected.
 */
final class MatchesActiveProject implements ValidationRule
{
    public function __construct(
        private readonly string $action = 'create an order',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $activeProject = Project::activeFromSession();

        if ($activeProject && (int) $value !== (int) $activeProject->id) {
            $fail("You cannot {$this->action} for another project while inside \"{$activeProject->name}\". Please open the target project first.");
        }
    }
}
