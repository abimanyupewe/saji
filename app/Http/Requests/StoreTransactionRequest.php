<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Transaction;
use App\Services\CheckoutData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        return $branch instanceof Branch
            && $this->user()?->can('create', [Transaction::class, $branch]) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_type' => ['required', Rule::in(['dine_in', 'takeaway'])],
            'table_id' => [
                'nullable',
                'integer',
                'required_if:order_type,dine_in',
                'prohibited_if:order_type,takeaway',
                Rule::exists('dining_tables', 'id'),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'amount_received' => ['required', 'regex:/^\\d+(?:\\.\\d{1,2})?$/', 'max:13'],
        ];
    }

    public function checkoutData(): CheckoutData
    {
        $data = $this->validated();
        $rawItems = $data['items'] ?? [];
        $items = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $items[] = [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                ];
            }
        }

        return new CheckoutData(
            orderType: (string) $data['order_type'],
            tableId: isset($data['table_id']) ? (int) $data['table_id'] : null,
            items: $items,
            amountReceived: (string) $data['amount_received'],
        );
    }
}
