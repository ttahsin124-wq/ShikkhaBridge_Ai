<?php
/**
 * Drafts a lesson plan for one topic with Gemini, grounded in the topic's own materials and the course level.
 * Returns plain text with "## " headings and "- " lists (shown with rich_text()). Nothing is saved here:
 * the teacher reads, edits and saves the plan (LessonPlan::save).
 */
class LessonPlanner
{
    private const SOURCE_LIMIT = 12000;
    public const CACHE_DAYS = 30;

    public function __construct(private GeminiService $ai = new GeminiService()) {}

    /**
     * The same request (same prompt: topic material, level, minutes, language, focus) is answered from a saved draft
     * for CACHE_DAYS, unless $fresh asks for a new version. $beforeAi runs only when Gemini is really called
     * (the caller charges the hourly AI quota there).
     * @return array{plan: string, demo: bool, cached: bool}
     */
    public function draft(string $topic, string $context, string $source, string $audience, bool $school, int $minutes, string $lang, string $focus = '', bool $fresh = false, ?callable $beforeAi = null): array
    {
        if (!GeminiService::configured()) return ['plan' => $this->demo($topic, $minutes, $school), 'demo' => true, 'cached' => false];
        $prompt = $this->prompt($topic, $context, $source, $audience, $school, $minutes, $lang, $focus);
        $hash = hash('sha256', $prompt);
        if (!$fresh && ($saved = Database::value('SELECT body FROM ai_drafts WHERE hash = ? AND created_at > NOW() - INTERVAL ' . self::CACHE_DAYS . ' DAY', [$hash]))) {
            return ['plan' => $saved, 'demo' => false, 'cached' => true];
        }
        if ($beforeAi) $beforeAi();
        $plan = self::clean($this->ai->generate($prompt, false, 90));
        if ($lang === 'bn' && !preg_match('/\p{Bengali}/u', $plan)) {   // the model sometimes answers in English or "Banglish"
            $plan = self::clean($this->ai->generate($prompt . "\n\nIMPORTANT: write the whole plan in Bengali script (বাংলা).", false, 90));
        }
        if (mb_strlen($plan) < 200 || !str_contains($plan, '## ')) throw new RuntimeException('The AI answer was not a usable lesson plan.');
        Database::execute('REPLACE INTO ai_drafts (hash, body) VALUES (?, ?)', [$hash, $plan]);
        return ['plan' => $plan, 'demo' => false, 'cached' => false];
    }

    private function prompt(string $topic, string $context, string $source, string $audience, bool $school, int $minutes, string $lang, string $focus): string
    {
        $language = $lang === 'bn'
            ? 'Bangla in Bengali script (never "Banglish"). Keep only the "## " headings below in English; write every bullet, example and question in Bangla. Formulas, code and technical terms may stay in English where that is normal in class'
            : 'clear, simple English for every part, including examples, questions and the creative question (no Bangla sentences)';
        $parts = $lang === 'bn' ? ['উদ্দীপক', 'ক', 'খ', 'গ', 'ঘ'] : ['stem', 'a', 'b', 'c', 'd'];
        $source = trim(mb_substr($source, 0, self::SOURCE_LIMIT));
        $basis = $source !== ''
            ? "Base the content ONLY on the teacher's material below; do not teach things it does not cover.\n\n--- TEACHER MATERIAL START ---\n{$source}\n--- TEACHER MATERIAL END ---"
            : 'No material was given, so use standard textbook content for this topic at this level.';
        $exam = $school
            ? "## Board-style creative question (CQ)\nOne creative question in the SSC/HSC board format: a short real-life {$parts[0]} set in Bangladesh, then four parts: ({$parts[1]}) knowledge, 1 mark; ({$parts[2]}) comprehension, 2 marks; ({$parts[3]}) application, 3 marks; ({$parts[4]}) higher-order thinking, 4 marks. Under each part give 2-3 marking points for the teacher."
            : "## Exam-style question\nOne short exam question at this level with 3-5 marking points for the teacher.";

        return "You are an experienced teacher in Bangladesh planning one {$minutes}-minute class for {$audience}.\n"
            . "Topic: {$topic}\n" . ($context !== '' ? "Course context: {$context}\n" : '')
            . ($focus !== '' ? 'The teacher asks you to focus on: ' . mb_substr($focus, 0, 500) . "\n" : '')
            . "Language: {$language}.\n\n"
            . "Assume a real classroom: 40-60 students, a board and chalk or marker, the textbook, maybe no projector or internet. "
            . "Prefer pair and small-group work that needs no devices. Use everyday Bangladeshi examples (prices in taka, local places, farming, cricket, markets).\n\n"
            . "Write the plan as plain text with exactly these headings (each starting with '## ') and '- ' bullet lists. No tables, no bold, no other markdown:\n\n"
            . "## Learning outcomes\n2-4 bullets, each saying what students will be able to do by the end of the class.\n\n"
            . "## You need\nShort list of low-cost materials.\n\n"
            . "## Lesson flow\nBullets like '- (5 min) Warm-up: ...'. Include a quick recall of what came before, teaching with one worked example, guided practice, a pair or group activity, and a check for understanding. The minutes must add up to {$minutes}.\n\n"
            . "## For students who are behind / ahead\nOne bullet with a simpler task for students who are behind and one with a stretch task for students who are ahead.\n\n"
            . "## Exit check\n3 quick questions with their answers, to see who understood.\n\n"
            . $exam . "\n\n"
            . "## Homework\nOne short task that needs no internet.\n\n"
            . $basis . "\n\nRemember: write the plan in {$language}.";
    }

    /** Plain text only: strip HTML, code fences around the whole answer, bold markers and runs of blank lines. */
    public static function clean(string $raw): string
    {
        $t = trim(preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($raw)));
        $t = str_replace(["\r\n", '**'], ["\n", ''], strip_tags($t));
        $t = preg_replace(['/^#\s+/m', '/^#{4,}\s+/m', '/\n{3,}/'], ['## ', '### ', "\n\n"], $t);
        return mb_substr(trim($t), 0, LessonPlan::MAX_LEN);
    }

    /** Without an API key: a clearly labelled template so the workflow can still be tried. */
    private function demo(string $topic, int $minutes, bool $school): string
    {
        $teach = max(5, $minutes - 30);
        return "## Learning outcomes\n- [Demo] Students will be able to explain the main idea of {$topic}.\n- Students will be able to use it in one worked example.\n\n"
            . "## You need\n- Board and chalk\n- Textbook\n\n"
            . "## Lesson flow\n- (5 min) Warm-up: recall the last lesson with two quick questions.\n- ({$teach} min) Teach {$topic} with one worked example on the board.\n- (10 min) Pairs solve a similar example.\n- (10 min) Groups share answers; correct common mistakes.\n- (5 min) Exit check.\n\n"
            . "## For students who are behind / ahead\n- Behind: redo the worked example with the numbers changed.\n- Ahead: make up a harder example for a partner.\n\n"
            . "## Exit check\n- Write three short questions on {$topic} here.\n\n"
            . ($school ? "## Board-style creative question (CQ)\n- Write a stem and parts (ক) 1, (খ) 2, (গ) 3, (ঘ) 4 marks here.\n\n" : "## Exam-style question\n- Write one exam question here.\n\n")
            . "## Homework\n- One short practice task.\n\n"
            . "Demo plan: add a Gemini API key in config/config.local.php to get a real AI draft.";
    }
}
