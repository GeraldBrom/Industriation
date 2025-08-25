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
        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->email(),
            'message' => fake()->optional(0.8)->paragraph(),
            'user_id' => User::factory(),
            'specification_file_original_name' => fake()->optional(0.6)->randomElement([
                'specification.pdf',
                'technical_specs.docx',
                'requirements.pdf',
                'specs.xlsx'
            ]),
            'specification_file_s3_path' => fake()->optional(0.6)->randomElement([
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.docx',
                'shop/contact-form/specification_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx'
            ]),
            'requisites_file_original_name' => fake()->optional(0.4)->randomElement([
                'requisites.xlsx',
                'company_info.pdf',
                'bank_details.docx',
                'payment_info.xlsx'
            ]),
            'requisites_file_s3_path' => fake()->optional(0.4)->randomElement([
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx',
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
                'shop/contact-form/requisites_2025-08-22_12-00-00_' . fake()->regexify('[A-Za-z0-9]{8}') . '.docx'
            ]),
        ];
    }

    /**
     * Заявка без файлов
     */
    public function withoutFiles(): static
    {
        return $this->state(fn (array $attributes) => [
            'specification_file_original_name' => null,
            'specification_file_s3_path' => null,
            'requisites_file_original_name' => null,
            'requisites_file_s3_path' => null,
        ]);
    }

    /**
     * Заявка только с файлом спецификации
     */
    public function withSpecificationFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'specification_file_original_name' => 'specification.pdf',
            'specification_file_s3_path' => 'shop/contact-form/specification_' . now()->format('Y-m-d_H-i-s') . '_' . fake()->regexify('[A-Za-z0-9]{8}') . '.pdf',
            'requisites_file_original_name' => null,
            'requisites_file_s3_path' => null,
        ]);
    }

    /**
     * Заявка только с файлом реквизитов
     */
    public function withRequisitesFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'specification_file_original_name' => null,
            'specification_file_s3_path' => null,
            'requisites_file_original_name' => 'requisites.xlsx',
            'requisites_file_s3_path' => 'shop/contact-form/requisites_' . now()->format('Y-m-d_H-i-s') . '_' . fake()->regexify('[A-Za-z0-9]{8}') . '.xlsx',
        ]);
    }
}
