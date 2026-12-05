<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['login'])]
    #[TestWith(['register'])]
    public function test_adopter_returns_to_selected_pet_after_authentication(string $flow): void
    {
        $pet = Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa.', 'status' => 'available']);
        $destination = route('pets.show', $pet).'#adoption-request';
        $credentials = ['email' => 'ana@example.test', 'password' => 'password123'];
        if ($flow === 'login') {
            User::factory()->create(['email' => $credentials['email'], 'password' => Hash::make($credentials['password'])]);
        }

        $this->get(route('pets.show', $pet))->assertOk()->assertSee(route('login', ['pet' => $pet->id]));
        $this->get(route('login', ['pet' => $pet->id]))->assertOk()->assertSessionHas('url.intended', $destination);
        if ($flow === 'register') {
            $this->get(route('register'))->assertOk();
        }
        $this->post($flow === 'login' ? '/login' : '/cadastro', $credentials + ['name' => 'Ana', 'password_confirmation' => $credentials['password']])
            ->assertRedirect($destination)->assertSessionHasNoErrors()->assertSessionMissing('url.intended');
    }

    public function test_login_rejects_external_destination_in_pet_parameter(): void
    {
        $this->get('/login?pet=https%3A%2F%2Fexample.com')->assertSessionHasErrors('pet')->assertSessionMissing('url.intended');
    }

    #[TestWith(['/login'])]
    #[TestWith(['/cadastro'])]
    #[TestWith(['/recuperar-senha'])]
    #[TestWith(['/redefinir-senha/example'])]
    public function test_authentication_fields_have_accessible_labels(string $path): void
    {
        $response = $this->get($path)->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//input[not(@type="hidden")]') as $input) {
            $this->assertNotSame('', $input->getAttribute('id'));
            $this->assertSame(1, $xpath->query('//label[@for="'.$input->getAttribute('id').'"]')->length);
        }
    }

    public function test_registration_signs_in_a_regular_user_and_ignores_submitted_role(): void
    {
        $this->post('/cadastro', ['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin'])
            ->assertRedirectToRoute('pets.index')->assertSessionHasNoErrors();

        $user = User::where('email', 'ana@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_registration_normalizes_email_and_rejects_case_variant_duplicates(): void
    {
        $this->post('/cadastro', ['name' => 'Ana', 'email' => ' Ana@Example.Test ', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertRedirectToRoute('pets.index')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'ana@example.test']);
        $this->post('/logout');
        $this->post('/cadastro', ['name' => 'Outra Ana', 'email' => 'ANA@EXAMPLE.TEST', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_accepts_email_in_any_letter_case(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.test']);

        $this->post('/login', ['email' => ' ANA@EXAMPLE.TEST ', 'password' => 'password'])
            ->assertRedirectToRoute('pets.index')->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_email_and_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/cadastro', ['name' => 'Ana', 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors(['email' => 'Este e-mail já está cadastrado. Entre na sua conta ou redefina a senha.', 'password' => 'A senha deve ter pelo menos 8 caracteres.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    #[TestWith(['/login', ['email' => 'Informe seu e-mail.', 'password' => 'Informe sua senha.']])]
    #[TestWith(['/cadastro', ['name' => 'Informe seu nome completo.', 'email' => 'Informe seu e-mail.', 'password' => 'Informe uma senha.']])]
    #[TestWith(['/recuperar-senha', ['email' => 'Informe seu e-mail cadastrado.']])]
    #[TestWith(['/redefinir-senha', ['token' => 'O link é inválido ou expirou. Solicite um novo link de recuperação.', 'email' => 'Informe seu e-mail cadastrado.', 'password' => 'Informe a nova senha.']])]
    public function test_authentication_required_field_errors_are_in_portuguese(string $path, array $errors): void
    {
        $this->post($path, [])->assertSessionHasErrors($errors);
        $this->assertGuest();
    }

    #[TestWith(['user', 'pets.index'])]
    #[TestWith(['admin', 'admin.dashboard'])]
    public function test_login_redirects_according_to_role(string $role, string $destination): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirectToRoute($destination)->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_sign_in(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest();
    }

    public function test_admin_entry_displays_a_separate_login_page_to_guests(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('Acesso administrativo')
            ->assertSee(route('admin.login.store'), false)
            ->assertSee('Entre com uma conta de administrador ativa.');
    }

    public function test_dedicated_admin_login_accepts_only_active_admin_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirectToRoute('admin.dashboard')->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Painel administrativo');
    }

    public function test_dedicated_admin_login_rejects_regular_users(): void
    {
        $user = User::factory()->create();

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha administrativos incorretos.']);

        $this->assertGuest();
    }

    public function test_dedicated_admin_login_rejects_deactivated_admin_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha administrativos incorretos.']);

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirectToRoute('home');

        $this->assertGuest();
        $this->get('/minhas-solicitacoes')->assertRedirectToRoute('login');
    }

    public function test_password_recovery_sends_a_working_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/recuperar-senha', ['email' => mb_strtoupper($user->email)])->assertSessionHas('mensagem');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
                ->assertOk()->assertSee($user->email);

            return Password::tokenExists($user, $notification->token);
        });
    }

    public function test_password_reset_email_has_portuguese_action_and_correct_link(): void
    {
        $user = User::factory()->make();

        $mail = (new ResetPassword('test-token'))->toMail($user);

        $this->assertSame('Redefina sua senha - Pet Donation', $mail->subject);
        $this->assertSame('Redefinir minha senha', $mail->actionText);
        $this->assertStringContainsString('/redefinir-senha/test-token', $mail->actionUrl);
        $this->assertStringContainsString('email='.urlencode($user->email), $mail->actionUrl);
    }

    public function test_password_reset_changes_password_and_persists_a_new_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'old-token']);
        $token = Password::createToken($user);

        $this->post('/redefinir-senha', ['email' => mb_strtoupper($user->email), 'token' => $token, 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'])
            ->assertRedirectToRoute('login')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertFalse(Password::tokenExists($user, $token));
        $this->post('/login', ['email' => $user->email, 'password' => 'newpassword123'])->assertRedirectToRoute('pets.index');
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create();
        $original = $user->password;

        $this->post('/redefinir-senha', ['email' => $user->email, 'token' => 'invalid', 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'])
            ->assertSessionHasErrors('email');

        $this->assertSame($original, $user->fresh()->password);
    }

    public function test_unknown_email_receives_the_same_recovery_confirmation(): void
    {
        Notification::fake();

        $this->post('/recuperar-senha', ['email' => 'missing@example.test'])
            ->assertSessionHasNoErrors()->assertSessionHas('mensagem', 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir a senha.');

        Notification::assertNothingSent();
    }

    public function test_password_reset_rejects_expired_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $original = $user->password;
        $this->travel(61)->minutes();

        $this->post('/redefinir-senha', ['email' => $user->email, 'token' => $token, 'password' => 'newpassword123', 'password_confirmation' => 'newpassword123'])
            ->assertSessionHasErrors('email');

        $this->assertSame($original, $user->fresh()->password);
    }

    public function test_repeated_login_attempts_are_limited(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 10) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertTooManyRequests()->assertSee('Muitas tentativas seguidas')->assertSee('Aguarde um minuto e tente novamente.');

        $this->assertGuest();
    }

    public function test_repeated_recovery_request_shows_portuguese_guidance_and_preserves_valid_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHasNoErrors();

        $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('recuperacao_aviso')->assertSessionHasInput('email', $user->email);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $notification) => Password::tokenExists($user, $notification->token));
        $this->get('/recuperar-senha')->assertOk()->assertSee('aguarde 60 segundos')->assertDontSee('Please wait before retrying.');
    }

    public function test_recovery_can_send_again_after_waiting_period(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/recuperar-senha', ['email' => $user->email]);
        $this->travel(61)->seconds();

        $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentToTimes($user, ResetPassword::class, 2);
    }

    public function test_mail_delivery_failure_does_not_leave_a_throttled_reset_token(): void
    {
        $user = User::factory()->create();
        Notification::partialMock()->shouldReceive('send')->once()->andThrow(new TransportException('Simulated mail delivery failure'));

        $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHasErrors(['email' => 'Não foi possível enviar o e-mail de recuperação agora. Tente novamente mais tarde.']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_excessive_recovery_attempts_receive_portuguese_retry_message(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post('/recuperar-senha', ['email' => 'missing@example.test']);
        }

        $this->post('/recuperar-senha', ['email' => 'missing@example.test'])->assertRedirect()->assertSessionHas('recuperacao_aviso', 'Você fez várias solicitações seguidas. Aguarde 60 segundos e tente novamente. Se já recebeu um link, use-o para redefinir sua senha.');
    }
}
