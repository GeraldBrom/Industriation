<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Application\DTOs;

use App\Domain\Contacts\Domain\ValueObjects\Email;
use App\Domain\Contacts\Domain\ValueObjects\PersonName;
use App\Domain\Contacts\Domain\ValueObjects\PhoneNumber;
use Illuminate\Http\UploadedFile;

class ContactFormDTO
{
    public function __construct(
        public readonly PersonName $name,
        public readonly PhoneNumber $phone,
        public readonly Email $email,
        public readonly ?string $message = null,
        public readonly ?UploadedFile $specificationFile = null,
        public readonly ?UploadedFile $requisitesFile = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: PersonName::fromString($data['name'] ?? ''),
            phone: PhoneNumber::fromString($data['phone'] ?? ''),
            email: Email::fromString($data['email'] ?? ''),
            message: ! empty($data['message']) ? trim($data['message']) : null,
            specificationFile: $data['specification_file'] ?? null,
            requisitesFile: $data['requisites_file'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name->getValue(),
            'phone' => $this->phone->getValue(),
            'email' => $this->email->getValue(),
            'message' => $this->message,
            'specification_file' => $this->specificationFile,
            'requisites_file' => $this->requisitesFile,
        ];
    }
}
