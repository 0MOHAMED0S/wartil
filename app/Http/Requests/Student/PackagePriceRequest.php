<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class PackagePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('coupon'))) {
            $trimmed = trim($this->input('coupon'));
            $this->merge([
                'coupon' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'coupon' => ['nullable', 'string', 'exists:coupons,code'],
        ];
    }

    public function messages(): array
    {
        return [
            'coupon.required' => 'كود الخصم مطلوب.',
            'coupon.string' => 'كود الخصم يجب أن يكون نصًا.',
            'coupon.exists' => 'كود الخصم غير صحيح.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'status' => false,
                'message' => 'بيانات غير صحيحة.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
