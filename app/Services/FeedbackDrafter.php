<?php
/**
 * Drafts written feedback (and rubric scores) for one assignment submission with Gemini.
 * It only ever produces a draft: the teacher edits it and saves the grade themselves.
 * The AI sees the instructions, the rubric and the student's typed answer, never uploaded files.
 */
class FeedbackDrafter
{
    public function __construct(private GeminiService $ai = new GeminiService()) {}

    /**
     * @return array{feedback: string, scores: ?array, demo: bool}
     * @throws InvalidArgumentException when there is no typed answer to read
     */
    public function draft(array $assignment, array $submission, string $lang): array
    {
        $answer = trim((string)($submission['body'] ?? ''));
        if ($answer === '') {
            throw new InvalidArgumentException('The AI can only read typed answers. Please write feedback for the uploaded file yourself.');
        }
        $rubric = $assignment['rubric'] ?: [];
        if (!GeminiService::configured()) {
            return ['feedback' => '[Demo draft] Thank you for your submission. Strength: ... To improve: ... (Add a Gemini API key to get a real draft.)', 'scores' => null, 'demo' => true];
        }
        $prompt = $this->prompt($assignment, $answer, !empty($submission['file_name']), $lang);
        $model = config('gemini.question_model') ?: null;
        $raw = $this->ai->generate($prompt, true, 75, $model);
        if ($lang === 'bn' && !preg_match('/\p{Bengali}/u', $raw)) {
            $raw = $this->ai->generate($prompt . "\n\nIMPORTANT: write the feedback in Bengali script (বাংলা), not Latin letters.", true, 75, $model);
        }
        $data = $this->parse($raw);
        $feedback = mb_substr(trim(strip_tags((string)($data['feedback'] ?? ''))), 0, 3000);
        if ($feedback === '') throw new RuntimeException('The AI answer did not contain feedback.');

        $scores = null;
        if ($rubric && isset($data['scores']) && is_array($data['scores']) && count($data['scores']) === count($rubric)) {
            $scores = [];
            foreach (array_values($data['scores']) as $i => $v) {
                $scores[] = max(0, min((int)$rubric[$i]['points'], (int)round((float)$v)));
            }
        }
        return ['feedback' => $feedback, 'scores' => $scores, 'demo' => false];
    }

    private function prompt(array $a, string $answer, bool $hasFile, string $lang): string
    {
        $language = $lang === 'bn'
            ? 'Bangla written in Bengali script (বাংলা অক্ষর); keep technical terms and code in English'
            : 'clear, simple English';
        $rubric = $a['rubric'] ?: [];
        $rubricText = $rubric
            ? implode("\n", array_map(fn($r, $i) => ($i + 1) . '. ' . $r['label'] . ' (max ' . (int)$r['points'] . ' points)', $rubric, array_keys($rubric)))
            : 'No rubric. The assignment is worth ' . (int)$a['max_points'] . ' points.';
        $shape = $rubric
            ? '{"feedback":"...","scores":[' . implode(',', array_fill(0, count($rubric), 'n')) . ']}  (one score per rubric row, in order)'
            : '{"feedback":"...","scores":null}';

        return "You are an experienced, kind university teacher in Bangladesh giving feedback on a student's assignment.\n"
            . 'Assignment: ' . $a['title'] . "\n"
            . "Instructions:\n" . mb_substr($a['instructions'], 0, 4000) . "\n\n"
            . "Rubric:\n" . $rubricText . "\n\n"
            . "Student's typed answer:\n--- ANSWER START ---\n" . mb_substr($answer, 0, 8000) . "\n--- ANSWER END ---\n"
            . ($hasFile ? "The student also uploaded a file, which you cannot see. Do not comment on its contents.\n" : '')
            . "\nWrite feedback in {$language}:\n"
            . "- 3 to 6 sentences, addressed to the student as \"you\".\n"
            . "- Start with one specific strength, then the most important improvements with concrete suggestions.\n"
            . "- Be honest: do not praise work that does not meet the instructions. Be encouraging, never harsh.\n"
            . "- Plain text, no markdown, no headings.\n"
            . ($rubric ? "- Give each rubric row a whole-number score between 0 and its maximum, based only on the answer.\n" : '')
            . "\nAnswer with JSON only, exactly in this shape: " . $shape;
    }

    /** Tolerates code fences or extra text around the JSON object. */
    private function parse(string $raw): array
    {
        $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)));
        $data = json_decode($raw, true);
        if (!is_array($data) && preg_match('/\{.*\}/s', $raw, $m)) $data = json_decode($m[0], true);
        return is_array($data) ? $data : [];
    }
}
