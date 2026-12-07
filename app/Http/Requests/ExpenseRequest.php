<?php

namespace App\Http\Requests;

use App\Models\Expense;
use App\Rules\MoneyAmount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'vendor' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:200'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'amount' => ['required', new MoneyAmount],
            'vat' => ['nullable', new MoneyAmount],
            'payment_method' => ['required', Rule::in(Expense::PAYMENT_METHODS)],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'spent_on.before_or_equal' => 'An expense cannot be dated in the future.',
            'receipt.mimes' => 'A receipt has to be a PDF, JPG, PNG or WebP file.',
            'receipt.max' => 'Receipts are limited to 5 MB.',
        ];
    }
}
