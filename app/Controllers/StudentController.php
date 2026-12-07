<?php
/** Student portal home. Quizzes live in QuizController under /student/quiz. */
class StudentController extends Controller
{
    public function dashboard(): void
    {
        $this->requirePortal('student');
        $uid = Auth::id();
        $weak = Quiz::weakTopics($uid);
        $subjectIds = array_values(array_unique(array_column($weak, 'subject_id')));
        $this->view('student/dashboard', [
            'title' => 'Student dashboard',
            'useChart' => true,
            'weak' => $weak,
            'recommended' => Resource::forSubjects($subjectIds),
            'recent' => Quiz::attempts($uid, 5, 0),
            'groups' => Group::mine($uid),
            'progress' => Quiz::progress($uid),
            'courses' => Course::forStudent($uid),
            'next' => Course::nextTopicFor($uid),
            'dueSoon' => Assignment::dueSoonFor($uid),
            'reviewDue' => Review::dueCount($uid),
            'useExplore' => true,
        ]);
    }

    /** Spaced review: up to 10 due questions from "Check yourself" topics the student missed. */
    public function review(): void
    {
        $this->requirePortal('student');
        $this->view('student/review', ['title' => "Today's review", 'questions' => Review::due(Auth::id()), 'results' => null, 'left' => 0]);
    }

    public function reviewSubmit(): void
    {
        $this->requirePortal('student');
        $answers = $_POST['answers'] ?? [];
        $results = Review::answer(Auth::id(), is_array($answers) ? $answers : []);
        $this->view('student/review', ['title' => "Today's review", 'questions' => [], 'results' => $results, 'left' => Review::dueCount(Auth::id())]);
    }
}
