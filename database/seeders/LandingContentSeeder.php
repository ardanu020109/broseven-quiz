<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\WebsiteSetting;
use App\Models\WorkProcedure;
use App\Services\WebsiteSettingService;
use Illuminate\Database\Seeder;

class LandingContentSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = WebsiteSettingService::toStorage(WebsiteSettingService::defaults());

        foreach ($defaults as $key => $value) {
            WebsiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        if (Faq::query()->doesntExist()) {
            foreach ($this->faqs() as $index => [$question, $answer]) {
                Faq::create([
                    'question' => $question,
                    'answer' => $answer,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);
            }
        }

        if (WorkProcedure::query()->doesntExist()) {
            foreach ($this->procedures() as $index => [$icon, $title, $description]) {
                WorkProcedure::create([
                    'icon' => $icon,
                    'title' => $title,
                    'description' => $description,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);
            }
        }

        app(WebsiteSettingService::class)->forgetCache();
    }

    private function faqs(): array
    {
        return [
            ['Siapa yang membuat akun student?', 'Akun student dibuat oleh administrator atau teacher. Setelah akun dibuat, student menerima username dan password awal untuk login.'],
            ['Bagaimana jawaban essay dinilai?', 'Sistem membandingkan jawaban student dengan jawaban referensi menggunakan perhitungan kemiripan teks. Jika kemiripan mencapai batas minimum yang ditentukan teacher (default 80%), jawaban dianggap benar. Teacher juga dapat memeriksa ulang secara manual.'],
            ['Bagaimana jika koneksi internet terputus saat ujian?', 'Jawaban disimpan secara berkala selama ujian berlangsung. Setelah koneksi kembali, student dapat melanjutkan selama waktu ujian belum habis.'],
            ['Apakah ujian bisa dikerjakan lewat smartphone?', 'Bisa. Tampilan BroSeven! Quiz responsif sehingga nyaman dipakai di komputer, tablet, maupun smartphone.'],
            ['Saya lupa password, apa yang harus dilakukan?', 'Hubungi teacher atau administrator Anda untuk mengatur ulang password dan menerbitkan kredensial baru.'],
        ];
    }

    private function procedures(): array
    {
        return [
            ['person-plus', 'Akun Student Dibuat', 'Administrator atau teacher membuat akun student, satu per satu maupun lewat import Excel.'],
            ['journal-plus', 'Teacher Membuat Paket Soal', 'Teacher menyusun paket soal pilihan ganda dan essay lengkap dengan kunci jawaban dan bobot nilai.'],
            ['send', 'Assignment Diberikan', 'Teacher memberikan paket soal kepada student terpilih dengan jadwal dan durasi pengerjaan.'],
            ['pencil-square', 'Student Mengerjakan Ujian', 'Student login, memilih ujian, dan mengerjakannya dengan timer serta penyimpanan jawaban otomatis.'],
            ['cpu', 'Sistem Memeriksa', 'Jawaban pilihan ganda dan essay diperiksa otomatis oleh sistem begitu ujian diselesaikan.'],
            ['bar-chart-line', 'Hasil Dapat Dilihat', 'Student dan teacher melihat nilai, ranking, serta detail hasil ujian.'],
        ];
    }
}
