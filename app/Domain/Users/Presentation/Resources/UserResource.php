<?php

declare(strict_types=1);

namespace App\Domain\Users\Presentation\Resources;

use App\Domain\Users\Domain\Entities\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив
     */
    public function toArray(Request $request): array
    {
        /** @var User $this->resource */
        $user = $this->resource;

        return [
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'role' => [
                'value' => $user->getRole()->value,
                'label' => $user->getRole()->label(),
                'description' => $user->getRole()->description(),
            ],
            'email_verified_at' => $user->getEmailVerifiedAt()?->format('Y-m-d\TH:i:s\Z'),
            'is_email_verified' => $user->getEmailVerifiedAt() !== null,
            'created_at' => $user->getCreatedAt()?->format('Y-m-d\TH:i:s\Z'),
            'updated_at' => $user->getUpdatedAt()?->format('Y-m-d\TH:i:s\Z'),
            'permissions' => $user->getRole()->permissions(),
            'is_staff' => $user->isStaff(),
        ];
    }
}
