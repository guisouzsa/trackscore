<?php

namespace App\Rules;

use App\Models\User;
use App\Support\Username;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidUsername implements ValidationRule
{
    public function __construct(private ?User $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($message = Username::problem((string) $value, $this->except)) $fail($message);
    }
}
