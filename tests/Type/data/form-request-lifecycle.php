<?php

declare(strict_types=1);

namespace FormRequestLifecycle;

use App\Contracts\RequestMarker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

use function PHPStan\Testing\assertType;

class ExactRulesRequest extends FormRequest
{
    public function rules(): array
    {
        assertType('mixed', $this->exact);

        return ['exact' => 'required|string'];
    }

    public function authorize(): bool
    {
        assertType('mixed', $this->exact);
        assertType('mixed', $this->{'exact'});

        $key = 'exact';
        assertType('mixed', $this->$key);

        if (is_int($this->$key)) {
            assertType('int', $this->$key);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        assertType('mixed', $this->exact);
        assertType('mixed', $this->input('exact'));
        assertType('int', $this->integer('exact'));
        assertType('bool', $this->boolean('exact'));

        $alias = $this;
        assertType('mixed', $alias->exact);
        assertType('mixed', $alias->input('exact'));

        if (is_string($alias->exact)) {
            assertType('string', $alias->exact);
        }

        $other = new ExactRulesRequest();
        assertType('non-empty-string', $other->exact);

        if ($this instanceof RequestMarker) {
            assertType('mixed', $this->exact);

            $intersectionAlias = $this;
            assertType('mixed', $intersectionAlias->exact);
        }

        if (is_string($this->exact)) {
            assertType('string', $this->exact);
        }

        assertType('mixed', $this->exact);

        (function (): void {
            assertType('mixed', $this->exact);
            assertType('mixed', $this->input('exact'));
        })();
    }

    public function isPrecognitive(): bool
    {
        assertType('mixed', $this->exact);

        return parent::isPrecognitive();
    }

    public function filterPrecognitiveRules($rules)
    {
        assertType('mixed', $this->exact);

        return parent::filterPrecognitiveRules($rules);
    }

    protected function passedValidation(): void
    {
        assertType('non-empty-string', $this->exact);
        assertType('non-empty-string', $this->input('exact'));
        assertType('bool', $this->boolean('exact'));

        (function (): void {
            assertType('non-empty-string', $this->exact);
            assertType('non-empty-string', $this->input('exact'));
        })();
    }

    public function unrelated(): array
    {
        return ['unrelated' => 'required|integer'];
    }

    public function toDto(): string
    {
        assertType('non-empty-string', $this->exact);
        assertType('non-empty-string', $this->input('exact'));

        return $this->exact;
    }
}

class AuthorizationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'entity' => 'required|in:invoices,credits',
            'parameters' => 'array',
            'parameters.schedule' => 'array|min:1',
        ];
    }

    public function authorize(): bool
    {
        $alias = $this;
        $alias->checkAlias();

        // An associative array is not a validation callback.
        logger()->debug('Authorizing', ['request' => $this, 'method' => 'toDto']);

        return $this->checkAuthority();
    }

    private function checkAlias(): void
    {
        assertType('mixed', $this->entity);
    }

    private function checkAuthority(): bool
    {
        assertType('bool', $this->has('entity'));

        return $this->getEntity() !== null;
    }

    public function getEntity(): ?string
    {
        assertType('mixed', $this->entity);
        assertType('mixed', $this->input('entity'));

        if (! $this->entity) {
            return null;
        }

        return is_string($this->entity) ? $this->entity : null;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after([$this, 'checkCallback']);
        $validator->after(function (): void {
            $this->checkSchedule();
        });
    }

    public function checkCallback(): void
    {
        assertType('mixed', $this->entity);
    }

    private function checkSchedule(): void
    {
        assertType('mixed', $this->parameters);

        if (! isset($this->parameters['schedule'])) {
            return;
        }

        assertType('mixed~null', $this->parameters['schedule']);

        if (is_array($this->parameters['schedule'])) {
            assertType('array<mixed, mixed>', $this->parameters['schedule']);
        }
    }

    public function after(): array
    {
        return [$this->checkInput(...)];
    }

    private function checkInput(): void
    {
        assertType('mixed', $this->input('entity'));
    }

    protected function passedValidation(): void
    {
        $this->toDto();
    }

    public function toDto(): void
    {
        assertType("'credits'|'invoices'", $this->entity);
        assertType('true', $this->has('entity'));

        if (isset($this->parameters['schedule'])) {
            assertType('non-empty-array', $this->parameters['schedule']);
        }
    }
}

/** @property int $exact */
class AnnotatedRulesRequest extends ExactRulesRequest
{
    public function authorize(): bool
    {
        assertType('int', $this->exact);
        assertType('int', $this->{'exact'});

        $alias = $this;
        assertType('int', $alias->exact);

        return true;
    }
}

class InheritedRulesRequest extends ExactRulesRequest
{
}

class ParentCompositionRequest extends ExactRulesRequest
{
    public function rules(): array
    {
        return parent::rules() + ['composed' => 'required|string'];
    }
}
