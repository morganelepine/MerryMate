<?php

namespace App\Support;

/**
 * A gift paid for by several people, split equally: the budget counts price / share_count.
 */
class BudgetShare
{
    public const MAX_PEOPLE = 10;

    public static function rules(): array
    {
        return [
            'share_count' => 'sometimes|integer|between:1,'.self::MAX_PEOPLE,
            'shared_with' => 'nullable|string|max:255',
        ];
    }

    /**
     * Paid alone: there is no one to name.
     */
    public static function clean(array $validated): array
    {
        if (! array_key_exists('share_count', $validated)) {
            return $validated;
        }

        // Form values arrive as strings.
        $validated['share_count'] = (int) $validated['share_count'];
        if ($validated['share_count'] === 1) {
            $validated['shared_with'] = null;
        }

        return $validated;
    }
}
