<?php

namespace App\Http\Requests;

use App\Enums\ProductStatus;
use App\Enums\ProductTypes;
use App\Models\AttributeValue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($this->route('product'), 'uuid')],
            'price' => ['nullable', 'numeric'],
            'sale_price' => ['nullable', 'numeric'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['required', 'string', Rule::enum(ProductStatus::class)],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'meta_title' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string'],
            'meta_keywords' => ['nullable', 'string'],
            'types' => ['required', 'string', Rule::enum(ProductTypes::class)],
            'products' => ['nullable', 'array'],
            'products.*' => ['nullable', 'exists:products,id'],
            'old_images' => ['nullable', 'array'],
            'old_images.*' => ['nullable', 'string'],
            'variants' => ['nullable', 'array'],
            'variants.attributes' => ['nullable', 'array'],
            'variants.attributes.*.id' => ['nullable', 'exists:attributes,id'],
            'variants.attributes.*.value' => ['nullable', 'array'],
            'variants.attributes.*.value.*' => ['nullable', 'exists:attribute_values,id'],
            'variants.rows' => ['nullable', 'array'],
            'variants.rows.*.variant_id' => ['nullable', 'exists:product_variants,id'],
            'variants.rows.*.combination_key' => ['nullable', 'string'],
            'variants.rows.*.attribute_value_ids' => ['nullable', 'string'],
            'variants.rows.*.price' => ['nullable', 'numeric'],
            'variants.rows.*.sale_price' => ['nullable', 'numeric'],
            'variants.rows.*.stock' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Vui long chon trang thai san pham.',
            'types.required' => 'Vui long chon loai san pham.',
            'slug.unique' => 'Slug nay da ton tai.',
            'category_id.exists' => 'Danh muc duoc chon khong hop le.',
            'images.*.image' => 'Moi tep tai len phai la hinh anh hop le.',
            'images.*.mimes' => 'Hinh anh chi ho tro dinh dang jpg, jpeg, png, webp.',
            'images.*.max' => 'Moi hinh anh khong duoc vuot qua 2MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateVariantPayload($validator);
        });
    }

    private function validateVariantPayload(Validator $validator): void
    {
        $selectedAttributes = $this->normalizeSelectedAttributes();
        $rows = collect($this->input('variants.rows', []));

        if ($selectedAttributes->isEmpty()) {
            return;
        }

        if ($selectedAttributes->pluck('attribute_id')->duplicates()->isNotEmpty()) {
            $validator->errors()->add('variants.attributes', 'Khong duoc chon trung thuoc tinh cho bien the.');
        }

        $allValueIds = $selectedAttributes
            ->pluck('value_ids')
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $attributeValues = AttributeValue::query()
            ->whereIn('id', $allValueIds)
            ->get(['id', 'attribute_id'])
            ->keyBy('id');

        foreach ($selectedAttributes as $index => $attribute) {
            foreach ($attribute['value_ids'] as $valueId) {
                $attributeValue = $attributeValues->get($valueId);
                if (! $attributeValue || (int) $attributeValue->attribute_id !== $attribute['attribute_id']) {
                    $validator->errors()->add("variants.attributes.$index.value", 'Gia tri bien the khong thuoc thuoc tinh da chon.');
                }
            }
        }

        if ($rows->isEmpty()) {
            $validator->errors()->add('variants.rows', 'Vui long tao day du cac to hop bien the.');

            return;
        }

        $expectedKeys = $this->buildExpectedCombinationKeys($selectedAttributes);
        $submittedKeys = $rows->map(function ($row) {
            return $this->normalizeVariantKey($row['attribute_value_ids'] ?? $row['combination_key'] ?? []);
        })->filter()->values();

        if ($submittedKeys->duplicates()->isNotEmpty()) {
            $validator->errors()->add('variants.rows', 'Danh sach bien the dang bi trung to hop.');
        }

        $submittedKeySet = $submittedKeys->unique()->sort()->values()->all();
        $expectedKeySet = $expectedKeys->sort()->values()->all();

        if ($submittedKeySet !== $expectedKeySet) {
            $validator->errors()->add('variants.rows', 'Danh sach bien the chua khop voi cac thuoc tinh da chon.');
        }
    }

    private function normalizeSelectedAttributes(): Collection
    {
        return collect($this->input('variants.attributes', []))
            ->map(function ($attribute) {
                return [
                    'attribute_id' => (int) ($attribute['id'] ?? 0),
                    'value_ids' => collect($attribute['value'] ?? [])
                        ->map(fn ($id) => (int) $id)
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values()
                        ->all(),
                ];
            })
            ->filter(fn ($attribute) => $attribute['attribute_id'] > 0 && ! empty($attribute['value_ids']))
            ->values();
    }

    private function buildExpectedCombinationKeys(Collection $selectedAttributes): Collection
    {
        $groups = $selectedAttributes
            ->pluck('value_ids')
            ->filter(fn ($values) => ! empty($values))
            ->values()
            ->all();

        $combinations = [[]];

        foreach ($groups as $group) {
            $next = [];

            foreach ($combinations as $combination) {
                foreach ($group as $valueId) {
                    $merged = $combination;
                    $merged[] = (int) $valueId;
                    $next[] = $merged;
                }
            }

            $combinations = $next;
        }

        return collect($combinations)
            ->map(fn ($combination) => $this->normalizeVariantKey($combination))
            ->filter()
            ->values();
    }

    private function normalizeVariantKey(array|string|null $value): string
    {
        $ids = is_array($value)
            ? $value
            : explode(',', (string) $value);

        return collect($ids)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->sort()
            ->implode(',');
    }
}
