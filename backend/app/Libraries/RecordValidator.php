<?php

namespace App\Libraries;

/**
 * Checks a visit sent by the browser and turns it into clean values.

 * The React form does friendly checks too, but those can be bypassed by anyone
 * who calls the API directly. The server check is the one that counts.

 * Usage:
 *   $validator = new RecordValidator();
 *   $data      = $validator->validate($input);
 *   if ($validator->errors !== []) { ...show them... }

 * Error keys say where the problem is, such as "prescriptions.glasses.OD.axis".
 */
class RecordValidator
{
    /** @var array<string, string> */
    public array $errors = [];

    /** field => [lowest, highest, step]. A null step allows any value. */
    private const NUMBERS = [
        'sphere'     => [-30, 30, 0.25],
        'cylinder'   => [-12, 12, 0.25],
        'add_power'  => [0, 5, 0.25],
        'prism'      => [0, 20, null],
        'pd'         => [20, 45, 0.1], // The database column keeps one decimal.
        'base_curve' => [7, 10.5, null],
        'diameter'   => [8, 18, null],
    ];

    private const CONTACT_ONLY = ['base_curve', 'diameter', 'brand'];
    private const GLASSES_ONLY = ['prism', 'base', 'pd'];

    public function validate(array $input): array
    {
        $this->errors = [];

        $record = [
            'visit_date'    => $this->date($input, 'visit_date', 'visit_date'),
            'clinic'        => $this->text($input, 'clinic', 'clinic', 150),
            'doctor'        => $this->text($input, 'doctor', 'doctor', 150),
            'notes'         => $this->text($input, 'notes', 'notes', 5000),
            'next_exam_due' => $this->date($input, 'next_exam_due', 'next_exam_due'),
        ];

        if ($record['visit_date'] === null) {
            $this->errors['visit_date'] ??= 'Enter the date of your visit.';
        } elseif ($record['visit_date'] > gmdate('Y-m-d', time() + 86400)) {
            // The server clock is UTC, so "today" may already be tomorrow for you.
            $this->errors['visit_date'] = 'The visit date cannot be in the future.';
        } elseif ($record['next_exam_due'] !== null && $record['next_exam_due'] <= $record['visit_date']) {
            $this->errors['next_exam_due'] = 'The next exam must be after this visit.';
        }

        return [
            'record'        => $record,
            'prescriptions' => $this->prescriptions($input['prescriptions'] ?? []),
            'eyewear'       => $this->eyewear($input['eyewear'] ?? []),
        ];
    }

    private function prescriptions(mixed $rows): array
    {
        if (! is_array($rows)) {
            $this->errors['prescriptions'] = 'The prescription could not be read.';

            return [];
        }

        $lines = [];

        foreach ($rows as $row) {
            $type = is_array($row) ? ($row['lens_type'] ?? null) : null;
            $eye  = is_array($row) ? ($row['eye'] ?? null) : null;

            if (! in_array($type, ['glasses', 'contacts'], true) || ! in_array($eye, ['OD', 'OS'], true)) {
                $this->errors['prescriptions'] = 'Each prescription line needs a lens type and an eye.';

                continue;
            }

            if (isset($lines["{$type}.{$eye}"])) {
                $this->errors['prescriptions'] = 'There can be only one line per eye for each lens type.';

                continue;
            }

            $line = $this->line($row, $type, "prescriptions.{$type}.{$eye}");

            // An eye left completely blank is simply not saved.
            if (array_filter($line, static fn ($v): bool => $v !== null) !== []) {
                $lines["{$type}.{$eye}"] = ['lens_type' => $type, 'eye' => $eye] + $line;
            }
        }

        return array_values($lines);
    }

    private function line(array $row, string $type, string $at): array
    {
        // Ignore fields that make no sense for this kind of lens.
        foreach ($type === 'glasses' ? self::CONTACT_ONLY : self::GLASSES_ONLY as $field) {
            unset($row[$field]);
        }

        $line = [];

        foreach (self::NUMBERS as $field => [$min, $max, $step]) {
            $line[$field] = $this->number($row, $field, "{$at}.{$field}", $min, $max, $step);
        }

        $axis          = $this->number($row, 'axis', "{$at}.axis", 0, 180, 1);
        $line['axis']  = $axis === null ? null : (int) $axis;
        $line['brand'] = $this->text($row, 'brand', "{$at}.brand", 100);
        $line['base']  = ($row['base'] ?? '') === '' ? null : $row['base'];

        if ($line['base'] !== null && ! in_array($line['base'], ['up', 'down', 'in', 'out'], true)) {
            $this->errors["{$at}.base"] = 'Choose up, down, in or out.';
            $line['base']               = null;
        }

        // Values that only make sense together. A cylinder corrects astigmatism
        // in one direction, and the axis says which direction that is.
        $hasCylinder = $line['cylinder'] !== null && $line['cylinder'] != 0;
        $noErrors    = ! isset($this->errors["{$at}.axis"]) && ! isset($this->errors["{$at}.cylinder"]);

        if ($noErrors && $hasCylinder && $line['axis'] === null) {
            $this->errors["{$at}.axis"] = 'A cylinder needs an axis.';
        } elseif ($noErrors && ! $hasCylinder && $line['axis'] !== null) {
            $this->errors["{$at}.cylinder"] = 'An axis needs a cylinder.';
        }

        if ($line['prism'] !== null && $line['prism'] > 0 && $line['base'] === null) {
            $this->errors["{$at}.base"] ??= 'A prism needs a base direction.';
        } elseif ($line['base'] !== null && $line['prism'] === null) {
            $this->errors["{$at}.prism"] ??= 'A base direction needs a prism.';
        }

        return $line;
    }

    private function eyewear(mixed $rows): array
    {
        if (! is_array($rows) || count($rows) > 20) {
            $this->errors['eyewear'] = 'The eyewear list could not be read.';

            return [];
        }

        $items = [];

        foreach (array_values($rows) as $i => $row) {
            $row  = is_array($row) ? $row : [];
            $type = $row['type'] ?? null;

            if (! in_array($type, ['glasses', 'contacts'], true)) {
                $this->errors["eyewear.{$i}.type"] = 'Choose glasses or contacts.';
            }

            $items[] = [
                'type'          => $type,
                'brand_model'   => $this->text($row, 'brand_model', "eyewear.{$i}.brand_model", 150),
                'purchase_date' => $this->date($row, 'purchase_date', "eyewear.{$i}.purchase_date"),
                'shop'          => $this->text($row, 'shop', "eyewear.{$i}.shop", 150),
                'cost'          => $this->number($row, 'cost', "eyewear.{$i}.cost", 0, 99_999_999, null),
            ];
        }

        return $items;
    }

    private function text(array $row, string $field, string $at, int $max): ?string
    {
        $value = $row[$field] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            $this->errors[$at] = 'This must be text.';

            return null;
        }

        $value = trim($value);

        if (mb_strlen($value) > $max) {
            $this->errors[$at] = "Use at most {$max} characters.";
        }

        return $value === '' ? null : $value;
    }

    private function date(array $row, string $field, string $at): ?string
    {
        $value = $row[$field] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        // createFromFormat accepts 2026-02-31 and rolls it over to March, so
        // format it back and compare to catch dates that do not exist.
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

        if ($date === false || $date->format('Y-m-d') !== $value || $value < '1900-01-01') {
            $this->errors[$at] = 'Enter a real date.';

            return null;
        }

        return $value;
    }

    private function number(array $row, string $field, string $at, float $min, float $max, ?float $step): ?string
    {
        $value = $row[$field] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        $value = is_scalar($value) ? trim((string) $value) : '';

        // Prescriptions often write zero power as "PL" or "plano".
        if (in_array(strtolower($value), ['pl', 'plano'], true)) {
            $value = '0';
        }

        if (preg_match('/^[+-]?\d{1,8}(\.\d{1,2})?$/', $value) !== 1) {
            $this->errors[$at] = 'Enter a number with at most two decimals.';

            return null;
        }

        $number = (float) $value;

        if ($number < $min || $number > $max) {
            $this->errors[$at] = "Must be between {$min} and {$max}.";
        } elseif ($step !== null && (int) round($number * 100) % (int) round($step * 100) !== 0) {
            // Compare whole hundredths: 0.25 steps are exact as integers,
            // while decimals in floating point can be off by a tiny amount.
            $this->errors[$at] = $step === 1.0 ? 'Must be a whole number.' : "Must be in steps of {$step}.";
        }

        return number_format($number, 2, '.', '');
    }
}
