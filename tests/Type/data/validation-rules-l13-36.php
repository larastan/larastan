<?php

declare(strict_types=1);

namespace ValidationRulesLaravel13_36;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function PHPStan\Testing\assertType;

class ExclusionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'string',
            'special' => [Rule::excludeWith('name'), 'required', 'string'],
            'fallback' => [Rule::excludeWithout('name'), 'required', 'string'],
        ];
    }
}

function test(ExclusionRequest $request): void
{
    assertType('mixed', $request->special);
    assertType('mixed', $request->fallback);
    assertType('non-empty-string|null', $request->validated('special'));
    assertType('non-empty-string|null', $request->validated('fallback'));
}
