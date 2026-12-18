<?php
declare(strict_types=1);

final class MediaRepository
{
    private const MAX_UPLOAD_BYTES = 8 * 1024 * 1024;
    private const MAX_GALLERY_FILES = 20;
    private const MAX_DOCUMENT_FILES = 10;
    private const MAX_IMAGE_PIXELS = 10_000_000;
    private const OUTPUT_MAX_WIDTH = 1920;
    private const OUTPUT_MAX_HEIGHT = 1440;

    public function __construct(private readonly PDO $db) {}

    public function prepareUploads(array $files): array
    {
        $uploads = [];
        $errors = [];
        $featured = $files['featured_image'] ?? null;
        if (is_array($featured) && isset($featured['error']) && (int)$featured['error'] !== UPLOAD_ERR_NO_FILE) {
            $item = $this->inspectUpload($featured, 'featured', $errors);
            if ($item) $uploads[] = $item;
        }

        $gallery = $files['gallery_images'] ?? null;
        if (is_array($gallery) && isset($gallery['name']) && is_array($gallery['name'])) {
            $count = count($gallery['name']);
            if ($count > self::MAX_GALLERY_FILES) {
                $errors[] = 'Upload no more than ' . self::MAX_GALLERY_FILES . ' gallery images at once.';
            } else {
                for ($index = 0; $index < $count; $index++) {
                    $file = [
                        'name' => $gallery['name'][$index] ?? '',
                        'type' => $gallery['type'][$index] ?? '',
                        'tmp_name' => $gallery['tmp_name'][$index] ?? '',
                        'error' => $gallery['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $gallery['size'][$index] ?? 0,
                    ];
                    if ((int)$file['error'] === UPLOAD_ERR_NO_FILE) continue;
                    $item = $this->inspectUpload($file, 'gallery', $errors);
                    if ($item) $uploads[] = $item;
                }
            }
        }
        foreach ([
            'floor_plan_files' => 'floor_plan',
            'attachment_files' => 'attachment',
        ] as $fieldName => $mediaType) {
            $field = $files[$fieldName] ?? null;
            if (!is_array($field) || !isset($field['name']) || !is_array($field['name'])) continue;
            $count = count($field['name']);
            if ($count > self::MAX_DOCUMENT_FILES) {
                $errors[] = 'Upload no more than ' . self::MAX_DOCUMENT_FILES . ' files in each document section at once.';
                continue;
            }
            for ($index = 0; $index < $count; $index++) {
                $file = [
                    'name' => $field['name'][$index] ?? '',
                    'type' => $field['type'][$index] ?? '',
                    'tmp_name' => $field['tmp_name'][$index] ?? '',
                    'error' => $field['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $field['size'][$index] ?? 0,
                ];
                if ((int)$file['error'] === UPLOAD_ERR_NO_FILE) continue;
                $mime = $this->uploadedMime($file, $errors);
                if ($mime === null) continue;
                if ($mime === 'application/pdf') {
                    $item = $this->inspectPdfUpload($file, $mediaType, $errors);
                } elseif ($mediaType === 'floor_plan' && in_array($mime, ['image/jpeg','image/png','image/webp'], true)) {
                    $item = $this->inspectUpload($file, $mediaType, $errors);
                } else {
                    $errors[] = $mediaType === 'floor_plan'
                        ? 'Floor plans must be PDF, JPEG, PNG, or WebP files.'
                        : 'Attachments must be PDF files.';
                    $item = null;
                }
                if ($item) $uploads[] = $item;
            }
        }
        return [$uploads, $errors];
    }

    public function forProperty(int $propertyId): array
    {
        $query = $this->db->prepare("SELECT id, property_id, media_type, original_name, mime_type, file_size, alt_text, sort_order FROM property_media WHERE property_id = :property_id AND media_type IN ('featured','gallery') ORDER BY CASE WHEN media_type = 'featured' THEN 0 ELSE 1 END, sort_order, id");
        $query->execute(['property_id' => $propertyId]);
        return $query->fetchAll();
    }

    public function documentsForProperty(int $propertyId): array
    {
        $query = $this->db->prepare("SELECT id, property_id, media_type, storage_key, original_name, mime_type, file_size, sort_order FROM property_media WHERE property_id = :property_id AND media_type IN ('floor_plan','attachment') ORDER BY CASE WHEN media_type = 'floor_plan' THEN 0 ELSE 1 END, sort_order, id");
        $query->execute(['property_id' => $propertyId]);
        return $query->fetchAll();
    }

    public function library(int $limit = 30, int $offset = 0, array $filters = []): array
    {
        [$where, $params] = $this->libraryWhere($filters);
        $query = $this->db->prepare("SELECT m.id, m.property_id, m.media_type, m.original_name, m.mime_type, m.file_size, m.alt_text, m.created_at, p.title AS property_title, p.publication_status, COALESCE(u.email, 'Staff') AS uploaded_by FROM property_media m LEFT JOIN properties p ON p.id = m.property_id LEFT JOIN users u ON u.id = p.author_id WHERE " . implode(' AND ', $where) . " ORDER BY m.created_at DESC, m.id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) $query->bindValue(':' . $key, $value);
        $query->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countLibraryImages(array $filters = []): int
    {
        [$where, $params] = $this->libraryWhere($filters);
        $query = $this->db->prepare('SELECT COUNT(*) FROM property_media m LEFT JOIN properties p ON p.id = m.property_id WHERE ' . implode(' AND ', $where));
        $query->execute($params);
        return (int)$query->fetchColumn();
    }

    public function libraryDates(): array
    {
        return $this->db->query("SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') AS month_key FROM property_media ORDER BY month_key DESC")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findLibraryItem(int $mediaId): ?array
    {
        $query = $this->db->prepare("SELECT m.id, m.property_id, m.media_type, m.original_name, m.mime_type, m.file_size, m.alt_text, m.created_at, p.title AS property_title, p.publication_status, COALESCE(u.email, 'Staff') AS uploaded_by FROM property_media m LEFT JOIN properties p ON p.id = m.property_id LEFT JOIN users u ON u.id = p.author_id WHERE m.id = :id AND m.media_type IN ('featured','gallery','floor_plan','attachment') LIMIT 1");
        $query->execute(['id' => $mediaId]);
        return $query->fetch() ?: null;
    }

    public function updateLibraryAltText(int $mediaId, string $altText): bool
    {
        $query = $this->db->prepare("UPDATE property_media SET alt_text = :alt_text WHERE id = :id AND media_type IN ('featured','gallery','floor_plan')");
        $query->execute(['alt_text' => $altText, 'id' => $mediaId]);
        return $query->rowCount() > 0;
    }

    private function libraryWhere(array $filters): array
    {
        $where = ["m.media_type IN ('featured','gallery','floor_plan','attachment')"];
        $params = [];
        $type = $filters['type'] ?? '';
        if ($type === 'images') $where[] = "m.mime_type LIKE 'image/%'";
        elseif ($type === 'pdfs') $where[] = "m.mime_type = 'application/pdf'";
        elseif ($type === 'documents') $where[] = "m.mime_type NOT LIKE 'image/%' AND m.mime_type <> 'application/pdf'";
        if (!empty($filters['date']) && preg_match('/^\\d{4}-\\d{2}$/', (string)$filters['date'])) {
            $where[] = "DATE_FORMAT(m.created_at, '%Y-%m') = :media_date";
            $params['media_date'] = $filters['date'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(m.original_name LIKE :media_search OR m.alt_text LIKE :media_search OR p.title LIKE :media_search)';
            $params['media_search'] = '%' . $filters['q'] . '%';
        }
        return [$where, $params];
    }

    public function reorderGallery(int $propertyId, mixed $submittedOrder): bool
    {
        if (!is_array($submittedOrder)) throw new InvalidArgumentException('Gallery order is invalid.');
        $query = $this->db->prepare("SELECT id FROM property_media WHERE property_id = :property_id AND media_type = 'gallery' ORDER BY sort_order, id FOR UPDATE");
        $query->execute(['property_id' => $propertyId]);
        $currentIds = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
        if (!$currentIds && !$submittedOrder) return false;
        if (count($currentIds) !== count($submittedOrder)) throw new InvalidArgumentException('Reload the property editor before changing the gallery order.');

        $ordered = [];
        foreach ($submittedOrder as $mediaId => $position) {
            if (!is_scalar($mediaId) || !is_scalar($position)) throw new InvalidArgumentException('Gallery order is invalid.');
            $id = filter_var((string)$mediaId, FILTER_VALIDATE_INT);
            $order = filter_var($position, FILTER_VALIDATE_INT);
            if ($id === false || $order === false || $order < 0 || !in_array((int)$id, $currentIds, true)) {
                throw new InvalidArgumentException('Gallery order is invalid.');
            }
            $ordered[(int)$order] = (int)$id;
        }
        if (count($ordered) !== count($currentIds)) throw new InvalidArgumentException('Gallery order contains duplicate positions.');
        ksort($ordered);
        if (array_keys($ordered) !== range(0, count($currentIds) - 1) || count(array_unique($ordered)) !== count($currentIds)) {
            throw new InvalidArgumentException('Gallery order must include every gallery image exactly once.');
        }
        if (array_values($ordered) === $currentIds) return false;

        $update = $this->db->prepare("UPDATE property_media SET sort_order = :sort_order WHERE id = :id AND property_id = :property_id AND media_type = 'gallery'");
        foreach ($ordered as $position => $mediaId) {
            $update->execute(['sort_order' => $position, 'id' => $mediaId, 'property_id' => $propertyId]);
        }
        return true;
    }

    public function updateImageAltText(int $propertyId, mixed $submittedAltText): bool
    {
        if (!is_array($submittedAltText)) throw new InvalidArgumentException('Image descriptions are invalid.');
        $query = $this->db->prepare("SELECT id, alt_text FROM property_media WHERE property_id = :property_id AND media_type IN ('featured','gallery') ORDER BY id FOR UPDATE");
        $query->execute(['property_id' => $propertyId]);
        $currentRows = $query->fetchAll();
        $currentIds = array_map(static fn(array $row): int => (int)$row['id'], $currentRows);
        $currentAltText = [];
        foreach ($currentRows as $row) $currentAltText[(int)$row['id']] = (string)($row['alt_text'] ?? '');
        if (!$currentIds && !$submittedAltText) return false;
        if (count($currentIds) !== count($submittedAltText)) throw new InvalidArgumentException('Reload the property editor before updating image descriptions.');

        $descriptions = [];
        foreach ($submittedAltText as $mediaId => $altText) {
            if (!is_scalar($mediaId) || !is_string($altText)) throw new InvalidArgumentException('Image descriptions are invalid.');
            $id = filter_var((string)$mediaId, FILTER_VALIDATE_INT);
            if ($id === false || !in_array((int)$id, $currentIds, true)) throw new InvalidArgumentException('Image descriptions are invalid.');
            $description = trim($altText);
            if (mb_strlen($description) > 255) throw new InvalidArgumentException('Image descriptions must be 255 characters or fewer.');
            $descriptions[(int)$id] = $description;
        }
        if (count($descriptions) !== count($currentIds)) throw new InvalidArgumentException('Image descriptions must include every image exactly once.');

        $changed = false;
        $update = $this->db->prepare("UPDATE property_media SET alt_text = :alt_text WHERE id = :id AND property_id = :property_id AND media_type IN ('featured','gallery')");
        foreach ($descriptions as $mediaId => $description) {
            if ($currentAltText[$mediaId] === $description) continue;
            $update->execute(['alt_text' => $description, 'id' => $mediaId, 'property_id' => $propertyId]);
            $changed = true;
        }
        return $changed;
    }

    public function saveUploads(?int $propertyId, array $uploads, string $altText, ?int $selectedPrimaryId): array
    {
        $storedKeys = [];
        try {
            $primaryId = null;
            foreach ($uploads as $upload) {
                $mediaType = $upload['media_type'];
                if ($propertyId !== null && $mediaType === 'featured') {
                    $this->demoteFeatured($propertyId);
                }
                $storageOwnerId = $propertyId ?? 0;
                $stored = $upload['mime_type'] === 'application/pdf'
                    ? $this->storePdf($storageOwnerId, $upload)
                    : $this->storeWebp($storageOwnerId, $upload);
                $storedKeys[] = $stored['storage_key'];
                $sortOrder = $propertyId === null ? 0 : $this->nextSortOrder($propertyId);
                $query = $this->db->prepare('INSERT INTO property_media (property_id, media_type, storage_key, original_name, mime_type, file_size, alt_text, sort_order) VALUES (:property_id, :media_type, :storage_key, :original_name, :mime_type, :file_size, :alt_text, :sort_order)');
                $query->execute([
                    'property_id' => $propertyId,
                    'media_type' => $mediaType,
                    'storage_key' => $stored['storage_key'],
                    'original_name' => mb_substr($upload['original_name'], 0, 255),
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'alt_text' => mb_substr(trim($altText), 0, 255),
                    'sort_order' => $sortOrder,
                ]);
                if ($mediaType === 'featured') $primaryId = (int)$this->db->lastInsertId();
            }

            if ($primaryId === null && $selectedPrimaryId !== null) {
                $check = $this->db->prepare("SELECT media_type FROM property_media WHERE id = :id AND property_id = :property_id AND media_type IN ('featured','gallery') LIMIT 1");
                $check->execute(['id' => $selectedPrimaryId, 'property_id' => $propertyId]);
                $currentType = $check->fetchColumn();
                if ($currentType === false) {
                    throw new RuntimeException('Choose a valid image for the featured photo.');
                }
                if ($currentType !== 'featured') {
                    $this->demoteFeatured($propertyId);
                    $promote = $this->db->prepare("UPDATE property_media SET media_type = 'featured' WHERE id = :id AND property_id = :property_id");
                    $promote->execute(['id' => $selectedPrimaryId, 'property_id' => $propertyId]);
                }
            }
            return $storedKeys;
        } catch (Throwable $error) {
            $this->deleteStoredFiles($storedKeys);
            throw $error;
        }
    }

    public function findForDelivery(int $mediaId): ?array
    {
        $query = $this->db->prepare("SELECT m.id, m.property_id, m.media_type, m.storage_key, m.original_name, m.mime_type, m.file_size, p.publication_status FROM property_media m LEFT JOIN properties p ON p.id = m.property_id WHERE m.id = :id AND m.media_type IN ('featured','gallery','floor_plan','attachment') LIMIT 1");
        $query->execute(['id' => $mediaId]);
        $media = $query->fetch();
        return $media ?: null;
    }

    public function remove(int $mediaId, ?int $propertyId): bool
    {
        $sql = "SELECT storage_key FROM property_media WHERE id = :id AND media_type IN ('featured','gallery','floor_plan','attachment') AND " . ($propertyId === null ? 'property_id IS NULL' : 'property_id = :property_id') . ' LIMIT 1';
        $query = $this->db->prepare($sql);
        $params = ['id' => $mediaId]; if ($propertyId !== null) $params['property_id'] = $propertyId;
        $query->execute($params);
        $storageKey = $query->fetchColumn();
        if (!is_string($storageKey)) return false;

        $delete = $this->db->prepare('DELETE FROM property_media WHERE id = :id AND ' . ($propertyId === null ? 'property_id IS NULL' : 'property_id = :property_id'));
        $delete->execute($params);
        $this->deleteStoredFiles([$storageKey]);
        return true;
    }

    public function deleteStoredFiles(array $storageKeys): void
    {
        foreach ($storageKeys as $storageKey) {
            $path = $this->storedFilePath((string)$storageKey);
            if ($path && is_file($path)) @unlink($path);
        }
    }

    public function deliver(array $media): never
    {
        $isImage = $media['mime_type'] === 'image/webp'
            && in_array($media['media_type'], ['featured','gallery','floor_plan'], true)
            && preg_match('#^properties/\d+/[a-f0-9]{32}\.webp$#', (string)$media['storage_key']);
        $isPdf = $media['mime_type'] === 'application/pdf'
            && in_array($media['media_type'], ['floor_plan','attachment'], true)
            && preg_match('#^properties/\d+/[a-f0-9]{32}\.pdf$#', (string)$media['storage_key']);
        if (!$isImage && !$isPdf) {
            http_response_code(404);
            exit;
        }
        $path = $this->storedFilePath((string)$media['storage_key']);
        if (!$path || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . ($isImage ? 'image/webp' : 'application/pdf'));
        header('Content-Length: ' . (string)filesize($path));
        header('X-Content-Type-Options: nosniff');
        $isPublic = $media['publication_status'] === 'published'
            && $media['media_type'] !== 'attachment';
        header('Cache-Control: ' . ($isPublic && $isImage ? 'public, max-age=86400' : 'private, no-store'));
        if ($isPdf) {
            $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)$media['original_name'])) ?: 'property-document.pdf';
            if (!str_ends_with(strtolower($filename), '.pdf')) $filename .= '.pdf';
            header('Content-Security-Policy: sandbox; default-src \'none\'');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        } else {
            header('Content-Disposition: inline; filename="property-image.webp"');
        }
        readfile($path);
        exit;
    }

    private function inspectUpload(array $file, string $mediaType, array &$errors): ?array
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $errors[] = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'An image exceeds PHP\'s upload size limit. Increase upload_max_filesize and post_max_size in the active PHP configuration.',
                UPLOAD_ERR_PARTIAL => 'An image upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'PHP temporary upload storage is not configured.',
                UPLOAD_ERR_CANT_WRITE => 'PHP could not write an uploaded image to temporary storage.',
                default => 'An image could not be uploaded. Please try again.',
            };
            return null;
        }
        $tmpName = $file['tmp_name'] ?? '';
        $size = (int)($file['size'] ?? 0);
        if (!is_string($tmpName) || !is_uploaded_file($tmpName) || $size < 1 || $size > self::MAX_UPLOAD_BYTES) {
            $errors[] = 'Each image must be a valid upload no larger than 8 MB.';
            return null;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $image = @getimagesize($tmpName);
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true) || !$image || ($image['mime'] ?? '') !== $mime) {
            $errors[] = 'Only valid JPEG, PNG, or WebP images can be uploaded.';
            return null;
        }
        $width = (int)$image[0];
        $height = (int)$image[1];
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || ($width * $height) > self::MAX_IMAGE_PIXELS) {
            $errors[] = 'An image has dimensions that are too large to process safely.';
            return null;
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            $errors[] = 'The active PHP build needs GD with WebP support enabled to process property images.';
            return null;
        }
        return [
            'tmp_name' => $tmpName,
            'original_name' => basename((string)($file['name'] ?? 'property-image')),
            'mime_type' => $mime,
            'media_type' => $mediaType,
        ];
    }

    private function uploadedMime(array $file, array &$errors): ?string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $errors[] = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'A file exceeds PHP\'s upload size limit. Increase upload_max_filesize and post_max_size in the active PHP configuration.',
                UPLOAD_ERR_PARTIAL => 'A file upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'PHP temporary upload storage is not configured.',
                UPLOAD_ERR_CANT_WRITE => 'PHP could not write an uploaded file to temporary storage.',
                default => 'A file could not be uploaded. Please try again.',
            };
            return null;
        }
        $tmpName = $file['tmp_name'] ?? '';
        $size = (int)($file['size'] ?? 0);
        if (!is_string($tmpName) || !is_uploaded_file($tmpName) || $size < 1 || $size > self::MAX_UPLOAD_BYTES) {
            $errors[] = 'Each document must be a valid upload no larger than 8 MB.';
            return null;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        if (!is_string($mime)) {
            $errors[] = 'PHP could not determine the uploaded file type.';
            return null;
        }
        return $mime;
    }

    private function inspectPdfUpload(array $file, string $mediaType, array &$errors): ?array
    {
        $tmpName = (string)($file['tmp_name'] ?? '');
        $header = file_get_contents($tmpName, false, null, 0, 5);
        if ($header !== '%PDF-') {
            $errors[] = 'The uploaded PDF file is invalid.';
            return null;
        }
        return [
            'tmp_name' => $tmpName,
            'original_name' => basename((string)($file['name'] ?? 'property-document.pdf')),
            'mime_type' => 'application/pdf',
            'media_type' => $mediaType,
        ];
    }

    private function storeWebp(int $propertyId, array $upload): array
    {
        $directory = APP_ROOT . '/var/uploads/properties/' . $propertyId;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create private media storage.');
        }
        $root = realpath(APP_ROOT . '/var/uploads');
        $realDirectory = realpath($directory);
        if (!$root || !$realDirectory || !str_starts_with($realDirectory . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Private media storage path is invalid.');
        }

        $bytes = file_get_contents($upload['tmp_name']);
        $source = $bytes === false ? false : @imagecreatefromstring($bytes);
        unset($bytes);
        if (!$source) throw new RuntimeException('The uploaded image could not be decoded.');

        $source = $this->applyOrientation($source, $upload);
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, self::OUTPUT_MAX_WIDTH / $sourceWidth, self::OUTPUT_MAX_HEIGHT / $sourceHeight);
        $targetWidth = max(1, (int)round($sourceWidth * $scale));
        $targetHeight = max(1, (int)round($sourceHeight * $scale));
        $output = imagecreatetruecolor($targetWidth, $targetHeight);
        if (!$output) {
            unset($source);
            throw new RuntimeException('Could not prepare the uploaded image.');
        }
        imagealphablending($output, false);
        imagesavealpha($output, true);
        $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
        imagefill($output, 0, 0, $transparent);
        imagecopyresampled($output, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
        unset($source);

        $temporary = tempnam($realDirectory, '.image-');
        if ($temporary === false) {
            unset($output);
            throw new RuntimeException('Could not create a temporary image file.');
        }
        $encoded = imagewebp($output, $temporary, 82);
        unset($output);
        if (!$encoded || !is_file($temporary)) {
            @unlink($temporary);
            throw new RuntimeException('Could not convert the image to WebP.');
        }

        $filename = bin2hex(random_bytes(16)) . '.webp';
        $destination = $realDirectory . DIRECTORY_SEPARATOR . $filename;
        if (!rename($temporary, $destination)) {
            @unlink($temporary);
            throw new RuntimeException('Could not store the processed image.');
        }
        return [
            'storage_key' => 'properties/' . $propertyId . '/' . $filename,
            'file_size' => (int)filesize($destination),
            'mime_type' => 'image/webp',
        ];
    }

    private function storePdf(int $propertyId, array $upload): array
    {
        $directory = APP_ROOT . '/var/uploads/properties/' . $propertyId;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create private document storage.');
        }
        $root = realpath(APP_ROOT . '/var/uploads');
        $realDirectory = realpath($directory);
        if (!$root || !$realDirectory || !str_starts_with($realDirectory . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Private document storage path is invalid.');
        }
        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $destination = $realDirectory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($upload['tmp_name'], $destination)) {
            throw new RuntimeException('Could not store the uploaded PDF.');
        }
        @chmod($destination, 0640);
        return [
            'storage_key' => 'properties/' . $propertyId . '/' . $filename,
            'file_size' => (int)filesize($destination),
            'mime_type' => 'application/pdf',
        ];
    }

    private function applyOrientation(mixed $image, array $upload): mixed
    {
        if ($upload['mime_type'] !== 'image/jpeg' || !function_exists('exif_read_data')) return $image;
        $metadata = @exif_read_data($upload['tmp_name']);
        $orientation = (int)($metadata['Orientation'] ?? 1);
        if ($orientation === 2) imageflip($image, IMG_FLIP_HORIZONTAL);
        elseif ($orientation === 3) $image = $this->rotate($image, 180);
        elseif ($orientation === 4) imageflip($image, IMG_FLIP_VERTICAL);
        elseif ($orientation === 5) { imageflip($image, IMG_FLIP_HORIZONTAL); $image = $this->rotate($image, -90); }
        elseif ($orientation === 6) $image = $this->rotate($image, -90);
        elseif ($orientation === 7) { imageflip($image, IMG_FLIP_HORIZONTAL); $image = $this->rotate($image, 90); }
        elseif ($orientation === 8) $image = $this->rotate($image, 90);
        return $image;
    }

    private function rotate(mixed $image, int $degrees): mixed
    {
        $rotated = imagerotate($image, $degrees, 0);
        if ($rotated === false) return $image;
        unset($image);
        return $rotated;
    }

    private function demoteFeatured(int $propertyId): void
    {
        $find = $this->db->prepare("SELECT id FROM property_media WHERE property_id = :property_id AND media_type = 'featured' ORDER BY id");
        $find->execute(['property_id' => $propertyId]);
        $featuredIds = array_map('intval', $find->fetchAll(PDO::FETCH_COLUMN));
        if (!$featuredIds) return;

        $shift = $this->db->prepare("UPDATE property_media SET sort_order = sort_order + :offset WHERE property_id = :property_id AND media_type = 'gallery'");
        $shift->execute(['offset' => count($featuredIds), 'property_id' => $propertyId]);
        $demote = $this->db->prepare("UPDATE property_media SET media_type = 'gallery', sort_order = 0 WHERE id = :id AND property_id = :property_id AND media_type = 'featured'");
        foreach ($featuredIds as $position => $featuredId) {
            $demote->execute(['id' => $featuredId, 'property_id' => $propertyId]);
            if ($position > 0) {
                $reposition = $this->db->prepare("UPDATE property_media SET sort_order = :sort_order WHERE id = :id AND property_id = :property_id AND media_type = 'gallery'");
                $reposition->execute(['sort_order' => $position, 'id' => $featuredId, 'property_id' => $propertyId]);
            }
        }
    }

    private function nextSortOrder(int $propertyId): int
    {
        $query = $this->db->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM property_media WHERE property_id = :property_id');
        $query->execute(['property_id' => $propertyId]);
        return (int)$query->fetchColumn();
    }

    private function storedFilePath(string $storageKey): ?string
    {
        if (!preg_match('#^properties/\d+/[a-f0-9]{32}\.(?:webp|pdf)$#', $storageKey)) return null;
        $root = realpath(APP_ROOT . '/var/uploads');
        if (!$root) return null;
        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storageKey);
        $realPath = realpath($path);
        if (!$realPath || !str_starts_with($realPath, $root . DIRECTORY_SEPARATOR)) return null;
        return $realPath;
    }
}
