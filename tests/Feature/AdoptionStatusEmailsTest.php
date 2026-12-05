<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\OrganizationSetting;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\AdoptionStatusChanged;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdoptionStatusEmailsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pet(string $status = 'available'): Pet
    {
        return Pet::create([
            'name' => 'Luna',
            'species' => 'Gato',
            'age' => '2 anos',
            'size' => 'Pequeno',
            'sex' => 'Fêmea',
            'description' => 'Gata carinhosa.',
            'status' => $status,
        ]);
    }

    private function adoption(User $user, Pet $pet, string $status = 'pending'): Adoption
    {
        return Adoption::create([
            'user_id' => $user->id,
            'pet_id' => $pet->id,
            'message' => 'Tenho um lar seguro para receber este pet.',
            'status' => $status,
            'reserved_at' => $status === 'reserved' ? now() : null,
            'reservation_expires_at' => $status === 'reserved' ? now()->addDays(7) : null,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function configurePickupLocation(): void
    {
        OrganizationSetting::create([
            'address_street' => 'Rua da ONG',
            'address_number' => '100',
            'address_neighborhood' => 'Centro',
            'address_city' => 'Palmas',
            'address_state' => 'TO',
        ]);
    }

    private function mailText(AdoptionStatusChanged $notification, User $user): string
    {
        $mail = $notification->toMail($user);

        return implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);
    }

    public function test_new_adoption_request_sends_a_confirmation_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $pet = $this->pet();

        $this->actingAs($user)->post(route('adoptions.store', $pet), [
            'message' => 'Tenho um lar seguro para receber este pet.',
        ])->assertRedirectToRoute('user.adocoes');

        Notification::assertSentTo($user, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($user): bool {
            return $notification->adoption->status === 'pending'
                && str_contains($this->mailText($notification, $user), 'A ONG recebeu seu pedido');
        });
    }

    public function test_reservation_email_contains_deadline_and_pickup_address_without_internal_notes(): void
    {
        Notification::fake();
        $this->configurePickupLocation();
        $user = User::factory()->create();
        $adoption = $this->adoption($user, $this->pet());
        $this->travelTo(now()->startOfDay()->setTime(15, 0));

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), [
            'status' => 'reserved',
            'admin_note' => 'Anotação interna que não deve ser enviada.',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($user): bool {
            $content = $this->mailText($notification, $user);

            return $notification->adoption->status === 'reserved'
                && str_contains($content, 'sete dias')
                && str_contains($content, 'Rua da ONG, 100')
                && ! str_contains($content, 'Anotação interna');
        });
    }

    public function test_completion_emails_adopter_and_notifies_other_requesters_that_pet_was_adopted(): void
    {
        Notification::fake();
        $this->configurePickupLocation();
        $pet = $this->pet('reserved');
        $winner = User::factory()->create();
        $otherUser = User::factory()->create();
        $adoption = $this->adoption($winner, $pet, 'reserved');
        $otherAdoption = $this->adoption($otherUser, $pet);

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), [
            'status' => 'approved',
            'terms_signed' => '1',
            'pet_delivered' => '1',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($winner, AdoptionStatusChanged::class, fn (AdoptionStatusChanged $notification): bool => $notification->adoption->status === 'approved');
        Notification::assertSentTo($otherUser, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($otherUser): bool {
            $content = $this->mailText($notification, $otherUser);

            return $notification->adoption->status === 'cancelled'
                && str_contains($content, 'outra pessoa concluiu a adoção')
                && ! str_contains($content, (string) $notification->adoption->admin_note);
        });
        $this->assertSame('cancelled', $otherAdoption->fresh()->status);
    }

    public function test_user_cancellation_and_admin_rejection_send_status_emails(): void
    {
        Notification::fake();
        $pet = $this->pet();
        $user = User::factory()->create();
        $withdrawn = $this->adoption($user, $pet);

        $this->actingAs($user)->patch(route('user.adocoes.cancel', $withdrawn))->assertSessionHasNoErrors();

        Notification::assertSentTo($user, AdoptionStatusChanged::class, fn (AdoptionStatusChanged $notification): bool => $notification->adoption->status === 'cancelled');

        $secondUser = User::factory()->create();
        $rejected = $this->adoption($secondUser, $this->pet());
        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $rejected), [
            'status' => 'rejected',
            'admin_note' => 'Observação privada.',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($secondUser, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($secondUser): bool {
            $content = $this->mailText($notification, $secondUser);

            return $notification->adoption->status === 'rejected'
                && str_contains($content, 'A ONG encerrou esta solicitação')
                && ! str_contains($content, 'Observação privada');
        });
    }

    public function test_expired_reservation_sends_an_email_after_its_status_is_saved(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $adoption = $this->adoption($user, $this->pet('reserved'), 'reserved');
        $this->travelTo($adoption->reservation_expires_at);

        $this->artisan('adoptions:expire-reservations')->assertSuccessful();

        Notification::assertSentTo($user, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($user): bool {
            return $notification->adoption->status === 'expired'
                && str_contains($this->mailText($notification, $user), 'O prazo de sete dias terminou');
        });
    }

    public function test_inactivating_a_pet_notifies_users_whose_pending_requests_are_cancelled(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $adoption = $this->adoption($user, $this->pet());

        $this->actingAs($this->admin())->patch(route('admin.pets.deactivate', $adoption->pet), [
            'inactivation_reason' => 'Pet não está mais disponível.',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($user): bool {
            return $notification->adoption->status === 'cancelled'
                && str_contains($this->mailText($notification, $user), 'o pet não está mais disponível');
        });
    }

    public function test_marking_a_pet_unavailable_notifies_users_whose_pending_requests_are_cancelled(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $adoption = $this->adoption($user, $this->pet());

        $this->actingAs($this->admin())->put(route('admin.pets.update', $adoption->pet), [
            'name' => $adoption->pet->name,
            'species' => $adoption->pet->species,
            'age' => $adoption->pet->age,
            'size' => $adoption->pet->size,
            'sex' => $adoption->pet->sex,
            'description' => $adoption->pet->description,
            'status' => 'unavailable',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, AdoptionStatusChanged::class, function (AdoptionStatusChanged $notification) use ($user): bool {
            return $notification->adoption->status === 'cancelled'
                && str_contains($this->mailText($notification, $user), 'o pet não está mais disponível');
        });
    }

    public function test_failed_email_delivery_does_not_roll_back_status_change(): void
    {
        Notification::partialMock()->shouldReceive('send')->once()->andThrow(new \RuntimeException('Falha SMTP simulada.'));
        $adoption = $this->adoption(User::factory()->create(), $this->pet());

        $this->actingAs($this->admin())->patch(route('admin.adocoes.update', $adoption), ['status' => 'rejected'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $adoption->fresh()->status);
    }
}
