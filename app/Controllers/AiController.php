<?php
class AiController extends Controller
{
    private GeminiService $ai;

    public function __construct() { $this->ai = new GeminiService(); }

    public function index(): void
    {
        $this->requireLogin();
        $this->view('ai/index', ['title' => 'AI Tutor', 'topics' => Catalog::topics(), 'subjects' => Catalog::subjects()]);
    }

    public function explain(): void
    {
        $this->requireLogin();
        $topic = $this->text('topic');
        $match = Auth::hasRole('student') ? self::assignmentMatch($topic, Assignment::publishedForStudent((int)Auth::id())) : null;
        $note = $match === null ? '' : ($this->lang() === 'bn'
            ? "এটি তোমার অ্যাসাইনমেন্ট \"$match\"-এর মতো দেখাচ্ছে, তাই আমি উত্তর নয়, শুরু করার জন্য একটি ইঙ্গিত দিচ্ছি।\n\n"
            : "This looks like your assignment \"$match\", so I'll give you a hint to get started, not the answer.\n\n");
        $this->respond($this->ai->explainPrompt($topic, $this->lang(), $match), $note);
    }

    public function practice(): void
    {
        $this->requireLogin();
        $topic = $this->text('topic');
        $this->respond($this->ai->practicePrompt($topic, $this->lang()));
    }

    public function summarize(): void
    {
        $this->requireLogin();
        $r = Resource::find((int)($_POST['resource_id'] ?? 0));
        if (!$r) $this->json(['ok' => false, 'message' => 'Resource not found.'], 404);
        $this->respond($this->ai->summarizePrompt($r['title'] . "\n" . $r['content'], $this->lang()));
    }

    private function text(string $key): string
    {
        $t = trim((string)($_POST[$key] ?? ''));
        if ($t === '') $this->json(['ok' => false, 'message' => 'Please type a topic or question first.'], 422);
        if (mb_strlen($t) > 1000) $this->json(['ok' => false, 'message' => 'Please keep it under 1000 characters.'], 422);
        // a student in distress gets people to talk to, never an AI conversation (and the text is not sent to the AI)
        if (self::isDistress($t)) $this->json(['ok' => true, 'answer' => self::SUPPORT[$this->lang()]]);
        return $t;
    }

    private const DISTRESS = '/\b(suicid\w*|kill(ing)? myself|end(ing)? my life|want to die|wanna die|self[- ]?harm\w*|hurt(ing)? myself|cut(ting)? myself'
        . '|(sexually|physically) abused|(is|keeps|keep) (abusing|touching) me|raped|atmohott?a|more jete chai|morte chai|bachte chai na)\b'
        . '|আত্মহত্যা|মরে যেতে চাই|মরতে চাই|বাঁচতে চাই না|নিজেকে শেষ করে|নিজেকে আঘাত|নিজের ক্ষতি করতে|ধর্ষণ|যৌন হয়রানি|গায়ে হাত দেয়/iu';

    // shortcut: helpline numbers are hard-coded; verify them with the school before launch and move to config if they vary
    private const SUPPORT = [
        'en' => "It sounds like you may be going through something really hard. You are not alone, and you deserve help from a real person right now.\n\n"
            . "- Talk to a parent, teacher or another adult you trust today.\n- Child Helpline (free): 1098\n- Emergency: 999\n\n"
            . "I'm an AI study helper, so I can't give you the support you deserve, but the people at these numbers can. "
            . '(If you were asking about this as a study topic, please ask your teacher.)',
        'bn' => "মনে হচ্ছে তুমি খুব কঠিন কিছুর মধ্য দিয়ে যাচ্ছ। তুমি একা নও, আর এখনই একজন মানুষের সাহায্য পাওয়া তোমার প্রাপ্য।\n\n"
            . "- আজই মা-বাবা, শিক্ষক বা বিশ্বাস করো এমন কোনো বড় মানুষকে বলো।\n- শিশু হেল্পলাইন (বিনামূল্যে): ১০৯৮ (1098)\n- জরুরি সেবা: ৯৯৯ (999)\n\n"
            . 'আমি পড়াশোনায় সাহায্যকারী একটি এআই, তাই তোমার প্রাপ্য সহায়তা আমি দিতে পারব না, কিন্তু এই নম্বরের মানুষেরা পারবেন। '
            . '(পড়ার বিষয় হিসেবে জিজ্ঞেস করে থাকলে তোমার শিক্ষককে জিজ্ঞেস করো।)',
    ];

    public static function isDistress(string $t): bool
    {
        return (bool)preg_match(self::DISTRESS, $t);
    }

    /** Title of the assignment whose text the question mostly copies (60%+ of its 6+ words), or null. */
    public static function assignmentMatch(string $question, array $assignments): ?string
    {
        $q = self::words($question);
        if (count($q) < 6) return null;
        foreach ($assignments as $a) {
            $w = array_flip(self::words($a['title'] . ' ' . $a['instructions']));
            if (count(array_filter($q, fn($x) => isset($w[$x]))) / count($q) >= 0.6) return $a['title'];
        }
        return null;
    }

    private static function words(string $t): array
    {
        preg_match_all('/[\p{L}\p{M}\p{N}]{3,}/u', mb_strtolower($t), $m);
        return array_values(array_unique($m[0]));
    }

    private function lang(): string
    {
        $l = $_POST['lang'] ?? Auth::user()['language_pref'];
        return in_array($l, ['bn', 'en'], true) ? $l : 'bn';
    }

    private function respond(string $prompt, string $prefix = ''): never
    {
        if (!Auth::canUseAi()) {
            $this->json(['ok' => false, 'message' => 'AI features are only for students aged 18 or over, because the AI service we use (Google Gemini) requires users to be 18+. Please ask your teacher for help.'], 403);
        }
        // per-session rate limit (shared with the question generator) so one account cannot burn the whole API quota
        if (!GeminiService::takeQuota()) {
            $this->json(['ok' => false, 'message' => 'You have used many AI requests this hour. Please try again later.'], 429);
        }

        @set_time_limit(120);   // main model + backup model may both be tried; PHP on Windows counts wall-clock time
        try {
            $answer = $this->ai->generate($prompt);
        } catch (Throwable $e) {
            error_log('[AI] ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => 'The AI tutor is not available right now. Please try again in a moment.'], 502);
        }
        $this->json(['ok' => true, 'answer' => $prefix . $answer]);
    }
}
