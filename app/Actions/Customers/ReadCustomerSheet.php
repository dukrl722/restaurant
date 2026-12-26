<?php

declare(strict_types = 1);

namespace App\Actions\Customers;

use App\Enums\CustomerCategory;
use App\Enums\Locale;
use App\Support\Csv;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReadCustomerSheet
{
    public const int MAX_PEOPLE = 2000;

    private const array COLUMNS = ['name' => 'Name', 'email' => 'Email', 'category' => 'Category', 'registration' => 'Registration number'];

    /** @return array<int, array{name: string, email: string, category: string, registration: string|null}> */
    public function handle(string $path): array
    {
        $rows    = Csv::read($path);
        $header  = array_map($this->simplify(...), array_shift($rows) ?? []);
        $columns = array_map(fn(string $label): int | false => $this->findColumn($header, $label), self::COLUMNS);

        foreach (['name', 'email', 'registration'] as $column) {
            if ($columns[$column] === false) {
                $this->fail(__('The column “:column” was not found in the first line of the file.', ['column' => __(self::COLUMNS[$column])]));
            }
        }

        $categories = $this->listCategoryNames();
        $people     = [];

        foreach ($rows as $index => $row) {
            if (implode('', $row) === '') {
                continue;
            }

            $values   = array_map(fn(int | false $column): string => $column === false ? '' : $row[$column] ?? '', $columns);
            $category = $this->simplify($values['category']);

            $people[$index + 2] = [
                'name'         => $values['name'],
                'email'        => Str::lower($values['email']),
                'category'     => $category === '' ? CustomerCategory::Student->value : $categories[$category] ?? '',
                'registration' => $values['registration'] === '' ? null : $values['registration'],
            ];
        }

        if ($people === []) {
            $this->fail(__('The file has no people. Fill in one per line, below the titles.'));
        }

        if (count($people) > self::MAX_PEOPLE) {
            $this->fail(__('The file has more than :max people. Split it into smaller files.', ['max' => self::MAX_PEOPLE]));
        }

        return $people;
    }

    /** @param  list<string>  $header */
    private function findColumn(array $header, string $label): int | false
    {
        foreach (Locale::cases() as $locale) {
            $column = array_search($this->simplify(__($label, [], $locale->value)), $header, true);

            if ($column !== false) {
                return $column;
            }
        }

        return false;
    }

    /** @return array<string, string> */
    private function listCategoryNames(): array
    {
        $names = [];

        foreach (CustomerCategory::cases() as $category) {
            foreach (Locale::cases() as $locale) {
                $names[$this->simplify($category->label($locale->value))] = $category->value;
            }
        }

        return $names;
    }

    private function simplify(string $text): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($text)));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
