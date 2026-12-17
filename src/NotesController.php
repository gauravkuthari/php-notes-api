<?php
declare(strict_types=1);

final class NotesController
{
    public function __construct(private PDO $db)
    {
    }

    public function index(): void
    {
        $rows = $this->db->query('SELECT * FROM notes ORDER BY id DESC')->fetchAll();
        respond(200, ['data' => $rows]);
    }

    public function show(string $id): void
    {
        respond(200, ['data' => $this->find($id)]);
    }

    public function create(): void
    {
        $input = $this->input();
        $now   = gmdate('c');

        $stmt = $this->db->prepare(
            'INSERT INTO notes (title, body, created_at, updated_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$input['title'], $input['body'], $now, $now]);

        respond(201, ['data' => $this->find((string) $this->db->lastInsertId())]);
    }

    public function update(string $id): void
    {
        $this->find($id); // 404 if missing
        $input = $this->input();

        $stmt = $this->db->prepare(
            'UPDATE notes SET title = ?, body = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$input['title'], $input['body'], gmdate('c'), (int) $id]);

        respond(200, ['data' => $this->find($id)]);
    }

    public function delete(string $id): void
    {
        $this->find($id); // 404 if missing
        $this->db->prepare('DELETE FROM notes WHERE id = ?')->execute([(int) $id]);
        respond(200, ['message' => 'Deleted.']);
    }

    /**
     * Load one note or stop with a 404.
     */
    private function find(string $id): array
    {
        if (!ctype_digit($id)) {
            respond(404, ['error' => 'Note not found.']);
        }

        $stmt = $this->db->prepare('SELECT * FROM notes WHERE id = ?');
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();

        if (!$row) {
            respond(404, ['error' => 'Note not found.']);
        }
        return $row;
    }

    /**
     * Read and validate the JSON request body.
     *
     * @return array{title: string, body: string}
     */
    private function input(): array
    {
        $data = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($data)) {
            respond(400, ['error' => 'Request body must be valid JSON.']);
        }

        $title = isset($data['title']) && is_string($data['title']) ? trim($data['title']) : '';
        $body  = isset($data['body']) && is_string($data['body']) ? trim($data['body']) : '';

        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($title) > 120) {
            $errors['title'] = 'Title must be 120 characters or fewer.';
        }
        if (mb_strlen($body) > 5000) {
            $errors['body'] = 'Body must be 5000 characters or fewer.';
        }

        if ($errors) {
            respond(422, ['error' => 'Validation failed.', 'fields' => $errors]);
        }

        return ['title' => $title, 'body' => $body];
    }
}
