<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateTeacherProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // بيانات أساسية (نمنع تحديث الإيميل)
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'residence_location' => ['sometimes', 'string', 'max:255'],

            // الملفات
            'profile_photo_path' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // 5MB
            'cv_pdf_path' => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:10240'], // 10MB

            // البيانات الأكاديمية والخبرة
            'qualification' => ['sometimes', 'string', 'max:255'],
            'languages' => ['sometimes', 'array'],
            'languages.*' => ['string', 'max:50'],
            'experience_years' => ['sometimes', 'integer', 'min:0', 'max:80'],
            'work_hours' => ['sometimes', 'integer', 'min:1', 'max:24'],
            'online_experience' => ['sometimes', 'in:beginner,intermediate,expert'],
            'internet_quality' => ['sometimes', 'in:weak,acceptable,good,excellent'],
            'tech_skills' => ['sometimes', 'in:beginner,intermediate,advanced'],
            'ijazas_text' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'الاسم يجب أن يكون نصًا صالحًا.',
            'name.max' => 'الاسم لا يمكن أن يزيد عن 255 حرفًا.',
            'phone.string' => 'رقم الهاتف يجب أن يكون نصًا صالحًا.',
            'phone.max' => 'رقم الهاتف لا يمكن أن يزيد عن 20 حرفًا.',
            'residence_location.string' => 'محل الإقامة يجب أن يكون نصًا صالحًا.',
            'residence_location.max' => 'محل الإقامة لا يمكن أن يزيد عن 255 حرفًا.',
            'profile_photo_path.image' => 'الصورة الشخصية يجب أن تكون ملف صورة صالحًا.',
            'profile_photo_path.mimes' => 'الصورة الشخصية يجب أن تكون بصيغة jpeg أو png أو jpg أو webp.',
            'profile_photo_path.max' => 'حجم الصورة الشخصية لا يمكن أن يتجاوز 5 ميجابايت.',
            'cv_pdf_path.file' => 'السيرة الذاتية يجب أن تكون ملفًا صالحًا.',
            'cv_pdf_path.mimes' => 'السيرة الذاتية يجب أن تكون بصيغة PDF فقط.',
            'cv_pdf_path.max' => 'حجم ملف السيرة الذاتية لا يمكن أن يتجاوز 10 ميجابايت.',
            'qualification.string' => 'المؤهل العلمي يجب أن يكون نصًا صالحًا.',
            'qualification.max' => 'المؤهل العلمي لا يمكن أن يزيد عن 255 حرفًا.',
            'languages.array' => 'اللغات يجب أن تكون في صورة قائمة.',
            'languages.*.string' => 'كل لغة يجب أن تكون نصًا صالحًا.',
            'experience_years.integer' => 'سنوات الخبرة يجب أن تكون رقمًا صحيحًا.',
            'experience_years.min' => 'سنوات الخبرة لا يمكن أن تكون أقل من 0.',
            'experience_years.max' => 'سنوات الخبرة لا يمكن أن تتجاوز 80 سنة.',
            'work_hours.integer' => 'ساعات العمل يجب أن تكون رقمًا صحيحًا.',
            'work_hours.min' => 'ساعات العمل يجب أن تكون على الأقل ساعة واحدة.',
            'work_hours.max' => 'ساعات العمل لا يمكن أن تتجاوز 24 ساعة.',
            'online_experience.in' => 'قيمة الخبرة في التدريس عن بعد غير صالحة.',
            'internet_quality.in' => 'قيمة جودة الإنترنت غير صالحة.',
            'tech_skills.in' => 'قيمة المهارات التقنية غير صالحة.',
            'ijazas_text.string' => 'نص الإجازات يجب أن يكون نصًا صالحًا.',
            'ijazas_text.max' => 'نص الإجازات لا يمكن أن يزيد عن 5000 حرف.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'يوجد خطأ في البيانات المدخلة.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
