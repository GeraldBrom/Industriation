<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Presentation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'specification_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx'],
            'requisites_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Поле "Имя" обязательно для заполнения',
            'name.min' => 'Имя должно содержать минимум 2 символа',
            'name.max' => 'Имя не может быть длиннее 100 символов',
            
            'phone.required' => 'Поле "Телефон" обязательно для заполнения',
            'phone.min' => 'Номер телефона слишком короткий',
            'phone.max' => 'Номер телефона слишком длинный',
            
            'email.required' => 'Поле "Email" обязательно для заполнения',
            'email.email' => 'Некорректный формат email',
            'email.max' => 'Email не может быть длиннее 255 символов',
            
            'message.max' => 'Комментарий не может быть длиннее 2000 символов',
            
            'specification_file.file' => 'Файл спецификации должен быть загружен',
            'specification_file.max' => 'Файл спецификации не может быть больше 10 МБ',
            'specification_file.mimes' => 'Файл спецификации должен быть в формате: pdf, doc, docx, xls, xlsx',
            
            'requisites_file.file' => 'Файл реквизитов должен быть загружен',
            'requisites_file.max' => 'Файл реквизитов не может быть больше 10 МБ',
            'requisites_file.mimes' => 'Файл реквизитов должен быть в формате: pdf, doc, docx, xls, xlsx',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Имя',
            'phone' => 'Телефон',
            'email' => 'Email',
            'message' => 'Комментарий',
            'specification_file' => 'Файл спецификации',
            'requisites_file' => 'Файл реквизитов',
        ];
    }
}

