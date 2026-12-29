<?php

namespace App\Http\Controllers;

use App\Services\ThemeRegistry;
use Illuminate\Contracts\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private readonly ThemeRegistry $themeRegistry,
    ) {}

    public function index(): View
    {
        $whatsappNumber = preg_replace('/\D+/', '', (string) config('app.studio_whatsapp', '6281234567890'));
        $whatsappDigits = $whatsappNumber !== '' && $whatsappNumber !== null ? $whatsappNumber : '6281234567890';
        $whatsappUrl = $this->buildWhatsAppUrl($whatsappDigits, 'Halo, saya ingin konsultasi mengenai pembuatan undangan digital semi-custom.');

        $themes = $this->themeRegistry->activeInCatalog()
            ->map(function (array $theme): array {
                $category = (string) $theme['category'];
                $demoSlug = ltrim((string) $theme['demo_slug'], '/');

                /** @var array<int, string> $eligiblePackages */
                $eligiblePackages = array_values(array_filter($theme['eligible_packages'], 'is_string'));

                return [
                    'theme_id' => (string) $theme['theme_id'],
                    'display_name' => (string) $theme['display_name'],
                    'version' => (string) $theme['version'],
                    'category' => $category,
                    'category_label' => $this->categoryLabel($category),
                    'eligible_packages' => $eligiblePackages,
                    'package_labels' => array_map(
                        fn (string $tier): string => ucfirst($tier),
                        $eligiblePackages,
                    ),
                    'supports_no_photo' => (bool) $theme['supports_no_photo'],
                    'demo_slug' => $demoSlug,
                    'demo_url' => url("/{$demoSlug}").'?to=Nama+Anda',
                    'thumbnail_path' => (string) $theme['thumbnail_path'],
                    'thumbnail_url' => $this->resolveThumbnailUrl((string) $theme['thumbnail_path']),
                ];
            })
            ->values();

        /** @var array<int, array{slug: string, label: string}> $categories */
        $categories = $themes
            ->map(static fn (array $theme): array => [
                'slug' => $theme['category'],
                'label' => $theme['category_label'],
            ])
            ->unique('slug')
            ->values()
            ->all();

        $packages = [
            [
                'tier' => 'essential',
                'name' => 'Essential',
                'price' => 'Rp199.000',
                'highlighted' => false,
                'description' => 'Pilihan ringkas dan elegan untuk acara intim maupun undangan non-foto yang cepat dibagikan.',
                'features' => [
                    'Pilihan tema Essential (Editorial / Non-Foto)',
                    'Personalisasi nama tamu (?to=)',
                    'Open Graph thumbnail WhatsApp',
                    'Countdown, Google Maps & Add to Calendar (.ics)',
                    'Amplop digital & tombol salin rekening',
                    'Link Generator Tamu & Portal RSVP Klien',
                ],
                'whatsapp_url' => $this->buildWhatsAppUrl($whatsappDigits, 'Halo, saya tertarik dengan paket Essential (Rp199.000).'),
            ],
            [
                'tier' => 'signature',
                'name' => 'Signature',
                'price' => 'Rp349.000',
                'highlighted' => true,
                'description' => 'Paket favorit dengan galeri WebP, love story timeline, serta akses tema adat modern dan flat vector.',
                'features' => [
                    'Semua fitur paket Essential',
                    'Akses tema Signature (Adat Modern & Flat Vector)',
                    'Galeri foto WebP terkompresi (hingga 15 foto)',
                    'Opsi mode tanpa foto (ilustrasi flat vector)',
                    'Love Story Timeline & pemutar musik latar',
                    'Ekspor rekap RSVP ke Excel/CSV siap cetak',
                ],
                'whatsapp_url' => $this->buildWhatsAppUrl($whatsappDigits, 'Halo, saya tertarik dengan paket Signature (Rp349.000).'),
            ],
            [
                'tier' => 'exclusive',
                'name' => 'Exclusive',
                'price' => 'Rp549.000',
                'highlighted' => false,
                'description' => 'Pengalaman paling personal dengan privasi penuh, domain pribadi, dan pemisahan sesi acara.',
                'features' => [
                    'Semua fitur paket Signature',
                    'Kustomisasi warna & aksen tema (Theme Options)',
                    'Pemisahan sesi jadwal per tamu (?sesi=)',
                    'Guest Lock berbasis token unik (?k=TOKEN)',
                    'Dukungan Custom Domain (.my.id / .com / .id)',
                    'Opsi sinkronisasi RSVP ke Google Sheets',
                ],
                'whatsapp_url' => $this->buildWhatsAppUrl($whatsappDigits, 'Halo, saya tertarik dengan paket Exclusive (Rp549.000).'),
            ],
        ];

        $comparisonRows = [
            ['feature' => 'Mode Tanpa Foto (Ilustrasi / Tipografi)', 'essential' => 'Ya', 'signature' => 'Ya', 'exclusive' => 'Ya'],
            ['feature' => 'Galeri Foto WebP (Maks. 15) & Love Story', 'essential' => '-', 'signature' => 'Ya', 'exclusive' => 'Ya'],
            ['feature' => 'Kustomisasi Tema (Theme Options)', 'essential' => 'Standar', 'signature' => 'Pilihan Aksen', 'exclusive' => 'Penuh'],
            ['feature' => 'Pemisahan Sesi Acara (?sesi=)', 'essential' => '-', 'signature' => '-', 'exclusive' => 'Ya'],
            ['feature' => 'Guest Lock Token Privat (?k=TOKEN)', 'essential' => 'Add-On', 'signature' => 'Add-On', 'exclusive' => 'Termasuk'],
            ['feature' => 'Custom Domain Klien (.my.id/.com/.id)', 'essential' => 'Add-On', 'signature' => 'Add-On', 'exclusive' => 'Termasuk'],
            ['feature' => 'Link Generator & Portal RSVP + Excel/CSV', 'essential' => 'Ya', 'signature' => 'Ya', 'exclusive' => 'Ya'],
            ['feature' => 'Sinkronisasi RSVP ke Google Sheets', 'essential' => 'Add-On', 'signature' => 'Add-On', 'exclusive' => 'Termasuk'],
        ];

        $addons = [
            [
                'badge' => 'Privasi',
                'name' => 'Guest Lock Token Privat',
                'description' => 'Kunci akses undangan hanya untuk tamu terdaftar menggunakan token unik ?k=TOKEN lengkap dengan kuota maksimal pax.',
            ],
            [
                'badge' => 'Branding',
                'name' => 'Custom Domain Pribadi',
                'description' => 'Tampilkan undangan langsung di domain pribadi Anda seperti namapasangan.my.id, .com, atau .id.',
            ],
            [
                'badge' => 'Visual',
                'name' => 'Ilustrasi Flat Vector Custom',
                'description' => 'Ilustrasi karakter pasangan atau ornamen acara dalam format SVG/WebP ringan untuk mode tanpa foto.',
            ],
            [
                'badge' => 'Otomasi',
                'name' => 'Sinkronisasi Google Sheets',
                'description' => 'Setiap konfirmasi kehadiran RSVP otomatis terkirim secara asinkron ke spreadsheet Google Sheets acara Anda.',
            ],
        ];

        return view('catalog.index', compact(
            'themes',
            'categories',
            'packages',
            'comparisonRows',
            'addons',
            'whatsappUrl',
        ));
    }

    private function categoryLabel(string $category): string
    {
        return match ($category) {
            'editorial' => 'Editorial',
            'flat-vector' => 'Flat Vector',
            'adat-modern' => 'Adat Modern',
            'non-wedding' => 'Non-Pernikahan',
            'seasonal' => 'Seasonal',
            default => ucwords(str_replace('-', ' ', $category)),
        };
    }

    private function resolveThumbnailUrl(string $thumbnailPath): ?string
    {
        $cleanPath = ltrim(str_replace('\\', '/', trim($thumbnailPath)), '/');

        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            return null;
        }

        return is_file(public_path($cleanPath)) ? asset($cleanPath) : null;
    }

    private function buildWhatsAppUrl(string $digits, string $message): string
    {
        return "https://wa.me/{$digits}?text=".rawurlencode($message);
    }
}
