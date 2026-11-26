<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\QuestionCategory;
use App\Models\QuestionPackage;
use App\Models\User;
use App\Services\UsernameGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Jalankan manual: php artisan db:seed --class=QuestionSeeder
 * Memakai teacher pertama (id terkecil). Jika belum ada teacher, akun teacher dibuat dulu.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::query()->teachers()->orderBy('id')->first();

        if (! $teacher) {
            $teacher = $this->createTeacher();
            $this->command?->warn("Belum ada teacher. Akun dibuat: username '{$teacher->username}', password default '".config('broseven.default_passwords.teacher')."'.");
        } else {
            $this->command?->info("Memakai teacher pertama: {$teacher->name} (@{$teacher->username}, id {$teacher->id}).");

            if (! $teacher->is_active) {
                $this->command?->warn('Perhatian: akun teacher ini nonaktif dan tidak dapat login sampai diaktifkan.');
            }
        }

        foreach ($this->packages() as $definition) {
            $exists = QuestionPackage::query()
                ->where('teacher_id', $teacher->id)
                ->where('title', $definition['title'])
                ->exists();

            if ($exists) {
                $this->command?->warn("Paket \"{$definition['title']}\" sudah ada, dilewati.");

                continue;
            }

            $this->seedPackage($teacher, $definition);
            $this->command?->info("Paket \"{$definition['title']}\" dibuat (".count($definition['questions']).' soal).');
        }
    }

    private function createTeacher(): User
    {
        $user = new User([
            'name' => 'Guru Demo',
            'username' => app(UsernameGenerator::class)->unique('guru.demo'),
            'email' => null,
            'password' => Hash::make((string) config('broseven.default_passwords.teacher')),
        ]);
        $user->role = UserRole::Teacher;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    private function seedPackage(User $teacher, array $definition): void
    {
        DB::transaction(function () use ($teacher, $definition) {
            $category = QuestionCategory::query()->firstOrCreate([
                'teacher_id' => $teacher->id,
                'name' => $definition['category'],
            ]);

            $package = new QuestionPackage([
                'title' => $definition['title'],
                'description' => $definition['description'],
                'duration_minutes' => $definition['duration'],
                'passing_score' => $definition['passing'],
                'shuffle_questions' => $definition['shuffle_questions'],
                'shuffle_options' => true,
                'show_answer_review' => true,
            ]);
            $package->teacher_id = $teacher->id;
            $package->category_id = $category->id;
            $package->is_active = true;
            $package->save();

            foreach ($definition['questions'] as $index => $item) {
                $question = $package->questions()->create([
                    'type' => $item['type'],
                    'body' => $item['body'],
                    'explanation' => $item['explanation'] ?? null,
                    'weight' => $item['weight'],
                    'reference_answer' => $item['reference'] ?? null,
                    'similarity_threshold' => $item['threshold'] ?? 80,
                    'sort_order' => $index + 1,
                ]);

                foreach ($item['options'] ?? [] as $order => $optionBody) {
                    $question->options()->create([
                        'body' => $optionBody,
                        'is_correct' => $order === $item['correct'],
                        'sort_order' => $order,
                    ]);
                }
            }
        });
    }

    private static function mc(string $body, array $options, int $correct, string $explanation): array
    {
        return [
            'type' => 'multiple_choice',
            'body' => $body,
            'options' => $options,
            'correct' => $correct,
            'explanation' => $explanation,
            'weight' => 1,
        ];
    }

    private static function essay(string $body, string $reference, string $explanation): array
    {
        return [
            'type' => 'essay',
            'body' => $body,
            'reference' => $reference,
            'threshold' => 70,
            'explanation' => $explanation,
            'weight' => 2,
        ];
    }

    private function packages(): array
    {
        return [
            [
                'title' => 'Matematika Dasar: Aljabar dan Geometri',
                'category' => 'Matematika',
                'description' => 'Latihan bilangan, aljabar, dan geometri dasar untuk kelas VII sampai IX.',
                'duration' => 30,
                'passing' => 70,
                'shuffle_questions' => true,
                'questions' => [
                    self::mc('Hasil dari 15 + 6 × 4 adalah ...', ['84', '39', '36', '45'], 1, 'Perkalian dikerjakan lebih dulu: 6 × 4 = 24, lalu 15 + 24 = 39.'),
                    self::mc('Nilai x yang memenuhi persamaan 3x + 5 = 20 adalah ...', ['3', '4', '5', '6'], 2, '3x = 20 − 5 = 15, sehingga x = 15 ÷ 3 = 5.'),
                    self::mc('Hasil dari 2/3 + 1/4 adalah ...', ['3/7', '11/12', '3/12', '5/6'], 1, 'Samakan penyebut: 8/12 + 3/12 = 11/12.'),
                    self::mc('Keliling persegi panjang dengan panjang 12 cm dan lebar 8 cm adalah ...', ['20 cm', '40 cm', '96 cm', '48 cm'], 1, 'Keliling = 2 × (12 + 8) = 40 cm.'),
                    self::mc('Luas segitiga dengan alas 10 cm dan tinggi 6 cm adalah ...', ['60 cm²', '30 cm²', '16 cm²', '36 cm²'], 1, 'Luas = ½ × 10 × 6 = 30 cm².'),
                    self::mc('Faktor prima dari 30 adalah ...', ['2, 3, dan 5', '1, 2, 3, dan 5', '2, 5, dan 6', '3, 5, dan 10'], 0, '30 = 2 × 3 × 5, dan angka 1 serta 6 bukan bilangan prima.'),
                    self::mc('Bentuk sederhana dari 4x + 3y − 2x + y adalah ...', ['2x + 4y', '6x + 4y', '2x + 2y', '6x + 2y'], 0, 'Kelompokkan suku sejenis: (4x − 2x) + (3y + y) = 2x + 4y.'),
                    self::mc('Nilai dari 2³ × 3² adalah ...', ['36', '72', '54', '108'], 1, '2³ = 8 dan 3² = 9, sehingga 8 × 9 = 72.'),
                    self::mc('Sebuah buku seharga Rp40.000 didiskon 25%. Harga setelah diskon adalah ...', ['Rp10.000', 'Rp30.000', 'Rp35.000', 'Rp15.000'], 1, 'Diskon = 25% × 40.000 = 10.000, sehingga harga = 40.000 − 10.000 = 30.000.'),
                    self::mc('Besar pelurus dari sudut 65° adalah ...', ['25°', '115°', '125°', '295°'], 1, 'Dua sudut berpelurus berjumlah 180°, sehingga 180° − 65° = 115°.'),
                    self::essay('Jelaskan langkah-langkah menyelesaikan persamaan 2x − 7 = 11 beserta hasilnya.', 'Tambahkan 7 pada kedua ruas sehingga 2x = 18, kemudian bagi kedua ruas dengan 2 sehingga x = 9.', 'Gunakan sifat kesetaraan: operasi yang sama dilakukan pada kedua ruas.'),
                    self::essay('Apa yang dimaksud dengan bilangan prima? Berikan tiga contohnya.', 'Bilangan prima adalah bilangan asli lebih dari 1 yang hanya memiliki dua faktor, yaitu 1 dan bilangan itu sendiri. Contohnya 2, 3, dan 5.', 'Bilangan prima hanya habis dibagi 1 dan dirinya sendiri.'),
                ],
            ],
            [
                'title' => 'Bahasa Indonesia: Teks dan Kebahasaan',
                'category' => 'Bahasa Indonesia',
                'description' => 'Latihan ejaan, kosakata, jenis teks, dan struktur paragraf.',
                'duration' => 25,
                'passing' => 70,
                'shuffle_questions' => false,
                'questions' => [
                    self::mc('Kalimat yang menggunakan huruf kapital dengan benar adalah ...', ['Ibu pergi ke Pasar Minggu naik kereta api.', 'ibu pergi ke pasar minggu naik Kereta Api.', 'Ibu Pergi ke pasar Minggu naik kereta api.', 'ibu Pergi Ke Pasar Minggu Naik Kereta Api.'], 0, 'Huruf kapital dipakai di awal kalimat dan pada nama tempat (Pasar Minggu).'),
                    self::mc('Kata baku di antara kata berikut adalah ...', ['apotik', 'apotek', 'aphotek', 'apotex'], 1, 'Bentuk baku menurut KBBI adalah "apotek".'),
                    self::mc('Sinonim kata "gigih" adalah ...', ['malas', 'tekun', 'ragu', 'lemah'], 1, '"Gigih" bermakna sungguh-sungguh dan tidak mudah menyerah, sepadan dengan "tekun".'),
                    self::mc('Antonim kata "rajin" adalah ...', ['tekun', 'giat', 'malas', 'cerdas'], 2, 'Lawan kata rajin adalah malas.'),
                    self::mc('Teks yang menceritakan kembali kejadian masa lalu secara berurutan disebut teks ...', ['eksposisi', 'prosedur', 'cerita ulang', 'deskripsi'], 2, 'Teks cerita ulang (recount) menyajikan peristiwa yang telah terjadi secara kronologis.'),
                    self::mc('Bentuk berimbuhan yang benar dari kata dasar "tulis" dengan awalan me- adalah ...', ['menulis', 'mentulis', 'menulisi', 'memtulis'], 0, 'Awalan me- bertemu huruf t yang luluh menjadi "menulis".'),
                    self::mc('Penggunaan tanda baca yang benar terdapat pada kalimat ...', ['Ayah membeli apel, jeruk, dan mangga.', 'Ayah membeli apel jeruk, dan, mangga.', 'Ayah, membeli apel jeruk dan mangga', 'Ayah membeli apel; jeruk; dan mangga.'], 0, 'Rincian dipisahkan koma, dan kalimat diakhiri titik.'),
                    self::mc('Gagasan pokok sebuah paragraf biasanya terdapat pada ...', ['kalimat utama', 'kalimat penjelas', 'kata penghubung', 'judul teks'], 0, 'Kalimat utama memuat gagasan pokok yang dikembangkan oleh kalimat penjelas.'),
                    self::essay('Jelaskan perbedaan kalimat utama dan kalimat penjelas dalam sebuah paragraf.', 'Kalimat utama berisi gagasan pokok paragraf, sedangkan kalimat penjelas berisi uraian, contoh, atau keterangan yang mendukung gagasan pokok tersebut.', 'Kalimat utama adalah inti, kalimat penjelas adalah pengembangnya.'),
                    self::essay('Sebutkan ciri-ciri teks prosedur.', 'Teks prosedur berisi langkah-langkah yang disusun berurutan untuk melakukan atau membuat sesuatu, menggunakan kalimat perintah, serta sering memuat tujuan dan bahan atau alat yang diperlukan.', 'Contoh teks prosedur: resep masakan dan petunjuk penggunaan alat.'),
                ],
            ],
            [
                'title' => 'IPA Terpadu: Makhluk Hidup dan Energi',
                'category' => 'IPA',
                'description' => 'Latihan konsep dasar biologi, fisika, dan ilmu bumi.',
                'duration' => 25,
                'passing' => 60,
                'shuffle_questions' => true,
                'questions' => [
                    self::mc('Proses pembuatan makanan oleh tumbuhan hijau dengan bantuan cahaya matahari disebut ...', ['respirasi', 'fotosintesis', 'transpirasi', 'fermentasi'], 1, 'Fotosintesis mengubah air dan karbon dioksida menjadi glukosa dan oksigen.'),
                    self::mc('Gas yang dihasilkan tumbuhan pada proses fotosintesis adalah ...', ['karbon dioksida', 'nitrogen', 'oksigen', 'hidrogen'], 2, 'Oksigen dilepaskan sebagai hasil sampingan fotosintesis.'),
                    self::mc('Alat pernapasan pada ikan adalah ...', ['paru-paru', 'insang', 'trakea', 'kulit'], 1, 'Ikan mengambil oksigen terlarut di air menggunakan insang.'),
                    self::mc('Planet yang paling dekat dengan Matahari adalah ...', ['Venus', 'Bumi', 'Merkurius', 'Mars'], 2, 'Urutan dari Matahari: Merkurius, Venus, Bumi, Mars.'),
                    self::mc('Perubahan wujud dari cair menjadi gas disebut ...', ['membeku', 'menguap', 'mencair', 'menyublim'], 1, 'Menguap adalah perubahan wujud cair menjadi gas.'),
                    self::mc('Satuan gaya dalam Sistem Internasional (SI) adalah ...', ['joule', 'watt', 'newton', 'pascal'], 2, 'Satuan gaya adalah newton (N).'),
                    self::mc('Bagian darah yang berfungsi mengangkut oksigen adalah ...', ['sel darah putih', 'keping darah', 'sel darah merah', 'plasma darah'], 2, 'Sel darah merah mengandung hemoglobin yang mengikat oksigen.'),
                    self::mc('Energi yang tersimpan dalam makanan dan bahan bakar disebut energi ...', ['kinetik', 'listrik', 'kimia', 'bunyi'], 2, 'Energi kimia tersimpan dalam ikatan senyawa kimia.'),
                    self::essay('Jelaskan secara singkat proses terjadinya hujan.', 'Air di permukaan bumi menguap akibat panas matahari, naik ke atmosfer lalu mengembun membentuk awan, dan ketika butiran air di awan semakin besar dan berat, air jatuh ke bumi sebagai hujan.', 'Proses ini merupakan bagian dari siklus air: evaporasi, kondensasi, dan presipitasi.'),
                    self::essay('Sebutkan tiga contoh sumber energi terbarukan.', 'Contoh sumber energi terbarukan adalah energi surya, energi angin, dan energi air.', 'Energi terbarukan tidak habis dipakai karena terus tersedia di alam.'),
                ],
            ],
        ];
    }
}
