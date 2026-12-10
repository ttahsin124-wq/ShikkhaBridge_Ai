<?php
/**
 * AI question generator for teachers.
 *   Course topics: drafts come from the topic's own materials and are saved to topic_questions.
 *   Question bank: drafts come from pasted notes or a library resource and are saved to questions.
 * Generating never saves anything; only the drafts the teacher approves are stored (after clean()).
 */
class AiQuestionController extends Controller
{
    private const MAX_SAVE = 30;

    /** Topic the current teacher may manage, plus its course; stops with 404/403 otherwise. */
    private function topicGuard(int $topicId): array
    {
        $this->requirePortal('teacher');
        $courseId = Explore::courseIdOf('topic', $topicId) ?? $this->abort(404, 'Topic not found.');
        $c = Course::find($courseId);
        if (!$c || !Course::canManage($c)) $this->abort(403, 'Only the course teacher or an admin can do this.');
        return [Explore::topic($topicId), $c];
    }

    private function options(): array
    {
        $lang = $_POST['lang'] ?? (Auth::user()['language_pref'] ?? 'en');
        return [
            max(1, min(QuestionGenerator::MAX_COUNT, (int)($_POST['count'] ?? 5))),
            in_array($_POST['difficulty'] ?? '', QuestionGenerator::DIFFICULTIES, true) ? $_POST['difficulty'] : 'mixed',
            in_array($lang, ['en', 'bn'], true) ? $lang : 'en',
            trim(mb_substr((string)($_POST['focus'] ?? ''), 0, 500)),
        ];
    }

    private function run(string $title, string $context, string $source, string $audience = 'students in Bangladesh'): never
    {
        if (!GeminiService::takeQuota()) {
            $this->json(['ok' => false, 'message' => 'You have used many AI requests this hour. Please try again later.'], 429);
        }
        [$count, $difficulty, $lang, $focus] = $this->options();
        // writing a quiz can take the model up to a minute or two; PHP on Windows counts wall-clock time
        @set_time_limit(180);
        session_write_close();   // don't block the teacher's other tabs while we wait for the AI
        try {
            $res = (new QuestionGenerator())->generate($title, $context, $source, $count, $difficulty, $lang, $focus, $audience);
        } catch (Throwable $e) {
            error_log('[AI questions] ' . $e->getMessage());
            $busy = in_array($e->getCode(), [429, 500, 502, 503, 504], true);
            $this->json(['ok' => false, 'message' => $busy
                ? "Google's AI service is very busy right now (we already retried and tried a backup model). Please try again in a minute; your settings are kept."
                : 'The AI could not write questions right now. Please try again in a moment.'], 502);
        }
        $this->json(['ok' => true, 'questions' => $res['questions'], 'demo' => $res['demo'],
            'message' => count($res['questions']) . ' draft question' . (count($res['questions']) === 1 ? '' : 's') . ' ready for your review.']);
    }

    /** Reads the reviewed drafts posted by the studio (JSON in the "questions" field) and cleans each one. */
    private function approved(): array
    {
        $rows = json_decode((string)($_POST['questions'] ?? ''), true);
        if (!is_array($rows) || !$rows) $this->json(['ok' => false, 'message' => 'Select at least one question to save.'], 422);
        if (count($rows) > self::MAX_SAVE) $this->json(['ok' => false, 'message' => 'Save at most ' . self::MAX_SAVE . ' questions at a time.'], 422);
        $out = [];
        foreach ($rows as $i => $r) {
            $c = QuestionGenerator::clean($r);
            if (!$c) $this->json(['ok' => false, 'message' => 'Question ' . ($i + 1) . ' needs a question, four different options and a correct answer.'], 422);
            $out[] = $c + ['source' => ($r['source'] ?? '') === 'ai' ? 'ai' : 'manual'];
        }
        return $out;
    }

    // ---------------- course topics ----------------
    public function generateForTopic(int $id): void
    {
        [$t, $c] = $this->topicGuard($id);
        $source = TopicQuestion::sourceText($t, Explore::materials($id, true));
        $s = Explore::subject((int)$t['subject_id']);
        if (trim($source) === '' && trim((string)($_POST['focus'] ?? '')) === '') {
            $this->json(['ok' => false, 'message' => 'This topic has no material yet. Add an explanation first, or type what the questions should cover.'], 422);
        }
        $this->run($t['title'], $c['title'] . ' > ' . $s['title'], $source, Course::audience($c));
    }

    public function saveForTopic(int $id): void
    {
        $this->topicGuard($id);
        $rows = $this->approved();
        if (TopicQuestion::count($id) + count($rows) > TopicQuestion::MAX_PER_TOPIC) {
            $this->json(['ok' => false, 'message' => 'A topic can hold at most ' . TopicQuestion::MAX_PER_TOPIC . ' questions. Delete some first.'], 422);
        }
        $n = TopicQuestion::createMany($id, Auth::id(), $rows);
        flash('success', $n . ' question' . ($n === 1 ? '' : 's') . ' saved. Students see them under "Check yourself" on the topic page.');
        $this->json(['ok' => true, 'saved' => $n]);
    }

    /** Drafts from the teacher's AI assistant (MCP draft_questions) become visible to students. */
    public function publishTopicDrafts(int $id): void
    {
        $this->topicGuard($id);
        $n = TopicQuestion::publishDrafts($id);
        flash('success', $n . ' question' . ($n === 1 ? '' : 's') . ' published. Students see them under "Check yourself".');
        $this->redirectBack("/teacher/topics/$id#questions");
    }

    public function deleteTopicQuestion(int $id): void
    {
        $q = TopicQuestion::find($id);
        if (!$q) { $this->requirePortal('teacher'); $this->abort(404, 'Question not found.'); }
        $this->topicGuard((int)$q['topic_id']);
        TopicQuestion::delete($id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Question deleted.']);
        $this->redirectBack('/teacher/topics/' . (int)$q['topic_id'] . '#questions');
    }

    // ---------------- question bank (practice quizzes) ----------------
    private function bankTopic(): array
    {
        $this->requirePortal('teacher');
        $t = Database::one('SELECT t.*, s.name AS subject_name FROM topics t JOIN subjects s ON s.id = t.subject_id WHERE t.id = ?', [(int)($_POST['topic_id'] ?? 0)]);
        if (!$t) $this->json(['ok' => false, 'message' => 'Choose a topic first.'], 422);
        return $t;
    }

    public function generateForBank(): void
    {
        $t = $this->bankTopic();
        $source = trim(mb_substr((string)($_POST['notes'] ?? ''), 0, 12000));
        if ($rid = (int)($_POST['resource_id'] ?? 0)) {
            $r = Resource::find($rid);
            if ($r) $source = trim($source . "\n\n## " . $r['title'] . "\n" . $r['content']);
        }
        $this->run($t['name'], $t['subject_name'], $source);
    }

    public function saveToBank(): void
    {
        $t = $this->bankTopic();
        $rows = $this->approved();
        foreach ($rows as $q) Quiz::createQuestion(Auth::id(), $q + ['topic_id' => (int)$t['id']]);
        $n = count($rows);
        flash('success', $n . ' question' . ($n === 1 ? '' : 's') . ' added to the question bank under ' . $t['subject_name'] . ' > ' . $t['name'] . '.');
        $this->json(['ok' => true, 'saved' => $n]);
    }
}
