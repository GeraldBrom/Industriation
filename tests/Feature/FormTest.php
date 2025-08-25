<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class FormTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * Тест создания заявки
     */
    public function test_can_create_form(): void
    {
        $formData = [
            'name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->email(),
            'data' => [
                'message' => $this->faker->paragraph(),
                'specification_file_original_name' => 'test_spec.pdf',
                'specification_file_s3_path' => 'shop/contact-form/specification_test.pdf',
                'requisites_file_original_name' => 'test_req.xlsx',
                'requisites_file_s3_path' => 'shop/contact-form/requisites_test.xlsx',
            ],
        ];

        $form = Form::create($formData);

        $this->assertInstanceOf(Form::class, $form);
        $this->assertEquals($formData['name'], $form->name);
        $this->assertEquals($formData['phone'], $form->phone);
        $this->assertEquals($formData['email'], $form->email);
        $this->assertEquals($formData['data']['message'], $form->message);
        $this->assertNotNull($form->created_at);
    }

    /**
     * Тест создания заявки без файлов
     */
    public function test_can_create_form_without_files(): void
    {
        $formData = [
            'name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->email(),
            'data' => [
                'message' => $this->faker->paragraph(),
            ],
        ];

        $form = Form::create($formData);

        $this->assertInstanceOf(Form::class, $form);
        $this->assertNull($form->specification_file_original_name);
        $this->assertNull($form->specification_file_s3_path);
        $this->assertNull($form->requisites_file_original_name);
        $this->assertNull($form->requisites_file_s3_path);
    }

    /**
     * Тест отношения с пользователем
     */
    public function test_form_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $form = Form::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $form->user);
        $this->assertEquals($user->id, $form->user->id);
    }

    /**
     * Тест методов проверки наличия файлов
     */
    public function test_file_check_methods(): void
    {
        // Заявка без файлов
        $formWithoutFiles = Form::factory()->withoutFiles()->create();
        $this->assertFalse($formWithoutFiles->hasSpecificationFile());
        $this->assertFalse($formWithoutFiles->hasRequisitesFile());

        // Заявка только с файлом спецификации
        $formWithSpec = Form::factory()->withSpecificationFile()->create();
        $this->assertTrue($formWithSpec->hasSpecificationFile());
        $this->assertFalse($formWithSpec->hasRequisitesFile());

        // Заявка только с файлом реквизитов
        $formWithReq = Form::factory()->withRequisitesFile()->create();
        $this->assertFalse($formWithReq->hasSpecificationFile());
        $this->assertTrue($formWithReq->hasRequisitesFile());

        // Заявка с обоими файлами
        $formWithBoth = Form::factory()->create([
            'data' => [
                'specification_file_original_name' => 'spec.pdf',
                'specification_file_s3_path' => 'shop/contact-form/spec.pdf',
                'requisites_file_original_name' => 'req.xlsx',
                'requisites_file_s3_path' => 'shop/contact-form/req.xlsx',
            ]
        ]);
        $this->assertTrue($formWithBoth->hasSpecificationFile());
        $this->assertTrue($formWithBoth->hasRequisitesFile());
    }

    /**
     * Тест метода получения файлов
     */
    public function test_get_files_method(): void
    {
        $form = Form::factory()->create([
            'data' => [
                'specification_file_original_name' => 'spec.pdf',
                'specification_file_s3_path' => 'shop/contact-form/spec.pdf',
                'requisites_file_original_name' => 'req.xlsx',
                'requisites_file_s3_path' => 'shop/contact-form/req.xlsx',
            ]
        ]);

        $files = $form->getFiles();

        $this->assertArrayHasKey('specification', $files);
        $this->assertArrayHasKey('requisites', $files);
        $this->assertEquals('spec.pdf', $files['specification']['original_name']);
        $this->assertEquals('req.xlsx', $files['requisites']['original_name']);
    }

    /**
     * Тест фабрики
     */
    public function test_form_factory(): void
    {
        $form = Form::factory()->create();
        
        $this->assertInstanceOf(Form::class, $form);
        $this->assertNotEmpty($form->name);
        $this->assertNotEmpty($form->phone);
        $this->assertNotEmpty($form->email);
        $this->assertInstanceOf(User::class, $form->user);
    }
}
