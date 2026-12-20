<?php

namespace App\Http\Requests\API\Contact;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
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
            'topic'           => ['nullable', 'string', 'in:product,routine,order,return,other,general'],
            'title'           => ['required', 'string', 'max:255'],
            'message'         => ['required', 'string', 'max:2000'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'email'           => ['required', 'email', 'max:255'],
            'products'        => ['nullable', 'array', 'max:2'],
            'products.*.sku'  => ['required_with:products', 'string', 'max:64'],
            'products.*.name' => ['nullable', 'string', 'max:255'],
            'products.*.brand'=> ['nullable', 'string', 'max:150'],
            'products.*.size' => ['nullable', 'string', 'max:100'],
            'routine'         => ['nullable', 'array'],
            'routine.id'      => ['required_with:routine', 'string', 'max:64'],
            'routine.title'   => ['nullable', 'string', 'max:255'],
            'order'           => ['nullable', 'string', 'max:100'],
            'order_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'topic.in'         => 'موضوع الرسالة غير صالح.',
            'title.required'   => 'عنوان الرسالة مطلوب.',
            'message.required' => 'نص الرسالة مطلوب.',
            'email.required'   => 'البريد الإلكتروني مطلوب.',
            'email.email'      => 'يرجى إدخال بريد إلكتروني صحيح.',
        ];
    }
}
