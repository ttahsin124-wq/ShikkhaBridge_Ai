<?php
/**
 * Registry of exploration interfaces. A discipline row stores a template key; everything that differs
 * between academic domains (material types, extra topic fields, views, look) is described here.
 *
 * To add a new kind of interface:
 *   1. add an entry below (copy 'general' and change what you need),
 *   2. optionally add views/explore/<key>/subject.php and topic.php (otherwise the 'views' entry can
 *      point at another template's views, e.g. 'general/topic'),
 *   3. optionally add a .xp-<key> theme block in public/assets/css/explore.css.
 * New disciplines that reuse an existing template need no code at all: Admin > Disciplines.
 */
class ExploreTemplates
{
    public const FALLBACK = 'general';

    /**
     * material_types: type key => [label, plural label, icon]
     * topic_fields:   extra per-topic fields stored in course_topics.meta (JSON)
     *                 [key, label, kind (text|textarea|select), hint, options (for select)]
     * sections:       how a topic page groups material types: [section label, [types...]]
     */
    private static function all(): array
    {
        return [
            'algorithm' => [
                'label' => 'Programming & algorithms lab',
                'tagline' => 'Visualise, read, code and practise, topic by topic.',
                'views' => ['subject' => 'algorithm/subject', 'topic' => 'algorithm/topic'],
                'topic_word' => 'Topic',
                'material_types' => [
                    'tutorial' => ['Explanation', 'Explanations', 'book'],
                    'article' => ['Article', 'Articles', 'layers'],
                    'code' => ['Code example', 'Code examples', 'code'],
                    'problem' => ['Practice problem', 'Practice problems', 'target'],
                    'video' => ['Video', 'Videos', 'play'],
                    'link' => ['Resource link', 'Resources', 'globe'],
                ],
                'topic_fields' => [
                    ['time_best', 'Time (best)', 'text', 'e.g. O(n)'],
                    ['time_avg', 'Time (average)', 'text', 'e.g. O(n log n)'],
                    ['time_worst', 'Time (worst)', 'text', 'e.g. O(n²)'],
                    ['space', 'Space', 'text', 'e.g. O(1)'],
                    ['tags', 'Tags', 'text', 'Comma separated, e.g. sorting, in-place, stable'],
                    ['visualizer', 'Interactive visualizer', 'select', 'Shown above the explanation', [
                        '' => 'None',
                        'bubble-sort' => 'Bubble sort',
                        'selection-sort' => 'Selection sort',
                        'insertion-sort' => 'Insertion sort',
                        'linear-search' => 'Linear search',
                        'binary-search' => 'Binary search',
                        'stack' => 'Stack (push / pop)',
                        'queue' => 'Queue (enqueue / dequeue)',
                        'bfs' => 'Breadth-first search (graph)',
                        'dfs' => 'Depth-first search (graph)',
                    ]],
                    ['graph', 'Graph for BFS / DFS', 'graph', 'Draw the graph students will explore. Leave empty to use a sample graph.'],
                ],
                'sections' => [
                    ['Explanation', ['tutorial', 'article']],
                    ['Code', ['code']],
                    ['Practice', ['problem']],
                    ['Resources', ['video', 'link']],
                ],
            ],

            'medical' => [
                'label' => 'Clinical knowledge & research',
                'tagline' => 'Clinical reference, cases, research and updates by specialty.',
                'views' => ['subject' => 'medical/subject', 'topic' => 'medical/topic'],
                'topic_word' => 'Specialty topic',
                'material_types' => [
                    'reference' => ['Clinical reference', 'Clinical reference', 'book'],
                    'lesson' => ['Learning material', 'Learning materials', 'cap'],
                    'case' => ['Case study', 'Case studies', 'user'],
                    'research' => ['Research', 'Articles & research', 'layers'],
                    'update' => ['Healthcare update', 'Updates', 'zap'],
                    'link' => ['External resource', 'External resources', 'globe'],
                ],
                'topic_fields' => [
                    ['specialty', 'Specialty', 'text', 'e.g. Cardiology'],
                    ['system', 'Body system', 'text', 'e.g. Cardiovascular'],
                    ['key_points', 'Key points', 'textarea', 'One point per line, shown as a summary box'],
                    ['visualizer', 'Interactive visuals', 'checks', 'Tick one or more; each is shown above the key points', [
                        'pk' => 'How long a drug stays in the body (pharmacokinetics)',
                        'dose-response' => 'Dose-response curve (agonist / antagonist)',
                        'adme' => 'Journey of a drug through the body (ADME, step by step)',
                        'body-map' => 'Body map: which drugs act on each organ, and how',
                    ]],
                    ['pk_drug', 'Drug for the pharmacokinetics visual', 'select', 'Starting values; students can change them with sliders', [
                        '' => 'A typical drug',
                        'paracetamol' => 'Paracetamol',
                        'amoxicillin' => 'Amoxicillin',
                        'theophylline' => 'Theophylline (narrow range)',
                    ]],
                ],
                'sections' => [
                    ['Clinical reference', ['reference', 'lesson']],
                    ['Case studies', ['case']],
                    ['Articles & research', ['research', 'update']],
                    ['External resources', ['link']],
                ],
            ],

            'business' => [
                'label' => 'Business & management studio',
                'tagline' => 'Cases, frameworks and exercises, organised as modules.',
                'views' => ['subject' => 'business/subject', 'topic' => 'general/topic'],
                'topic_word' => 'Module',
                'material_types' => [
                    'case' => ['Business case', 'Business cases', 'chart'],
                    'framework' => ['Framework', 'Frameworks', 'layers'],
                    'article' => ['Reading', 'Readings', 'book'],
                    'exercise' => ['Exercise', 'Exercises', 'target'],
                    'video' => ['Video', 'Videos', 'play'],
                    'link' => ['Resource link', 'Resources', 'globe'],
                ],
                'topic_fields' => [
                    ['area', 'Functional area', 'text', 'e.g. Marketing, Finance, Operations'],
                    ['key_points', 'Key concepts', 'textarea', 'One concept per line'],
                    ['visualizer', 'Interactive visuals', 'checks', 'Tick one or more; each is shown above the key concepts', [
                        'break-even' => 'Break-even chart (fixed costs, price, variable cost)',
                        'supply-demand' => 'Supply and demand (shifts, price ceiling and floor)',
                    ]],
                ],
                'sections' => [
                    ['Cases', ['case']],
                    ['Frameworks & readings', ['framework', 'article']],
                    ['Exercises', ['exercise']],
                    ['Resources', ['video', 'link']],
                ],
            ],

            'general' => [
                'label' => 'General learning space',
                'tagline' => 'Lessons, readings and exercises, topic by topic.',
                'views' => ['subject' => 'general/subject', 'topic' => 'general/topic'],
                'topic_word' => 'Topic',
                'material_types' => [
                    'lesson' => ['Lesson', 'Lessons', 'book'],
                    'article' => ['Reading', 'Readings', 'layers'],
                    'exercise' => ['Exercise', 'Exercises', 'target'],
                    'video' => ['Video', 'Videos', 'play'],
                    'link' => ['Resource link', 'Resources', 'globe'],
                ],
                'topic_fields' => [
                    ['tags', 'Tags', 'text', 'Comma separated'],
                    ['key_points', 'Key points', 'textarea', 'One point per line'],
                    ['visualizer', 'Interactive visuals', 'checks', 'Tick one or more; each is shown above the key points', [
                        'circuit' => "Ohm's law circuit (one resistor, series, parallel)",
                    ]],
                ],
                'sections' => [
                    ['Lessons & readings', ['lesson', 'article']],
                    ['Exercises', ['exercise']],
                    ['Resources', ['video', 'link']],
                ],
            ],
        ];
    }

    public static function keys(): array { return array_keys(self::all()); }

    /** Template config with its key; unknown keys fall back to the general template. */
    public static function get(?string $key): array
    {
        $all = self::all();
        $key = isset($all[$key]) ? $key : self::FALLBACK;
        return ['key' => $key] + $all[$key];
    }

    public static function options(): array
    {
        return array_map(fn($t) => $t['label'], self::all());
    }

    /** View file for a page ('subject' | 'topic'), falling back to the general view when missing. */
    public static function view(array $tpl, string $page): string
    {
        $v = $tpl['views'][$page] ?? '';
        return ($v !== '' && is_file(APP_ROOT . "/views/explore/$v.php")) ? "explore/$v" : "explore/general/$page";
    }

    public static function typeLabel(array $tpl, string $type, bool $plural = false): string
    {
        $t = $tpl['material_types'][$type] ?? null;
        return $t ? $t[$plural ? 1 : 0] : ucfirst($type);
    }

    public static function typeIcon(array $tpl, string $type): string
    {
        return $tpl['material_types'][$type][2] ?? 'book';
    }

    public const GRAPH_W = 600;
    public const GRAPH_H = 360;

    /**
     * Teacher-drawn graph from the editor (JSON), rebuilt from scratch so only safe, valid data is stored:
     * {"nodes":[{"id":"A","x":100,"y":80}], "edges":[["A","B"]], "directed":false, "start":"A"}
     * Max 30 nodes / 80 edges, ids of 1-3 letters or digits, no self-loops or duplicate edges.
     */
    public static function cleanGraph(string $json): ?array
    {
        $g = json_decode($json, true);
        if (!is_array($g) || empty($g['nodes']) || !is_array($g['nodes'])) return null;
        $nodes = [];
        foreach (array_slice($g['nodes'], 0, 30) as $n) {
            $id = is_array($n) ? (string)($n['id'] ?? '') : '';
            if (!preg_match('/^[A-Za-z0-9]{1,3}$/', $id) || isset($nodes[$id])) continue;
            $nodes[$id] = [
                'id' => $id,
                'x' => max(20, min(self::GRAPH_W - 20, (int)round((float)($n['x'] ?? 0)))),
                'y' => max(20, min(self::GRAPH_H - 20, (int)round((float)($n['y'] ?? 0)))),
            ];
        }
        if (!$nodes) return null;
        $directed = !empty($g['directed']);
        $edges = [];
        $seen = [];
        foreach (array_slice(is_array($g['edges'] ?? null) ? $g['edges'] : [], 0, 80) as $e) {
            if (!is_array($e) || count($e) < 2) continue;
            [$a, $b] = [(string)$e[0], (string)$e[1]];
            if ($a === $b || !isset($nodes[$a], $nodes[$b])) continue;
            $k = $directed ? "$a>$b" : implode('-', [min($a, $b), max($a, $b)]);
            if (isset($seen[$k])) continue;
            $seen[$k] = true;
            $edges[] = [$a, $b];
        }
        $start = (string)($g['start'] ?? '');
        return [
            'nodes' => array_values($nodes),
            'edges' => $edges,
            'directed' => $directed,
            'start' => isset($nodes[$start]) ? $start : array_key_first($nodes),
        ];
    }

    /** Keep only the meta keys this template knows about, trimmed and length-limited. */
    public static function cleanMeta(array $tpl, array $input): array
    {
        $out = [];
        foreach ($tpl['topic_fields'] as $f) {
            [$key, , $kind] = $f;
            if ($kind === 'checks') {
                // stored as "a,b" so older single-value topics still read the same
                $picked = array_intersect(array_keys($f[4]), (array)($input[$key] ?? []));
                if ($picked) $out[$key] = implode(',', $picked);
                continue;
            }
            $v = trim((string)($input[$key] ?? ''));
            if ($kind === 'graph') {
                $g = self::cleanGraph($v);
                if ($g !== null) $out[$key] = $g;
                continue;
            }
            if ($kind === 'select' && !array_key_exists($v, $f[4] ?? [])) $v = '';
            if ($v !== '') $out[$key] = mb_substr($v, 0, $kind === 'textarea' ? 2000 : 120);
        }
        return $out;
    }
}
