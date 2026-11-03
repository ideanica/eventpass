<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update event oleh organizer — whitelist field non-entitlement.
 * Field paket/aktivasi/pembayaran tidak ada di daftar ini sehingga
 * selalu di-drop (otoritas penuh hanya di admin provisioning).
 */
class MemberEventUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'description' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue_name' => 'nullable|string|max:255',
            'venue_address' => 'nullable|string',
            'allow_plus_one' => 'nullable|boolean',
            // Status nullable: admin boleh mengubah; organizer mengirim nilai saat ini
            // (atau tidak mengirim sama sekali). Nilai luar rentang dianggap tidak valid.
            'status' => 'nullable|in:draft,upcoming,ongoing,completed,archived',
            // Branding hanya boleh diubah bila paket event punya fitur custom_branding.
            'brand_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_logo_url' => ['nullable', 'string', 'url', 'max:500'],
        ];
    }
}
