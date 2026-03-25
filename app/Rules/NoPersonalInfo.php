<?php
namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class NoPersonalInfo implements Rule
{
    public function __construct(
        private string $name,
        private string $email
    ) {}

    public function passes($attribute, $value): bool
    {
        $lower = strtolower($value);
        $namePart = strtolower(str_replace(' ', '', $this->name));
        $emailLocal = strtolower(explode('@', $this->email)[0]);

        if ($namePart && str_contains($lower, $namePart)) return false;
        if ($emailLocal && str_contains($lower, $emailLocal)) return false;

        return true;
    }

    public function message(): string
    {
        return 'PASSWORD_CONTAINS_PERSONAL_INFO';
    }
}
