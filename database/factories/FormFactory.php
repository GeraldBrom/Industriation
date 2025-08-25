<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Form>
 */
class FormFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $data = [];
        
        // Добавляем сообщение
        if (fake()->boolean(80)) {
            $data['message'] = fake()->paragraph();
        }
        
        // Добавляем файл спецификации
        if (fake()->boolean(60)) {
            $data['specification_file_original_name'] = fake()->randomElement([
                'specification.pdf',
                'technical_specs.docx',
                'requirements.pdf',
                'specs.xlsx'
            ]);
            $data['specification_file_s3_path'] = fake()->randomElement([
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.docx',
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx'
            ]);
        }
        
        // Добавляем файл реквизитов
        if (fake()->boolean(40)) {
            $data['requisites_file_original_name'] = fake()->randomElement([
                'requisites.xlsx',
                'company_info.pdf',
                'bank_details.docx',
                'payment_info.xlsx'
            ]);
            $data['requisites_file_s3_path'] = fake()->randomElement([
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx',
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.docx'
            ]);
        }

        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->email(),
            'user_id' => User::factory(),
            'data' => !empty($data) ? $data : null,
        ];
    }

    /**
     * Заявка без файлов
     */
    public function withoutFiles(): static
    {
        return $this->state(fn (array $attributes) => [
            'data' => [
                'message' => fake()->paragraph(),
            ],
        ]);
    }

    /**
     * Заявка только с файлом спецификации
     */
    public function withSpecificationFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'data' => [
                'message' => fake()->paragraph(),
                'specification_file_original_name' => 'specification.pdf',
                'specification_file_s3_path' => 'shop/contact-form/specification_' . now()->format('Y-m-d_H-i-s') . '_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
            ],
        ]);
    }

    /**
     * Заявка только с файлом реквизитов
     */
    public function withRequisitesFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'data' => [
                'message' => fake()->paragraph(),
                'requisites_file_original_name' => 'requisites.xlsx',
                'requisites_file_s3_path' => 'shop/contact-form/requisites_' . now()->format('Y-m-d_H-i-s') . '_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx',
            ],
        ]);
    }
}
