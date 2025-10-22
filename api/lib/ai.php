<?php
// ai.php - AI assistant stubs with optional OpenAI integration
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function openai_chat(array $messages, int $maxTokens = 400, ?string $model = null): ?string {
    global $OPENAI_API_KEY, $OPENAI_API_BASE, $OPENAI_MODEL;
    $model = $model ?: $OPENAI_MODEL;
    if (!$OPENAI_API_KEY) {
        return null; // No API configured
    }
    $url = rtrim($OPENAI_API_BASE, '/') . '/chat/completions';

    $payload = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.2,
        'max_tokens' => $maxTokens,
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $OPENAI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $res = curl_exec($ch);
    if ($res === false) {
        return null;
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code < 200 || $code >= 300) {
        return null;
    }
    $data = json_decode($res, true);
    $text = $data['choices'][0]['message']['content'] ?? null;
    return $text;
}

function ai_answer_question(string $question): string {
    $answer = openai_chat([
        ['role' => 'system', 'content' => 'You are a concise senior programming mentor. Answer with short, clear explanations and code examples when helpful.'],
        ['role' => 'user', 'content' => $question],
    ], 500);
    if ($answer) return $answer;
    // Fallback
    return "We're unable to access the AI service right now. Try simplifying the question or checking language docs.";
}

function ai_explain_solution(array $exercise, ?string $userCode = null): string {
    $prompt = "Provide a step-by-step explanation to solve this exercise.\n\nTitle: " . ($exercise['title'] ?? '') . "\nLanguage: " . ($exercise['language'] ?? '') . "\nDescription: " . ($exercise['description'] ?? '') . "\n";
    if ($userCode) {
        $prompt .= "\nUser code:\n" . $userCode . "\n";
    }
    $answer = openai_chat([
        ['role' => 'system', 'content' => 'You are a helpful instructor. Explain steps clearly and briefly.'],
        ['role' => 'user', 'content' => $prompt],
    ], 700);
    if ($answer) return $answer;
    return 'Explanation unavailable (AI offline). Try reviewing the problem and break it into smaller steps: parse inputs, apply algorithm, and print result.';
}

function ai_code_feedback(string $language, string $code): string {
    $answer = openai_chat([
        ['role' => 'system', 'content' => 'You are a strict code reviewer. Provide at most 5 bullet improvement points. Be specific.'],
        ['role' => 'user', 'content' => "Language: $language\nCode:\n$code"],
    ], 400);
    if ($answer) return $answer;
    // Simple heuristic fallback
    $issues = [];
    if (stripos($code, 'todo') !== false) $issues[] = '- Remove TODO comments before submission.';
    if ($language === 'javascript' && stripos($code, 'var ') !== false) $issues[] = '- Prefer let/const over var to avoid hoisting bugs.';
    if ($language === 'python' && strpos($code, 'print ') !== false) $issues[] = '- Use print() function (Python 3).';
    if (empty($issues)) $issues[] = '- Add comments and better naming for readability.';
    return "Quick feedback (offline):\n" . implode("\n", $issues);
}

function analyze_user_performance(int $userId): array {
    $db = get_db();
    // Aggregate submissions
    $stmt = $db->prepare('SELECT language, status, COUNT(*) as cnt FROM submissions WHERE user_id = ? GROUP BY language, status');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();
    $byLang = [];
    foreach ($rows as $r) {
        $lang = $r['language'];
        $status = $r['status'];
        $cnt = (int)$r['cnt'];
        $byLang[$lang] = $byLang[$lang] ?? ['success' => 0, 'fail' => 0];
        if ($status === 'passed') $byLang[$lang]['success'] += $cnt; else $byLang[$lang]['fail'] += $cnt;
    }
    // Simple strengths/weaknesses
    $strengths = [];
    $weaknesses = [];
    foreach ($byLang as $lang => $stats) {
        $total = max(1, $stats['success'] + $stats['fail']);
        $rate = $stats['success'] / $total;
        if ($rate >= 0.7 && $stats['success'] >= 3) $strengths[] = $lang;
        if ($rate < 0.5 && $stats['fail'] >= 2) $weaknesses[] = $lang;
    }
    // Recommendations
    $recommendations = [];
    foreach ($weaknesses as $lang) {
        $recommendations[] = [
            'language' => $lang,
            'action' => 'Review fundamentals and practice medium exercises',
        ];
    }
    return [
        'byLanguage' => $byLang,
        'strengths' => $strengths,
        'weaknesses' => $weaknesses,
        'recommendations' => $recommendations,
    ];
}
