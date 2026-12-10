<?php

namespace App\Http\Requests;

use App\Models\AssetLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }

    public function rules(): array
    {
        $location = $this->route('asset_location');
        $locationId = $location instanceof AssetLocation ? $location->id : $location;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_locations', 'name')->ignore($locationId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lokasi aset',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lokasi aset wajib diisi.',
            'name.string' => 'Nama lokasi aset harus berupa teks.',
            'name.max' => 'Nama lokasi aset tidak boleh lebih dari :max karakter.',
            'name.unique' => 'Nama lokasi aset sudah terdaftar.',
        ];
    }
}
