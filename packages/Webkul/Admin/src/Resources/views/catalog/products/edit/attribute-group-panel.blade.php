@php
    $customAttributes = $customAttributes instanceof \Illuminate\Support\Collection
        ? $customAttributes
        : $customAttributes->get();

    if (! empty($variantHiddenCodes)) {
        $customAttributes = $customAttributes->reject(fn ($attribute) => in_array($attribute->code, $variantHiddenCodes))->values();
    }

    $customAttributes->loadMissing('translations');

    /*
     * M2.13: by default a group shows only filled fields, plus empty ones that are
     * required for completeness or are variant axes. Hidden fields are always empty,
     * so saving can't lose a value. The choice is a browser cookie (unencrypted,
     * a UI preference, not a secret).
     */
    $showAllFields = (request()->cookie('pim_product_fields') ?? config('app.product_fields_default')) === 'all';
    $keepField = fn ($attribute) => ! blank($attribute->getValueFromProductValues($product->values ?? [], $currentChannel->code, $currentLocale->code))
        || isset(($requiredAttributes ?? [])[$attribute->id])
        || ($product?->parent && $product->parent->super_attributes->contains('code', $attribute->code));
    $hiddenEmptyCount = $showAllFields ? 0 : $customAttributes->reject($keepField)->count();

    if (! $showAllFields) {
        $customAttributes = $customAttributes->filter($keepField)->values();
    }

    // Only checkbox renders every option; select/multiselect resolve selected labels on demand.
    $customAttributes->where('type', 'checkbox')->loadMissing('options.translations');

    $groupLabel = $group->name;
    $groupLabel = empty($groupLabel) ? "[{$group->code}]" : $groupLabel;
@endphp

{!! view_render_event('unopim.admin.catalog.product.edit.form.column_before', ['product' => $product]) !!}

@if (count($customAttributes) || $hiddenEmptyCount)
    <div
        class="flex flex-col gap-2"
        data-attribute-group="{{ $group->code }}"
        data-attribute-group-id="{{ $group->id }}"
    >

        {!! view_render_event('unopim.admin.catalog.product.edit.form.' . $group->code . '.before', ['product' => $product]) !!}

        <x-admin::accordion
            class="relative"
            :persist-key="'product-attribute-group.' . $group->code"
        >
            <x-slot:header class="!p-4">
                <p class="text-base text-gray-800 dark:text-white font-semibold">
                    {{ $groupLabel }}
                </p>
            </x-slot>

            <x-slot:content>
                <x-admin::products.dynamic-attribute-fields
                    :fields="$customAttributes"
                    :fieldValues="$product->values"
                    :currentLocaleCode="$currentLocale->code"
                    :currentChannelCode="$currentChannel->code"
                    :channelCurrencies="$currentChannel->currencies"
                    :variantFields="$product?->parent ? $product->parent->super_attributes->pluck('code')->toArray() : []"
                    :completeness-attributes="$requiredAttributes"
                    :requirement-indicators="$attributeRequirements ?? []"
                    :locked-fields="($variantFieldLocks['locks'] ?? [])"
                    fieldsWrapper="values"
                >
                </x-admin::products.dynamic-attribute-fields>

                @if ($hiddenEmptyCount)
                    <button
                        type="button"
                        class="mt-2 text-sm text-blue-800 dark:text-blue-300 hover:underline"
                        onclick="document.cookie = 'pim_product_fields=all; path=/; max-age=31536000; SameSite=Lax'; location.reload()"
                    >
                        @lang('admin::app.catalog.products.edit.fields.show-empty', ['count' => $hiddenEmptyCount])
                    </button>
                @endif
            </x-slot>
        </x-admin::accordion>

        {!! view_render_event('unopim.admin.catalog.product.edit.form.' . $group->code . '.after', ['product' => $product]) !!}
    </div>
@endif

{!! view_render_event('unopim.admin.catalog.product.edit.form.column_after', ['product' => $product]) !!}
