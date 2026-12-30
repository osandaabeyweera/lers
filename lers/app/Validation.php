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
    /**
     * The Administrator's New / Edit user form (FR-07, FR-08). There is no password field: the system makes one.
     * Researchers and Students have an academic profile (FR-41), Technicians a scope and owned items (FR-47, FR-48).
     */
    public static function user(array $in, array $facultyIds, array $categoryIds, array $equipmentIds): array
    {
        [$data, $errors] = self::person($in, $facultyIds);
        $technician    = $data['role'] === 'TECHNICIAN';
        $data['scope'] = $technician ? self::ids($in['scope'] ?? null, $categoryIds) : [];
        $data['owns']  = $technician ? self::ids($in['owns'] ?? null, $equipmentIds) : [];
        if ($technician && $data['scope'] === []) {
            $errors['scope'] = 'Choose at least one category.';
        }
        if (isset($errors['full_name'])) {
            $errors['full_name'] = 'Enter the full name (2–100 characters).';   // someone else's, not "your"
        }
        if (!isset(User::ROLES[$data['role']])) {
            $errors['role'] = 'Choose a role.';
        }
        return [$data, $errors];
    }

    /** Name, email and academic profile, for both the sign-up form and the Administrator's form. The role is only read here. */
    private static function person(array $in, array $facultyIds): array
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

        $labUser = in_array($data['role'], ['RESEARCHER', 'STUDENT'], true);
        $student = $data['role'] === 'STUDENT';
        $data['faculty_id']     = $labUser ? self::oneOf($in['faculty_id'] ?? null, $facultyIds) : null;
        $data['year_of_study']  = $student ? self::oneOf($in['year_of_study'] ?? null, STUDY_YEARS) : null;
        $data['specialization'] = $labUser ? (trim((string) ($in['specialization'] ?? '')) ?: null) : null;
        if ($labUser && $data['faculty_id'] === null) {
            $errors['faculty_id'] = 'Choose a faculty.';
        }
        if ($student && $data['year_of_study'] === null) {
            $errors['year_of_study'] = 'Choose a year of study.';
        }
        if (mb_strlen((string) $data['specialization']) > 100) {
            $errors['specialization'] = 'Keep the specialization to 100 characters or fewer.';
        }
        return [$data, $errors];
    }

    /** Default access rule (FR-42). An empty role, year or specialization means "everyone". */
    public static function accessRule(array $in, array $facultyIds, array $equipmentIds): array
    {
        $role = (string) ($in['role'] ?? '');
        $data = [
            'faculty_id'     => self::oneOf($in['faculty_id'] ?? null, $facultyIds),
            'role'           => in_array($role, ['RESEARCHER', 'STUDENT'], true) ? $role : null,
            'year_of_study'  => $role === 'RESEARCHER' ? null : self::oneOf($in['year_of_study'] ?? null, STUDY_YEARS),   // only Students have a year
            'specialization' => trim((string) ($in['specialization'] ?? '')) ?: null,
            'equipment'      => self::ids($in['equipment'] ?? null, $equipmentIds),
        ];
        $errors = [];
        if ($data['faculty_id'] === null) {
            $errors['faculty_id'] = 'Choose a faculty.';
        }
        if (mb_strlen((string) $data['specialization']) > 100) {
            $errors['specialization'] = 'Keep the specialization to 100 characters or fewer.';
        }
        if ($data['equipment'] === []) {
            $errors['equipment'] = 'Choose at least one item.';
        }
        return [$data, $errors];
    }

    /** The chosen number if it is one of $allowed, else null. */
    private static function oneOf(mixed $value, array $allowed): ?int
    {
        return is_scalar($value) && ctype_digit((string) $value) && in_array((int) $value, $allowed, true) ? (int) $value : null;
    }

    /** The numbers from a list of checkboxes that are in $allowed. */
    private static function ids(mixed $list, array $allowed): array
    {
        $ids = array_map(fn ($value): ?int => self::oneOf($value, $allowed), is_array($list) ? $list : []);
        return array_values(array_unique(array_filter($ids, fn ($id) => $id !== null)));
    }

    /** Sign-up form (FR-02 as amended by CR-01). */
    public static function signup(array $in, array $facultyIds): array
    {
        [$data, $errors] = self::person($in, $facultyIds);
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

    /** Why a Lab User wants access to an item, optional (FR-44). */
    public static function requestReason(string $reason): array
    {
        $reason = trim($reason);
        return [$reason, mb_strlen($reason) > 255 ? ['reason' => 'Keep the reason to 255 characters or fewer.'] : []];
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
        $group  = $in['group'] ?? '';
        $form   = ['group' => in_array($group, ['role', 'week', 'month'], true) ? $group : 'equipment'];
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

    /** Rejection message for the Student (UC-03 3a.3a), or for the user who asked for equipment (FR-46). */
    public static function rejectionReason(string $reason, string $reader = 'The Student'): array
    {
        $reason = trim($reason);
        $errors = [];
        if (!mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            $errors['rejection_reason'] = "Enter a message of 5–255 characters. $reader will see it.";
        }
        return [$reason, $errors];
    }

    /** The condition of equipment, from best to worst (FR-51). */
    public const CONDITIONS = ['GOOD' => 'Good', 'MINOR_ISSUE' => 'Minor issue', 'DAMAGED' => 'Damaged', 'NOT_WORKING' => 'Not working'];

    /** The condition a Technician records when equipment is collected or returned, with a note unless it is Good. */
    public static function condition(string $condition, string $note): array
    {
        $note   = trim($note);
        $errors = [];
        if (!isset(self::CONDITIONS[$condition])) {
            $errors['condition'] = 'Choose the condition of the equipment.';
        } elseif ($condition !== 'GOOD' && $note === '') {
            $errors['note'] = 'Describe the condition in the note.';
        }
        if (mb_strlen($note) > 255) {
            $errors['note'] = 'Keep the note to 255 characters or fewer.';
        }
        return [['condition' => $condition, 'note' => $note ?: null], $errors];
    }

    /**
     * A corrected usage record (FR-54, BR-20). Rules that need the booking or the clock are in HandoverService.
     * An empty return time means the equipment is still out; then there is no condition at return.
     */
    public static function correction(array $in): array
    {
        $text   = fn (string $field): string => trim((string) ($in[$field] ?? ''));
        $data   = ['reason' => $text('reason')];
        $errors = [];
        foreach (['check_in_at' => 'collected', 'check_out_at' => 'returned'] as $field => $what) {
            $time = \DateTime::createFromFormat('!Y-m-d\TH:i', $text($field));
            $data[$field] = $time && $time->format('Y-m-d\TH:i') === $text($field) ? $time->format('Y-m-d H:i:s') : null;
            if ($data[$field] === null && ($field === 'check_in_at' || $text($field) !== '')) {
                $errors[$field] = "Enter the date and time the equipment was $what.";
            }
        }
        foreach (['out', 'in'] as $side) {
            [$state, $wrong] = self::condition($text("condition_$side"), $text("note_$side"));
            if ($side === 'in' && $text('check_out_at') === '') {
                [$state, $wrong] = [['condition' => null, 'note' => null], []];
            }
            $data["condition_$side"] = $state['condition'];
            $data["note_$side"]      = $state['note'];
            foreach ($wrong as $field => $message) {
                $errors["{$field}_$side"] = $message;
            }
        }
        if (mb_strlen($data['reason']) < 5 || mb_strlen($data['reason']) > 255) {
            $errors['reason'] = 'Say why you are correcting the record (5–255 characters).';
        }
        return [$data, $errors];
    }

    /** Why equipment goes to Maintenance (FR-55). */
    public static function maintenance(array $in): array
    {
        $data   = ['reason' => (string) ($in['reason'] ?? ''), 'note' => trim((string) ($in['note'] ?? '')) ?: null];
        $errors = [];
        if (!in_array($data['reason'], ['PLANNED', 'BROKEN'], true)) {
            $errors['reason'] = 'Choose why the equipment goes to maintenance.';
        }
        if (mb_strlen((string) $data['note']) > 255) {
            $errors['note'] = 'Keep the note to 255 characters or fewer.';
        }
        return [$data, $errors];
    }
}
