<?php
/**
 * The exploration interface. One controller for every discipline: it loads the subject, works out the
 * discipline's template (ExploreTemplates) and renders that template's views. No per-subject pages.
 */
class ExploreController extends Controller
{
    /** Subject + course + access check. Owners/admins also see hidden content (marked as hidden). */
    private function load(int $subjectId): array
    {
        $this->requireLogin();
        $s = Explore::subject($subjectId) ?? $this->abort(404);
        $c = Course::find((int)$s['course_id']) ?? $this->abort(404);
        if (!Course::canView($c)) $this->abort(403, 'Join this course with its code to explore it.');
        $canManage = Course::canManage($c);
        if (!$canManage && !(int)$s['is_published']) $this->abort(404);
        if (!$canManage) Insights::touch(Auth::id(), (int)$c['id']);
        return [$s, $c, $canManage, ExploreTemplates::get($c['template'])];
    }

    public function subject(int $id): void
    {
        [$s, $c, $canManage, $tpl] = $this->load($id);
        $topics = Explore::topics($id, $canManage, Auth::id());
        $this->view(ExploreTemplates::view($tpl, 'subject'), [
            'title' => $s['title'],
            's' => $s, 'c' => $c, 'tpl' => $tpl, 'canManage' => $canManage,
            'topics' => $topics,
            'feed' => Explore::subjectFeed($id, $canManage),
            'done' => count(array_filter($topics, fn($t) => (int)$t['is_done'] > 0)),
            'useExplore' => true,
        ]);
    }

    public function topic(int $subjectId, int $topicId): void
    {
        [$s, $c, $canManage, $tpl] = $this->load($subjectId);
        $t = Explore::topic($topicId);
        if (!$t || (int)$t['subject_id'] !== $subjectId || (!$canManage && !(int)$t['is_published'])) $this->abort(404);
        if (!$canManage && ($need = Level::lockedFor($c, Auth::id(), $topicId))) {
            flash('info', 'This topic opens after you master the one before it. First get ' . Level::MASTERY . '% or more on "Check yourself" in <strong>' . e($need['title']) . '</strong>.');
            $this->redirect('/explore/' . (int)$need['subject_id'] . '/topics/' . (int)$need['id']);
        }

        $topics = Explore::topics($subjectId, $canManage, Auth::id());
        $ids = array_column($topics, 'id');
        $pos = array_search($t['id'], $ids);
        $materials = Explore::materials($topicId, $canManage);
        $byType = [];
        foreach ($materials as $m) $byType[$m['type']][] = $m;

        $this->view(ExploreTemplates::view($tpl, 'topic'), [
            'title' => $t['title'] . ' · ' . $s['title'],
            's' => $s, 'c' => $c, 't' => $t, 'tpl' => $tpl, 'canManage' => $canManage,
            'topics' => $topics,
            'byType' => $byType,
            'materials' => $materials,
            'prev' => $pos !== false && $pos > 0 ? $topics[$pos - 1] : null,
            'next' => $pos !== false && $pos < count($topics) - 1 ? $topics[$pos + 1] : null,
            'isDone' => (bool)Database::value('SELECT 1 FROM topic_progress WHERE user_id = ? AND topic_id = ?', [Auth::id(), $topicId]),
            'comments' => Explore::comments($topicId),
            'quiz' => TopicQuestion::forTopic($topicId, $canManage),
            'useExplore' => true,
        ]);
    }

    /** Fetch: mark a topic complete / not complete. */
    public function progress(int $topicId): void
    {
        $t = Explore::topic($topicId) ?? $this->abort(404, 'Topic not found.');
        $this->load((int)$t['subject_id']);
        $done = ($_POST['done'] ?? '1') === '1';
        Explore::setDone(Auth::id(), $topicId, $done);
        if ($this->isAjax()) $this->json(['ok' => true, 'done' => $done, 'message' => $done ? 'Marked as complete.' : 'Marked as not complete.']);
        $this->redirect('/explore/' . (int)$t['subject_id'] . '/topics/' . $topicId);
    }

    /** Fetch: a student finished "Check yourself". Answers are graded here, never trusted from the browser. */
    public function checkpoint(int $topicId): void
    {
        $t = Explore::topic($topicId) ?? $this->abort(404, 'Topic not found.');
        [, , $canManage] = $this->load((int)$t['subject_id']);
        if ($canManage) $this->json(['ok' => true, 'recorded' => false, 'message' => 'Teacher preview: not recorded.']);
        if (!(int)$t['is_published']) $this->abort(404, 'Topic not found.');
        $answers = json_decode((string)($_POST['answers'] ?? ''), true);
        if (!is_array($answers)) $this->json(['ok' => false, 'message' => 'No answers received.'], 422);
        $res = Insights::recordCheckpoint(Auth::id(), $topicId, $answers);
        if (!$res) $this->json(['ok' => false, 'message' => 'No valid answers received.'], 422);
        $this->json(['ok' => true, 'recorded' => true] + $res);
    }

    public function comment(int $topicId): void
    {
        $t = Explore::topic($topicId) ?? $this->abort(404);
        $this->load((int)$t['subject_id']);
        $body = trim($_POST['body'] ?? '');
        $back = '/explore/' . (int)$t['subject_id'] . '/topics/' . $topicId . '#discussion';
        if ($body === '' || mb_strlen($body) > 1000) {
            flash('danger', 'Write a comment of up to 1000 characters.');
            $this->redirect($back);
        }
        Explore::addComment($topicId, Auth::id(), $body);
        $this->redirect($back);
    }

    /** Authors can delete their own comments; the course teacher and admins can moderate any. */
    public function deleteComment(int $id): void
    {
        $this->requireLogin();
        $cm = Explore::comment($id) ?? $this->abort(404, 'Comment not found.');
        $t = Explore::topic((int)$cm['topic_id']);
        [, , $canManage] = $this->load((int)$t['subject_id']);
        if ((int)$cm['user_id'] !== Auth::id() && !$canManage) $this->abort(403, 'You can only delete your own comments.');
        Explore::deleteComment($id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Comment deleted.']);
        $this->redirect('/explore/' . (int)$t['subject_id'] . '/topics/' . (int)$t['id'] . '#discussion');
    }
}
