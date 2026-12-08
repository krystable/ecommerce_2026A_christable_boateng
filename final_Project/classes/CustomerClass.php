<?php
require_once __DIR__ . '/../core/db_class.php';

/** Customer model: register, login, edit, change password, delete. */
class CustomerClass extends db_class
{
    public function email_exists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT customer_id FROM customer WHERE customer_email = ?';
        $params = [strtolower($email)];
        if ($exceptId !== null) {
            $sql .= ' AND customer_id <> ?';
            $params[] = $exceptId;
        }
        return $this->fetch_one($sql, $params) !== null;
    }

    public function register(string $name, string $email, string $password, string $country, string $city, string $contact, ?string $image = null, int $role = 2): int
    {
        $this->execute(
            'INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, customer_image, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT), $country, $city, $contact, $image, $role]
        );
        return $this->last_id();
    }

    /** Returns the customer row (without password) on success, null on failure. */
    public function login(string $email, string $password): ?array
    {
        $row = $this->fetch_one('SELECT * FROM customer WHERE customer_email = ?', [strtolower($email)]);
        if (!$row || !password_verify($password, $row['customer_pass'])) {
            return null;
        }
        if (password_needs_rehash($row['customer_pass'], PASSWORD_DEFAULT)) {
            $this->execute('UPDATE customer SET customer_pass = ? WHERE customer_id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['customer_id']]);
        }
        unset($row['customer_pass']);
        return $row;
    }

    public function get_customer(int $id): ?array
    {
        return $this->fetch_one(
            'SELECT customer_id, customer_name, customer_email, customer_country, customer_city, customer_contact, customer_image, user_role, created_at
             FROM customer WHERE customer_id = ?',
            [$id]
        );
    }

    public function edit(int $id, string $name, string $email, string $country, string $city, string $contact, ?string $image): bool
    {
        $this->execute(
            'UPDATE customer SET customer_name = ?, customer_email = ?, customer_country = ?, customer_city = ?, customer_contact = ?, customer_image = ?
             WHERE customer_id = ?',
            [$name, strtolower($email), $country, $city, $contact, $image, $id]
        );
        return true;
    }

    public function verify_password(int $id, string $password): bool
    {
        $row = $this->fetch_one('SELECT customer_pass FROM customer WHERE customer_id = ?', [$id]);
        return $row !== null && password_verify($password, $row['customer_pass']);
    }

    public function change_password(int $id, string $newPassword): bool
    {
        return $this->execute('UPDATE customer SET customer_pass = ? WHERE customer_id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM customer WHERE customer_id = ?', [$id]) > 0;
    }

    public function count_customers(): int
    {
        return (int) $this->fetch_one('SELECT COUNT(*) n FROM customer WHERE user_role = 2')['n'];
    }
}
