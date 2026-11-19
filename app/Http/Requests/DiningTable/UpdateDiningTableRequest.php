<?php

namespace App\Http\Requests\DiningTable;

use App\Models\Branch;
use App\Models\DiningTable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDiningTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('diningTable')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Branch $branch */
        $branch = $this->route('branch');
        /** @var DiningTable $diningTable */
        $diningTable = $this->route('diningTable');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('dining_tables', 'name')
                    ->where('branch_id', $branch->id)
                    ->ignore($diningTable->id),
            ],
            'status' => ['sometimes', 'required', Rule::in(['available', 'occupied'])],
        ];
    }
}
