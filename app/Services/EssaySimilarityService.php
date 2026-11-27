<?php

namespace App\Services;

/**
 * Penghitung kemiripan teks jawaban essay (0-100).
 *
 * Alur: normalisasi -> tokenisasi (stopword + stemming ringan) -> tiga sinyal
 * (fuzzy token F1, Dice trigram karakter, Dice bigram kata) -> skor gabungan berbobot.
 * Seluruh logika ada di kelas ini agar mudah diganti atau dikembangkan.
 */
class EssaySimilarityService
{
    private const MAX_TOKENS = 400;

    private const MAX_TOKEN_LENGTH = 40;

    /** Kemiripan minimum dua kata agar dianggap "mirip" (salah ketik / imbuhan berbeda). */
    private const FUZZY_MINIMUM = 0.75;

    private const MIN_STEM = 4;

    private const PARTICLES = ['lah', 'kah', 'pun'];

    private const POSSESSIVES = ['nya', 'ku', 'mu'];

    private const SUFFIXES = ['kan', 'an', 'i'];

    private const PREFIXES = ['meng', 'meny', 'men', 'mem', 'me', 'peng', 'peny', 'pen', 'pem', 'pe', 'di', 'ter', 'ber'];

    /**
     * Kata fungsi yang tidak membawa makna utama.
     * Kata negasi ("tidak", "bukan", "belum") SENGAJA tidak dimasukkan karena mengubah makna.
     */
    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'adalah', 'ialah', 'itu', 'ini',
        'atau', 'akan', 'juga', 'karena', 'sebagai', 'dalam', 'oleh', 'agar', 'supaya', 'bahwa', 'serta',
        'yaitu', 'yakni', 'merupakan', 'dapat', 'bisa', 'sebuah', 'suatu', 'para', 'saat', 'ketika',
        'lalu', 'kemudian', 'sehingga', 'maka', 'jadi', 'nya',
    ];

    private static ?array $stopSet = null;

    /** Kemiripan 0-100 (2 desimal). */
    public function similarity(string $answer, string $reference): float
    {
        $a = $this->normalize($answer);
        $r = $this->normalize($reference);

        if ($a === '' || $r === '') {
            return 0.0;
        }

        if ($a === $r) {
            return 100.0;
        }

        $answerTokens = $this->tokens($a);
        $referenceTokens = $this->tokens($r);

        $f1 = $this->fuzzyF1($answerTokens, $referenceTokens);
        $trigram = $this->dice($this->charGrams($a, 3), $this->charGrams($r, 3));

        $hasSequence = count($answerTokens) >= 2 && count($referenceTokens) >= 2;
        $bigram = $hasSequence
            ? $this->dice($this->wordGrams($answerTokens), $this->wordGrams($referenceTokens))
            : null;

        $score = $bigram === null
            ? 0.70 * $f1 + 0.30 * $trigram
            : 0.60 * $f1 + 0.25 * $trigram + 0.15 * $bigram;

        return round(max(0.0, min(1.0, $score)) * 100, 2);
    }

    /** Normalisasi: Unicode, huruf kecil, buang tanda baca/karakter tak relevan, rapikan spasi. */
    public function normalize(string $text): string
    {
        $text = trim($text);

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);

            if ($normalized !== false) {
                $text = $normalized;
            }
        }

        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    // ------------------------------------------------------------------
    // Tokenisasi
    // ------------------------------------------------------------------

    /** @return array<int, string> */
    private function tokens(string $normalized): array
    {
        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_slice($words, 0, self::MAX_TOKENS);

        self::$stopSet ??= array_flip(self::STOPWORDS);

        $kept = array_values(array_filter($words, fn (string $word) => ! isset(self::$stopSet[$word])));

        // Jika semua kata adalah stopword, pakai seluruh kata agar tidak kosong.
        $source = $kept === [] ? $words : $kept;

        return array_map(fn (string $word) => $this->stem(mb_substr($word, 0, self::MAX_TOKEN_LENGTH)), $source);
    }

    /** Stemming ringan Bahasa Indonesia (heuristik, bukan stemmer lengkap). */
    private function stem(string $word): string
    {
        if (mb_strlen($word) < 5 || ! preg_match('/^\p{L}+$/u', $word)) {
            return $word;
        }

        $stem = $word;

        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($stem, $prefix) && mb_strlen($stem) - mb_strlen($prefix) >= self::MIN_STEM) {
                $stem = mb_substr($stem, mb_strlen($prefix));
                break;
            }
        }

        foreach ([self::PARTICLES, self::POSSESSIVES, self::SUFFIXES] as $group) {
            foreach ($group as $suffix) {
                if (str_ends_with($stem, $suffix) && mb_strlen($stem) - mb_strlen($suffix) >= self::MIN_STEM) {
                    $stem = mb_substr($stem, 0, mb_strlen($stem) - mb_strlen($suffix));
                    break;
                }
            }
        }

        return $stem;
    }

    // ------------------------------------------------------------------
    // Sinyal 1: fuzzy token F1
    // ------------------------------------------------------------------

    /** @param  array<int, string>  $answer */
    private function fuzzyF1(array $answer, array $reference): float
    {
        $answer = array_values(array_unique($answer));
        $reference = array_values(array_unique($reference));

        if ($answer === [] || $reference === []) {
            return 0.0;
        }

        $precision = $this->coverage($answer, $reference);
        $recall = $this->coverage($reference, $answer);

        return ($precision + $recall) > 0
            ? 2 * $precision * $recall / ($precision + $recall)
            : 0.0;
    }

    /** Rata-rata kecocokan terbaik tiap kata di $from terhadap kata-kata di $against. */
    private function coverage(array $from, array $against): float
    {
        $set = array_flip($against);
        $total = 0.0;

        foreach ($from as $token) {
            if (isset($set[$token])) {
                $total += 1.0;

                continue;
            }

            $best = 0.0;

            foreach ($against as $candidate) {
                $similarity = $this->tokenSimilarity((string) $token, (string) $candidate);

                if ($similarity > $best) {
                    $best = $similarity;
                }
            }

            $total += $best;
        }

        return $total / count($from);
    }

    private function tokenSimilarity(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }

        // Kata yang memuat angka (atau terlalu pendek) harus sama persis.
        if (strlen($a) < 4 || strlen($b) < 4 || preg_match('/\d/', $a.$b)) {
            return 0.0;
        }

        $similarity = 1 - levenshtein($a, $b) / max(strlen($a), strlen($b));

        return $similarity >= self::FUZZY_MINIMUM ? $similarity : 0.0;
    }

    // ------------------------------------------------------------------
    // Sinyal 2 dan 3: Dice coefficient
    // ------------------------------------------------------------------

    /** @return array<string, int> */
    private function charGrams(string $text, int $size): array
    {
        $chars = preg_split('//u', ' '.$text.' ', -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $count = count($chars);

        if ($count < $size) {
            return [implode('', $chars) => 1];
        }

        $grams = [];

        for ($i = 0; $i <= $count - $size; $i++) {
            $gram = implode('', array_slice($chars, $i, $size));
            $grams[$gram] = ($grams[$gram] ?? 0) + 1;
        }

        return $grams;
    }

    /**
     * @param  array<int, string>  $tokens
     * @return array<string, int>
     */
    private function wordGrams(array $tokens): array
    {
        $grams = [];

        for ($i = 0; $i < count($tokens) - 1; $i++) {
            $gram = $tokens[$i].' '.$tokens[$i + 1];
            $grams[$gram] = ($grams[$gram] ?? 0) + 1;
        }

        return $grams;
    }

    /** @param  array<string, int>  $a */
    private function dice(array $a, array $b): float
    {
        $sizeA = array_sum($a);
        $sizeB = array_sum($b);

        if ($sizeA === 0 || $sizeB === 0) {
            return 0.0;
        }

        $overlap = 0;

        foreach ($a as $gram => $count) {
            if (isset($b[$gram])) {
                $overlap += min($count, $b[$gram]);
            }
        }

        return 2 * $overlap / ($sizeA + $sizeB);
    }
}
