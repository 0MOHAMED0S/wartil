<?php

namespace App\Http\Requests\Student;

use App\Models\OtpCode;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CheckOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];
        if (is_string($this->input('email'))) {
            $updates['email'] = OtpCode::normalizeEmail($this->input('email'));
        }
        if (is_string($this->input('otp')) || is_numeric($this->input('otp'))) {
            $updates['otp'] = trim((string) $this->input('otp'));
        }
        if (! empty($updates)) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'min:5',
                'max:255',
            ],
            'otp' => [
                'required',
                'digits:4',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.min' => 'يجب ألا يقل البريد الإلكتروني عن 5 أحرف.',
            'email.max' => 'يجب ألا يزيد البريد الإلكتروني عن 255 حرفًا.',

            'otp.required' => 'رمز التحقق مطلوب.',
            'otp.digits' => 'يجب أن يكون رمز التحقق مكون من 4 أرقام بالضبط.',
        ];
    }

    /**
     * Override failedValidation to return JSON with status
     */
    protected function failedValidation(Validator $validator)
    {
        $response = response()->json([
            'status' => false,
            'message' => 'بيانات غير صحيحة.',
            'errors' => $validator->errors(),
        ], 422);

        throw new HttpResponseException($response);
    }
}
