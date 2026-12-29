<?php
declare(strict_types=1);

namespace App;

use App\Models\User;
use DateTime;

/**
 * Every form rule in one place, as PURE functions (Chapter 06).
 *
 * Each function takes plain values and returns [cleaned values, errors], where
 * errors are keyed by form field. An empty errors array means the input is valid.
 * Nothing here reads $_POST, the session, the clock or the database, so each
 * rule can be unit-tested on its own. Rules that need the database (a taken
 * email or asset tag, an overlapping booking) stay in the controllers and
 * ReservationService and are covered by the integration tests.
 */
final class Validation
{
    /** The Administrator's New / Edit user form (FR-07, FR-08). There is no password field: the system makes one. */
    public static function user(array $in): array
    {
        [$data, $errors] = self::person($in);
        if (isset($errors['full_name'])) {
            $errors['full_name'] = 'Enter the full name (2–100 characters).';   // someone else's, not "your"
        }
        if (!isset(User::ROLES[$data['role']])) {
            $errors['role'] = 'Choose a role.';
        }
        return [$data, $errors];
    }

    /** Name and email, for both the sign-up form and the Administrator's form. The role is only read here. */
    private static function person(array $in): array
    {
        $data = [
            'full_name' => trim((string) ($in['full_name'] ?? '')),
            'email'     => strtolower(trim((string) ($in['email'] ?? ''))),
            'role'      => (string) ($in['role'] ?? ''),
        ];
        $errors = [];
        if (mb_strlen($data['full_name']) < 2 || mb_strlen($data['full_name']) > 100) {
            $errors['full_name'] = 'Enter your full name (2–100 characters).';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) {
            $errors['email'] = 'Enter a valid email address.';
        }
        return [$data, $errors];
    }

    /** Sign-up form (FR-02 as amended by CR-01). */
    public static function signup(array $in): array
    {
        [$data, $errors] = self::person($in);
        $password = (string) ($in['password'] ?? '');
        $confirm  = (string) ($in['password_confirm'] ?? '');

        // Only Lab Users may self-register; Admin/Technician accounts are created by the Administrator.
        if (!in_array($data['role'], ['RESEARCHER', 'STUDENT'], true)) {
            $errors['role'] = 'Choose Researcher or Student.';
        }
        if (!self::strongPassword($password)) {
            $errors['password'] = 'Use at least 8 characters, with letters and numbers.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }
        return [$data, $errors];
    }

    /** Change Password form (FR-03, FR-06). Whether $current is correct is checked against the database by the controller. */
    public static function newPassword(string $current, string $new, string $confirm): array
    {
        $errors = [];
        if (!self::strongPassword($new)) {
            $errors['new_password'] = 'Use 8–72 characters, with letters and numbers.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'The new password must be different from the current one.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'The two new passwords do not match.';
        }
        return $errors;
    }

    /**
     * 8–72 characters with at least one letter and one digit.
     * 72 is counted in BYTES (strlen), because bcrypt ignores everything after 72 bytes.
     */
    public static function strongPassword(string $password): bool
    {
        return strlen($password) >= 8 && strlen($password) <= 72
            && preg_match('/[A-Za-z]/', $password) === 1 && preg_match('/\d/', $password) === 1;
    }

    /** Add / Edit Equipment form (FR-09, FR-10). Whether the tag is already used is checked by the controller. */
    public static function equipment(array $in, array $categories): array
    {
        $data = [
            'asset_tag'         => strtoupper(trim((string) ($in['asset_tag'] ?? ''))),
            'name'              => trim((string) ($in['name'] ?? '')),
            'category'          => (string) ($in['category'] ?? ''),
            'location'          => trim((string) ($in['location'] ?? '')),
            'description'       => trim((string) ($in['description'] ?? '')),
            'requires_approval' => isset($in['requires_approval']) ? 1 : 0,   // unticked checkboxes aren't sent
        ];

        $errors = [];
        if (!preg_match('/^[A-Z]{2,4}-\d{2,3}$/', $data['asset_tag'])) {
            $errors['asset_tag'] = 'Use 2–4 capital letters, a dash and 2–3 digits, e.g. SP-01.';
        }
        if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Enter a name (up to 100 characters).';
        }
        if (!in_array($data['category'], $categories, true)) {
            $errors['category'] = 'Choose a category.';
        }
        if ($data['location'] === '' || mb_strlen($data['location']) > 100) {
            $errors['location'] = 'Enter a location (up to 100 characters).';
        }
        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'Keep the description to 1000 characters or fewer.';
        }
        $data['description'] = $data['description'] === '' ? null : $data['description'];

        return [$data, $errors];
    }

    /** ['08:00', '08:30', …, '18:00'] built from the lab hours in config.php (BR-01). */
    public static function slotTimes(string $open = LAB_OPEN, string $close = LAB_CLOSE, int $minutes = SLOT_MINUTES): array
    {
        $times = [];
        for ($t = strtotime($open); $t <= strtotime($close); $t += $minutes * 60) {
            $times[] = date('H:i', $t);
        }
        return $times;
    }

    /**
     * Booking form: date and time rules (BR-01, BR-02).
     * $now is passed in (a Unix time) instead of read from the clock, so a test
     * written today gives the same result tomorrow.
     */
    public static function booking(array $in, bool $withEquipment, int $now): array
    {
        $form = [
            'equipment_id' => (int) ($in['equipment_id'] ?? 0),
            'date'    => (string) ($in['date'] ?? ''),
            'start'   => (string) ($in['start'] ?? ''),
            'end'     => (string) ($in['end'] ?? ''),
        ];
        $slots  = self::slotTimes();
        [$form['purpose'], $errors] = self::purpose((string) ($in['purpose'] ?? ''));

        if ($withEquipment && $form['equipment_id'] <= 0) {
            $errors['equipment_id'] = 'Choose the equipment you want to book.';
        }
        $d = DateTime::createFromFormat('!Y-m-d', $form['date']);
        if (!$d || $d->format('Y-m-d') !== $form['date']) {
            $errors['date'] = 'Choose a valid date.';
        }
        if (!in_array($form['start'], array_slice($slots, 0, -1), true)) {
            $errors['start'] = 'Choose a start time between ' . LAB_OPEN . ' and the last slot.';
        }
        if (!in_array($form['end'], array_slice($slots, 1), true)) {
            $errors['end'] = 'Choose an end time up to ' . LAB_CLOSE . '.';
        } elseif (!isset($errors['start']) && $form['end'] <= $form['start']) {
            $errors['end'] = 'The end time must be after the start time.';
        }

        if ($errors === []) {
            $form['start_at'] = $form['date'] . ' ' . $form['start'] . ':00';
            $form['end_at']   = $form['date'] . ' ' . $form['end'] . ':00';
            if (strtotime($form['start_at']) <= $now) {
                $errors['date'] = 'The booking must start in the future.';
            }
        }
        return [$form, $errors];
    }

    /** Purpose of use, optional (FR-22). */
    public static function purpose(string $purpose): array
    {
        $purpose = trim($purpose);
        return [$purpose, mb_strlen($purpose) > 255 ? ['purpose' => 'Keep the purpose to 255 characters or fewer.'] : []];
    }

    /**
     * Date range and grouping of a usage report (UC-06): "from" not after "to", at most one year.
     * @return array{0: array, 1: array<string, string>} [form, errors]
     */
    public static function reportRange(array $in): array
    {
        $form   = ['group' => ($in['group'] ?? '') === 'role' ? 'role' : 'equipment'];
        $errors = [];
        foreach (['from', 'to'] as $field) {
            $value = is_string($in[$field] ?? null) ? $in[$field] : '';
            $date  = \DateTime::createFromFormat('!Y-m-d', $value);
            $form[$field] = $value;
            // years outside this range are typing mistakes, and MySQL can't compare them
            if (!$date || $date->format('Y-m-d') !== $value || $value < '2000-01-01' || $value > '2100-12-31') {
                $errors[$field] = 'Choose a valid date.';
            }
        }
        if ($errors === [] && $form['from'] > $form['to']) {
            $errors['to'] = 'The end date must not be before the start date.';
        } elseif ($errors === [] && $form['to'] >= date('Y-m-d', strtotime($form['from'] . ' +1 year'))) {
            $errors['to'] = 'Choose a period of one year or less.';
        }
        return [$form, $errors];
    }

    /** Rejection message the Administrator writes for the Student (UC-03 3a.3a). */
    public static function rejectionReason(string $reason): array
    {
        $reason = trim($reason);
        $errors = [];
        if (!mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            $errors['rejection_reason'] = 'Enter a message of 5–255 characters. The Student will see it.';
        }
        return [$reason, $errors];
    }
}
