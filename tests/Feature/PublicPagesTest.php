<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/sobre'])]
    #[TestWith(['/pets'])]
    #[TestWith(['/login'])]
    #[TestWith(['/cadastro'])]
    #[TestWith(['/recuperar-senha'])]
    #[TestWith(['/redefinir-senha/example'])]
    public function test_public_page_renders(string $url): void
    {
        $this->get($url)->assertOk();
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/pets'])]
    #[TestWith(['/admin/pets/novo'])]
    #[TestWith(['/admin/adocoes'])]
    #[TestWith(['/admin/historico'])]
    #[TestWith(['/admin/usuarios'])]
    public function test_admin_pages_render_for_admin(string $url): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/pets'])]
    #[TestWith(['/admin/pets/novo'])]
    #[TestWith(['/admin/adocoes'])]
    #[TestWith(['/admin/historico'])]
    #[TestWith(['/admin/usuarios'])]
    public function test_admin_pages_forbid_regular_users(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/pets'])]
    #[TestWith(['/minhas-solicitacoes'])]
    public function test_private_pages_redirect_guests(string $url): void
    {
        $this->get($url)->assertRedirectToRoute('login');
    }

    public function test_search_combines_filters_and_hides_unavailable_pets(): void
    {
        $data = ['species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa', 'status' => 'available'];
        Pet::create($data + ['name' => 'Luna']);
        Pet::create(array_replace($data, ['name' => 'Luna adotada', 'status' => 'adopted']));
        Pet::create(array_replace($data, ['name' => 'Luna grande', 'size' => 'Grande']));
        Pet::create(array_replace($data, ['name' => 'Luna cachorro', 'species' => 'Cachorro']));
        Pet::create($data + ['name' => 'Mimi']);

        $this->get('/pets?'.http_build_query(['nome' => 'Luna', 'tipo' => 'Gato', 'porte' => 'Pequeno']))
            ->assertOk()->assertSee('Luna')->assertDontSee('Luna adotada')->assertDontSee('Luna grande')->assertDontSee('Luna cachorro')->assertDontSee('Mimi');
    }

    public function test_missing_pet_returns_not_found(): void
    {
        $this->get('/pets/99999')->assertNotFound();
    }

    public function test_pet_description_is_escaped(): void
    {
        $pet = Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => '<script>alert(1)</script>', 'status' => 'available']);

        $this->get("/pets/{$pet->id}")->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_malformed_search_filters_are_rejected_without_server_error(): void
    {
        $this->get('/pets?nome[]=Luna&tipo[]=Gato&porte[]=Pequeno')->assertSessionHasErrors(['nome', 'tipo', 'porte']);
    }

    public function test_home_displays_only_three_available_pets(): void
    {
        $data = ['species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa', 'status' => 'available'];
        foreach (range(1, 4) as $number) {
            Pet::create($data + ['name' => 'Pet '.$number]);
        }
        Pet::create(array_replace($data, ['name' => 'Pet indisponível', 'status' => 'unavailable']));

        $this->get('/')->assertOk()->assertViewHas('pets', fn ($pets) => $pets->count() === 3 && $pets->every(fn ($pet) => $pet->status === 'available'))
            ->assertDontSee('Pet indisponível');
    }

    public function test_unavailable_pet_has_no_adoption_form(): void
    {
        $pet = Pet::create(['name' => 'Luna', 'species' => 'Gato', 'age' => '2 anos', 'size' => 'Pequeno', 'sex' => 'Fêmea', 'description' => 'Carinhosa', 'status' => 'adopted']);

        $this->actingAs(User::factory()->create())->get("/pets/{$pet->id}")->assertOk()->assertSee('Este pet não está mais disponível')->assertDontSee('Enviar solicitação de adoção');
    }
}
