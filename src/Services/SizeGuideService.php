<?php

namespace FriendsOfBotble\ProductSizeGuide\Services;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Ecommerce\Models\Product;
use FriendsOfBotble\ProductSizeGuide\Models\SizeGuide;
use FriendsOfBotble\ProductSizeGuide\Models\SizeGuideRelation;

class SizeGuideService
{
    public function getSizeGuideForProduct(Product $product): ?SizeGuide
    {
        if ($sizeGuide = $this->getPublishedSizeGuide($product->getKey(), 'product')) {
            return $sizeGuide;
        }

        foreach ($product->categories as $category) {
            if ($sizeGuide = $this->getPublishedSizeGuide($category->getKey(), 'category')) {
                return $sizeGuide;
            }
        }

        return $product->brand_id ? $this->getPublishedSizeGuide($product->brand_id, 'brand') : null;
    }

    protected function getPublishedSizeGuide(int|string $referenceId, string $referenceType): ?SizeGuide
    {
        return SizeGuide::query()
            ->where('status', BaseStatusEnum::PUBLISHED)
            ->whereHas('relations', function ($query) use ($referenceId, $referenceType): void {
                $query
                    ->where('reference_type', $referenceType)
                    ->where('reference_id', $referenceId);
            })
            ->first();
    }

    public function assignSizeGuide(int|string|null $sizeGuideId, int|string $referenceId, string $referenceType): void
    {
        if ($sizeGuideId && ! SizeGuide::query()->whereKey($sizeGuideId)->exists()) {
            return;
        }

        $this->removeAssignments($referenceId, $referenceType);

        if ($sizeGuideId) {
            SizeGuideRelation::query()->create([
                'size_guide_id' => $sizeGuideId,
                'reference_id' => $referenceId,
                'reference_type' => $referenceType,
            ]);
        }
    }

    public function removeAssignments(int|string $referenceId, string $referenceType): void
    {
        SizeGuideRelation::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->delete();
    }

    public function getAssignedSizeGuideId(int|string|null $referenceId, string $referenceType): int|string|null
    {
        if (! $referenceId) {
            return null;
        }

        $relation = SizeGuideRelation::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->first();

        return $relation?->size_guide_id;
    }

    /**
     * The published size guides, and the assigned one even if it is a draft: saving the form would drop it.
     */
    public function getAllSizeGuides(int|string|null $assignedId = null): array
    {
        return SizeGuide::query()
            ->where(function ($query) use ($assignedId): void {
                $query
                    ->where('status', BaseStatusEnum::PUBLISHED)
                    ->when($assignedId, fn ($query) => $query->orWhere('id', $assignedId));
            })
            ->orderBy('order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }
}
