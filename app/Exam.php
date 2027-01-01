<?php

namespace App;

class Exam
{
    public const SECTIONS = [
        'TWK' => ['Tes Wawasan Kebangsaan', 30, 65],
        'TIU' => ['Tes Intelegensia Umum', 35, 80],
        'TKP' => ['Tes Karakteristik Pribadi', 45, 166],
    ];

    public static function questions(int $package): array
    {
        $questions = [];
        foreach (self::SECTIONS as $section => [, $count]) {
            $rows = \Illuminate\Support\Facades\DB::table('questions')
                ->where('package_id', $package)->where('section', $section)->get();
            abort_unless($rows->count() === $count, 409, "Jumlah soal $section tidak sesuai.");
            foreach ($rows->shuffle() as $row) {
                $prompt = $row->prompt;
                $reason = $row->reason;
                $fields = json_decode($row->choices, true, 512, JSON_THROW_ON_ERROR);
                if (count(array_unique($fields)) !== 5 || count($fields) !== 5) {
                    throw new \LogicException("Pilihan tidak valid: $prompt");
                }
                $order = range(0, 4);
                shuffle($order);
                $choices = array_map(fn ($i) => $fields[$i], $order);
                $points = array_map(fn ($i) => $section === 'TKP' ? 5 - $i : ($i === 0 ? 5 : 0), $order);
                $questions[] = compact('section', 'prompt', 'choices', 'points', 'reason');
            }
        }
        return $questions;
    }

    public static function grade(array $exam): array
    {
        $scores = array_fill_keys(array_keys(self::SECTIONS), 0);
        $review = [];
        foreach ($exam['questions'] as $i => $q) {
            $choice = $exam['answers'][$i] ?? null;
            $score = $q['points'][$choice] ?? 0;
            $scores[$q['section']] += $score;
            $review[] = $q + compact('choice', 'score');
        }
        $passed = true;
        foreach ($scores as $section => $value) {
            $passed = $passed && $value >= self::SECTIONS[$section][2];
        }
        return compact('scores', 'review', 'passed') + ['total' => array_sum($scores)];
    }
}
