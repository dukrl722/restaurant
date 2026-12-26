<?php

declare(strict_types = 1);

use App\Enums\CustomerCategory;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    Notification::fake();
    $this->actingAs(User::factory()->admin()->create(['email' => 'chefe@example.com']));
    $this->import = fn(string $content, string $name = 'alunos.csv'): TestResponse => $this->post(route('admin.customers.imports.store'), ['file' => UploadedFile::fake()->createWithContent($name, $content)]);
});

test('people in the file become invited customers', function (): void {
    ($this->import)("\u{FEFF}Nome;E-mail;Categoria;Matrícula\r\nAna Souza;ANA@example.com;Aluno;0012\r\n;;;\r\n\"Lima; Bruno\";bruno@example.com;Servidor;S-1\r\nCaio;caio@example.com;visitante;\r\nDina;dina@example.com;;77\r\n")->assertSessionHasNoErrors();

    $customers = User::query()->where('role', Role::Customer)->orderBy('id')->get();
    expect($customers->map(fn(User $user): array => [$user->name, $user->email, $user->category, $user->registration])->all())->toBe([
        ['Ana Souza', 'ana@example.com', CustomerCategory::Student, '0012'],
        ['Lima; Bruno', 'bruno@example.com', CustomerCategory::Employee, 'S-1'],
        ['Caio', 'caio@example.com', CustomerCategory::Visitor, null],
        ['Dina', 'dina@example.com', CustomerCategory::Student, '77'],
    ]);
    Notification::assertSentTimes(AccountCreated::class, 4);
    $customers->each(fn(User $customer) => Notification::assertSentTo($customer, AccountCreated::class));
});

test('files from other programs and languages are understood', function (): void {
    ($this->import)(mb_convert_encoding("matricula,nome,email\n1,João Conceição,joao@example.com\n", 'Windows-1252', 'UTF-8'))->assertSessionHasNoErrors();
    ($this->import)("Registration number\tName\tEmail\tCategory\n2\tMary\tmary@example.com\tEmployee\n")->assertSessionHasNoErrors();

    expect(User::query()->firstWhere('registration', '1')->name)->toBe('João Conceição')
        ->and(User::query()->firstWhere('registration', '2')->category)->toBe(CustomerCategory::Employee);
});

test('one bad line keeps everyone out and each problem names its line', function (): void {
    User::factory()->create(['email' => 'outra@example.com', 'registration' => '50']);

    ($this->import)(implode("\n", [
        'Nome;E-mail;Categoria;Matrícula',
        'Certa;certa@example.com;Aluno;1',
        ';sem-nome@example.com;Aluno;2',
        '',
        'Email;invalido;Aluno;3',
        'Categoria;categoria@example.com;Diretor;4',
        'Sem;sem@example.com;Aluno;',
        'Espaço;espaco@example.com;Aluno;5 5',
        'Repetida;CERTA@example.com;Aluno;6',
        'Repetida;repetida@example.com;Aluno;1',
        'Matrícula;matricula@example.com;Aluno;50',
        'Troca;outra@example.com;Aluno;51',
        'Equipe;chefe@example.com;Visitante;',
    ]))->assertSessionHasErrors(['file', ...array_map(fn(int $line): string => "lines.{$line}", [3, 5, 6, 7, 8, 9, 10, 11, 12, 13])])->assertSessionDoesntHaveErrors(['lines.2', 'lines.4']);

    expect(User::query()->count())->toBe(2);
    Notification::assertNothingSent();
});

test('importing the same file again only adds who is new', function (): void {
    $sheet = "Nome;E-mail;Matrícula\nAna;ana@example.com;1\n";
    ($this->import)($sheet)->assertSessionHasNoErrors();
    $ana = User::query()->firstWhere('email', 'ana@example.com');
    $ana->update(['name' => 'Ana Corrigida']);
    ($this->import)($sheet . "Bia;bia@example.com;2\n")->assertSessionHasNoErrors();

    expect(User::query()->where('role', Role::Customer)->count())->toBe(2)->and($ana->fresh()->name)->toBe('Ana Corrigida');
    Notification::assertSentToTimes($ana, AccountCreated::class, 1);
});

test('unusable files are refused', function (): void {
    $people = implode("\n", array_map(fn(int $i): string => "P{$i};p{$i}@example.com;{$i}", range(1, 2001)));

    foreach (["Nome;E-mail\nAna;ana@example.com", "Nome;E-mail;Matrícula\n", '', "Nome;E-mail;Matrícula\n{$people}"] as $content) {
        ($this->import)($content)->assertSessionHasErrors('file');
    }

    ($this->import)("Nome;E-mail;Matrícula\nAna;ana@example.com;1", 'alunos.xlsx')->assertSessionHasErrors('file');
    expect(User::query()->count())->toBe(1);
});

test('the blank template can be filled in and imported', function (): void {
    $template = $this->get(route('admin.customers.import-template.show'))->assertOk()->streamedContent();
    ($this->import)($template . "Ana;ana@example.com;;1\r\n")->assertSessionHasNoErrors();

    expect(User::query()->firstWhere('email', 'ana@example.com')->registration)->toBe('1');
});

test('only the administration imports customers', function (): void {
    $this->actingAs(User::factory()->attendant()->create());

    ($this->import)("Nome;E-mail;Matrícula\nAna;ana@example.com;1")->assertForbidden();
    expect(User::query()->where('email', 'ana@example.com')->exists())->toBeFalse();
});
