<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanPembayaranController extends Controller
{
    private const KUNCI_QR_FOTO = 'qr_foto';

    private const KUNCI_QR_NAMA = 'qr_nama_merchant';

    private const KUNCI_QR_PETUNJUK = 'qr_petunjuk';

    public function index(): View
    {
        $qrSetting = Pengaturan::query()
            ->with('diperbaruiOleh')
            ->where('kunci', self::KUNCI_QR_FOTO)
            ->first();

        return view('pengaturan.pembayaran', [
            'qrFoto' => Pengaturan::ambil(self::KUNCI_QR_FOTO),
            'qrNamaMerchant' => Pengaturan::ambil(self::KUNCI_QR_NAMA),
            'qrPetunjuk' => Pengaturan::ambil(self::KUNCI_QR_PETUNJUK),
            'diubahOleh' => $qrSetting?->diperbaruiOleh,
            'terakhirDiubah' => $qrSetting?->updated_at,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $qrLama = Pengaturan::ambil(self::KUNCI_QR_FOTO);

        $validated = $request->validate([
            'foto' => [
                $qrLama ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=200',
            ],
            'nama_merchant' => ['nullable', 'string', 'max:255'],
            'petunjuk' => ['nullable', 'string', 'max:500'],
        ], [
            'foto.required' => 'Unggah foto QR terlebih dahulu.',
            'foto.image' => 'File QR harus berupa gambar.',
            'foto.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran gambar maksimal 2 MB.',
            'foto.dimensions' => 'Lebar gambar minimal 200 piksel.',
        ]);

        $userId = $request->user()->id;

        if ($request->hasFile('foto')) {
            // Nama file acak dari Laravel (hash), bukan nama asli pengguna.
            $pathBaru = $request->file('foto')->store('pengaturan', 'public');

            if ($qrLama && str_starts_with($qrLama, 'pengaturan/')) {
                Storage::disk('public')->delete($qrLama);
            }

            Pengaturan::simpan(self::KUNCI_QR_FOTO, $pathBaru, $userId);
        }

        Pengaturan::simpan(self::KUNCI_QR_NAMA, $validated['nama_merchant'] ?? null, $userId);
        Pengaturan::simpan(self::KUNCI_QR_PETUNJUK, $validated['petunjuk'] ?? null, $userId);

        return redirect()->route('pengaturan.pembayaran.index')
            ->with('success', 'Pengaturan metode pembayaran berhasil disimpan.');
    }

    public function hapusQr(Request $request): RedirectResponse
    {
        $qrLama = Pengaturan::ambil(self::KUNCI_QR_FOTO);

        if ($qrLama && str_starts_with($qrLama, 'pengaturan/')) {
            Storage::disk('public')->delete($qrLama);
        }

        $userId = $request->user()->id;

        // Baris tetap disimpan agar jejak "terakhir diubah" tidak hilang.
        Pengaturan::simpan(self::KUNCI_QR_FOTO, null, $userId);
        Pengaturan::simpan(self::KUNCI_QR_NAMA, null, $userId);
        Pengaturan::simpan(self::KUNCI_QR_PETUNJUK, null, $userId);

        return redirect()->route('pengaturan.pembayaran.index')
            ->with('success', 'QR berhasil dihapus. Metode pembayaran QR kini nonaktif.');
    }
}
