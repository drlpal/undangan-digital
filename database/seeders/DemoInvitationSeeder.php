<?php

namespace Database\Seeders;

use App\Models\Invitation;
use Illuminate\Database\Seeder;

class DemoInvitationSeeder extends Seeder
{
    public function run(): void
    {
        $invitation = Invitation::create([
            'slug' => 'demo-adat-kutai',
            'custom_domain' => null,
            'package_tier' => 'signature',
            'theme_id' => 'adat-kutai-v1',
            'theme_options' => [
                'accent_color' => '#C9A227',
                'motif' => 'ukiran-kutai',
                'frame_style' => 'classic-arch',
            ],
            'status' => 'published',
            'photo_mode' => true,
            'guest_lock_enabled' => true,
            'title' => 'Pernikahan Rizky & Nadya',
            'couple_or_host' => [
                'groom_nickname' => 'Rizky',
                'groom_fullname' => 'Rizky Pratama, S.Kom.',
                'groom_parents' => 'Putra dari Bapak H. Ahmad & Ibu Hj. Siti',
                'bride_nickname' => 'Nadya',
                'bride_fullname' => 'Nadya Putri, S.E.',
                'bride_parents' => 'Putri dari Bapak Budi Santoso & Ibu Rahmawati',
                'opening_text' => 'Dengan memohon rahmat dan ridho Allah SWT, kami bermaksud menyelenggarakan pernikahan putra-putri kami.',
                'love_story' => [
                    [
                        'year' => '2023',
                        'title' => 'Pertama Bertemu',
                        'story' => 'Bertemu di sebuah acara komunitas desain di Samarinda.',
                    ],
                    [
                        'year' => '2026',
                        'title' => 'Lamaran',
                        'story' => 'Memantapkan langkah menuju jenjang pernikahan bersama keluarga besar.',
                    ],
                ],
            ],
            'media_assets' => [
                'og_image' => 'invitations/demo-adat-kutai/cover.webp',
                'audio' => 'invitations/demo-adat-kutai/backsound.mp3',
                'gallery' => [
                    'invitations/demo-adat-kutai/gallery-1.webp',
                    'invitations/demo-adat-kutai/gallery-2.webp',
                ],
                'illustrations' => [],
            ],
            'google_sheet_webhook_url' => 'https://script.google.com/macros/s/demo-webhook-id/exec',
            'expires_at' => now()->addYear(),
        ]);

        // 2 Sesi Acara
        $invitation->events()->createMany([
            [
                'session_key' => 'akad',
                'event_name' => 'Akad Nikah',
                'start_datetime' => '2027-02-14 08:00:00',
                'end_datetime' => '2027-02-14 10:00:00',
                'timezone' => 'WITA',
                'venue_name' => 'Masjid Agung Sultan Sulaiman',
                'address' => 'Jl. KH. Ahmad Muksin, Tenggarong, Kutai Kartanegara',
                'maps_url' => 'https://maps.google.com/?q=Masjid+Agung+Sultan+Sulaiman+Tenggarong',
                'sort_order' => 1,
            ],
            [
                'session_key' => 'resepsi',
                'event_name' => 'Resepsi Pernikahan',
                'start_datetime' => '2027-02-14 11:00:00',
                'end_datetime' => null,
                'timezone' => 'WITA',
                'venue_name' => 'Gedung Putri Karang Melenu',
                'address' => 'Jl. Wolter Monginsidi, Tenggarong, Kutai Kartanegara',
                'maps_url' => 'https://maps.google.com/?q=Gedung+Putri+Karang+Melenu+Tenggarong',
                'sort_order' => 2,
            ],
        ]);

        // 2 Rekening Amplop Digital
        $invitation->gifts()->createMany([
            [
                'provider_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Rizky Pratama',
                'qris_image_path' => 'invitations/demo-adat-kutai/qris-bca.webp',
            ],
            [
                'provider_name' => 'Bank Mandiri',
                'account_number' => '9876543210123',
                'account_holder' => 'Nadya Putri',
                'qris_image_path' => null,
            ],
        ]);

        // 3 Tamu Guest Lock
        $guest1 = $invitation->guests()->create([
            'guest_name' => 'Bapak Andi Wijaya & Keluarga',
            'allowed_sessions' => ['akad', 'resepsi'],
            'max_pax' => 4,
        ]);

        $guest2 = $invitation->guests()->create([
            'guest_name' => 'Dimas Saputra',
            'allowed_sessions' => ['resepsi'],
            'max_pax' => 2,
        ]);

        $guest3 = $invitation->guests()->create([
            'guest_name' => 'Rina Kartika',
            'allowed_sessions' => ['akad', 'resepsi'],
            'max_pax' => 2,
        ]);

        // 5 Contoh RSVP
        $invitation->rsvps()->createMany([
            [
                'guest_id' => $guest1->id,
                'guest_name' => $guest1->guest_name,
                'attendance_status' => 'hadir',
                'pax_count' => 3,
                'session_label' => 'Akad & Resepsi',
                'message' => 'Barakallah, semoga menjadi keluarga sakinah mawaddah warahmah.',
                'is_visible' => true,
                'ip_hash' => hash('sha256', 'demo-ip-1'),
            ],
            [
                'guest_id' => $guest2->id,
                'guest_name' => $guest2->guest_name,
                'attendance_status' => 'hadir',
                'pax_count' => 2,
                'session_label' => 'Resepsi Pernikahan',
                'message' => 'Selamat menempuh hidup baru Rizky & Nadya! Siap hadir siang.',
                'is_visible' => true,
                'ip_hash' => hash('sha256', 'demo-ip-2'),
            ],
            [
                'guest_id' => $guest3->id,
                'guest_name' => $guest3->guest_name,
                'attendance_status' => 'tidak_hadir',
                'pax_count' => 0,
                'session_label' => 'Resepsi Pernikahan',
                'message' => 'Mohon maaf belum bisa hadir karena sedang di luar kota. Doa terbaik untuk kalian.',
                'is_visible' => true,
                'ip_hash' => hash('sha256', 'demo-ip-3'),
            ],
            [
                'guest_id' => null,
                'guest_name' => 'Fajar Nugroho',
                'attendance_status' => 'ragu',
                'pax_count' => 1,
                'session_label' => 'Resepsi Pernikahan',
                'message' => 'InsyaAllah diusahakan datang setelah jadwal kerja selesai.',
                'is_visible' => true,
                'ip_hash' => hash('sha256', 'demo-ip-4'),
            ],
            [
                'guest_id' => null,
                'guest_name' => 'Tamu Uji Moderasi',
                'attendance_status' => 'hadir',
                'pax_count' => 1,
                'session_label' => 'Resepsi Pernikahan',
                'message' => 'Contoh ucapan yang disembunyikan oleh admin/klien.',
                'is_visible' => false,
                'ip_hash' => hash('sha256', 'demo-ip-5'),
            ],
        ]);
    }
}