<?php
declare(strict_types=1);

final class PropertyAuditRepository
{
    public function __construct(private readonly PDO $db) {}

    public function record(
        int $propertyId,
        string $propertyTitle,
        int $actorId,
        string $actorEmail,
        string $action,
        string $summary,
        array $changedFields = [],
        ?string $fromStatus = null,
        ?string $toStatus = null,
    ): void {
        $query = $this->db->prepare('INSERT INTO property_audit_logs (property_id, property_title, actor_user_id, actor_email, action, summary, from_status, to_status, changed_fields) VALUES (:property_id, :property_title, :actor_user_id, :actor_email, :action, :summary, :from_status, :to_status, :changed_fields)');
        $query->execute([
            'property_id' => $propertyId,
            'property_title' => mb_substr($propertyTitle, 0, 180),
            'actor_user_id' => $actorId,
            'actor_email' => mb_substr($actorEmail, 0, 254),
            'action' => mb_substr($action, 0, 40),
            'summary' => mb_substr($summary, 0, 255),
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_fields' => json_encode(array_values(array_unique($changedFields)), JSON_THROW_ON_ERROR),
        ]);
        (new ActivityLogRepository($this->db))->record('backend', 'property.' . $action, $summary, 'property', $propertyId, [
            'property_title' => $propertyTitle,
            'changed_fields' => implode(', ', array_values(array_unique($changedFields))),
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
        ]);
    }

    public function forProperty(int $propertyId, int $limit = 50): array
    {
        $query = $this->db->prepare('SELECT id, property_title, actor_email, action, summary, from_status, to_status, changed_fields, created_at FROM property_audit_logs WHERE property_id = :property_id ORDER BY created_at DESC, id DESC LIMIT :limit');
        $query->bindValue(':property_id', $propertyId, PDO::PARAM_INT);
        $query->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->execute();
        $items = $query->fetchAll();
        foreach ($items as &$item) {
            $decoded = json_decode((string)$item['changed_fields'], true);
            $item['changed_fields'] = is_array($decoded) ? $decoded : [];
        }
        unset($item);
        return $items;
    }

    public function recent(int $limit = 25, int $offset = 0): array
    {
        $query = $this->db->prepare('SELECT id, property_id, property_title, actor_email, action, summary, from_status, to_status, changed_fields, created_at FROM property_audit_logs ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
        $query->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $query->execute();
        $items = $query->fetchAll();
        foreach ($items as &$item) {
            $decoded = json_decode((string)$item['changed_fields'], true);
            $item['changed_fields'] = is_array($decoded) ? $decoded : [];
        }
        unset($item);
        return $items;
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM property_audit_logs')->fetchColumn();
    }

    public function changedFields(array $existing, array $data): array
    {
        $fields = [
            'title'=>'title', 'description'=>'description', 'transaction_type'=>'transaction_type',
            'property_type'=>'property_type', 'listing_source'=>'listing_source',
            'publication_status'=>'publication_status', 'rejection_reason'=>'rejection_reason',
            'price'=>'price', 'price_unit'=>'price_unit', 'price_period'=>'price_period',
            'before_price_label'=>'before_price_label', 'after_price_label'=>'after_price_label',
            'price_on_call'=>'price_on_call', 'province'=>'province', 'city'=>'city',
            'neighborhood'=>'neighborhood', 'country'=>'country', 'size_sqft'=>'size_sqft',
            'land_area_sqft'=>'land_area_sqft', 'rooms'=>'rooms', 'bedrooms'=>'bedrooms',
            'bathrooms'=>'bathrooms', 'garages'=>'garages', 'garage_size_sqft'=>'garage_size_sqft',
            'year_built'=>'year_built', 'property_id'=>'property_id', 'additional_details'=>'additional_details',
            'features'=>'features', 'featured'=>'featured',
        ];
        $changed = [];
        foreach ($fields as $inputKey => $column) {
            $before = $existing[$column] ?? null;
            $after = $data[$inputKey] ?? null;
            if (in_array($inputKey, ['price','size_sqft','land_area_sqft','garage_size_sqft'], true)) {
                $isSame = ($before === null || $before === '') && ($after === null || $after === '');
                if (!$isSame && is_numeric($before) && is_numeric($after)) $isSame = (float)$before === (float)$after;
            } elseif (is_array($before) || is_array($after)) {
                $isSame = json_encode($before ?? [], JSON_UNESCAPED_UNICODE) === json_encode($after ?? [], JSON_UNESCAPED_UNICODE);
            } else {
                $isSame = (string)($before ?? '') === (string)($after ?? '');
            }
            if (!$isSame) $changed[] = $inputKey;
        }
        return $changed;
    }
}
