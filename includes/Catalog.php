<?php
final class Catalog
{
    public function __construct(private PDO $db) {}

    public static function connect(): self
    {
        return new self(new PDO(
            getenv('LIBRARY_DSN') ?: 'mysql:host=127.0.0.1;dbname=library_db;charset=utf8mb4',
            getenv('LIBRARY_USER') ?: 'root', getenv('LIBRARY_PASSWORD') ?: '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
        ));
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM books ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function search(array $rows, string $q, string $field, bool $available): array
    {
        $q = trim($q);
        $keys = ['title','author','isbn','category'];
        if (in_array($field, $keys, true)) $keys = [$field];
        return array_filter($rows, static function ($row) use ($keys, $q, $available) {
            if ($available && !$row['available_copies']) return false;
            foreach ($keys as $key) {
                if ($q === '' || mb_stripos($row[$key], $q) !== false) return true;
            }
            return false;
        });
    }

    private static function isbnValid(string $isbn): bool
    {
        $short = preg_match('/^\d{9}[\dX]$/D', $isbn);
        if (!$short && !preg_match('/^97[89]\d{10}$/D', $isbn)) return false;
        $sum = 0;
        foreach (str_split($isbn) as $i => $digit) {
            $weight = $short ? 10 - $i : ($i % 2 ? 3 : 1);
            $sum += ($digit === 'X' ? 10 : (int)$digit) * $weight;
        }
        return $sum % ($short ? 11 : 10) === 0;
    }

    public static function validate(array $input): array
    {
        $data = [];
        foreach (['title'=>200, 'author'=>150, 'category'=>100, 'isbn'=>13] as $key=>$max) {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if ($value === '' || mb_strlen($value) > $max) {
                throw new DomainException(ucfirst($key)." must contain 1 to $max characters.");
            }
            $data[$key] = $value;
        }
        $data['isbn'] = strtoupper($data['isbn']);
        if (!self::isbnValid($data['isbn'])) throw new DomainException('Invalid ISBN format or checksum.');
        foreach (['total_copies','available_copies'] as $key) {
            $value = $input[$key] ?? null;
            if ((!is_string($value) && !is_int($value)) || !ctype_digit((string)$value) || $value > 4294967295) {
                throw new DomainException('Copies must be non-negative whole numbers within range.');
            }
            $data[$key] = (int)$value;
        }
        if (!$data['total_copies'] || $data['available_copies'] > $data['total_copies']) {
            throw new DomainException('Total must be positive and cover all available copies.');
        }
        return $data;
    }

    public function save(array $input, ?int $id): void
    {
        $data = self::validate($input);
        $fields = 'title=:title, author=:author, category=:category, isbn=:isbn,
                   total_copies=:total_copies, available_copies=:available_copies';
        $sql = "INSERT INTO books SET $fields";
        if ($id !== null) {
            $data['id'] = $id;
            $sql = "UPDATE books SET $fields WHERE id=:id";
        }
        try {
            $statement = $this->db->prepare($sql);
            $statement->execute($data);
            if ($id !== null && !$statement->rowCount()) {
                $check = $this->db->prepare('SELECT 1 FROM books WHERE id=?');
                $check->execute([$id]);
                if (!$check->fetchColumn()) throw new DomainException('Book not found.');
            }
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) throw new DomainException('ISBN already exists.');
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        try {
            $statement = $this->db->prepare('DELETE FROM books WHERE id=?');
            $statement->execute([$id]);
            if (!$statement->rowCount()) throw new DomainException('Book not found.');
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1451) throw new DomainException('A loan or reservation references this book.');
            throw $e;
        }
    }
}
