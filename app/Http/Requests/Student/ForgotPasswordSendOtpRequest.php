<?php

namespace App\Http\Requests\Student;

use App\Models\OtpCode;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ForgotPasswordSendOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => OtpCode::normalizeEmail($this->input('email')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            // البريد الإلكتروني موجود مسبقًا
            'email' => ['required', 'email', 'exists:users,email'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.exists' => 'لا يوجد حساب مرتبط بهذا البريد الإلكتروني.',
        ];
    }

    /**
     * Override failedValidation to return JSON with status
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'بيانات غير صحيحة.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
