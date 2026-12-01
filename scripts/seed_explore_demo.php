<?php
// Demo content for the subject exploration system: one CSE (algorithm lab), one Medical and one Business course.
// Usage (from the project folder):  php scripts/seed_explore_demo.php teacher@example.com
// The courses belong to that teacher. Delete them any time from Teacher > Courses.
if (PHP_SAPI !== 'cli') { exit('Run this from the command line.'); }
require __DIR__ . '/../app/bootstrap.php';

$email = $argv[1] ?? '';
$teacher = $email ? User::findByEmail($email) : null;
if (!$teacher || !in_array($teacher['role'], ['teacher', 'admin'], true)) {
    exit("Usage: php scripts/seed_explore_demo.php teacher@example.com   (must be an existing teacher or admin)\n");
}
$tid = (int)$teacher['id'];
$disc = fn(string $short) => (int)Database::value('SELECT id FROM disciplines WHERE short_name = ?', [$short]);
if (!$disc('CSE') || !$disc('MED') || !$disc('BBA')) exit("Run sql/migrate_explore.sql first (disciplines are missing).\n");

function topic(int $subjectId, string $title, string $summary, string $diff, array $meta, array $materials, int $uid): void
{
    $id = Explore::saveTopic(null, $subjectId, ['title' => $title, 'summary' => $summary, 'difficulty' => $diff, 'is_published' => 1], $meta);
    foreach ($materials as $i => $m) {
        Explore::saveMaterial(null, $id, $uid, $m + ['is_published' => 1, 'sort_order' => $i]);
    }
}

// ---------------- CSE: Data Structures & Algorithms ----------------
$cid = Course::create($tid, ['discipline_id' => $disc('CSE'), 'title' => 'Data Structures & Algorithms', 'code' => 'CSE-221',
    'description' => 'Core data structures and algorithms with step-by-step visualisations, code and practice problems.', 'is_published' => 1]);
$sid = Explore::createSubject($cid, 'Sorting & Searching', 'Classic sorting and searching algorithms, visualised step by step.', true);

topic($sid, 'Bubble Sort', 'Repeatedly swap neighbouring items that are out of order until the list is sorted.', 'beginner',
    ['time_best' => 'O(n)', 'time_avg' => 'O(n²)', 'time_worst' => 'O(n²)', 'space' => 'O(1)', 'tags' => 'sorting, in-place, stable', 'visualizer' => 'bubble-sort'], [
    ['type' => 'tutorial', 'title' => 'How bubble sort works', 'body' => "## Idea\nWalk through the array and compare each pair of **neighbours**. If they are in the wrong order, swap them. After the first pass the largest value has \"bubbled\" to the end.\n\n## Steps\n- Repeat passes over the unsorted part\n- Each pass places one more item in its final position\n- Stop early when a pass makes no swaps\n\n## When to use it\nAlmost never in production, but it is the clearest way to understand `swap`, passes and the cost of nested loops."],
    ['type' => 'code', 'title' => 'Bubble sort with early exit', 'language' => 'python', 'body' => "def bubble_sort(a):\n    n = len(a)\n    for i in range(n - 1):\n        swapped = False\n        for j in range(n - 1 - i):\n            if a[j] > a[j + 1]:\n                a[j], a[j + 1] = a[j + 1], a[j]\n                swapped = True\n        if not swapped:\n            break\n    return a"],
    ['type' => 'code', 'title' => 'Bubble sort in C++', 'language' => 'cpp', 'body' => "void bubbleSort(vector<int>& a) {\n    for (size_t i = 0; i + 1 < a.size(); i++) {\n        bool swapped = false;\n        for (size_t j = 0; j + 1 < a.size() - i; j++)\n            if (a[j] > a[j + 1]) { swap(a[j], a[j + 1]); swapped = true; }\n        if (!swapped) break;\n    }\n}"],
    ['type' => 'problem', 'title' => 'Count the swaps', 'difficulty' => 'easy', 'body' => "Given an array, print how many swaps bubble sort performs to sort it.\n\nHint: the answer equals the number of **inversions**."],
    ['type' => 'problem', 'title' => 'Sort Colors (Dutch flag)', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/sort-colors/', 'body' => 'Sort an array of 0s, 1s and 2s in one pass without a library sort.'],
    ['type' => 'link', 'title' => 'Sorting algorithms compared', 'url' => 'https://en.wikipedia.org/wiki/Sorting_algorithm'],
], $tid);

topic($sid, 'Insertion Sort', 'Build the sorted list one item at a time by inserting each item into its place.', 'beginner',
    ['time_best' => 'O(n)', 'time_avg' => 'O(n²)', 'time_worst' => 'O(n²)', 'space' => 'O(1)', 'tags' => 'sorting, in-place, stable, online', 'visualizer' => 'insertion-sort'], [
    ['type' => 'tutorial', 'title' => 'Like sorting playing cards', 'body' => "Keep the left part sorted. Take the next item and shift larger items right until its place opens up.\n\nIt is **fast on nearly sorted data**, which is why real libraries use it for small slices."],
    ['type' => 'code', 'title' => 'Insertion sort', 'language' => 'python', 'body' => "def insertion_sort(a):\n    for i in range(1, len(a)):\n        key, j = a[i], i - 1\n        while j >= 0 and a[j] > key:\n            a[j + 1] = a[j]\n            j -= 1\n        a[j + 1] = key\n    return a"],
    ['type' => 'problem', 'title' => 'Insertion Sort List', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/insertion-sort-list/', 'body' => 'Apply insertion sort to a singly linked list.'],
], $tid);

topic($sid, 'Binary Search', 'Find a value in a sorted array by halving the search range each step.', 'intermediate',
    ['time_best' => 'O(1)', 'time_avg' => 'O(log n)', 'time_worst' => 'O(log n)', 'space' => 'O(1)', 'tags' => 'searching, divide-and-conquer', 'visualizer' => 'binary-search'], [
    ['type' => 'tutorial', 'title' => 'Halving the problem', 'body' => "Compare the target with the **middle** element:\n- equal: found it\n- target is bigger: search the right half\n- target is smaller: search the left half\n\nEach step halves the range, so 1,000,000 items need at most about 20 steps.\n\n## Common bug\n`mid = (lo + hi) / 2` can overflow in some languages. Use `lo + (hi - lo) / 2`."],
    ['type' => 'code', 'title' => 'Iterative binary search', 'language' => 'java', 'body' => "int binarySearch(int[] a, int target) {\n    int lo = 0, hi = a.length - 1;\n    while (lo <= hi) {\n        int mid = lo + (hi - lo) / 2;\n        if (a[mid] == target) return mid;\n        if (a[mid] < target) lo = mid + 1; else hi = mid - 1;\n    }\n    return -1;\n}"],
    ['type' => 'problem', 'title' => 'Binary Search', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/binary-search/'],
    ['type' => 'problem', 'title' => 'Search in Rotated Sorted Array', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/search-in-rotated-sorted-array/'],
    ['type' => 'problem', 'title' => 'Median of Two Sorted Arrays', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/median-of-two-sorted-arrays/'],
], $tid);

topic($sid, 'Linear Search', 'Check every item one by one until the target is found.', 'beginner',
    ['time_best' => 'O(1)', 'time_avg' => 'O(n)', 'time_worst' => 'O(n)', 'space' => 'O(1)', 'tags' => 'searching', 'visualizer' => 'linear-search'], [
    ['type' => 'tutorial', 'title' => 'The simplest search', 'body' => 'Works on any list, sorted or not. Use it for small lists or when the data is unsorted and searched only once.'],
], $tid);

$sid2 = Explore::createSubject($cid, 'Linear Data Structures', 'Stacks, queues and linked lists.', true);
topic($sid2, 'Stack', 'Last in, first out. Push and pop at the top.', 'beginner',
    ['time_avg' => 'O(1) push/pop', 'space' => 'O(n)', 'tags' => 'lifo, data-structure', 'visualizer' => 'stack'], [
    ['type' => 'tutorial', 'title' => 'Stacks in real programs', 'body' => "- Undo history in editors\n- The function **call stack**\n- Matching brackets in a compiler"],
    ['type' => 'code', 'title' => 'Balanced brackets with a stack', 'language' => 'python', 'body' => "def balanced(s):\n    pairs, stack = {')': '(', ']': '[', '}': '{'}, []\n    for ch in s:\n        if ch in '([{':\n            stack.append(ch)\n        elif ch in pairs:\n            if not stack or stack.pop() != pairs[ch]:\n                return False\n    return not stack"],
    ['type' => 'problem', 'title' => 'Valid Parentheses', 'difficulty' => 'easy', 'url' => 'https://leetcode.com/problems/valid-parentheses/'],
], $tid);
topic($sid2, 'Queue', 'First in, first out. Enqueue at the rear, dequeue from the front.', 'beginner',
    ['time_avg' => 'O(1) enqueue/dequeue', 'space' => 'O(n)', 'tags' => 'fifo, data-structure', 'visualizer' => 'queue'], [
    ['type' => 'tutorial', 'title' => 'Where queues appear', 'body' => "Printer jobs, request buffers and **breadth-first search** all process items in arrival order."],
    ['type' => 'video', 'title' => 'Queues explained', 'url' => 'https://www.youtube.com/results?search_query=queue+data+structure'],
], $tid);

$sid3 = Explore::createSubject($cid, 'Graph Algorithms', 'Traversals and shortest paths on graphs.', true);
// A teacher-drawn graph (same JSON the graph editor produces): a small campus map.
$campus = ['nodes' => [['id' => 'A', 'x' => 70, 'y' => 180], ['id' => 'B', 'x' => 190, 'y' => 70], ['id' => 'C', 'x' => 190, 'y' => 290],
    ['id' => 'D', 'x' => 320, 'y' => 60], ['id' => 'E', 'x' => 320, 'y' => 180], ['id' => 'F', 'x' => 320, 'y' => 300],
    ['id' => 'G', 'x' => 450, 'y' => 110], ['id' => 'H', 'x' => 450, 'y' => 260], ['id' => 'I', 'x' => 550, 'y' => 180]],
    'edges' => [['A', 'B'], ['A', 'C'], ['B', 'D'], ['B', 'E'], ['C', 'E'], ['C', 'F'], ['D', 'G'], ['E', 'G'], ['E', 'H'], ['F', 'H'], ['G', 'I'], ['H', 'I']],
    'directed' => false, 'start' => 'A'];
topic($sid3, 'Breadth-First Search (BFS)', 'Explore a graph level by level using a queue; finds shortest paths in unweighted graphs.', 'intermediate',
    ['time_avg' => 'O(V + E)', 'time_worst' => 'O(V + E)', 'space' => 'O(V)', 'tags' => 'graph, traversal, queue, shortest-path',
     'visualizer' => 'bfs', 'graph' => ExploreTemplates::cleanGraph(json_encode($campus))], [
    ['type' => 'tutorial', 'title' => 'Level by level', 'body' => "BFS visits the start node, then **all its neighbours**, then their neighbours, and so on. A **queue** keeps the order: the first node discovered is the first one expanded.\n\n## Why it finds shortest paths\nIn an unweighted graph every edge costs 1, so the first time BFS reaches a node is along a path with the fewest edges. The `d=` labels in the visualizer show these distances.\n\n## Mark when you enqueue\nMark a node visited **when it enters the queue**, not when it leaves; otherwise the same node can be queued many times."],
    ['type' => 'code', 'title' => 'BFS with distances', 'language' => 'python', 'body' => "from collections import deque\n\ndef bfs(graph, start):\n    dist = {start: 0}\n    queue = deque([start])\n    while queue:\n        u = queue.popleft()\n        for v in graph[u]:\n            if v not in dist:\n                dist[v] = dist[u] + 1\n                queue.append(v)\n    return dist"],
    ['type' => 'code', 'title' => 'BFS in C++', 'language' => 'cpp', 'body' => "vector<int> bfs(const vector<vector<int>>& adj, int s) {\n    vector<int> dist(adj.size(), -1);\n    queue<int> q; q.push(s); dist[s] = 0;\n    while (!q.empty()) {\n        int u = q.front(); q.pop();\n        for (int v : adj[u])\n            if (dist[v] == -1) { dist[v] = dist[u] + 1; q.push(v); }\n    }\n    return dist;\n}"],
    ['type' => 'problem', 'title' => 'Number of Islands', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/number-of-islands/'],
    ['type' => 'problem', 'title' => 'Rotting Oranges (multi-source BFS)', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/rotting-oranges/'],
    ['type' => 'problem', 'title' => 'Word Ladder', 'difficulty' => 'hard', 'url' => 'https://leetcode.com/problems/word-ladder/'],
], $tid);
topic($sid3, 'Depth-First Search (DFS)', 'Go as deep as possible along each branch before backtracking, using a stack.', 'intermediate',
    ['time_avg' => 'O(V + E)', 'time_worst' => 'O(V + E)', 'space' => 'O(V)', 'tags' => 'graph, traversal, stack, backtracking',
     'visualizer' => 'dfs', 'graph' => ExploreTemplates::cleanGraph(json_encode(['directed' => true] + $campus))], [
    ['type' => 'tutorial', 'title' => 'Deep first, then back', 'body' => "DFS follows one path until it gets stuck, then **backtracks**. It uses a stack: either the call stack (recursion) or an explicit one.\n\nUsed for cycle detection, topological sort, connected components and maze solving."],
    ['type' => 'code', 'title' => 'Recursive DFS', 'language' => 'python', 'body' => "def dfs(graph, u, visited=None):\n    visited = visited or set()\n    visited.add(u)\n    for v in graph[u]:\n        if v not in visited:\n            dfs(graph, v, visited)\n    return visited"],
    ['type' => 'problem', 'title' => 'Course Schedule (cycle detection)', 'difficulty' => 'medium', 'url' => 'https://leetcode.com/problems/course-schedule/'],
], $tid);

// ---------------- Medical: Cardiology ----------------
$mid = Course::create($tid, ['discipline_id' => $disc('MED'), 'title' => 'Internal Medicine I', 'code' => 'MED-301',
    'description' => 'Clinical reference, cases and current research across internal medicine specialties.', 'is_published' => 1]);
$ms = Explore::createSubject($mid, 'Cardiology', 'Diagnosis and management of common cardiovascular conditions.', true);
topic($ms, 'Hypertension', 'Persistently raised arterial blood pressure: diagnosis, staging and first-line treatment.', 'beginner',
    ['specialty' => 'Cardiology', 'system' => 'Cardiovascular', 'key_points' => "Confirm with repeated or ambulatory readings before diagnosing\nLifestyle change is first-line for every stage\nChoose drugs by age, ethnicity and comorbidities\nScreen for target-organ damage: kidney, eyes, heart"], [
    ['type' => 'reference', 'title' => 'Definition and staging', 'body' => "## Definition\nClinic blood pressure of **140/90 mmHg or higher**, confirmed with ambulatory or home monitoring.\n\n## Stages\n- Stage 1: 140/90 to 159/99 mmHg\n- Stage 2: 160/100 mmHg or higher\n- Severe: systolic 180 or diastolic 120 mmHg or higher\n\nAlways follow your local guideline; thresholds differ between countries."],
    ['type' => 'lesson', 'title' => 'Assessing a patient with high blood pressure', 'body' => "Take a focused history (symptoms, medicines, family history), examine for secondary causes, and order urine albumin, creatinine, electrolytes, lipids, HbA1c and an ECG."],
    ['type' => 'case', 'title' => 'A 52-year-old with headaches', 'body' => "## Presentation\nA 52-year-old office worker has had morning headaches for three weeks. BP 168/104 mmHg on two visits. BMI 31.\n\n## Questions\n- What further tests would you order?\n- Which stage is this?\n- What is your first-line plan?\n\n## Discussion\nStage 2 hypertension. Check for target-organ damage, start lifestyle advice and drug therapy together."],
    ['type' => 'research', 'title' => 'Intensive vs standard blood-pressure targets', 'body' => 'Large randomised trials have compared a systolic target below 120 mmHg with below 140 mmHg in high-risk adults. Read the trial summary and discuss the trade-off between fewer cardiovascular events and more adverse effects.', 'url' => 'https://www.nejm.org/'],
    ['type' => 'update', 'title' => 'Guideline update: home monitoring', 'body' => 'Recent guidelines put more weight on home blood-pressure monitoring for diagnosis and follow-up.'],
], $tid);
topic($ms, 'Acute Myocardial Infarction', 'Recognition and emergency management of STEMI and NSTEMI.', 'advanced',
    ['specialty' => 'Cardiology', 'system' => 'Cardiovascular', 'key_points' => "Time is muscle: get an ECG within 10 minutes\nSTEMI needs immediate reperfusion\nGive aspirin early unless contraindicated\nTroponin confirms myocardial injury"], [
    ['type' => 'reference', 'title' => 'Initial management', 'body' => "- ECG within 10 minutes of arrival\n- Aspirin 300 mg, pain relief, oxygen only if hypoxic\n- STEMI: primary PCI when available within the target time\n- NSTEMI: risk-stratify and plan angiography"],
    ['type' => 'case', 'title' => 'Crushing chest pain at night', 'body' => "A 64-year-old smoker has 40 minutes of central chest pain radiating to the left arm. ECG shows ST elevation in II, III and aVF.\n\n**Which territory is affected and what is the next step?**"],
], $tid);
topic($ms, 'Heart Failure', 'Chronic heart failure: classification, diagnosis and treatment pillars.', 'intermediate',
    ['specialty' => 'Cardiology', 'system' => 'Cardiovascular', 'key_points' => "Classify by ejection fraction\nNatriuretic peptides help rule it out\nFour drug pillars improve survival in HFrEF"], [
    ['type' => 'reference', 'title' => 'Classification by ejection fraction', 'body' => "- HFrEF: EF 40% or lower\n- HFmrEF: EF 41 to 49%\n- HFpEF: EF 50% or higher"],
    ['type' => 'link', 'title' => 'ESC clinical practice guidelines', 'url' => 'https://www.escardio.org/Guidelines'],
], $tid);

// ---------------- Business: Marketing ----------------
$bid = Course::create($tid, ['discipline_id' => $disc('BBA'), 'title' => 'Principles of Marketing', 'code' => 'MKT-201',
    'description' => 'Marketing fundamentals through real-world cases and frameworks.', 'is_published' => 1]);
$bs = Explore::createSubject($bid, 'Marketing Strategy', 'From market research to positioning and the marketing mix.', true);
topic($bs, 'Segmentation, Targeting & Positioning', 'Choose who to serve and how to stand out.', 'beginner',
    ['area' => 'Marketing', 'key_points' => "Segment by demographics, behaviour, needs\nTarget the segments you can serve profitably\nPosition with one clear promise"], [
    ['type' => 'framework', 'title' => 'The STP framework', 'body' => "1. **Segment** the market into groups with similar needs\n2. **Target** the most attractive segments\n3. **Position** your offer in the customer's mind"],
    ['type' => 'case', 'title' => 'A local tea brand goes national', 'body' => 'A Sylhet tea company wants to enter Dhaka supermarkets. Which segments should it target first, and how should it position itself against the market leaders?'],
    ['type' => 'exercise', 'title' => 'Write a positioning statement', 'difficulty' => 'easy', 'body' => 'For [target], [brand] is the [category] that [benefit] because [reason to believe].'],
], $tid);
topic($bs, 'The Marketing Mix (4Ps)', 'Product, price, place and promotion working together.', 'intermediate',
    ['area' => 'Marketing', 'key_points' => "Product\nPrice\nPlace\nPromotion"], [
    ['type' => 'framework', 'title' => '4Ps checklist', 'body' => "- Product: what problem does it solve?\n- Price: value-based, cost-plus or competitive?\n- Place: which channels reach the target segment?\n- Promotion: which message, which media?"],
    ['type' => 'article', 'title' => 'From 4Ps to 7Ps for services', 'body' => 'Services add People, Process and Physical evidence to the classic mix.'],
], $tid);
topic($bs, 'Pricing Strategy', 'Set prices that capture value.', 'advanced', ['area' => 'Finance'], [
    ['type' => 'case', 'title' => 'Ride-sharing surge pricing', 'body' => 'Discuss fairness versus efficiency when prices rise with demand.'],
], $tid);

echo "Demo courses created for {$teacher['name']}:\n";
foreach ([$cid, $mid, $bid] as $id) {
    $c = Course::find($id);
    echo "  #{$c['id']} {$c['title']} ({$c['discipline_short']}), join code {$c['join_code']}\n";
}
