<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Presentation\Controllers;

use App\Domain\Manufacturers\Application\Services\ManufacturerService;
use App\Domain\Manufacturers\Presentation\Requests\ManufacturerCreateRequest;
use App\Domain\Manufacturers\Presentation\Requests\ManufacturerUpdateRequest;
use App\Domain\Manufacturers\Presentation\Resources\ManufacturerResource;
use App\Http\Controllers\Api\BaseController;
use App\Infrastructure\Auth\Services\AuthorizationService;
use App\Infrastructure\Cache\Services\CacheInvalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManufacturerController extends BaseController
{
    public function __construct(
        private ManufacturerService $service,
        Request $request,
        AuthorizationService $authorizationService,
        CacheInvalidationService $cacheInvalidationService
    ) {
        parent::__construct($request, $authorizationService, $cacheInvalidationService);
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->service->list(
            isActive: $request->has('is_active') ? (bool) $request->boolean('is_active') : null,
            isFeatured: $request->has('is_featured') ? (bool) $request->boolean('is_featured') : null,
            countryId: $request->get('country_id') ? (int) $request->get('country_id') : null,
            page: (int) $request->get('page', 1),
            perPage: (int) $request->get('per_page', 15),
            search: $request->get('search')
        );

        return $this->successResponse([
            'manufacturers' => ManufacturerResource::collection($paginator->items()),
            'pagination' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $manufacturer = $this->service->getById($id);
        if (! $manufacturer) {
            return $this->notFoundResponse('Производитель не найден');
        }

        return $this->successResponse(new ManufacturerResource($manufacturer));
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $manufacturer = $this->service->getBySlug($slug);
        if (! $manufacturer) {
            return $this->notFoundResponse('Производитель не найден');
        }

        return $this->successResponse(new ManufacturerResource($manufacturer));
    }

    public function store(ManufacturerCreateRequest $request): JsonResponse
    {
        if ($resp = $this->checkMutationAccess()) {
            return $resp;
        }

        try {
            $manufacturer = $this->service->create($request->validated());
            $this->invalidateCacheAfterMutation('manufacturers', $manufacturer->getId()->getValue());

            return $this->createdResponse(new ManufacturerResource($manufacturer));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function update(ManufacturerUpdateRequest $request, int $id): JsonResponse
    {
        if ($resp = $this->checkMutationAccess()) {
            return $resp;
        }

        try {
            $manufacturer = $this->service->update($id, $request->validated());
            $this->invalidateCacheAfterMutation('manufacturers', $id);

            return $this->successResponse(new ManufacturerResource($manufacturer));
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        if ($resp = $this->checkMutationAccess()) {
            return $resp;
        }

        $deleted = $this->service->delete($id);
        if (! $deleted) {
            return $this->notFoundResponse('Производитель не найден');
        }
        $this->invalidateCacheAfterMutation('manufacturers', $id);

        return $this->successResponse(['message' => 'Производитель удален']);
    }
}
