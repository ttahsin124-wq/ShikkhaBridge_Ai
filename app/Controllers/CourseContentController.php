<?php
/** Teacher tools for the inside of a course: subjects, topics and topic-wise materials. */
class CourseContentController extends Controller
{
    /** Find what owns $kind #$id, check the user may manage that course, and return the course. */
    private function guard(string $kind, int $id): array
    {
        $this->requirePortal('teacher');
        $courseId = Explore::courseIdOf($kind, $id) ?? $this->abort(404, ucfirst($kind) . ' not found.');
        $c = Course::find($courseId);
        if (!$c || !Course::canManage($c)) $this->abort(403, 'Only the course teacher or an admin can change this.');
        return $c;
    }

    // ---------- subject ----------
    public function subject(int $id): void
    {
        $c = $this->guard('subject', $id);
        $s = Explore::subject($id);
        $tpl = ExploreTemplates::get($c['template']);
        $this->view('courses/subject_manage', [
            'title' => $s['title'],
            'c' => $c, 's' => $s, 'tpl' => $tpl,
            'topics' => Explore::topics($id, true),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    public function updateSubject(int $id): void
    {
        $c = $this->guard('subject', $id);
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 150 || mb_strlen(trim($_POST['summary'] ?? '')) > 500) {
            $this->withErrors(['subject_title' => 'Subject name is required (max 150 characters, summary max 500).'], $_POST, "/teacher/subjects/$id");
        }
        Explore::updateSubject($id, $title, trim($_POST['summary'] ?? ''), (int)($_POST['sort_order'] ?? 0), !empty($_POST['is_published']));
        flash('success', 'Subject saved.');
        $this->redirect("/teacher/subjects/$id");
    }

    public function deleteSubject(int $id): void
    {
        $c = $this->guard('subject', $id);
        Explore::delete('subject', $id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Subject and its topics deleted.']);
        flash('success', 'Subject deleted.');
        $this->redirect('/teacher/courses/' . (int)$c['id']);
    }

    // ---------- topics ----------
    public function storeTopic(int $subjectId): void
    {
        $c = $this->guard('subject', $subjectId);
        $tpl = ExploreTemplates::get($c['template']);
        if ($e = $this->validateTopic($_POST)) $this->withErrors($e, $_POST, "/teacher/subjects/$subjectId#add-topic");
        $id = Explore::saveTopic(null, $subjectId, $_POST, ExploreTemplates::cleanMeta($tpl, $_POST['meta'] ?? []));
        flash('success', 'Topic added. Now add learning materials to it.');
        $this->redirect("/teacher/topics/$id");
    }

    public function topic(int $id): void
    {
        $c = $this->guard('topic', $id);
        $t = Explore::topic($id);
        $this->view('courses/topic_manage', [
            'title' => $t['title'],
            'c' => $c, 't' => $t,
            's' => Explore::subject((int)$t['subject_id']),
            'tpl' => ExploreTemplates::get($c['template']),
            'materials' => Explore::materials($id, true),
            'questions' => TopicQuestion::forTopic($id, true),
            'plan' => LessonPlan::forTopic($id),
            'errors' => $this->errors(),
            'useExplore' => true,
        ]);
    }

    // ---------- lesson plan (teacher only) ----------
    /** AI draft of a lesson plan for this topic; returns text for the teacher to edit. Saves nothing. */
    public function lessonPlanDraft(int $id): void
    {
        $c = $this->guard('topic', $id);
        $t = Explore::topic($id);
        $minutes = (int)($_POST['minutes'] ?? 40);
        $minutes = in_array($minutes, LessonPlan::MINUTES, true) ? $minutes : 40;
        $lang = ($_POST['lang'] ?? 'en') === 'bn' ? 'bn' : 'en';
        $s = Explore::subject((int)$t['subject_id']);
        // runs only when Gemini is really called (a saved draft costs no quota)
        $beforeAi = function () {
            if (!GeminiService::takeQuota()) $this->json(['ok' => false, 'message' => 'You have used many AI requests this hour. Please try again later.'], 429);
            @set_time_limit(180);
            session_write_close();   // don't block the teacher's other tabs while the AI writes
        };
        try {
            $res = (new LessonPlanner())->draft($t['title'], $c['title'] . ' > ' . $s['title'],
                TopicQuestion::sourceText($t, Explore::materials($id, true)), Course::audience($c), Course::isSchool($c),
                $minutes, $lang, trim(mb_substr((string)($_POST['focus'] ?? ''), 0, 500)), !empty($_POST['fresh']), $beforeAi);
        } catch (Throwable $e) {
            error_log('[lesson plan] ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => 'The AI could not write a plan right now. Please try again in a minute.'], 502);
        }
        $this->json(['ok' => true, 'plan' => $res['plan'], 'demo' => $res['demo'], 'cached' => $res['cached']]);
    }

    public function lessonPlanSave(int $id): void
    {
        $this->guard('topic', $id);
        $body = (string)($_POST['plan'] ?? '');
        if (mb_strlen($body) > LessonPlan::MAX_LEN) $this->withErrors(['plan' => 'The plan is too long (max ' . LessonPlan::MAX_LEN . ' characters).'], $_POST, "/teacher/topics/$id#lesson-plan");
        LessonPlan::save($id, (int)Auth::id(), $body, (int)($_POST['minutes'] ?? 40), (string)($_POST['lang'] ?? 'en'), ($_POST['source'] ?? '') === 'ai' ? 'ai' : 'manual');
        flash('success', trim($body) === '' ? 'Lesson plan removed.' : 'Lesson plan saved. Only teachers of this course can see it.');
        $this->redirect("/teacher/topics/$id#lesson-plan");
    }

    public function updateTopic(int $id): void
    {
        $c = $this->guard('topic', $id);
        $t = Explore::topic($id);
        if ($e = $this->validateTopic($_POST)) $this->withErrors($e, $_POST, "/teacher/topics/$id");
        Explore::saveTopic($id, (int)$t['subject_id'], $_POST, ExploreTemplates::cleanMeta(ExploreTemplates::get($c['template']), $_POST['meta'] ?? []));
        flash('success', 'Topic saved.');
        $this->redirect("/teacher/topics/$id");
    }

    public function deleteTopic(int $id): void
    {
        $this->guard('topic', $id);
        $t = Explore::topic($id);
        Explore::delete('topic', $id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Topic deleted.']);
        flash('success', 'Topic deleted.');
        $this->redirect('/teacher/subjects/' . (int)$t['subject_id']);
    }

    private function validateTopic(array $d): array
    {
        $v = new Validator($d);
        $v->required('title', 'Topic name')->max('title', 150, 'Topic name')->max('summary', 500, 'Summary');
        return $v->errors;
    }

    // ---------- materials ----------
    public function storeMaterial(int $topicId): void
    {
        $c = $this->guard('topic', $topicId);
        if ($e = $this->validateMaterial($_POST, ExploreTemplates::get($c['template']))) {
            $this->withErrors($e, $_POST, "/teacher/topics/$topicId#add-material");
        }
        Explore::saveMaterial(null, $topicId, Auth::id(), $_POST);
        flash('success', 'Material added.');
        $this->redirect("/teacher/topics/$topicId#materials");
    }

    public function editMaterial(int $id): void
    {
        $c = $this->guard('material', $id);
        $m = Explore::material($id);
        $this->view('courses/material_form', [
            'title' => 'Edit material',
            'c' => $c, 'm' => $m,
            't' => Explore::topic((int)$m['topic_id']),
            'tpl' => ExploreTemplates::get($c['template']),
            'errors' => $this->errors(),
        ]);
    }

    public function updateMaterial(int $id): void
    {
        $c = $this->guard('material', $id);
        $m = Explore::material($id);
        if ($e = $this->validateMaterial($_POST, ExploreTemplates::get($c['template']))) {
            $this->withErrors($e, $_POST, "/teacher/materials/$id/edit");
        }
        Explore::saveMaterial($id, (int)$m['topic_id'], Auth::id(), $_POST);
        flash('success', 'Material saved.');
        $this->redirect('/teacher/topics/' . (int)$m['topic_id'] . '#materials');
    }

    public function deleteMaterial(int $id): void
    {
        $this->guard('material', $id);
        $m = Explore::material($id);
        Explore::delete('material', $id);
        if ($this->isAjax()) $this->json(['ok' => true, 'message' => 'Material deleted.']);
        $this->redirect('/teacher/topics/' . (int)$m['topic_id'] . '#materials');
    }

    private function validateMaterial(array $d, array $tpl): array
    {
        $v = new Validator($d);
        $v->required('title', 'Title')->max('title', 200, 'Title')->max('body', 60000, 'Content')
          ->max('url', 255, 'Link')->max('language', 30, 'Language');
        $errors = $v->errors;
        if (!isset($tpl['material_types'][$d['type'] ?? ''])) $errors['type'] = 'Please choose a material type.';
        $url = trim($d['url'] ?? '');
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
            $errors['url'] = 'Link must start with http:// or https://';
        }
        if (trim($d['body'] ?? '') === '' && $url === '') $errors['body'] = 'Add some content or a link.';
        return $errors;
    }

    // ---------- show / hide (fetch) ----------
    private function toggle(string $kind, int $id): void
    {
        $c = $this->guard($kind, $id);
        $on = Explore::toggle($kind, $id);
        if ($this->isAjax()) $this->json(['ok' => true, 'published' => $on, 'message' => $on ? 'Visible to students.' : 'Hidden from students.']);
        flash('success', $on ? 'Visible to students.' : 'Hidden from students.');
        $this->redirect('/teacher/courses/' . (int)$c['id']);
    }

    public function toggleSubject(int $id): void { $this->toggle('subject', $id); }
    public function toggleTopic(int $id): void { $this->toggle('topic', $id); }
    public function toggleMaterial(int $id): void { $this->toggle('material', $id); }
}
