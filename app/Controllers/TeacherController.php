<?php
/** Teacher portal home and "my resources". Question bank: QuestionController, resource editing: ResourceController. */
class TeacherController extends Controller
{
    /** A teacher sees stats for their own content; an admin viewing the portal sees everyone's. */
    private function scope(): ?int
    {
        return Auth::hasRole('admin') ? null : Auth::id();
    }

    public function dashboard(): void
    {
        $this->requirePortal('teacher');
        $scope = $this->scope();
        $uid = Auth::id();
        $this->view('teacher/dashboard', [
            'title' => 'Teacher dashboard',
            'counts' => [
                'resources' => Resource::count('', 0, $scope ?? 0),
                'questions' => (int)($scope === null
                    ? Database::value('SELECT COUNT(*) FROM questions')
                    : Database::value('SELECT COUNT(*) FROM questions WHERE created_by = ?', [$scope])),
            ],
            'summary' => Quiz::teacherSummary($scope),
            'topics' => Quiz::teacherTopicStats($scope),
            'hardest' => Quiz::hardestQuestions($scope),
            'recentResources' => Resource::search('', 0, 5, 0, $scope ?? 0),
            'groups' => Group::mine($uid),
            'courses' => array_map(fn($c) => $c + ['attention' => (int)$c['student_count'] ? Insights::flaggedCount((int)$c['id']) : 0, 'to_grade' => Assignment::toGradeCount((int)$c['id'])],
                                   array_slice(Course::forTeacher($scope), 0, 6)),
            'setup' => Course::setupCounts($scope),
            'isAdminView' => $scope === null,
            'draftCount' => Draft::count(Draft::forTeacher((int)$uid)),
            'useExplore' => true,
        ]);
    }

    /** AI drafts inbox: everything an AI assistant (or the teacher) left hidden for review. */
    public function drafts(): void
    {
        $this->requirePortal('teacher');
        $this->view('teacher/drafts', ['title' => 'AI drafts', 'drafts' => Draft::forTeacher((int)Auth::id())]);
    }

    public function resources(): void
    {
        $this->requirePortal('teacher');
        $q = trim($_GET['q'] ?? '');
        $scope = $this->scope() ?? 0;
        $pager = paginate(Resource::count($q, 0, $scope));
        $this->view('teacher/resources', [
            'title' => 'My resources',
            'items' => Resource::search($q, 0, $pager['perPage'], $pager['offset'], $scope),
            'pager' => $pager,
            'q' => $q,
        ]);
    }
}
