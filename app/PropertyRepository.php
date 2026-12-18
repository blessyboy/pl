<?php
declare(strict_types=1);

final class PropertyRepository
{
    public function __construct(private readonly PDO $db) {}

    public function search(array $filters = [], bool $publishedOnly = true, int $limit = 24, int $offset = 0): array
    {
        [$where, $params] = $this->buildWhere($filters, $publishedOnly);
        $sql = "SELECT p.*, (SELECT m.id FROM property_media m WHERE m.property_id = p.id AND m.media_type IN ('featured','gallery') ORDER BY CASE WHEN m.media_type = 'featured' THEN 0 ELSE 1 END, m.sort_order, m.id LIMIT 1) AS cover_media_id, (SELECT m.alt_text FROM property_media m WHERE m.property_id = p.id AND m.media_type IN ('featured','gallery') ORDER BY CASE WHEN m.media_type = 'featured' THEN 0 ELSE 1 END, m.sort_order, m.id LIMIT 1) AS cover_alt_text FROM properties p" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.featured DESC, p.published_at DESC, p.id DESC LIMIT :limit OFFSET :offset';
        $query = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $query->bindValue(':' . $key, $value);
        }
        $query->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countMatching(array $filters = [], bool $publishedOnly = true): int
    {
        [$where, $params] = $this->buildWhere($filters, $publishedOnly);
        $sql = 'SELECT COUNT(*) FROM properties p' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return (int)$query->fetchColumn();
    }

    public function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $sql = "SELECT p.*, (SELECT m.id FROM property_media m WHERE m.property_id = p.id AND m.media_type IN ('featured','gallery') ORDER BY CASE WHEN m.media_type = 'featured' THEN 0 ELSE 1 END, m.sort_order, m.id LIMIT 1) AS cover_media_id, (SELECT m.alt_text FROM property_media m WHERE m.property_id = p.id AND m.media_type IN ('featured','gallery') ORDER BY CASE WHEN m.media_type = 'featured' THEN 0 ELSE 1 END, m.sort_order, m.id LIMIT 1) AS cover_alt_text FROM properties p WHERE p.slug = :slug" . ($publishedOnly ? " AND p.publication_status = 'published'" : '') . ' LIMIT 1';
        $query = $this->db->prepare($sql);
        $query->execute(['slug' => $slug]);
        $property = $query->fetch();
        return $property ? $this->decodeJsonFields($property) : null;
    }

    public function findById(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM properties WHERE id = :id LIMIT 1');
        $query->execute(['id' => $id]);
        $property = $query->fetch();
        return $property ? $this->decodeJsonFields($property) : null;
    }

    public function save(array $data, int $authorId, ?int $id = null): int
    {
        if ($id !== null) {
            $existing = $this->findById($id);
            if ($existing === null) {
                throw new RuntimeException('Property not found.');
            }
            $slug = $existing['slug'];
            $publishedAt = $data['publication_status'] === 'published'
                ? ($existing['published_at'] ?: date('Y-m-d H:i:s'))
                : null;
        } else {
            $slugBase = slugify($data['title']);
            $slug = $slugBase;
            $suffix = 2;
            while ($this->slugExists($slug, null)) {
                $slug = $slugBase . '-' . $suffix++;
            }
            $publishedAt = $data['publication_status'] === 'published' ? date('Y-m-d H:i:s') : null;
        }
        $fields = [
            'title' => $data['title'], 'slug' => $slug, 'description' => $data['description'],
            'transaction_type' => $data['transaction_type'], 'property_type' => $data['property_type'],
            'listing_source' => $data['listing_source'], 'publication_status' => $data['publication_status'],
            'rejection_reason' => $data['rejection_reason'] ?: null,
            'price' => $data['price'] === '' ? null : $data['price'], 'currency' => $data['currency'],
            'price_unit' => $data['price_unit'], 'price_period' => $data['price_period'] ?: null,
            'before_price_label' => $data['before_price_label'] ?: null,
            'after_price_label' => $data['after_price_label'] ?: null,
            'price_on_call' => $data['price_on_call'],
            'province' => $data['province'] ?: null, 'city' => $data['city'] ?: null,
            'neighborhood' => $data['neighborhood'] ?: null, 'country' => $data['country'] ?: 'Ghana',
            'size_sqft' => $data['size_sqft'] === '' ? null : $data['size_sqft'],
            'land_area_sqft' => $data['land_area_sqft'] === '' ? null : $data['land_area_sqft'],
            'garage_size_sqft' => $data['garage_size_sqft'] === '' ? null : $data['garage_size_sqft'],
            'rooms' => $data['rooms'] === '' ? null : $data['rooms'],
            'bedrooms' => $data['bedrooms'] === '' ? null : $data['bedrooms'],
            'bathrooms' => $data['bathrooms'] === '' ? null : $data['bathrooms'],
            'garages' => $data['garages'] === '' ? null : $data['garages'],
            'year_built' => $data['year_built'] === '' ? null : $data['year_built'],
            'property_id' => $data['property_id'] ?: null,
            'additional_details' => json_encode($data['additional_details'], JSON_THROW_ON_ERROR),
            'features' => json_encode($data['features'], JSON_THROW_ON_ERROR),
            'featured' => $data['featured'], 'author_id' => $authorId, 'published_at' => $publishedAt,
        ];
        if ($id === null) {
            $columns = implode(', ', array_keys($fields));
            $holders = implode(', ', array_map(static fn($key) => ':' . $key, array_keys($fields)));
            $query = $this->db->prepare("INSERT INTO properties ({$columns}) VALUES ({$holders})");
            $query->execute($fields);
            return (int) $this->db->lastInsertId();
        }
        unset($fields['author_id']);
        $sets = implode(', ', array_map(static fn($key) => "{$key} = :{$key}", array_keys($fields)));
        $query = $this->db->prepare("UPDATE properties SET {$sets} WHERE id = :id");
        $fields['id'] = $id;
        $query->execute($fields);
        return $id;
    }

    public function count(bool $publishedOnly = false): int
    {
        $query = $this->db->query('SELECT COUNT(*) FROM properties' . ($publishedOnly ? " WHERE publication_status = 'published'" : ''));
        return (int) $query->fetchColumn();
    }

    public function forMediaUpload(): array
    {
        $query = $this->db->query('SELECT id, title, publication_status FROM properties ORDER BY title, id');
        return $query->fetchAll();
    }

    private function slugExists(string $slug, ?int $excludeId): bool
    {
        $sql = 'SELECT 1 FROM properties WHERE slug = :slug' . ($excludeId ? ' AND id <> :id' : '') . ' LIMIT 1';
        $query = $this->db->prepare($sql);
        $params = ['slug' => $slug];
        if ($excludeId) $params['id'] = $excludeId;
        $query->execute($params);
        return (bool) $query->fetchColumn();
    }

    private function decodeJsonFields(array $property): array
    {
        foreach (['additional_details', 'features'] as $field) {
            $decoded = isset($property[$field]) ? json_decode((string)$property[$field], true) : null;
            $property[$field] = is_array($decoded) ? $decoded : [];
        }
        return $property;
    }

    private function buildWhere(array $filters, bool $publishedOnly): array
    {
        $where = [];
        $params = [];
        if ($publishedOnly) {
            $where[] = "p.publication_status = 'published'";
        } elseif (!empty($filters['status'])) {
            $where[] = 'p.publication_status = :status';
            $params['status'] = $filters['status'];
        }
        foreach (['transaction_type' => 'transaction_type', 'property_type' => 'property_type'] as $key => $column) {
            if (!empty($filters[$key])) {
                $where[] = "p.{$column} = :{$key}";
                $params[$key] = $filters[$key];
            }
        }
        if (!empty($filters['location'])) {
            $where[] = '(p.city LIKE :city_location OR p.neighborhood LIKE :neighborhood_location OR p.province LIKE :province_location)';
            $params['city_location'] = '%' . $filters['location'] . '%';
            $params['neighborhood_location'] = '%' . $filters['location'] . '%';
            $params['province_location'] = '%' . $filters['location'] . '%';
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.title LIKE :title_query OR p.description LIKE :description_query OR p.property_id LIKE :id_query)';
            $params['title_query'] = '%' . $filters['q'] . '%';
            $params['description_query'] = '%' . $filters['q'] . '%';
            $params['id_query'] = '%' . $filters['q'] . '%';
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $where[] = "(p.price * CASE p.price_unit WHEN 'thousand' THEN 1000 WHEN 'million' THEN 1000000 WHEN 'billion' THEN 1000000000 ELSE 1 END) {$operator} :{$key}";
                $params[$key] = (float)$filters[$key];
            }
        }
        return [$where, $params];
    }
}
