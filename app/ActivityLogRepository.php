<?php
declare(strict_types=1);

final class ActivityLogRepository
{
    private ?bool $tableAvailable = null;

    public function __construct(private readonly PDO $db) {}

    public function isAvailable(): bool
    {
        if ($this->tableAvailable !== null) return $this->tableAvailable;
        $query = $this->db->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activity_logs' LIMIT 1");
        return $this->tableAvailable = (bool)$query->fetchColumn();
    }

    public function recordPageView(string $template): void
    {
        $path = $this->requestPath();
        if (preg_match('#^/assets(?:/|$)#', $path) || preg_match('#^/media/\d+$#', $path)) return;
        $area = str_starts_with($path, '/admin') ? 'backend' : 'frontend';
        $pageName = trim(ucwords(str_replace(['/', '-', '_'], ' ', $template)));
        $this->record($area, 'page_view', 'Viewed ' . ($pageName ?: 'page'), null, null, ['template' => $template]);
    }

    public function record(string $area, string $eventType, string $summary, ?string $entityType = null, int|string|null $entityId = null, array $details = [], ?string $pagePath = null): void
    {
        try {
            if (!$this->isAvailable()) return;
            $visitorId = $_SESSION['activity_visitor_id'] ?? null;
            if (!is_string($visitorId) || !preg_match('/^[a-f0-9]{32}$/', $visitorId)) {
                $visitorId = bin2hex(random_bytes(16));
                $_SESSION['activity_visitor_id'] = $visitorId;
            }

            $user = class_exists('Auth') ? Auth::user() : null;
            $userId = is_array($user) && isset($user['id']) ? (int)$user['id'] : null;
            $actorName = is_array($user) ? trim((string)($user['name'] ?? $user['email'] ?? '')) : null;
            if ($actorName === '') $actorName = null;

            $safeDetails = [];
            foreach (array_slice($details, 0, 16, true) as $key => $value) {
                if (!is_string($key) || !preg_match('/^[a-zA-Z0-9_.-]{1,48}$/', $key)) continue;
                if (is_scalar($value) || $value === null) {
                    $safeDetails[$key] = is_string($value) ? mb_substr($value, 0, 255) : $value;
                }
            }

            $query = $this->db->prepare('INSERT INTO activity_logs (visitor_session_id, actor_user_id, actor_name, area, event_type, request_method, page_path, entity_type, entity_id, summary, details) VALUES (:visitor_session_id, :actor_user_id, :actor_name, :area, :event_type, :request_method, :page_path, :entity_type, :entity_id, :summary, :details)');
            $query->execute([
                'visitor_session_id' => $visitorId,
                'actor_user_id' => $userId,
                'actor_name' => $actorName,
                'area' => in_array($area, ['frontend', 'backend'], true) ? $area : 'backend',
                'event_type' => mb_substr(preg_replace('/[^a-zA-Z0-9_.-]/', '_', $eventType) ?? 'activity', 0, 64),
                'request_method' => mb_substr(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), 0, 10),
                'page_path' => $this->requestPath($pagePath),
                'entity_type' => $entityType === null ? null : mb_substr($entityType, 0, 40),
                'entity_id' => $entityId === null ? null : mb_substr((string)$entityId, 0, 80),
                'summary' => mb_substr($summary, 0, 255),
                'details' => $safeDetails ? json_encode($safeDetails, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            ]);
        } catch (Throwable $error) {
            // Activity tracking must not interrupt page delivery or a valid application change.
            error_log('Activity event could not be recorded.');
        }
    }

    public function recent(int $limit = 50, int $offset = 0): array
    {
        if (!$this->isAvailable()) return [];
        $query = $this->db->prepare('SELECT id, visitor_session_id, actor_user_id, actor_name, area, event_type, request_method, page_path, entity_type, entity_id, summary, details, created_at FROM activity_logs ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
        $query->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $query->execute();
        $events = $query->fetchAll();
        foreach ($events as &$event) {
            $details = json_decode((string)($event['details'] ?? ''), true);
            $event['details'] = is_array($details) ? $details : [];
        }
        unset($event);
        return $events;
    }

    public function countAll(): int
    {
        return $this->isAvailable() ? (int)$this->db->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn() : 0;
    }

    private function requestPath(?string $candidate = null): string
    {
        $path = $candidate !== null && str_starts_with($candidate, '/')
            ? (string)(parse_url($candidate, PHP_URL_PATH) ?: '/')
            : (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $path = preg_replace('/[\x00-\x1F\x7F]/', '', $path) ?? '/';
        return mb_substr($path, 0, 500);
    }
}
