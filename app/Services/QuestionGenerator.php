<?php
/**
 * Writes multiple-choice question drafts with Gemini, from a teacher's own material.
 * Drafts are never saved here: the teacher reviews, edits and approves them first.
 * Every draft (from the AI or typed by the teacher) passes through clean() before it is stored.
 */
class QuestionGenerator
{
    public const MAX_COUNT = 10;
    public const DIFFICULTIES = ['easy', 'medium', 'hard', 'mixed'];
    private const SOURCE_LIMIT = 12000;   // characters of material sent to the model

    public function __construct(private GeminiService $ai = new GeminiService()) {}

    /**
     * @param string $title   topic name (e.g. "Binary Search")
     * @param string $context where it sits (e.g. "Data Structures & Algorithms > Sorting & Searching")
     * @param string $source  the teacher's material the questions must be based on ('' = general knowledge)
     * @param string $audience who the learners are (Course::audience), e.g. "Class 9 students ... SSC board exam"
     * @return array{questions: array, demo: bool}
     */
    public function generate(string $title, string $context, string $source, int $count, string $difficulty, string $lang, string $focus = '', string $audience = 'students in Bangladesh'): array
    {
        $count = max(1, min(self::MAX_COUNT, $count));
        $difficulty = in_array($difficulty, self::DIFFICULTIES, true) ? $difficulty : 'mixed';
        if (!GeminiService::configured()) return ['questions' => $this->demo($title, $source, $count), 'demo' => true];

        $prompt = $this->prompt($title, $context, $source, $count, $difficulty, $lang, $focus, $audience);
        $raw = $this->ai->generate($prompt, true, 75, config('gemini.question_model') ?: null);
        // Bangla must come back in Bengali script; models occasionally answer in "Banglish". Ask once more if so.
        if ($lang === 'bn' && !preg_match('/\p{Bengali}/u', $raw)) {
            $retry = $prompt . "\n\nIMPORTANT: your previous answer used Latin letters. Write every question, option and explanation in Bengali script (বাংলা).";
            $raw = $this->ai->generate($retry, true, 75, config('gemini.question_model') ?: null);
        }
        $out = [];
        foreach ($this->parse($raw) as $q) {
            $c = self::clean($q);
            if ($c && !self::isDuplicate($c, $out)) $out[] = $c + ['source' => 'ai'];
            if (count($out) >= $count) break;
        }
        if (!$out) throw new RuntimeException('The AI answer did not contain usable questions.');
        $out = self::balanceAnswers($out);
        return ['questions' => $out, 'demo' => false];
    }

    private function prompt(string $title, string $context, string $source, int $count, string $difficulty, string $lang, string $focus, string $audience): string
    {
        $language = $lang === 'bn'
            ? 'Bangla written in Bengali script (বাংলা অক্ষর). Never write Bangla with English/Latin letters (no "Banglish" such as "ki" or "hoy"). Keep technical terms, code, variable names and formulas in English'
            : 'clear, simple English';
        $level = [
            'easy' => 'easy: recall and basic understanding',
            'medium' => 'medium: understanding and applying ideas to small examples',
            'hard' => 'hard: analysis, tracing, comparing cases and spotting mistakes',
            'mixed' => 'a mix: about one third easy, one third medium, one third hard',
        ][$difficulty];
        $source = trim(mb_substr($source, 0, self::SOURCE_LIMIT));
        $basis = $source !== ''
            ? "Base every question ONLY on the teacher's material below. Do not ask about anything the material does not cover.\n\n--- TEACHER MATERIAL START ---\n" . $source . "\n--- TEACHER MATERIAL END ---"
            : 'No material was provided, so use standard textbook knowledge of this topic at the level of these learners.';

        return "You are an experienced teacher writing a multiple-choice quiz for {$audience}. Match their level; for SSC/HSC, write in the style of board-exam MCQs.\n"
            . "Topic: {$title}\n" . ($context !== '' ? "Course context: {$context}\n" : '')
            . "Write exactly {$count} questions. Difficulty: {$level}. Language: {$language}.\n"
            . ($focus !== '' ? 'The teacher asks you to focus on: ' . mb_substr($focus, 0, 500) . "\n" : '')
            . "\nRules:\n"
            . "- Each question tests one clear idea and has exactly one correct option out of four.\n"
            . "- Wrong options must be plausible (common misconceptions), similar in length to the correct one, and clearly wrong to an expert.\n"
            . "- Never use 'All of the above', 'None of the above' or 'Both A and B'.\n"
            . "- Spread the correct answers across A, B, C and D.\n"
            . "- The explanation says in one or two sentences why the correct option is right.\n"
            . "- Question at most 300 characters, each option at most 150 characters, plain text (no markdown).\n"
            . "- Do not repeat the same question in different words.\n\n"
            . $basis . "\n\n"
            . 'Answer with JSON only, in exactly this shape: '
            . '{"questions":[{"question":"...","options":{"A":"...","B":"...","C":"...","D":"..."},"answer":"A","explanation":"..."}]}';
    }

    /**
     * Models tend to favour one letter for the correct answer. Move each correct option to a slot from a
     * shuffled A-D cycle (swapping with the option that was there), so answers are spread evenly.
     */
    public static function balanceAnswers(array $questions): array
    {
        $slots = [];
        foreach ($questions as $i => $q) {
            if (!$slots) { $slots = ['A', 'B', 'C', 'D']; shuffle($slots); }
            $target = array_pop($slots);
            $from = 'option_' . strtolower($q['correct_option']);
            $to = 'option_' . strtolower($target);
            [$q[$from], $q[$to]] = [$q[$to], $q[$from]];
            $q['correct_option'] = $target;
            $questions[$i] = $q;
        }
        return $questions;
    }

    /** Accepts the model's JSON (tolerating code fences or a bare array) and returns raw question arrays. */
    private function parse(string $raw): array
    {
        $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)));
        $data = json_decode($raw, true);
        if (!is_array($data) && preg_match('/\{.*\}|\[.*\]/s', $raw, $m)) $data = json_decode($m[0], true);
        if (!is_array($data)) return [];
        return isset($data['questions']) && is_array($data['questions']) ? $data['questions'] : (array_is_list($data) ? $data : []);
    }

    /**
     * Normalises one question from any source into the stored shape, or returns null if it is unusable.
     * Accepts {question, options:{A..D}|[..4], answer, explanation} (AI) or {question_text, option_a..d, correct_option} (forms).
     */
    public static function clean(mixed $q): ?array
    {
        if (!is_array($q)) return null;
        $text = self::str($q['question'] ?? $q['question_text'] ?? '', 500);
        $opts = $q['options'] ?? null;
        if (is_array($opts)) {
            $opts = array_is_list($opts) ? $opts : [$opts['A'] ?? $opts['a'] ?? '', $opts['B'] ?? $opts['b'] ?? '', $opts['C'] ?? $opts['c'] ?? '', $opts['D'] ?? $opts['d'] ?? ''];
        } else {
            $opts = [$q['option_a'] ?? '', $q['option_b'] ?? '', $q['option_c'] ?? '', $q['option_d'] ?? ''];
        }
        if (count($opts) !== 4) return null;
        // strip "A) " / "A. " prefixes some models add inside the option text
        $opts = array_map(fn($o) => self::str(preg_replace('/^\s*[A-Da-d][\)\.\:]\s+/', '', (string)$o), 255), $opts);
        $answer = strtoupper(trim((string)($q['answer'] ?? $q['correct_option'] ?? '')));
        $answer = preg_replace('/[^A-D]/', '', substr($answer, 0, 1)) ?: '';
        if ($text === '' || in_array('', $opts, true) || $answer === '') return null;
        if (count(array_unique(array_map('mb_strtolower', $opts))) < 4) return null;   // two identical options
        return [
            'question_text' => $text,
            'option_a' => $opts[0], 'option_b' => $opts[1], 'option_c' => $opts[2], 'option_d' => $opts[3],
            'correct_option' => $answer,
            'explanation' => self::str($q['explanation'] ?? '', 500),
        ];
    }

    private static function str(mixed $v, int $max): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v)));
        return mb_substr($s, 0, $max);
    }

    private static function isDuplicate(array $q, array $list): bool
    {
        $k = mb_strtolower($q['question_text']);
        foreach ($list as $o) if (mb_strtolower($o['question_text']) === $k) return true;
        return false;
    }

    /** Without an API key: clearly labelled sample drafts built from the material, so the workflow can still be tried. */
    private function demo(string $title, string $source, int $count): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+|(?<=\.)\s+/', strip_tags($source))), fn($l) => mb_strlen($l) > 25));
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $fact = $lines[$i % max(1, count($lines))] ?? ('a key idea of ' . $title);
            $correct = 'ABCD'[$i % 4];
            $opts = ['Not related to ' . $title, 'The opposite of what the material says', 'Only true in special cases', 'A common misconception'];
            $opts[ord($correct) - 65] = mb_substr($fact, 0, 150);
            $out[] = [
                'question_text' => '[Demo] Which statement about ' . $title . ' matches your material?',
                'option_a' => $opts[0], 'option_b' => $opts[1], 'option_c' => $opts[2], 'option_d' => $opts[3],
                'correct_option' => $correct,
                'explanation' => 'Demo draft: add a Gemini API key in config/config.local.php to get real AI questions.',
                'source' => 'ai',
            ];
        }
        return $out;
    }
}
