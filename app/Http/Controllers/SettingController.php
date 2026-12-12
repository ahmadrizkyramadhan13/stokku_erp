<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\WaReportService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * Simpan Nomor WhatsApp Owner secara permanen (dinormalisasi ke 628...).
     * Boleh dikosongkan untuk menghapus nomor tersimpan.
     */
    public function updateOwnerWhatsapp(Request $request, WaReportService $service)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat mengubah nomor WhatsApp.');

        $data = $request->validate([
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
        ], [
            'whatsapp_number.max' => 'Nomor WhatsApp terlalu panjang.',
        ]);

        $raw = trim((string) ($data['whatsapp_number'] ?? ''));

        if ($raw === '') {
            Setting::setValue(Setting::OWNER_WHATSAPP, null);

            return response()->json([
                'success' => true,
                'phone'   => '',
                'message' => 'Nomor WhatsApp Owner dihapus. Silakan isi kembali sebelum mengirim rekap.',
            ]);
        }

        if (preg_match('/[^0-9\s\-\.\+\(\)]/', $raw)) {
            return response()->json([
                'success' => false,
                'message' => 'Format nomor tidak valid. Gunakan angka saja, contoh: 081234567890.',
            ], 422);
        }

        $phone = $service->normalizePhone($raw);

        if (! preg_match('/^62\d{8,13}$/', $phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor tidak valid. Gunakan 10–15 digit, contoh: 081234567890 atau 6281234567890.',
            ], 422);
        }

        Setting::setValue(Setting::OWNER_WHATSAPP, $phone);

        return response()->json([
            'success' => true,
            'phone'   => $phone,
            'message' => 'Nomor WhatsApp Owner berhasil disimpan.',
        ]);
    }
}
