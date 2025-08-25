<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Infrastructure\Services;

use App\Models\Form;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EmailNotificationService
{
    public function __construct(
        private string $recipientEmail,
        private string $subjectPrefix,
        private string $fromName
    ) {}

    public function sendContactRequest(Form $form, array $uploadedFiles = []): bool
    {
        try {
            $mailable = new ContactRequestMail($form, $this->subjectPrefix, $this->fromName, $uploadedFiles);
            
            Mail::to($this->recipientEmail)->send($mailable);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Ошибка отправки заявки на email', [
                'error' => $e->getMessage(),
                'form_id' => $form->id,
                'form_data' => $form->toArray(),
                'uploaded_files' => $uploadedFiles
            ]);
            
            return false;
        }
    }
}

class ContactRequestMail extends Mailable
{
    public function __construct(
        private Form $form,
        private string $subjectPrefix,
        private string $fromName,
        private array $uploadedFiles = []
    ) {}

    public function build()
    {
        $data = $this->form->toArray();
        
        $mailable = $this->subject($this->subjectPrefix . ' Новая заявка от ' . $data['name'])
            ->from(config('mail.from.address'), $this->fromName)
            ->view('emails.contact-request', [
                'form' => $this->form,
                'data' => $data,
                'uploadedFiles' => $this->uploadedFiles
            ]);

        // Прикрепляем файлы к письму, если они есть
        foreach ($this->uploadedFiles as $type => $fileInfo) {
            if (isset($fileInfo['s3_path']) && Storage::disk('s3')->exists($fileInfo['s3_path'])) {
                try {
                    $fileContent = Storage::disk('s3')->get($fileInfo['s3_path']);
                    $mailable->attachData(
                        $fileContent,
                        $fileInfo['original_name'],
                        ['mime' => $this->getMimeType($this->getFileExtension($fileInfo['original_name']))]
                    );
                } catch (\Exception $e) {
                    Log::error('Не удалось прикрепить файл к письму', [
                        's3_path' => $fileInfo['s3_path'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return $mailable;
    }

    private function getFileExtension(string $fileName): string
    {
        return strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    }

    private function getMimeType(string $extension): string
    {
        return match (strtolower($extension)) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'application/octet-stream'
        };
    }
}
