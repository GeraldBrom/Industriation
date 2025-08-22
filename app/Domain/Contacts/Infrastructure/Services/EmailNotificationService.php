<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Infrastructure\Services;

use App\Domain\Contacts\Domain\Entities\ContactRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailNotificationService
{
    public function __construct(
        private string $recipientEmail,
        private string $subjectPrefix,
        private string $fromName
    ) {}

    public function sendContactRequest(ContactRequest $contactRequest): bool
    {
        try {
            $mailable = new ContactRequestMail($contactRequest, $this->subjectPrefix, $this->fromName);
            
            Mail::to($this->recipientEmail)->send($mailable);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Ошибка отправки заявки на email', [
                'error' => $e->getMessage(),
                'contact_data' => $contactRequest->toArray()
            ]);
            
            return false;
        }
    }
}

class ContactRequestMail extends Mailable
{
    public function __construct(
        private ContactRequest $contactRequest,
        private string $subjectPrefix,
        private string $fromName
    ) {}

    public function build()
    {
        $data = $this->contactRequest->toArray();
        
        return $this->subject($this->subjectPrefix . ' Новая заявка от ' . $data['name'])
            ->from(config('mail.from.address'), $this->fromName)
            ->view('emails.contact-request', [
                'contactRequest' => $this->contactRequest,
                'data' => $data
            ]);
    }
}
