<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default branding settings
        Setting::setValue('site_name', Setting::getValue('site_name', 'Ibbien Media'));
        Setting::setValue('site_tagline', Setting::getValue('site_tagline', 'Inventaris Alat'));

        $admin = User::updateOrCreate(
            ['email' => 'admin@ibbienmedia.local'],
            [
                'name' => 'Admin Ibbien Media',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '081234567890',
                'department' => 'Koordinator Media',
                'is_active' => true,
            ],
        );

        $budi = User::updateOrCreate(
            ['email' => 'anggota@ibbienmedia.local'],
            [
                'name' => 'Budi Santoso',
                'password' => 'password',
                'role' => 'member',
                'phone' => '081298765432',
                'department' => 'Tim Dokumentasi',
                'is_active' => true,
            ],
        );

        $raka = User::updateOrCreate(
            ['email' => 'raka@ibbienmedia.local'],
            [
                'name' => 'Raka Pratama',
                'password' => 'password',
                'role' => 'member',
                'phone' => '081355501122',
                'department' => 'Videografi',
                'is_active' => true,
            ],
        );

        $categoriesData = [
            ['name' => 'Kamera', 'icon' => 'Camera', 'description' => 'Kamera mirrorless, DSLR, dan cinema untuk foto serta video.'],
            ['name' => 'Lensa', 'icon' => 'Aperture', 'description' => 'Lensa prime, zoom, dan telephoto untuk berbagai mount.'],
            ['name' => 'Audio & Mic', 'icon' => 'Mic', 'description' => 'Mikrofon wireless, shotgun, recorder, dan aksesoris audio.'],
            ['name' => 'Lighting', 'icon' => 'Lightbulb', 'description' => 'Lampu LED studio, softbox, dan panel pencahayaan portable.'],
            ['name' => 'Tripod & Gimbal', 'icon' => 'Video', 'description' => 'Stabilizer gimbal, tripod video, dan monopod.'],
            ['name' => 'Aksesoris', 'icon' => 'Briefcase', 'description' => 'Kartu memori, baterai cadangan, HDMI capture, dan tas alat.'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['name']] = Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'description' => $cat['description'],
                ],
            );
        }

        // stock_available already matches active seeded loans below:
        // IBM-CAM-001 (1 borrowed by Budi)
        // IBM-LEN-001 (1 approved for Raka)
        // IBM-AUD-001 (1 pending by Budi)
        // IBM-CAM-002 (1 pending multi-item external by BEM Fakultas Teknik)
        // IBM-AUD-002 (1 pending multi-item external by BEM Fakultas Teknik)
        $itemsData = [
            [
                'category' => 'Kamera',
                'code' => 'IBM-CAM-001',
                'name' => 'Sony Alpha A7 IV (Body)',
                'brand' => 'Sony',
                'description' => 'Kamera mirrorless full-frame hybrid 33MP untuk liputan acara, potret, dan video 4K 60p 10-bit.',
                'specifications' => ['Sensor' => '33MP Full-Frame Exmor R', 'Video' => '4K 60p 10-bit 4:2:2', 'Mount' => 'Sony E-Mount', 'Slot Kartu' => 'Dual CFexpress A / SD UHS-II'],
                'stock_total' => 3,
                'stock_available' => 2,
                'condition' => 'good',
                'location' => 'Lemari A - Rak 1',
            ],
            [
                'category' => 'Kamera',
                'code' => 'IBM-CAM-002',
                'name' => 'Canon EOS R6 Mark II',
                'brand' => 'Canon',
                'description' => 'Kamera full-frame cepat dengan autofokus Dual Pixel CMOS AF II yang andal untuk dokumentasi panggung.',
                'specifications' => ['Sensor' => '24.2MP Full-Frame CMOS', 'Video' => '4K 60p Oversampled', 'Mount' => 'Canon RF', 'Burst' => '40 fps Electronic'],
                'stock_total' => 2,
                'stock_available' => 1,
                'condition' => 'good',
                'location' => 'Lemari A - Rak 2',
            ],
            [
                'category' => 'Lensa',
                'code' => 'IBM-LEN-001',
                'name' => 'Sony FE 24-70mm f/2.8 GM II',
                'brand' => 'Sony',
                'description' => 'Lensa zoom standar serbaguna dengan bukaan konstan f/2.8 untuk liputan indoor maupun outdoor.',
                'specifications' => ['Focal Length' => '24-70mm', 'Aperture' => 'f/2.8 - f/22', 'Mount' => 'Sony E-Mount', 'Filter Thread' => '82mm'],
                'stock_total' => 2,
                'stock_available' => 1,
                'condition' => 'good',
                'location' => 'Dry Cabinet B - Rak 1',
            ],
            [
                'category' => 'Lensa',
                'code' => 'IBM-LEN-002',
                'name' => 'Sigma 35mm f/1.4 DG DN Art',
                'brand' => 'Sigma',
                'description' => 'Lensa prime tajam dengan bokeh natural, ideal untuk wawancara, dokumenter, dan kondisi minim cahaya.',
                'specifications' => ['Focal Length' => '35mm', 'Aperture' => 'f/1.4 - f/16', 'Mount' => 'Sony E-Mount', 'Berat' => '645g'],
                'stock_total' => 2,
                'stock_available' => 2,
                'condition' => 'good',
                'location' => 'Dry Cabinet B - Rak 2',
            ],
            [
                'category' => 'Audio & Mic',
                'code' => 'IBM-AUD-001',
                'name' => 'DJI Mic 2 (2 TX + 1 RX)',
                'brand' => 'DJI',
                'description' => 'Sistem mikrofon wireless dual-channel dengan internal recording 32-bit float dan charging case.',
                'specifications' => ['Channel' => 'Dual Wireless', 'Recording' => '32-bit Float Internal', 'Jangkauan' => '250m LOS', 'Baterai' => '6 Jam (18 Jam dgn Case)'],
                'stock_total' => 4,
                'stock_available' => 3,
                'condition' => 'good',
                'location' => 'Laci Audio C - Rak 1',
            ],
            [
                'category' => 'Audio & Mic',
                'code' => 'IBM-AUD-002',
                'name' => 'Rode VideoMic Pro+',
                'brand' => 'Rode',
                'description' => 'Mikrofon shotgun on-camera dengan fitur auto-power dan baterai rechargeable untuk wawancara cepat.',
                'specifications' => ['Polar Pattern' => 'Supercardioid', 'Konektor' => '3.5mm TRS', 'Filter' => 'High-pass 75/150Hz', 'Daya' => 'LB-1 / AA'],
                'stock_total' => 3,
                'stock_available' => 2,
                'condition' => 'good',
                'location' => 'Laci Audio C - Rak 2',
            ],
            [
                'category' => 'Lighting',
                'code' => 'IBM-LGT-001',
                'name' => 'Aputure Amaran 200d S + Softbox',
                'brand' => 'Aputure',
                'description' => 'Lampu LED daylight 200W dengan CRI tinggi untuk kebutuhan studio, podcast, dan shooting wawancara.',
                'specifications' => ['Daya' => '200W Daylight 5600K', 'CRI/TLCI' => '96+ / 99+', 'Mount' => 'Bowens Mount', 'Kontrol' => 'Sidus Link App'],
                'stock_total' => 2,
                'stock_available' => 2,
                'condition' => 'good',
                'location' => 'Gudang Studio - Rak D1',
            ],
            [
                'category' => 'Lighting',
                'code' => 'IBM-LGT-002',
                'name' => 'Godox SL60W LED Video Light',
                'brand' => 'Godox',
                'description' => 'Lampu kontinu ekonomis dan stabil untuk pencahayaan tambahan atau fill light produksi konten.',
                'specifications' => ['Daya' => '60W Daylight 5600K', 'CRI' => '95+', 'Mount' => 'Bowens Mount', 'Dimming' => '10% - 100%'],
                'stock_total' => 2,
                'stock_available' => 2,
                'condition' => 'fair',
                'location' => 'Gudang Studio - Rak D2',
            ],
            [
                'category' => 'Tripod & Gimbal',
                'code' => 'IBM-TRG-001',
                'name' => 'DJI RS 4 Pro Gimbal Stabilizer',
                'brand' => 'DJI',
                'description' => 'Gimbal 3-axis carbon fiber untuk pergerakan sinematik halus dengan kapasitas beban hingga 4.5 kg.',
                'specifications' => ['Payload' => '4.5 kg', 'Berat' => '1.24 kg', 'Baterai' => 'Hingga 13 Jam', 'Fitur' => 'Auto Axis Locks Gen 2'],
                'stock_total' => 2,
                'stock_available' => 2,
                'condition' => 'good',
                'location' => 'Lemari E - Rak 1',
            ],
            [
                'category' => 'Aksesoris',
                'code' => 'IBM-ACC-001',
                'name' => 'Elgato Cam Link 4K HDMI Capture',
                'brand' => 'Elgato',
                'description' => 'Capture card USB 3.0 ringkas untuk mengubah kamera DSLR/mirrorless menjadi webcam live streaming 4K.',
                'specifications' => ['Input' => 'HDMI up to 4K30 / 1080p60', 'Interface' => 'USB 3.0', 'Latency' => 'Ultra-low', 'Kompatibilitas' => 'OBS, Zoom, vMix'],
                'stock_total' => 3,
                'stock_available' => 3,
                'condition' => 'good',
                'location' => 'Laci Aksesoris F - Rak 1',
            ],
        ];

        $items = [];
        foreach ($itemsData as $data) {
            $category = $categories[$data['category']];
            $items[$data['code']] = Item::updateOrCreate(
                ['code' => $data['code']],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'slug' => Str::slug($data['name']),
                    'brand' => $data['brand'],
                    'description' => $data['description'],
                    'specifications' => $data['specifications'],
                    'stock_total' => $data['stock_total'],
                    'stock_available' => $data['stock_available'],
                    'condition' => $data['condition'],
                    'location' => $data['location'],
                    'is_active' => true,
                ],
            );
        }

        $loan1 = Loan::updateOrCreate(
            ['loan_code' => 'LN-20261229-0001'],
            [
                'user_id' => $budi->id,
                'item_id' => $items['IBM-CAM-001']->id,
                'quantity' => 1,
                'borrow_date' => now()->subDays(2)->toDateString(),
                'due_date' => now()->addDays(1)->toDateString(),
                'purpose' => 'Dokumentasi Workshop Desain Grafis',
                'borrower_type' => 'internal',
                'notes' => 'Mohon disertakan baterai cadangan jika tersedia.',
                'status' => 'borrowed',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(2),
                'admin_notes' => 'Sudah dicek sensor dan kelengkapan sebelum diserahkan.',
            ],
        );
        LoanItem::firstOrCreate(['loan_id' => $loan1->id, 'item_id' => $items['IBM-CAM-001']->id], ['quantity' => 1]);

        $loan2 = Loan::updateOrCreate(
            ['loan_code' => 'LN-20261229-0002'],
            [
                'user_id' => $raka->id,
                'item_id' => $items['IBM-LEN-001']->id,
                'quantity' => 1,
                'borrow_date' => now()->toDateString(),
                'due_date' => now()->addDays(2)->toDateString(),
                'purpose' => 'Shooting Video Profil Tim',
                'borrower_type' => 'internal',
                'notes' => 'Ambil pukul 10.00 di ruang inventaris.',
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now()->subHours(3),
                'admin_notes' => 'Siap diambil di loket studio.',
            ],
        );
        LoanItem::firstOrCreate(['loan_id' => $loan2->id, 'item_id' => $items['IBM-LEN-001']->id], ['quantity' => 1]);

        $loan3 = Loan::updateOrCreate(
            ['loan_code' => 'LN-20261229-0003'],
            [
                'user_id' => $budi->id,
                'item_id' => $items['IBM-AUD-001']->id,
                'quantity' => 1,
                'borrow_date' => now()->addDays(1)->toDateString(),
                'due_date' => now()->addDays(3)->toDateString(),
                'purpose' => 'Rekaman Podcast Episode 12',
                'borrower_type' => 'internal',
                'notes' => 'Butuh 2 transmitter untuk host dan narasumber.',
                'status' => 'pending',
            ],
        );
        LoanItem::firstOrCreate(['loan_id' => $loan3->id, 'item_id' => $items['IBM-AUD-001']->id], ['quantity' => 1]);

        $loan4 = Loan::updateOrCreate(
            ['loan_code' => 'LN-20261220-0004'],
            [
                'user_id' => $raka->id,
                'item_id' => $items['IBM-TRG-001']->id,
                'quantity' => 1,
                'borrow_date' => now()->subDays(9)->toDateString(),
                'due_date' => now()->subDays(7)->toDateString(),
                'returned_at' => now()->subDays(7),
                'purpose' => 'Liputan Seminar Akhir Tahun',
                'borrower_type' => 'internal',
                'status' => 'returned',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(9),
                'admin_notes' => 'Dikembalikan tepat waktu dan lengkap.',
                'return_condition' => 'good',
            ],
        );
        LoanItem::firstOrCreate(['loan_id' => $loan4->id, 'item_id' => $items['IBM-TRG-001']->id], ['quantity' => 1]);

        // Sample multi-item external institution loan
        $loan5 = Loan::updateOrCreate(
            ['loan_code' => 'LN-20261229-0005'],
            [
                'user_id' => $raka->id,
                'item_id' => $items['IBM-CAM-002']->id,
                'quantity' => 2,
                'borrow_date' => now()->addDays(2)->toDateString(),
                'due_date' => now()->addDays(4)->toDateString(),
                'purpose' => 'Dokumentasi Seminar Nasional Antar Lembaga',
                'borrower_type' => 'external',
                'institution_name' => 'BEM Fakultas Teknik',
                'notes' => 'Pengambilan akan diwakili oleh ketua divisi publikasi.',
                'status' => 'pending',
            ],
        );
        LoanItem::updateOrCreate(['loan_id' => $loan5->id, 'item_id' => $items['IBM-CAM-002']->id], ['quantity' => 1]);
        LoanItem::updateOrCreate(['loan_id' => $loan5->id, 'item_id' => $items['IBM-AUD-002']->id], ['quantity' => 1]);
    }
}
