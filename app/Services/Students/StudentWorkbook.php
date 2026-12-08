<?php

namespace App\Services\Students;

use App\Http\Requests\Students\StudentFields;
use App\Models\EducationCenter;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class StudentWorkbook
{
    private const MAX_ROWS = 500;

    private const MAX_UNZIPPED_BYTES = 30 * 1024 * 1024;

    private const HEADERS = [
        'branch_id' => 'Filial ID *', 'first_name' => 'Ismi *', 'last_name' => 'Familiyasi *', 'middle_name' => 'Otasining ismi',
        'birth_date' => 'Tug‘ilgan sana', 'gender' => 'Jinsi', 'nationality' => 'Millati', 'phone' => 'Telefon', 'second_phone' => 'Ikkinchi telefon',
        'status' => 'Holati', 'admission_year' => 'Qabul yili', 'region_id' => 'Viloyat ID', 'locality_id' => 'Shahar yoki tuman ID', 'address' => 'Manzil',
        'guardian_name' => 'Ota-ona yoki vasiy F.I.Sh.', 'guardian_relationship' => 'Qarindoshligi', 'guardian_phone' => 'Vasiy telefoni',
        'certificate_series' => 'Guvohnoma seriyasi', 'certificate_number' => 'Guvohnoma raqami', 'passport_number' => 'Pasport seriyasi va raqami',
        'pinfl' => 'JSHSHIR', 'passport_issued_at' => 'Pasport berilgan sana', 'guardian_passport_number' => 'Vasiy pasporti',
        'guardian_pinfl' => 'Vasiy JSHSHIR', 'guardian_passport_issued_at' => 'Vasiy pasport berilgan sana',
        'guardian_passport_issuer' => 'Vasiy pasport berilgan joy', 'note' => 'Izoh',
    ];

    private const START_DATE_HEADER = 'Kursni boshlagan sana';

    public function __construct(private StudentContract $students, private StudentWorkbookTemplate $template) {}

    public function download(array $options, ?iterable $students = null): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'lidpro-students-');
        if ($path === false) {
            throw new RuntimeException('Excel faylini yaratib bo‘lmadi.');
        }

        $writer = new Writer;
        try {
            $writer->openToFile($path);
            $sheet = $writer->getCurrentSheet()->setName('O‘quvchilar');
            $header = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('243658');
            if ($students === null) {
                $ranges = $this->template->write($writer, $options, $header);
                $writer->close();
                $this->template->addDropdowns($path, $ranges, self::MAX_ROWS);
            } else {
                $sheet->setColumnWidthForRange(24, 1, count(self::HEADERS) + 5);
                $this->writeExport($writer, $header, $students, $options);
                $writer->close();
            }
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }

        return response()->download($path, $students === null ? 'oquvchilar-shablon.xlsx' : 'oquvchilar.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend();
    }

    private function writeExport(Writer $writer, Style $header, iterable $students, array $options): void
    {
        $columns = [...array_values(self::HEADERS), 'O‘quvchi ID', 'Filial nomi', 'Guruh', 'Arxivlangan sana', self::START_DATE_HEADER];
        $writer->addRow(Row::fromValues($columns, $header));
        foreach ($students as $student) {
            $values = array_map(static function (string $key) use ($student): string {
                $value = $student->{$key};

                return match (true) {
                    $value instanceof DateTimeInterface => $value->format('Y-m-d'),
                    $value instanceof BackedEnum => $value->value,
                    default => (string) $value,
                };
            }, array_keys(self::HEADERS));
            array_push($values, (string) $student->id, $student->branch?->name ?? '', $student->group?->name ?? '', $student->archived_at?->toDateString() ?? '', $student->course_started_on?->toDateString() ?? '');
            $writer->addRow(new Row(array_map(static fn (string $value) => new StringCell($value, null), $values)));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Ma’lumotnoma')->setColumnWidthForRange(35, 1, 3);
        $writer->addRow(Row::fromValues(['Maydon', 'Qabul qilinadigan qiymat'], $header));
        foreach ([
            ['Majburiy maydonlar', 'Filial ID, ismi, familiyasi'],
            ['Sanalar', 'YYYY-MM-DD yoki Excel sanasi'],
            ['Jinsi', 'male / female'],
            ['Holati', 'active / paused / completed'],
            ['Qarindoshligi', 'mother / father / guardian / other'],
            ['Telefon va hujjat raqamlari', 'Matn formatida saqlang'],
            ['Import hajmi', 'Bir faylga 500 tagacha yangi o‘quvchi'],
        ] as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->addRow(Row::fromValues(['Filial ID', 'Filial nomi'], $header));
        foreach ($options['branches'] as $branch) {
            $writer->addRow(new Row([new StringCell((string) $branch->id, null), new StringCell($branch->name, null)]));
        }
        $writer->addRow(Row::fromValues(['Hudud ID', 'Hudud nomi', 'Ota hudud ID'], $header));
        foreach ($options['regions'] as $region) {
            $writer->addRow(Row::fromValues([$region->id, $region->name, $region->region_id]));
        }
    }

    public function import(EducationCenter $center, User $user, string $path): int
    {
        $rows = $this->rows($path);
        $rules = StudentFields::rules($center, $user, documents: true);
        $errors = [];
        foreach ($rows as $line => &$input) {
            $validator = Validator::make($input, $rules)->after(StudentFields::locality(...));
            if ($validator->fails()) {
                $errors["file.$line"] = array_map(fn (string $message) => "$line-qator: $message", $validator->errors()->all());
            } else {
                $input = $validator->validated();
            }
        }
        unset($input);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($center, $user, $rows): int {
            EducationCenter::query()->whereKey($center->id)->lockForUpdate()->firstOrFail();
            foreach ($rows as $line => $input) {
                $same = Student::query()->where('center_id', $center->id)->where('branch_id', $input['branch_id'])
                    ->where('first_name', $input['first_name'])->where('last_name', $input['last_name'])
                    ->where('phone', $input['phone'] ?? null)->where('birth_date', $input['birth_date'] ?? null);
                if ($same->exists()) {
                    throw ValidationException::withMessages(["file.$line" => "$line-qator: shu ma’lumotlar bilan o‘quvchi mavjud."]);
                }
                $this->students->save($center, $user, $input);
            }

            return count($rows);
        });
    }

    private function rows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['file' => 'Yaroqli XLSX faylini tanlang.']);
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'] ?? self::MAX_UNZIPPED_BYTES + 1;
                if ($size > self::MAX_UNZIPPED_BYTES) {
                    throw ValidationException::withMessages(['file' => 'Excel faylining ochilgan hajmi juda katta.']);
                }
            }
        } finally {
            $zip->close();
        }

        $reader = new Reader;
        $rows = [];
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                $columns = null;
                $compact = false;
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $values = $row->toArray();
                    if ($columns === null) {
                        $compact = array_slice($values, 0, count(StudentWorkbookTemplate::HEADERS)) === array_values(StudentWorkbookTemplate::HEADERS);
                        if ($compact) {
                            $columns = array_keys(StudentWorkbookTemplate::HEADERS);
                        } elseif (array_slice($values, 0, count(self::HEADERS)) === array_values(self::HEADERS)) {
                            $columns = array_keys(self::HEADERS);
                            $startDate = count(self::HEADERS) + 4;
                            if (($values[$startDate] ?? null) === self::START_DATE_HEADER) {
                                $columns[$startDate] = 'course_started_on';
                            }
                        } else {
                            throw ValidationException::withMessages(['file' => 'Ustunlar LidPro import shabloniga mos kelmadi.']);
                        }

                        continue;
                    }
                    if (count($rows) >= self::MAX_ROWS) {
                        throw ValidationException::withMessages(['file' => 'Bir fayldagi limit — '.self::MAX_ROWS.' o‘quvchi.']);
                    }
                    $input = [];
                    foreach ($columns as $index => $key) {
                        if (($row->getCells()[$index] ?? null) instanceof FormulaCell) {
                            throw ValidationException::withMessages(["file.$line" => "$line-qator: formulalar qabul qilinmaydi."]);
                        }
                        $value = $values[$index] ?? null;
                        $text = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : trim((string) $value);
                        if ($text !== '') {
                            $input[$key] = $compact && in_array($key, ['branch_id', 'region_id', 'locality_id'], true) &&
                                preg_match('/ \[([1-9][0-9]*)\]$/D', $text, $matches)
                                ? $matches[1]
                                : $text;
                        }
                    }
                    if ($input !== []) {
                        if (array_key_exists('region_id', $input) || array_key_exists('locality_id', $input)) {
                            $input += ['region_id' => null, 'locality_id' => null];
                        }
                        $rows[$line] = $input;
                    }
                }
                break;
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Excel faylini o‘qib bo‘lmadi. Shablonni qayta yuklab ko‘ring.']);
        } finally {
            $reader->close();
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Faylda import uchun o‘quvchilar yo‘q.']);
        }

        return $rows;
    }
}
