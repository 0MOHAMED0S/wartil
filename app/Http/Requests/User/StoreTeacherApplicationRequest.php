<?php

namespace App\Http\Requests\User;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreTeacherApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $setting = Setting::first();

        return $setting !== null && $setting->teacher_application_status === 'open';
    }

    protected function failedAuthorization()
    {
        if ($this->expectsJson()) {
            throw new HttpResponseException(response()->json([
                'status' => 'error',
                'message' => 'عذراً، باب التقديم للانضمام كمعلم مغلق حالياً.',
            ], 403));
        }

        throw new HttpResponseException(response()->view('main.close', [], 403));
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('email') && is_string($this->input('email'))) {
            $normalized['email'] = strtolower(trim($this->input('email')));
        }

        if ($this->has('phone') && is_string($this->input('phone'))) {
            $normalized['phone'] = trim($this->input('phone'));
        }

        foreach (['full_name', 'origin_country', 'residence_location', 'qualification', 'ijazas_text', 'submission_token'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $normalized[$field] = trim($this->input($field));
            }
        }

        if (! empty($normalized)) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            /* ================== الصورة الشخصية ================== */
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            /* ================== البيانات الشخصية ================== */
            'full_name' => ['required', 'string', 'min:5', 'max:150'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[+]?[0-9\s\-()]{8,20}$/'],
            'origin_country' => ['required', 'string', 'max:10'],
            'residence_location' => ['required', 'string', 'min:2', 'max:150'],

            /* ================== الخلفية العلمية والمسارات ================== */
            'qualification' => ['required', 'string', 'min:2', 'max:255'],
            'tracks' => ['required', 'array', 'min:1'],
            'tracks.*' => ['integer', 'exists:tracks,id'],

            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => [
                'required',
                'string',
                Rule::in([
                    'arabic',
                    'english',
                    'french',
                    'urdu',
                    'indonesian',
                    'turkish',
                    'spanish',
                    'german',
                ]),
            ],

            /* ================== الخبرة والقدرات التقنية ================== */
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'work_hours' => ['required', 'integer', 'min:1', 'max:16'],
            'online_experience' => ['required', Rule::in(['beginner', 'intermediate', 'expert'])],
            'internet_quality' => ['required', Rule::in(['weak', 'acceptable', 'good', 'excellent'])],
            'tech_skills' => ['required', Rule::in(['beginner', 'intermediate', 'advanced'])],

            /* ================== المرفقات والشهادات ================== */
            'ijazas_text' => ['nullable', 'string', 'max:2000'],
            'cv_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],

            /* ================== رمز منع التكرار ================== */
            'submission_token' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            /* الصورة الشخصية */
            'profile_photo.required' => 'الصورة الشخصية مطلوبة.',
            'profile_photo.image' => 'يجب أن يكون الملف المرفوع صورة صالحة.',
            'profile_photo.mimes' => 'يجب أن تكون الصورة بصيغة: JPG أو JPEG أو PNG أو WEBP.',
            'profile_photo.max' => 'حجم الصورة الشخصية يجب ألا يتجاوز 5 ميجابايت.',

            /* البيانات الشخصية */
            'full_name.required' => 'الاسم الكامل مطلوب.',
            'full_name.min' => 'الاسم الكامل يجب ألا يقل عن 5 أحرف.',
            'full_name.max' => 'الاسم الكامل يجب ألا يتجاوز 150 حرفاً.',
            'gender.required' => 'يرجى اختيار الجنس.',
            'gender.in' => 'قيمة الجنس المختارة غير صالحة.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.max' => 'البريد الإلكتروني يجب ألا يتجاوز 255 حرفاً.',
            'phone.required' => 'رقم الهاتف (واتساب) مطلوب.',
            'phone.min' => 'رقم الهاتف يجب ألا يقل عن 8 أرقام.',
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 20 خانة.',
            'phone.regex' => 'صيغة رقم الهاتف غير صحيحة، يرجى إدخال أرقام صحيحة فقط.',
            'origin_country.required' => 'يرجى اختيار بلد الأصل.',
            'origin_country.max' => 'رمز بلد الأصل غير صالح.',
            'residence_location.required' => 'مكان الإقامة الحالي مطلوب.',
            'residence_location.min' => 'مكان الإقامة يجب ألا يقل عن حرفين.',
            'residence_location.max' => 'مكان الإقامة يجب ألا يتجاوز 150 حرفاً.',

            /* الخلفية العلمية والمسارات */
            'qualification.required' => 'المؤهل العلمي مطلوب.',
            'qualification.min' => 'المؤهل العلمي يجب ألا يقل عن حرفين.',
            'qualification.max' => 'المؤهل العلمي يجب ألا يتجاوز 255 حرفاً.',
            'tracks.required' => 'يجب اختيار مسار تعليمي واحد على الأقل.',
            'tracks.array' => 'تنسيق المسارات المختارة غير صالح.',
            'tracks.min' => 'يجب اختيار مسار تعليمي واحد على الأقل.',
            'tracks.*.integer' => 'معرف المسار المختار غير صالح.',
            'tracks.*.exists' => 'أحد المسارات المختارة غير موجود.',
            'languages.required' => 'يجب اختيار لغة واحدة على الأقل.',
            'languages.array' => 'تنسيق اللغات المختارة غير صالح.',
            'languages.min' => 'يجب اختيار لغة واحدة على الأقل.',
            'languages.*.in' => 'إحدى اللغات المختارة غير مدعومة.',

            /* الخبرة والقدرات التقنية */
            'experience_years.required' => 'عدد سنوات الخبرة مطلوب.',
            'experience_years.integer' => 'عدد سنوات الخبرة يجب أن يكون رقماً صحيحاً.',
            'experience_years.min' => 'عدد سنوات الخبرة لا يمكن أن يكون أقل من 0.',
            'experience_years.max' => 'عدد سنوات الخبرة يجب ألا يتجاوز 60 سنة.',
            'work_hours.required' => 'عدد ساعات العمل اليومية مطلوب.',
            'work_hours.integer' => 'عدد ساعات العمل يجب أن يكون رقماً صحيحاً.',
            'work_hours.min' => 'عدد ساعات العمل يجب ألا يقل عن ساعة واحدة يومياً.',
            'work_hours.max' => 'عدد ساعات العمل يجب ألا يتجاوز 16 ساعة يومياً.',
            'online_experience.required' => 'يرجى تحديد مستوى الخبرة في التعليم عن بعد.',
            'online_experience.in' => 'قيمة الخبرة في التعليم عن بعد غير صالحة.',
            'internet_quality.required' => 'يرجى تحديد جودة الإنترنت.',
            'internet_quality.in' => 'قيمة جودة الإنترنت غير صالحة.',
            'tech_skills.required' => 'يرجى تحديد مستوى المهارات التقنية.',
            'tech_skills.in' => 'قيمة المهارات التقنية غير صالحة.',

            /* المرفقات والشهادات */
            'ijazas_text.max' => 'نص الإجازات يجب ألا يتجاوز 2000 حرف.',
            'cv_pdf.required' => 'يرجى رفع ملف السيرة الذاتية بصيغة PDF.',
            'cv_pdf.file' => 'ملف السيرة الذاتية غير صالح.',
            'cv_pdf.mimes' => 'يجب أن يكون ملف السيرة الذاتية بصيغة PDF فقط.',
            'cv_pdf.max' => 'حجم ملف السيرة الذاتية يجب ألا يتجاوز 10 ميجابايت.',
        ];
    }
}
