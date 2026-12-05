<?php
require_once __DIR__ . '/config.php';
requirePost();
$input = readJsonInput();

$question = trim((string)($input['question'] ?? ''));
$questionLength = function_exists('mb_strlen')
    ? mb_strlen($question, 'UTF-8')
    : preg_match_all('/./us', $question);
if ($question === '' || $questionLength === false || $questionLength > 300 || strlen($question) > 1200) {
    sendJson(['success' => false, 'message' => 'Enter a question of 1 to 300 characters.'], 422);
}

$now = time();
$recentRequests = array_values(array_filter(
    $_SESSION['tutor_requests'] ?? [],
    static fn($timestamp) => is_int($timestamp) && $timestamp > $now - 600
));
if (count($recentRequests) >= 20) {
    sendJson(['success' => false, 'message' => 'Please wait a few minutes before asking more questions.'], 429);
}
$recentRequests[] = $now;
$_SESSION['tutor_requests'] = $recentRequests;

function tutorTokens(string $value): array {
    if (function_exists('mb_strtolower')) {
        $value = mb_strtolower($value, 'UTF-8');
    } else {
        $value = strtolower($value);
    }

    $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '';
    $tokens = preg_split('/\s+/', trim($normalized), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $stopWords = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'can', 'do', 'does', 'for',
        'from', 'how', 'i', 'in', 'is', 'it', 'me', 'my', 'of', 'on', 'or',
        'please', 'school', 'tell', 'that', 'the', 'their', 'there', 'they',
        'this', 'to', 'us', 'was', 'we', 'what', 'when', 'where', 'which',
        'who', 'why', 'with', 'you', 'your'
    ];

    return array_values(array_unique(array_filter(
        $tokens,
        static fn($token) => strlen($token) > 1 && !in_array($token, $stopWords, true)
    )));
}

function tutorScore(array $entry, array $queryTokens): int {
    $keywordTokens = tutorTokens((string)$entry['keywords'] . ' ' . (string)$entry['topic']);
    $questionTokens = tutorTokens((string)$entry['question']);
    $answerTokens = tutorTokens((string)$entry['answer']);
    $score = 0;

    foreach ($queryTokens as $token) {
        if (in_array($token, $keywordTokens, true)) $score += 5;
        if (in_array($token, $questionTokens, true)) $score += 3;
        if (in_array($token, $answerTokens, true)) $score += 1;
    }

    return $score;
}

function tutorAiAnswer(string $question, array $facts): ?string {
    $apiKey = trim((string)(getenv('KHS_OPENAI_API_KEY') ?: ''));
    if ($apiKey === '' || !function_exists('curl_init')) return null;

    $model = trim((string)(getenv('KHS_OPENAI_MODEL') ?: 'gpt-6.2-sol'));
    $context = [];
    foreach ($facts as $fact) {
        $context[] = [
            'topic' => $fact['topic'],
            'question' => $fact['question'],
            'answer' => $fact['answer']
        ];
    }

    $payload = [
        'model' => $model,
        'instructions' => 'You are Kapeeka High School\'s information tutor. Answer questions about the school, its programmes, and student services using only the SCHOOL KNOWLEDGE provided. Never invent subjects, streams, fees, dates, placement rules, or school policies. If the knowledge does not confirm a detail, say so clearly and direct the person to contact the school. Keep answers friendly and brief. If a question is unrelated to the school, explain your role and suggest a school-related question.',
        'input' => "SCHOOL KNOWLEDGE\n" . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\nQUESTION\n" . $question,
        'max_output_tokens' => 220,
        'store' => false
    ];

    $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encodedPayload === false) return null;

    $handle = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $encodedPayload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 18
    ]);

    $body = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        error_log('School tutor AI request failed with HTTP status ' . $status . '.');
        return null;
    }

    $response = json_decode($body, true);
    if (!is_array($response)) return null;

    if (isset($response['output_text']) && is_string($response['output_text'])) {
        $answer = trim($response['output_text']);
        if ($answer !== '') return $answer;
    }

    foreach (($response['output'] ?? []) as $item) {
        if (($item['type'] ?? '') !== 'message') continue;
        foreach (($item['content'] ?? []) as $content) {
            if (($content['type'] ?? '') === 'output_text' && !empty($content['text'])) {
                return trim((string)$content['text']);
            }
        }
    }

    return null;
}

try {
    $entries = $pdo->query(
        'SELECT topic, question, answer, keywords, source_label, source_url
         FROM school_knowledge
         WHERE is_active = 1'
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    sendJson(['success' => false, 'message' => 'The school knowledge database is not available yet. Ask the school administrator to import sql/tutor-knowledge.sql.'], 503);
}

if (!$entries) {
    sendJson(['success' => false, 'message' => 'The school knowledge database is empty. Ask the school administrator to add school information.'], 503);
}

$queryTokens = tutorTokens($question);
if (!$queryTokens) {
    sendJson([
        'success' => true,
        'answer' => 'Hi! I can help with Kapeeka High School admissions, classes and programmes, fees, student portal services, or contact details. What would you like to know?',
        'sources' => [],
        'mode' => 'database'
    ]);
}

$ranked = [];
foreach ($entries as $entry) {
    $entry['score'] = tutorScore($entry, $queryTokens);
    if ($entry['score'] > 0) $ranked[] = $entry;
}
usort($ranked, static fn($a, $b) => $b['score'] <=> $a['score']);

if (!$ranked || $ranked[0]['score'] < 4) {
    sendJson([
        'success' => true,
        'answer' => 'I could not find a confirmed answer to that in the school database. Please contact Kapeeka High School at +256 774 571 337 or kapeekahighschool2027@gmail.com, or try asking about admissions, programmes, fees, the student portal, or school visits.',
        'sources' => [],
        'mode' => 'database'
    ]);
}

$selected = array_slice($ranked, 0, 4);
$best = $selected[0];
$answer = tutorAiAnswer($question, $selected);
$mode = $answer === null ? 'database' : 'ai';
if ($answer === null) $answer = (string)$best['answer'];

$sources = [];
foreach ($selected as $entry) {
    $url = (string)($entry['source_url'] ?? '');
    $label = (string)($entry['source_label'] ?? 'School website');
    if (!preg_match('/^[a-z0-9_-]+\.html(?:#[a-z0-9_-]+)?$/i', $url)) continue;
    $sourceKey = $url . '|' . $label;
    if (isset($seenSources[$sourceKey])) continue;
    $seenSources[$sourceKey] = true;
    $sources[] = ['label' => $label, 'url' => $url];
}

sendJson([
    'success' => true,
    'answer' => $answer,
    'sources' => $sources,
    'mode' => $mode
]);
