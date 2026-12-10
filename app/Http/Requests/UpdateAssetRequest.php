<?php

namespace App\Http\Requests;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetClassification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->can('assets-update')) {
            return false;
        }

        $asset = $this->route('asset');
        if ($asset instanceof Asset && ! $user->can('update', $asset)) {
            return false;
        }

        $classificationId = $this->input('asset_classification_id');
        if (is_numeric($classificationId)) {
            $classification = AssetClassification::query()->find((int) $classificationId);
            if ($classification !== null && ! $classification->canBeAccessedBy($user)) {
                return false;
            }
        }

        return true;
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak memiliki izin untuk memperbarui aset pada klasifikasi ini.');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('purchase_year')) {
            $purchaseYear = $this->input('purchase_year');
            if (is_string($purchaseYear)) {
                $trimmed = trim($purchaseYear);
                if ($trimmed === '' || $trimmed === '-') {
                    $this->merge(['purchase_year' => null]);
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            '_method' => ['sometimes', 'string'],
            'asset_classification_id' => ['sometimes', 'required', 'integer', 'exists:asset_classifications,id'],
            'asset_location_id' => ['sometimes', 'required', 'integer', 'exists:asset_locations,id'],
            'asset_item_id' => ['sometimes', 'required', 'integer', 'exists:asset_items,id'],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:255'],
            'model_specification' => ['sometimes', 'nullable', 'string', 'max:255'],
            'detail_item' => ['sometimes', 'nullable', 'string', 'max:255'],
            'location_detail' => ['sometimes', 'nullable', 'string', 'max:255'],
            'purchase_year' => ['sometimes', 'nullable', 'integer', 'min:1900', 'max:2100'],
            'status' => ['sometimes', 'required', Rule::enum(AssetStatus::class)],
            'condition' => ['sometimes', 'required', Rule::enum(AssetCondition::class)],
            'warranty_until' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'calibration_document' => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:5120'],
            'invoice_document' => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            '_method' => 'metode permintaan',
            'asset_classification_id' => 'klasifikasi aset',
            'asset_location_id' => 'lokasi aset',
            'asset_item_id' => 'nama barang',
            'purchase_year' => 'tahun pembelian',
            'serial_number' => 'nomor seri',
            'brand' => 'merek',
            'model_specification' => 'model / spesifikasi',
            'detail_item' => 'detail barang',
            'location_detail' => 'detail lokasi',
            'status' => 'status aset',
            'condition' => 'kondisi aset',
            'warranty_until' => 'masa berlaku garansi',
            'notes' => 'catatan',
            'calibration_document' => 'dokumen kalibrasi',
            'invoice_document' => 'dokumen invoice',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '_method.string' => 'Metode permintaan harus berupa teks.',
            'asset_classification_id.required' => 'Klasifikasi aset wajib dipilih.',
            'asset_classification_id.integer' => 'Klasifikasi aset tidak valid.',
            'asset_classification_id.exists' => 'Klasifikasi aset yang dipilih tidak ditemukan.',
            'asset_location_id.required' => 'Lokasi aset wajib dipilih.',
            'asset_location_id.integer' => 'Lokasi aset tidak valid.',
            'asset_location_id.exists' => 'Lokasi aset yang dipilih tidak ditemukan.',
            'asset_item_id.required' => 'Nama barang wajib dipilih.',
            'asset_item_id.integer' => 'Nama barang tidak valid.',
            'asset_item_id.exists' => 'Nama barang yang dipilih tidak ditemukan.',
            'purchase_year.integer' => 'Tahun pembelian harus berupa angka tahun yang valid.',
            'purchase_year.min' => 'Tahun pembelian tidak boleh kurang dari :min.',
            'purchase_year.max' => 'Tahun pembelian tidak boleh lebih dari :max.',
            'serial_number.string' => 'Nomor seri harus berupa teks.',
            'serial_number.max' => 'Nomor seri tidak boleh lebih dari :max karakter.',
            'brand.string' => 'Merek harus berupa teks.',
            'brand.max' => 'Merek tidak boleh lebih dari :max karakter.',
            'model_specification.string' => 'Model / spesifikasi harus berupa teks.',
            'model_specification.max' => 'Model / spesifikasi tidak boleh lebih dari :max karakter.',
            'detail_item.string' => 'Detail barang harus berupa teks.',
            'detail_item.max' => 'Detail barang tidak boleh lebih dari :max karakter.',
            'location_detail.string' => 'Detail lokasi harus berupa teks.',
            'location_detail.max' => 'Detail lokasi tidak boleh lebih dari :max karakter.',
            'status.required' => 'Status aset wajib dipilih.',
            'status.enum' => 'Status aset yang dipilih tidak valid.',
            'condition.required' => 'Kondisi aset wajib dipilih.',
            'condition.enum' => 'Kondisi aset yang dipilih tidak valid.',
            'warranty_until.date' => 'Masa berlaku garansi harus berupa tanggal yang valid.',
            'notes.string' => 'Catatan harus berupa teks.',
            'calibration_document.file' => 'Dokumen kalibrasi harus berupa berkas yang valid.',
            'calibration_document.mimes' => 'Dokumen kalibrasi harus berformat PDF.',
            'calibration_document.max' => 'Ukuran dokumen kalibrasi tidak boleh lebih dari 5 MB.',
            'calibration_document.uploaded' => 'Dokumen kalibrasi gagal diunggah.',
            'invoice_document.file' => 'Dokumen invoice harus berupa berkas yang valid.',
            'invoice_document.mimes' => 'Dokumen invoice harus berformat PDF.',
            'invoice_document.max' => 'Ukuran dokumen invoice tidak boleh lebih dari 5 MB.',
            'invoice_document.uploaded' => 'Dokumen invoice gagal diunggah.',
        ];
    }
}
