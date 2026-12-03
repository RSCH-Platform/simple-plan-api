<?php

namespace App\Http\Requests;

use App\Models\AssetClassification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetClassificationRequest extends FormRequest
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
        $classification = $this->route('asset_classification');
        $classificationId = $classification instanceof AssetClassification ? $classification->id : $classification;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('asset_classifications', 'name')->ignore($classificationId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama klasifikasi aset',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama klasifikasi aset wajib diisi.',
            'name.string' => 'Nama klasifikasi aset harus berupa teks.',
            'name.max' => 'Nama klasifikasi aset tidak boleh lebih dari :max karakter.',
            'name.unique' => 'Nama klasifikasi aset sudah terdaftar.',
        ];
    }
}
