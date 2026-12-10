<?php
// ---------- Public + shared (any logged-in role) ----------
$router->get('/', [HomeController::class, 'index']);
$router->get('/dashboard', [HomeController::class, 'dashboard']);   // forwards to the user's own portal

// Auth (?as=student|teacher picks the portal)
$router->get('/signup', [AuthController::class, 'signupForm']);
$router->post('/signup', [AuthController::class, 'signup']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/auth/google', [AuthController::class, 'google']);
$router->get('/auth/google/callback', [AuthController::class, 'googleCallback']);
$router->get('/signup/google', [AuthController::class, 'googleFinishForm']);
$router->post('/signup/google', [AuthController::class, 'googleFinish']);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
$router->get('/reset-password/{token}', [AuthController::class, 'resetForm']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset']);

// Profile
$router->get('/profile', [ProfileController::class, 'show']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->post('/profile/password', [ProfileController::class, 'changePassword']);
$router->post('/profile/ai-consent', [ProfileController::class, 'aiConsent']);
$router->post('/profile/guardian-contact', [ProfileController::class, 'guardianContact']);
$router->get('/privacy', [HomeController::class, 'privacy']);
$router->post('/api/theme', [ProfileController::class, 'toggleTheme']);
$router->post('/profile/mcp-tokens', [ProfileController::class, 'createMcpToken']);
$router->post('/profile/mcp-tokens/{id}/revoke', [ProfileController::class, 'revokeMcpToken']);

// MCP server: teachers' own AI assistants call this with a personal bearer token (no session, no CSRF)
$router->get('/mcp', [McpController::class, 'get']);
$router->post('/mcp', [McpController::class, 'handle']);
// connector link for claude.ai / Claude apps, which take only a URL: the token is the last part of the path
$router->get('/mcp/k/{mcpkey}', [McpController::class, 'get']);
$router->post('/mcp/k/{mcpkey}', [McpController::class, 'handle']);

// Resource library (read by everyone; managed from the teacher portal)
$router->get('/resources', [ResourceController::class, 'index']);
$router->get('/resources/{id}', [ResourceController::class, 'show']);

// AI tutor
$router->get('/ai', [AiController::class, 'index']);
$router->post('/api/ai/explain', [AiController::class, 'explain']);
$router->post('/api/ai/practice', [AiController::class, 'practice']);
$router->post('/api/ai/summarize', [AiController::class, 'summarize']);

// Study groups (students and teachers)
$router->get('/groups', [GroupController::class, 'index']);
$router->get('/groups/create', [GroupController::class, 'create']);
$router->post('/groups', [GroupController::class, 'store']);
$router->get('/groups/{id}', [GroupController::class, 'show']);
$router->post('/groups/{id}/join', [GroupController::class, 'join']);
$router->post('/groups/{id}/delete', [GroupController::class, 'delete']);
$router->post('/groups/{id}/members', [GroupController::class, 'addMember']);
$router->post('/groups/{id}/requests/{mid}/approve', [GroupController::class, 'approve']);
$router->post('/groups/{id}/requests/{mid}/reject', [GroupController::class, 'reject']);
$router->get('/api/groups/{id}/messages', [GroupController::class, 'messages']);
$router->post('/api/groups/{id}/messages', [GroupController::class, 'postMessage']);

// Courses & subject exploration (access is checked per course: owner teacher, admin, or enrolled student)
$router->get('/courses/{id}', [CourseController::class, 'show']);
$router->get('/courses/{id}/placement', [CourseController::class, 'placement']);
$router->post('/courses/{id}/placement', [CourseController::class, 'placementSubmit']);
$router->get('/explore/{id}', [ExploreController::class, 'subject']);
$router->get('/explore/{id}/topics/{tid}', [ExploreController::class, 'topic']);
$router->post('/api/explore/topics/{id}/progress', [ExploreController::class, 'progress']);
$router->post('/api/explore/topics/{id}/checkpoint', [ExploreController::class, 'checkpoint']);
$router->post('/explore/topics/{id}/comments', [ExploreController::class, 'comment']);
$router->post('/explore/comments/{id}/delete', [ExploreController::class, 'deleteComment']);

// Assignments: students view and submit; files only via the permission-checked download route
$router->get('/assignments/{id}', [AssignmentController::class, 'show']);
$router->post('/assignments/{id}/submit', [AssignmentController::class, 'submit']);
$router->post('/assignments/{id}/review-request', [AssignmentController::class, 'requestReview']);
$router->get('/submissions/{id}/file', [AssignmentController::class, 'download']);

// ---------- Student portal ----------
$router->get('/student', [StudentController::class, 'dashboard']);
$router->get('/student/quiz', [QuizController::class, 'index']);
$router->get('/student/review', [StudentController::class, 'review']);
$router->post('/student/review', [StudentController::class, 'reviewSubmit']);
$router->get('/student/quiz/start', [QuizController::class, 'start']);
$router->post('/student/quiz/submit', [QuizController::class, 'submit']);
$router->get('/student/quiz/result/{id}', [QuizController::class, 'result']);
$router->get('/student/quiz/history', [QuizController::class, 'history']);
$router->get('/student/quiz/export.csv', [QuizController::class, 'exportCsv']);
$router->get('/api/progress', [QuizController::class, 'progressApi']);
$router->get('/student/courses', [CourseController::class, 'studentIndex']);
$router->post('/student/courses/join', [CourseController::class, 'join']);
$router->post('/student/courses/{id}/leave', [CourseController::class, 'leave']);

// ---------- Teacher portal ----------
$router->get('/teacher', [TeacherController::class, 'dashboard']);
$router->get('/teacher/drafts', [TeacherController::class, 'drafts']);
$router->get('/teacher/resources', [TeacherController::class, 'resources']);
$router->get('/teacher/resources/create', [ResourceController::class, 'create']);
$router->post('/teacher/resources', [ResourceController::class, 'store']);
$router->get('/teacher/resources/{id}/edit', [ResourceController::class, 'edit']);
$router->post('/teacher/resources/{id}/update', [ResourceController::class, 'update']);
$router->post('/teacher/resources/{id}/delete', [ResourceController::class, 'delete']);
$router->get('/teacher/questions', [QuestionController::class, 'index']);
$router->post('/teacher/questions', [QuestionController::class, 'store']);
$router->post('/teacher/questions/{id}/delete', [QuestionController::class, 'delete']);

// Teacher: courses -> subjects -> topics -> materials
$router->get('/teacher/courses', [CourseController::class, 'index']);
$router->get('/teacher/courses/create', [CourseController::class, 'create']);
$router->post('/teacher/courses', [CourseController::class, 'store']);
$router->get('/teacher/courses/{id}', [CourseController::class, 'manage']);
$router->get('/teacher/courses/{id}/edit', [CourseController::class, 'edit']);
$router->post('/teacher/courses/{id}/update', [CourseController::class, 'update']);
$router->post('/teacher/courses/{id}/delete', [CourseController::class, 'delete']);
$router->post('/teacher/courses/{id}/join-code', [CourseController::class, 'newCode']);
$router->post('/teacher/courses/{id}/students', [CourseController::class, 'addStudent']);
$router->post('/teacher/courses/{id}/students/{uid}/remove', [CourseController::class, 'removeStudent']);
$router->post('/teacher/courses/{id}/subjects', [CourseController::class, 'storeSubject']);
$router->get('/teacher/courses/{id}/insights', [CourseController::class, 'insights']);
$router->get('/teacher/courses/{id}/insights.csv', [CourseController::class, 'insightsCsv']);
$router->post('/teacher/courses/{id}/followups', [CourseController::class, 'logFollowup']);
$router->post('/teacher/courses/{id}/followups/{fid}/close', [CourseController::class, 'closeFollowup']);
$router->get('/teacher/courses/{id}/assignments', [AssignmentController::class, 'index']);
$router->post('/teacher/courses/{id}/assignments', [AssignmentController::class, 'store']);
$router->get('/teacher/assignments/{id}', [AssignmentController::class, 'submissions']);
$router->get('/teacher/assignments/{id}/edit', [AssignmentController::class, 'edit']);
$router->post('/teacher/assignments/{id}/update', [AssignmentController::class, 'update']);
$router->post('/teacher/assignments/{id}/delete', [AssignmentController::class, 'delete']);
$router->post('/teacher/assignments/{id}/toggle', [AssignmentController::class, 'toggle']);
$router->get('/teacher/submissions/{id}', [AssignmentController::class, 'gradeForm']);
$router->post('/teacher/submissions/{id}/grade', [AssignmentController::class, 'grade']);
$router->post('/teacher/submissions/{id}/ai-recheck', [AssignmentController::class, 'aiRecheck']);
$router->post('/api/teacher/submissions/{id}/ai-feedback', [AssignmentController::class, 'aiFeedback']);
$router->get('/teacher/subjects/{id}', [CourseContentController::class, 'subject']);
$router->post('/teacher/subjects/{id}/update', [CourseContentController::class, 'updateSubject']);
$router->post('/teacher/subjects/{id}/delete', [CourseContentController::class, 'deleteSubject']);
$router->post('/teacher/subjects/{id}/toggle', [CourseContentController::class, 'toggleSubject']);
$router->post('/teacher/subjects/{id}/topics', [CourseContentController::class, 'storeTopic']);
$router->get('/teacher/topics/{id}', [CourseContentController::class, 'topic']);
$router->post('/teacher/topics/{id}/update', [CourseContentController::class, 'updateTopic']);
$router->post('/teacher/topics/{id}/delete', [CourseContentController::class, 'deleteTopic']);
$router->post('/teacher/topics/{id}/toggle', [CourseContentController::class, 'toggleTopic']);
$router->post('/teacher/topics/{id}/materials', [CourseContentController::class, 'storeMaterial']);
$router->post('/api/teacher/topics/{id}/lesson-plan/draft', [CourseContentController::class, 'lessonPlanDraft']);
$router->post('/teacher/topics/{id}/lesson-plan', [CourseContentController::class, 'lessonPlanSave']);
$router->get('/teacher/materials/{id}/edit', [CourseContentController::class, 'editMaterial']);
$router->post('/teacher/materials/{id}/update', [CourseContentController::class, 'updateMaterial']);
$router->post('/teacher/materials/{id}/delete', [CourseContentController::class, 'deleteMaterial']);
$router->post('/teacher/materials/{id}/toggle', [CourseContentController::class, 'toggleMaterial']);

// Teacher: AI question generator (drafts are reviewed before anything is saved)
$router->post('/api/teacher/topics/{id}/questions/generate', [AiQuestionController::class, 'generateForTopic']);
$router->post('/teacher/topics/{id}/questions', [AiQuestionController::class, 'saveForTopic']);
$router->post('/teacher/topic-questions/{id}/delete', [AiQuestionController::class, 'deleteTopicQuestion']);
$router->post('/teacher/topics/{id}/questions/publish', [AiQuestionController::class, 'publishTopicDrafts']);
$router->post('/api/teacher/questions/generate', [AiQuestionController::class, 'generateForBank']);
$router->post('/teacher/questions/bulk', [AiQuestionController::class, 'saveToBank']);

// ---------- Admin portal (controls both portals) ----------
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users', [AdminController::class, 'createUser']);
$router->post('/admin/users/{id}/role', [AdminController::class, 'setRole']);
$router->post('/admin/users/{id}/status', [AdminController::class, 'setStatus']);
$router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/users.csv', [AdminController::class, 'exportUsers']);
$router->get('/admin/disciplines', [DisciplineController::class, 'index']);
$router->post('/admin/disciplines', [DisciplineController::class, 'store']);
$router->post('/admin/disciplines/{id}/update', [DisciplineController::class, 'update']);
$router->post('/admin/disciplines/{id}/delete', [DisciplineController::class, 'delete']);
