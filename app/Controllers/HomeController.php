<?php
class HomeController extends Controller
{
    public function index(): void
    {
        // real numbers from the database, chosen so a fresh install never shows "0"
        $stats = [
            'departments' => (int)Database::value('SELECT COUNT(*) FROM disciplines'),
        ];
        $this->view('home', ['title' => 'Learn at your level', 'shell' => 'landing', 'stats' => $stats]);
    }

    public function privacy(): void
    {
        $this->view('privacy', ['title' => 'Privacy notice', 'shell' => Auth::check() ? 'app' : 'landing']);
    }

    /** Old /dashboard link: send each user to their own portal. */
    public function dashboard(): void
    {
        $this->requireLogin();
        $this->redirect(portal_home(Auth::user()));
    }
}
