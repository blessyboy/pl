<?php
declare(strict_types=1);

final class NavigationRepository
{
    public function __construct(private readonly PDO $db) {}

    public function publicMenu(?array $user, string $location = 'header'): array
    {
        if (!in_array($location, ['header','footer'], true)) $location = 'header';
        $query = $this->db->prepare('SELECT id, title, slug, destination_url, parent_id, display_order, menu_icon, link_target, required_auth, required_role FROM navigation_menu_items WHERE menu_location = :location AND is_active = 1 AND publish_status = \'published\' ORDER BY parent_id, display_order, id');
        $query->execute(['location' => $location]);
        $rows = array_values(array_filter($query->fetchAll(), static function (array $item) use ($user): bool {
            if ($item['required_auth'] === 'guest' && $user !== null) return false;
            if ($item['required_auth'] === 'authenticated' && $user === null) return false;
            if ($item['required_role'] !== null && ($user['role'] ?? null) !== $item['required_role']) return false;
            return true;
        }));
        return $this->tree($rows, null);
    }

    public function all(): array
    {
        return $this->db->query("SELECT m.*, p.title AS parent_title FROM navigation_menu_items m LEFT JOIN navigation_menu_items p ON p.id = m.parent_id ORDER BY m.menu_location, COALESCE(m.parent_id, 0), m.display_order, m.id")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM navigation_menu_items WHERE id = :id LIMIT 1');
        $query->execute(['id' => $id]);
        return $query->fetch() ?: null;
    }

    public function save(array $data, ?int $id, int $actorId): int
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 100) throw new InvalidArgumentException('Enter a menu label of 1 to 100 characters.');
        $slug = trim((string)($data['slug'] ?? ''));
        if ($slug === '') $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || mb_strlen($slug) > 120) throw new InvalidArgumentException('Use a valid menu slug with lowercase letters, numbers, and hyphens.');
        $url = trim((string)($data['destination_url'] ?? ''));
        if ($url !== '' && !preg_match('#^(?:/(?!/)[^\s<>"\']*|https?://[^\s<>"\']+)$#i', $url)) throw new InvalidArgumentException('Enter a site path or an HTTP/HTTPS URL.');
        $location = in_array($data['menu_location'] ?? '', ['header','footer'], true) ? $data['menu_location'] : 'header';
        $parentId = ($data['parent_id'] ?? '') === '' ? null : filter_var($data['parent_id'], FILTER_VALIDATE_INT);
        if ($parentId === false || ($id !== null && (int)$parentId === $id)) throw new InvalidArgumentException('Choose a valid parent menu.');
        if ($parentId !== null) {
            $parent = $this->find((int)$parentId);
            if (!$parent) throw new InvalidArgumentException('The selected parent menu does not exist.');
            if ($parent['menu_location'] !== $location) throw new InvalidArgumentException('Parent and child menu items must use the same location.');
            $ancestor = $parent;
            while ($ancestor && $ancestor['parent_id'] !== null) {
                if ((int)$ancestor['parent_id'] === $id) throw new InvalidArgumentException('A menu item cannot be nested inside its own child.');
                $ancestor = $this->find((int)$ancestor['parent_id']);
            }
        }
        $target = in_array($data['link_target'] ?? '', ['_self','_blank'], true) ? $data['link_target'] : '_self';
        $auth = in_array($data['required_auth'] ?? '', ['any','guest','authenticated'], true) ? $data['required_auth'] : 'any';
        $role = in_array($data['required_role'] ?? '', ['admin','editor'], true) ? $data['required_role'] : null;
        $status = in_array($data['publish_status'] ?? '', ['draft','published'], true) ? $data['publish_status'] : 'draft';
        $order = max(0, min(9999, (int)($data['display_order'] ?? 0)));
        $icon = trim((string)($data['menu_icon'] ?? ''));
        if (mb_strlen($icon) > 40 || preg_match('/[<>]/', $icon)) throw new InvalidArgumentException('Menu icon must be plain text, up to 40 characters.');
        $type = in_array($data['menu_type'] ?? '', ['page','custom','dropdown'], true) ? $data['menu_type'] : 'page';
        $fields = ['title'=>$title,'slug'=>$slug,'menu_type'=>$type,'destination_url'=>$url ?: null,'parent_id'=>$parentId ?: null,'display_order'=>$order,'menu_icon'=>$icon ?: null,'link_target'=>$target,'is_active'=>isset($data['is_active']) ? 1 : 0,'required_auth'=>$auth,'required_role'=>$role,'menu_location'=>$location,'publish_status'=>$status,'updated_by'=>$actorId];
        if ($id === null) {
            $fields['created_by'] = $actorId;
            $query = $this->db->prepare('INSERT INTO navigation_menu_items (title,slug,menu_type,destination_url,parent_id,display_order,menu_icon,link_target,is_active,required_auth,required_role,menu_location,publish_status,created_by,updated_by) VALUES (:title,:slug,:menu_type,:destination_url,:parent_id,:display_order,:menu_icon,:link_target,:is_active,:required_auth,:required_role,:menu_location,:publish_status,:created_by,:updated_by)');
            $query->execute($fields);
            return (int)$this->db->lastInsertId();
        }
        $fields['id'] = $id;
        $query = $this->db->prepare('UPDATE navigation_menu_items SET title=:title,slug=:slug,menu_type=:menu_type,destination_url=:destination_url,parent_id=:parent_id,display_order=:display_order,menu_icon=:menu_icon,link_target=:link_target,is_active=:is_active,required_auth=:required_auth,required_role=:required_role,menu_location=:menu_location,publish_status=:publish_status,updated_by=:updated_by WHERE id=:id');
        $query->execute($fields);
        return $id;
    }

    public function reorder(array $ids): void
    {
        if (count($ids) > 200) throw new InvalidArgumentException('Too many menu entries to reorder.');
        $current = array_map('intval', $this->db->query('SELECT id FROM navigation_menu_items')->fetchAll(PDO::FETCH_COLUMN));
        $submitted = array_map('intval', $ids);
        sort($current); $check = $submitted; sort($check);
        if (count($submitted) !== count(array_unique($submitted)) || $check !== $current) throw new InvalidArgumentException('Reload the menu list before saving its order.');
        $update = $this->db->prepare('UPDATE navigation_menu_items SET display_order = :display_order, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        foreach (array_values($ids) as $position => $id) {
            $validId = filter_var($id, FILTER_VALIDATE_INT);
            if ($validId === false) throw new InvalidArgumentException('Invalid menu ordering.');
            $update->execute(['display_order'=>$position, 'id'=>$validId]);
        }
    }

    public function delete(int $id): bool
    {
        $query = $this->db->prepare('DELETE FROM navigation_menu_items WHERE id = :id');
        $query->execute(['id'=>$id]);
        return $query->rowCount() > 0;
    }

    private function tree(array $rows, ?int $parentId): array
    {
        $nodes = [];
        foreach ($rows as $row) {
            $rowParent = $row['parent_id'] === null ? null : (int)$row['parent_id'];
            if ($rowParent !== $parentId) continue;
            $row['id'] = (int)$row['id'];
            $row['children'] = $this->tree($rows, $row['id']);
            $nodes[] = $row;
        }
        return $nodes;
    }
}
