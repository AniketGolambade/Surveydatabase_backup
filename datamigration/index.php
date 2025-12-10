<?php
declare(strict_types=1);

// ini_set('memory_limit', '-1');
set_time_limit(0);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// $source = [
//     'host' => '127.0.0.1',
//     'port' => 3306,
//     'db'   => 'polling_survey',
//     'user' => 'root',
//     'pass' => '',
// ];
$source = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'polling_survey',
    'user' => 'polling_survey',
    'pass' => 'polling_survey#',
];

$target = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'polling_datamigration',
    'user' => 'polling_survey',
    'pass' => 'polling_survey#',
];

function logMessage(string $msg): void {
    $logFile = __DIR__ . '/migration.log';
    $time = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$time] $msg\n", FILE_APPEND);
}

$batchSize = 500;
$sleepMs   = 1;

function pdo(array $cfg): PDO {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['db']);
    try {
        return new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        ]);
    } catch (Throwable $e) {
        logMessage("Error in pdo: " . $e->getMessage());
        throw $e;
    }
}

function nullIfEmpty(?string $v): ?string {
    return ($v === null || $v === '') ? null : $v;
}

function toIntOrNull($v): ?int {
    if ($v === null) return null;
    if (is_int($v)) return $v;
    $v = trim((string)$v);
    if ($v === '') return null;
    return filter_var($v, FILTER_VALIDATE_INT) !== false ? (int)$v : null;
}

function msleep(int $ms): void {
    if ($ms > 0) usleep($ms * 1000);
}

class Migrator {
    private  $src;
    private  $dst;
    private  $batchSize;
    private  $sleepMs;

    private  $questionIdMap = [];
    private  $answerIdMap = [];

    public function __construct(PDO $src, PDO $dst, int $batchSize, int $sleepMs) {
        $this->src = $src;
        $this->dst = $dst;
        $this->batchSize = $batchSize;
        $this->sleepMs = $sleepMs;
        
                       $this->preMigrateQuestionsAndAnswers();
    }

    private function preMigrateQuestionsAndAnswers(): void {
        // --- Migrate Questions ---
        $questions = $this->src->query('SELECT * FROM msv_questions')->fetchAll();
        $stmtQ = $this->dst->prepare(
            'INSERT INTO questions (survey_id, question, question_text_color, required_to_answer, answer_bg_color, answer_text_color, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        foreach ($questions as $q) {
            $stmtQ->execute([
                $q['que_sur_id'], 
                $q['que_text'], 
                $q['que_bg_color'], 
                $q['que_required'], 
                $q['ans_bg_color'], 
                ''
            ]);
            $newId = (int)$this->dst->lastInsertId();
            $this->questionIdMap[$q['que_id']] = $newId;
        }

        // --- Migrate Answers ---
        $variants = $this->src->query('SELECT * FROM msv_variants')->fetchAll();
        $stmtA = $this->dst->prepare(
            'INSERT INTO answers (id_question, answer, manual_stat, created_at, updated_at) VALUES (?, ?, 0, NOW(), NOW())'
        );
        foreach ($variants as $v) {
            if (!isset($this->questionIdMap[$v['var_que_id']])) continue;
            $stmtA->execute([
                $this->questionIdMap[$v['var_que_id']], // map to new question ID
                $v['var_text']
            ]);
            $this->answerIdMap[$v['var_id']] = (int)$this->dst->lastInsertId();
        }
    }


    public function run(): void {
        try {
            // $minMax = $this->src->query('SELECT MIN(id) AS min_id, MAX(id) AS max_id FROM msv_user_logs_1')->fetch();
              $minMax = $this->src->query("
            SELECT MIN(id) AS min_id, MAX(id) AS max_id 
            FROM msv_user_logs
            WHERE created_date > '2025-05-25'
        ")->fetch();
          
        } catch (Throwable $e) {
            logMessage("Error fetching min_max: " . $e->getMessage());
            throw $e;
        }

        $minId = isset($minMax['min_id']) ? (int)$minMax['min_id'] : null;
        $maxId = isset($minMax['max_id']) ? (int)$minMax['max_id'] : null;

        if ($minId === null || $maxId === null) {
            logMessage("No rows to migrate.");
            return;
        }

        $lastId = $minId - 1;
        $total = 0;

        while (true) {
            try {
                // $stmt = $this->src->prepare('SELECT * FROM msv_user_logs WHERE id > :lastId ORDER BY id ASC LIMIT :lim');
        //         $stmt = $this->src->prepare("
        //     SELECT * 
        //     FROM msv_user_logs 
        //     WHERE id > :lastId 
        //       AND created_date > '2025-06-05 09:29:31'
        //     ORDER BY id ASC 
        //     LIMIT :lim
        // ");
        $stmt = $this->src->prepare("
            SELECT * 
            FROM msv_user_logs 
            WHERE id > :lastId 
              AND created_date > '2025-05-25'
            ORDER BY id ASC 
            LIMIT :lim
        ");
                $stmt->bindValue(':lastId', $lastId, PDO::PARAM_INT);
                $stmt->bindValue(':lim', $this->batchSize, PDO::PARAM_INT);
                $stmt->execute();
            } catch (Throwable $e) {
                logMessage("Error selecting batch: " . $e->getMessage());
                throw $e;
            }

            $rows = $stmt->fetchAll();
            $stmt->closeCursor();

            if (!$rows) break;

            try {
                $this->dst->beginTransaction();
            } catch (Throwable $e) {
                logMessage("Error starting transaction: " . $e->getMessage());
                throw $e;
            }

            foreach ($rows as $row) {
                if (!isset($row['id']) || (int)$row['id'] === 0) continue;
                try {
                    $this->migrateOne($row);
                } catch (Throwable $e) {
                    logMessage("Error in migrateOne for id=" . (int)$row['id'] . ": " . $e->getMessage());
                    $this->dst->rollback();
                    throw $e;
                }
                $lastId = (int)$row['id'];
                $total++;
            }

            try {
                $this->dst->commit();
            } catch (Throwable $e) {
                logMessage("Error committing transaction: " . $e->getMessage());
                $this->dst->rollback();
                throw $e;
            }

            logMessage("Migrated up to id {$lastId} (total {$total})");
            msleep($this->sleepMs);
        }

        logMessage("Done. Migrated {$total} rows.");
    }

    private function migrateOne(array $l): void {
        $id = isset($l['id']) ? (int)$l['id'] : null;
        if ($id === null || $id === 0) return;

        $userId = null;
        $email = nullIfEmpty($l['email_id'] ?? null);
        $name = nullIfEmpty($l['name'] ?? null);
        $created = $l['created_date'] ?? null;

        if ($email !== null) {
            $userId = $this->ensureSurveyUser($name, $email, $created);
        }

        $surveyId = toIntOrNull($l['survey_id'] ?? null);
        // $vid = toIntOrNull($l['vid'] ?? null);
        $vid = isset($l['vid']) ? trim((string)$l['vid']) : null;

        $logData = [
            'survey_id' => $surveyId,
            'vid' => $vid,
            'user_id' => $userId,
            'answer_status' => toIntOrNull($l['answer_status'] ?? null),
            'platform_data' => null,
            'ip_address' => nullIfEmpty($l['ip_address'] ?? null),
            'url_get_data' => nullIfEmpty($l['get_url_data'] ?? null),
            'platform' => toIntOrNull($l['platform'] ?? null),
            'platform_set' => nullIfEmpty($l['set_used'] ?? null),
            'retries' => toIntOrNull($l['retries'] ?? 0) ?? 0,
            'created_at' => $created ?: date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $newSurveyLogId = $this->insertSurveyLog($logData);

        $phone = nullIfEmpty($l['user_phone'] ?? null);
        $sid = $newSurveyLogId;

        if ($sid && $phone !== null) {
            $this->maybeInsertPhoneLog($sid, $phone, $l['attentive_req'] ?? null, $l['attentive_res'] ?? null, null, null, null, null, $created);
            $this->maybeInsertPhoneLog($sid, $phone, null, null, $l['emotive_req'] ?? null, $l['emotive_res'] ?? null, null, null, $created);
            $this->maybeInsertPhoneLog($sid, $phone, null, null, null, null, $l['tlkr_req'] ?? null, $l['tlkr_res'] ?? null, $created);
        }

        $questionsAns = $l['questions_ans'] ?? null;
        if ($questionsAns) {
            $data = json_decode($questionsAns, true);
            if (isset($data['questions_answer']) && is_array($data['questions_answer'])) {
                foreach ($data['questions_answer'] as $qa) {
                    $surveyId = $qa['survey_id'] ?? $surveyId;
                    foreach ($qa as $queId => $ansText) {
                        if (in_array($queId, ['survey_id','session_id','username','email'])) continue;
                        $newQuestionId = $this->questionIdMap[$queId] ?? null;
                        $stmtVar = $this->src->prepare('SELECT var_id FROM msv_variants WHERE var_que_id=? AND var_text=? LIMIT 1');
                        $stmtVar->execute([$queId, $ansText]);
                        $oldVarId = $stmtVar->fetchColumn();
                        $newAnswerId = $oldVarId ? ($this->answerIdMap[$oldVarId] ?? null) : null;
                        $answerValue = $newAnswerId ?? $ansText;
                        if ($newQuestionId) {
                            $stmtInsert = $this->dst->prepare('INSERT INTO survey_answer_log 
                                (survey_id, survey_log_id, user_id, question_id, answer, answer_status, createt_at)
                                VALUES (?, ?, ?, ?, ?, ?, NOW())');
                            $stmtInsert->execute([
                                $surveyId,
                                $newSurveyLogId,
                                $userId,
                                $newQuestionId,
                                $answerValue,
                                $l['answer_status'] ?? 0
                            ]);
                        }
                    }
                }
            }
        }

        $postParams = $l['post_params'] ?? null;
        $response   = $l['response'] ?? null;
        $listIdss = $l['list_ids'] ?? null;

        if ($postParams !== null || $response !== null) {
            $stmtWebhook = $this->dst->prepare(
                'INSERT INTO integration_webhook (
                    survey_log_id, listids, integration_request, integration_response, created_at
                 ) VALUES (?, ?, ?, ?, COALESCE(?, NOW()))'
            );
            $stmtWebhook->execute([
                $newSurveyLogId,
                $listIdss,
                $postParams,
                $response,
                $created
            ]);
        }
    }

    private function ensureSurveyUser(?string $name, string $email, ?string $created): int {
        $sel = $this->dst->prepare('SELECT id FROM survey_user WHERE email = ?');
        $sel->execute([$email]);
        $id = $sel->fetchColumn();

        if ($id) {
            $upd = $this->dst->prepare('UPDATE survey_user SET name = COALESCE(?, name), updated_at = NOW() WHERE id = ?');
            $upd->execute([$name, (int)$id]);
            return (int)$id;
        }

        $ins = $this->dst->prepare(
            'INSERT INTO survey_user (name, email, created_at, updated_at)
             VALUES (?, ?, COALESCE(?, NOW()), NOW())'
        );
        $ins->execute([$name, $email, $created]);
        return (int)$this->dst->lastInsertId();
    }

    private function insertSurveyLog(array $v): int {
        $sql = 'INSERT INTO survey_log (
                    survey_id, vid, user_id, answer_status, platform_data, ip_address,
                    url_get_data, platform, platform_set, retries, created_at, updated_at
                ) VALUES (
                    :survey_id, :vid, :user_id, :answer_status, :platform_data, :ip_address,
                    :url_get_data, :platform, :platform_set, :retries, :created_at, NOW()
                )';

        $stmt = $this->dst->prepare($sql);
        $stmt->execute([
            ':survey_id' => $v['survey_id'],
            ':vid' => $v['vid'],
            ':user_id' => $v['user_id'],
            ':answer_status' => $v['answer_status'],
            ':platform_data' => $v['platform_data'],
            ':ip_address' => $v['ip_address'],
            ':url_get_data' => $v['url_get_data'],
            ':platform' => $v['platform'],
            ':platform_set' => $v['platform_set'],
            ':retries' => $v['retries'],
            ':created_at' => $v['created_at'],
        ]);
        return (int)$this->dst->lastInsertId();
    }

    private function maybeInsertPhoneLog(
        int $surveyLogId,
        ?string $phone,
        $attReq, $attRes,
        $emoReq, $emoRes,
        $tlkrReq, $tlkrRes,
        ?string $created
    ): void {
        $hasData = nullIfEmpty((string)$attReq) || nullIfEmpty((string)$attRes) ||
                   nullIfEmpty((string)$emoReq) || nullIfEmpty((string)$emoRes) ||
                   nullIfEmpty((string)$tlkrReq) || nullIfEmpty((string)$tlkrRes);
        if (!$hasData) return;

        $sel = $this->dst->prepare(
            'SELECT id FROM survey_phone_log WHERE
             COALESCE(attentive_req, "") = COALESCE(?, "") AND COALESCE(attentive_res, "") = COALESCE(?, "") AND
             COALESCE(emotive_req, "") = COALESCE(?, "") AND COALESCE(emotive_res, "") = COALESCE(?, "") AND
             COALESCE(tlkr_req, "") = COALESCE(?, "") AND COALESCE(tlkr_res, "") = COALESCE(?, "")'
        );
        $sel->execute([$attReq, $attRes, $emoReq, $emoRes, $tlkrReq, $tlkrRes]);
        $existingId = $sel->fetchColumn();
        if ($existingId) return;

        $ins = $this->dst->prepare(
            'INSERT INTO survey_phone_log (
                survey_log_id, phone_number, attentive_req, attentive_res, emotive_req, emotive_res, tlkr_req, tlkr_res, created_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, NOW()))'
        );
        $ins->execute([$surveyLogId, $phone, $attReq, $attRes, $emoReq, $emoRes, $tlkrReq, $tlkrRes, $created]);
    }
}

try {
    $src = pdo($source);
    $dst = pdo($target);
    $dst->exec("SET sql_mode = REPLACE(REPLACE(REPLACE(@@sql_mode,'NO_AUTO_VALUE_ON_ZERO',''),'ONLY_FULL_GROUP_BY',''),'STRICT_TRANS_TABLES','')");
    $migrator = new Migrator($src, $dst, $batchSize, $sleepMs);
    $migrator->run();
    logMessage("Migration run completed.");
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
?>
