<?php

namespace App\Console\Commands;

use App\Models\Barang;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BuatGambarBarang extends Command
{
    protected $signature = 'barang:buat-gambar
                            {--ulang : Buat ulang hanya gambar bawaan pada folder barang-default/}';

    protected $description = 'Membuat gambar SVG bawaan untuk setiap barang yang belum memiliki foto';

    public function handle(): int
    {
        $folder = storage_path('app/public/barang-default');
        File::ensureDirectoryExists($folder);

        if (! File::exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        $ulang = (bool) $this->option('ulang');

        $query = Barang::query()->with('kategori');

        if ($ulang) {
            $query->where('foto', 'like', 'barang-default/%');
        } else {
            $query->where(function ($q) {
                $q->whereNull('foto')->orWhere('foto', '');
            });
        }

        $jumlah = 0;

        $query->chunkById(200, function ($barangs) use ($folder, &$jumlah) {
            foreach ($barangs as $barang) {
                $file = $this->namaFile($barang);
                $svg = $this->buatSvg($barang);

                File::put($folder.DIRECTORY_SEPARATOR.$file, $svg);

                Barang::whereKey($barang->getKey())->update([
                    'foto' => 'barang-default/'.$file,
                ]);

                $jumlah++;
            }
        });

        $this->info("Selesai. {$jumlah} barang diisi gambar bawaan.");

        return self::SUCCESS;
    }

    protected function namaFile(Barang $barang): string
    {
        $kode = trim((string) $barang->kode_barang);

        if ($kode === '') {
            $kode = 'barang-'.$barang->getKey();
        }

        $kode = preg_replace('/[^A-Za-z0-9._-]+/', '-', $kode);

        return $kode.'.svg';
    }

    protected function buatSvg(Barang $barang): string
    {
        [$bg, $accent] = $this->paletKategori($barang->kategori?->nama_kategori);
        $ikon = $this->pilihIkon((string) $barang->nama_barang);

        $bentuk = $this->bentukIkon($ikon, $accent);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400" role="img">
  <rect width="400" height="400" rx="48" fill="{$bg}"/>
  <circle cx="72" cy="72" r="62" fill="{$accent}" fill-opacity="0.10"/>
  <circle cx="334" cy="332" r="92" fill="{$accent}" fill-opacity="0.08"/>
  {$bentuk}
</svg>
SVG;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function paletKategori(?string $namaKategori): array
    {
        $kategori = mb_strtolower(trim((string) $namaKategori), 'UTF-8');

        return match (true) {
            str_contains($kategori, 'alat tulis') => ['#DBEAFE', '#2563EB'],
            str_contains($kategori, 'buku'), str_contains($kategori, 'kertas') => ['#FEF3C7', '#D97706'],
            str_contains($kategori, 'makanan') => ['#FFEDD5', '#EA580C'],
            str_contains($kategori, 'minuman') => ['#CFFAFE', '#0891B2'],
            str_contains($kategori, 'kebutuhan') => ['#DCFCE7', '#16A34A'],
            str_contains($kategori, 'kuliah') => ['#EDE9FE', '#7C3AED'],
            str_contains($kategori, 'merchandise') => ['#FCE7F3', '#DB2777'],
            default => ['#E5E7EB', '#6B7280'],
        };
    }

    protected function pilihIkon(string $namaBarang): string
    {
        $nama = mb_strtolower($namaBarang, 'UTF-8');

        $aturan = [
            'sachet' => ['kopi', 'teh celup', 'sachet', 'sampo', 'deterjen'],
            'botol' => ['botol', 'air', 'teh', 'jus', 'minuman', 'isotonik', 'galon'],
            'mi' => ['mi', 'mie', 'cup'],
            'snack' => ['keripik', 'biskuit', 'wafer', 'kacang', 'permen', 'cokelat', 'roti'],
            'buku' => ['buku', 'folio', 'binder', 'ordner', 'map', 'clipboard'],
            'kertas' => ['kertas', 'hvs', 'sticky', 'amplop'],
            'pulpen' => ['pulpen', 'pensil', 'spidol', 'stabilo'],
            'kantor' => ['penghapus', 'tipe-x', 'lem', 'gunting', 'stapler', 'staples', 'penggaris'],
            'harian' => ['tisu', 'sabun', 'hand sanitizer', 'pasta gigi', 'sikat gigi', 'masker', 'payung'],
            'elektronik' => ['kalkulator', 'flashdisk', 'kabel', 'charger', 'mouse'],
            'merch' => ['kaos', 'topi', 'tumbler', 'totebag', 'lanyard', 'gantungan'],
            'printer' => ['jasa', 'fotokopi'],
        ];

        foreach ($aturan as $ikon => $kataKunci) {
            foreach ($kataKunci as $kunci) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($kunci, '/').'(?![\p{L}\p{N}])/u', $nama)) {
                    return $ikon;
                }
            }
        }

        return 'kardus';
    }

    protected function bentukIkon(string $ikon, string $a): string
    {
        return match ($ikon) {
            'botol' => <<<SVG
  <g>
    <rect x="176" y="96" width="48" height="20" rx="7" fill="{$a}"/>
    <rect x="184" y="112" width="32" height="28" rx="6" fill="{$a}"/>
    <rect x="146" y="134" width="108" height="166" rx="28" fill="{$a}"/>
    <rect x="164" y="176" width="72" height="76" rx="14" fill="#FFFFFF" fill-opacity="0.72"/>
    <path d="M200 194c14 16 20 24 20 34a20 20 0 0 1-40 0c0-10 6-18 20-34z" fill="{$a}" fill-opacity="0.85"/>
  </g>
SVG,
            'mi' => <<<SVG
  <g>
    <path d="M168 110c-10-12 10-22 0-34" stroke="{$a}" stroke-width="9" stroke-linecap="round" fill="none" stroke-opacity="0.45"/>
    <path d="M200 110c-10-12 10-22 0-34" stroke="{$a}" stroke-width="9" stroke-linecap="round" fill="none" stroke-opacity="0.45"/>
    <path d="M232 110c-10-12 10-22 0-34" stroke="{$a}" stroke-width="9" stroke-linecap="round" fill="none" stroke-opacity="0.45"/>
    <rect x="122" y="122" width="156" height="26" rx="12" fill="{$a}"/>
    <path d="M136 148h128l-18 146a14 14 0 0 1-14 12h-64a14 14 0 0 1-14-12z" fill="{$a}" fill-opacity="0.9"/>
    <rect x="162" y="186" width="76" height="26" rx="10" fill="#FFFFFF" fill-opacity="0.65"/>
    <rect x="162" y="226" width="54" height="14" rx="7" fill="#FFFFFF" fill-opacity="0.45"/>
  </g>
SVG,
            'snack' => <<<SVG
  <g>
    <rect x="90" y="166" width="30" height="68" rx="8" fill="{$a}" fill-opacity="0.55"/>
    <rect x="280" y="166" width="30" height="68" rx="8" fill="{$a}" fill-opacity="0.55"/>
    <rect x="110" y="146" width="180" height="108" rx="26" fill="{$a}"/>
    <circle cx="200" cy="200" r="30" fill="#FFFFFF" fill-opacity="0.72"/>
    <rect x="178" y="192" width="44" height="16" rx="8" fill="{$a}" fill-opacity="0.8"/>
  </g>
SVG,
            'sachet' => <<<SVG
  <g>
    <rect x="130" y="110" width="140" height="20" rx="8" fill="{$a}" fill-opacity="0.65"/>
    <rect x="130" y="124" width="140" height="162" rx="18" fill="{$a}"/>
    <rect x="156" y="168" width="88" height="62" rx="12" fill="#FFFFFF" fill-opacity="0.72"/>
    <circle cx="200" cy="194" r="13" fill="{$a}" fill-opacity="0.85"/>
    <rect x="176" y="214" width="48" height="8" rx="4" fill="{$a}" fill-opacity="0.45"/>
    <path d="M144 124h112" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="6" stroke-linecap="round"/>
  </g>
SVG,
            'buku' => <<<SVG
  <g>
    <rect x="128" y="112" width="144" height="178" rx="16" fill="{$a}"/>
    <rect x="146" y="128" width="126" height="146" rx="10" fill="#FFFFFF" fill-opacity="0.85"/>
    <rect x="146" y="128" width="18" height="146" rx="9" fill="{$a}" fill-opacity="0.35"/>
    <rect x="180" y="156" width="72" height="12" rx="6" fill="{$a}" fill-opacity="0.55"/>
    <rect x="180" y="182" width="56" height="12" rx="6" fill="{$a}" fill-opacity="0.4"/>
    <rect x="180" y="208" width="64" height="12" rx="6" fill="{$a}" fill-opacity="0.4"/>
    <rect x="238" y="112" width="18" height="52" rx="8" fill="{$a}" fill-opacity="0.6"/>
  </g>
SVG,
            'kertas' => <<<SVG
  <g>
    <rect x="150" y="118" width="112" height="150" rx="12" fill="{$a}" fill-opacity="0.35" transform="rotate(-8 206 193)"/>
    <rect x="138" y="126" width="112" height="150" rx="12" fill="{$a}" fill-opacity="0.55" transform="rotate(6 194 201)"/>
    <rect x="144" y="124" width="112" height="152" rx="12" fill="#FFFFFF" fill-opacity="0.97"/>
    <rect x="144" y="124" width="112" height="152" rx="12" fill="none" stroke="{$a}" stroke-width="6" stroke-opacity="0.45"/>
    <rect x="166" y="156" width="68" height="10" rx="5" fill="{$a}" fill-opacity="0.55"/>
    <rect x="166" y="180" width="54" height="10" rx="5" fill="{$a}" fill-opacity="0.4"/>
    <rect x="166" y="204" width="62" height="10" rx="5" fill="{$a}" fill-opacity="0.4"/>
    <rect x="166" y="228" width="40" height="10" rx="5" fill="{$a}" fill-opacity="0.3"/>
  </g>
SVG,
            'pulpen' => <<<SVG
  <g>
    <rect x="184" y="108" width="32" height="176" rx="16" fill="{$a}"/>
    <path d="M184 272h32l-16 30z" fill="{$a}" fill-opacity="0.8"/>
    <rect x="216" y="120" width="10" height="62" rx="5" fill="{$a}" fill-opacity="0.55"/>
    <rect x="182" y="142" width="36" height="16" rx="8" fill="#FFFFFF" fill-opacity="0.6"/>
    <rect x="184" y="242" width="32" height="14" rx="7" fill="#FFFFFF" fill-opacity="0.5"/>
  </g>
SVG,
            'kantor' => <<<SVG
  <g>
    <path d="M156 118l76 116" stroke="{$a}" stroke-width="16" stroke-linecap="round"/>
    <path d="M244 118l-76 116" stroke="{$a}" stroke-width="16" stroke-linecap="round"/>
    <circle cx="144" cy="272" r="24" fill="none" stroke="{$a}" stroke-width="14"/>
    <circle cx="256" cy="272" r="24" fill="none" stroke="{$a}" stroke-width="14"/>
    <circle cx="200" cy="185" r="10" fill="{$a}"/>
  </g>
SVG,
            'harian' => <<<SVG
  <g>
    <rect x="170" y="124" width="72" height="14" rx="7" fill="{$a}"/>
    <rect x="196" y="136" width="14" height="26" rx="7" fill="{$a}" fill-opacity="0.75"/>
    <rect x="184" y="158" width="36" height="18" rx="6" fill="{$a}" fill-opacity="0.85"/>
    <rect x="148" y="174" width="104" height="126" rx="24" fill="{$a}"/>
    <rect x="168" y="212" width="64" height="56" rx="12" fill="#FFFFFF" fill-opacity="0.72"/>
    <path d="M200 226v28M186 240h28" stroke="{$a}" stroke-width="8" stroke-linecap="round"/>
  </g>
SVG,
            'elektronik' => <<<SVG
  <g>
    <rect x="132" y="104" width="136" height="192" rx="22" fill="{$a}"/>
    <rect x="152" y="126" width="96" height="46" rx="10" fill="#FFFFFF" fill-opacity="0.85"/>
    <circle cx="164" cy="204" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <circle cx="200" cy="204" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <circle cx="236" cy="204" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <circle cx="164" cy="244" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <circle cx="200" cy="244" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <circle cx="236" cy="244" r="12" fill="#FFFFFF" fill-opacity="0.75"/>
    <rect x="180" y="270" width="40" height="12" rx="6" fill="#FFFFFF" fill-opacity="0.75"/>
  </g>
SVG,
            'merch' => <<<SVG
  <g>
    <path d="M160 120l40-16 40 16 46 30-24 46-24-16v118a10 10 0 0 1-10 10h-56a10 10 0 0 1-10-10V180l-24 16-24-46z" fill="{$a}" stroke="{$a}" stroke-width="8" stroke-linejoin="round"/>
    <path d="M180 108q20 24 40 0" fill="none" stroke="#FFFFFF" stroke-opacity="0.75" stroke-width="9" stroke-linecap="round"/>
  </g>
SVG,
            'printer' => <<<SVG
  <g>
    <rect x="162" y="94" width="76" height="60" rx="8" fill="#FFFFFF" fill-opacity="0.97"/>
    <rect x="162" y="94" width="76" height="60" rx="8" fill="none" stroke="{$a}" stroke-width="6" stroke-opacity="0.4"/>
    <rect x="118" y="148" width="164" height="96" rx="18" fill="{$a}"/>
    <circle cx="262" cy="172" r="8" fill="#FFFFFF" fill-opacity="0.8"/>
    <rect x="150" y="218" width="100" height="68" rx="8" fill="#FFFFFF" fill-opacity="0.97"/>
    <rect x="170" y="240" width="60" height="9" rx="4" fill="{$a}" fill-opacity="0.5"/>
    <rect x="170" y="258" width="44" height="9" rx="4" fill="{$a}" fill-opacity="0.35"/>
  </g>
SVG,
            default => <<<SVG
  <g>
    <rect x="110" y="140" width="180" height="52" rx="12" fill="{$a}"/>
    <rect x="126" y="184" width="148" height="116" rx="14" fill="{$a}" fill-opacity="0.85"/>
    <rect x="186" y="140" width="28" height="160" rx="6" fill="#FFFFFF" fill-opacity="0.65"/>
  </g>
SVG,
        };
    }
}
