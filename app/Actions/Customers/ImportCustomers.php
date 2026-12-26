<?php

declare(strict_types = 1);

namespace App\Actions\Customers;

use App\Actions\Team\SendInvitation;
use App\Enums\CustomerCategory;
use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** @phpstan-type Person array{name: string, email: string, category: string, registration: string|null} */
class ImportCustomers
{
    private const int MAX_ERRORS = 50;

    public function __construct(private readonly ReadCustomerSheet $readCustomerSheet) {}

    /** @return array{created: int, skipped: int} */
    public function handle(string $path): array
    {
        $people = $this->readCustomerSheet->handle($path);
        $new    = $this->selectNew($people);
        $locale = App::getLocale();

        $password  = Hash::make(Str::random(40));
        $customers = DB::transaction(fn(): array => array_map(fn(array $person): User => User::query()->create([...$person, 'password' => $password]), $new));

        foreach ($customers as $customer) {
            dispatch(static fn(SendInvitation $sendInvitation) => $sendInvitation->handle($customer, $locale));
        }

        return ['created' => count($customers), 'skipped' => count($people) - count($customers)];
    }

    /**
     * @param  array<int, Person>  $people
     * @return array<int, Person>
     */
    private function selectNew(array $people): array
    {
        $byEmail        = User::query()->whereIn('email', array_column($people, 'email'))->get()->keyBy(fn(User $user): string => $this->key($user->email));
        $byRegistration = User::query()->whereIn('registration', array_filter(array_column($people, 'registration')))->get()->keyBy(fn(User $user): string => $this->key($user->registration));
        $lines          = [];
        $new            = [];
        $errors         = [];

        foreach ($people as $line => $person) {
            $email        = $this->key($person['email']);
            $registration = $this->key($person['registration']);
            $messages     = $this->validate($person);

            foreach (array_filter(["email:{$email}" => $email, "registration:{$registration}" => $registration]) as $key => $value) {
                if (isset($lines[$key])) {
                    $messages[] = __('“:value” is already on line :line.', ['value' => $value, 'line' => $lines[$key]]);
                }

                $lines[$key] ??= $line;
            }

            $user         = $byEmail->get($email);
            $isRegistered = $user?->isCustomer() && $this->key($user->registration) === $registration;

            if (!$isRegistered && $user) {
                $messages[] = __('The email :email already belongs to another record.', ['email' => $person['email']]);
            }

            if (!$isRegistered && $registration !== '' && $byRegistration->has($registration)) {
                $messages[] = __('This registration number already belongs to another person.');
            }

            if ($messages !== []) {
                $errors["lines.{$line}"] = __('Line :line: :problems', ['line' => $line, 'problems' => implode(' ', $messages)]);
            } elseif (!$isRegistered) {
                $new[$line] = $person;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => trans_choice('No one was added: :count line needs to be fixed.|No one was added: :count lines need to be fixed.', count($errors)),
                ...array_slice($errors, 0, self::MAX_ERRORS),
            ]);
        }

        return $new;
    }

    /**
     * @param  Person  $person
     * @return list<string>
     */
    private function validate(array $person): array
    {
        return array_values(Validator::make($person, [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255'],
            'category'     => ['required', Rule::enum(CustomerCategory::class)],
            'registration' => ['nullable', 'required_unless:category,' . CustomerCategory::Visitor->value, 'string', 'max:30', 'regex:/^[A-Za-z0-9.\/-]+$/'],
        ], [
            'category.required'            => __('The category must be one of these: :categories.', ['categories' => implode(', ', array_column(CustomerCategory::options(), 'name'))]),
            'registration.required_unless' => __('Enter the registration number. Only visitors can go without one.'),
            'registration.regex'           => __('In the registration number, use only letters, numbers, dots, hyphens and slashes, without spaces.'),
        ], ['registration' => __('registration number')])->errors()->all());
    }

    private function key(?string $value): string
    {
        return Str::lower(Str::ascii((string) $value));
    }
}
