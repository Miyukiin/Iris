<?php

use App\Libraries\RecordValidator;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RecordValidatorTest extends CIUnitTestCase
{
    /** Each case: the fields of a right-eye glasses line, and the field that should complain. */
    public static function lines(): iterable
    {
        yield 'plain sphere' => [['sphere' => '-3.75'], null];
        yield 'plano' => [['sphere' => 'PL'], null];
        yield 'plus sign' => [['sphere' => '+1.50', 'add_power' => '2.25'], null];
        yield 'number instead of text' => [['sphere' => -3.75], null];
        yield 'axis 0' => [['cylinder' => '-1', 'axis' => '0'], null];
        yield 'axis 180' => [['cylinder' => '-1', 'axis' => '180'], null];
        yield 'not a quarter step' => [['sphere' => '-3.70'], 'sphere'];
        yield 'words' => [['sphere' => 'abc'], 'sphere'];
        yield 'list' => [['sphere' => ['1']], 'sphere'];
        yield 'too strong' => [['sphere' => '-31'], 'sphere'];
        yield 'axis too big' => [['cylinder' => '-1', 'axis' => '181'], 'axis'];
        yield 'axis negative' => [['cylinder' => '-1', 'axis' => '-1'], 'axis'];
        yield 'axis fraction' => [['cylinder' => '-1', 'axis' => '90.5'], 'axis'];
        yield 'cylinder without axis' => [['cylinder' => '-1'], 'axis'];
        yield 'axis without cylinder' => [['axis' => '90'], 'cylinder'];
        yield 'prism without base' => [['prism' => '1.5'], 'base'];
        yield 'base without prism' => [['base' => 'up'], 'prism'];
        yield 'unknown base' => [['prism' => '1', 'base' => 'sideways'], 'base'];
        yield 'PD with one decimal' => [['pd' => '31.5'], null];
        yield 'PD with a trailing zero' => [['pd' => '31.50'], null];
        // The database keeps one decimal, so this would silently become 31.3.
        yield 'PD with two decimals' => [['pd' => '31.25'], 'pd'];
    }

    #[DataProvider('lines')]
    public function testPrescriptionLines(array $line, ?string $badField): void
    {
        $validator = new RecordValidator();
        $validator->validate([
            'visit_date'    => '2025-01-01',
            'prescriptions' => [['lens_type' => 'glasses', 'eye' => 'OD'] + $line],
        ]);

        $this->assertSame($badField === null ? [] : ["prescriptions.glasses.OD.{$badField}"], array_keys($validator->errors));
    }

    public static function visits(): iterable
    {
        yield 'no date' => [[], 'visit_date'];
        yield 'impossible date' => [['visit_date' => '2025-02-31'], 'visit_date'];
        yield 'future visit' => [['visit_date' => '2999-01-01'], 'visit_date'];
        yield 'next exam before visit' => [['visit_date' => '2025-02-01', 'next_exam_due' => '2025-01-01'], 'next_exam_due'];
        yield 'long clinic name' => [['visit_date' => '2025-02-01', 'clinic' => str_repeat('x', 151)], 'clinic'];
        yield 'odd eyewear' => [['visit_date' => '2025-02-01', 'eyewear' => [['type' => 'monocle']]], 'eyewear.0.type'];
        yield 'same eye twice' => [['visit_date' => '2025-02-01', 'prescriptions' => [
            ['lens_type' => 'glasses', 'eye' => 'OD', 'sphere' => '1'], ['lens_type' => 'glasses', 'eye' => 'OD', 'sphere' => '2'],
        ]], 'prescriptions'];
    }

    #[DataProvider('visits')]
    public function testVisits(array $input, string $badField): void
    {
        $validator = new RecordValidator();
        $validator->validate($input);
        $this->assertSame([$badField], array_keys($validator->errors));
    }

    public function testBlankEyesAreDropped(): void
    {
        $data = (new RecordValidator())->validate([
            'visit_date'    => '2025-01-01',
            'prescriptions' => [['lens_type' => 'glasses', 'eye' => 'OD', 'sphere' => ''], ['lens_type' => 'contacts', 'eye' => 'OS', 'sphere' => '-1']],
        ]);
        $this->assertCount(1, $data['prescriptions']);
    }
}
