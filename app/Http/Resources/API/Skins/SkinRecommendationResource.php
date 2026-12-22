<?php

namespace App\Http\Resources\API\Skins;

use App\Http\Resources\API\PRODUCT\ProductListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SkinRecommendationResource extends JsonResource
{
    /**
     * Transform homepage skin-type recommendations payload cleanly using ProductListResource.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $selectedProducts = collect($this->resource['products'] ?? []);
        $presets = [];

        foreach ($this->resource['presets'] ?? [] as $key => $preset) {
            $presets[$key] = [
                'skin_type_id'    => $preset['skin_type_id'] ?? null,
                'skus'            => $preset['skus'] ?? [],
                'confirm_message' => $preset['confirm_message'] ?? '',
                'cta_label'       => $preset['cta_label'] ?? '',
                'products'        => ProductListResource::collection(collect($preset['products'] ?? [])),
            ];
        }

        return [
            'skin_type'        => $this->resource['skin_type'] ?? 'default',
            'skin_type_id'     => $this->resource['skin_type_id'] ?? null,
            'sensitive'        => (bool) ($this->resource['sensitive'] ?? false),
            'threshold'        => (int) ($this->resource['threshold'] ?? 68),
            'confirm_message'  => $this->resource['confirm_message'] ?? '',
            'cta_label'        => $this->resource['cta_label'] ?? '',
            'sensitivity_hint' => $this->resource['sensitivity_hint'] ?? '',
            'bridge_line'      => $this->resource['bridge_line'] ?? '',
            'products'         => ProductListResource::collection($selectedProducts),
            'presets'          => $presets,
        ];
    }
}
