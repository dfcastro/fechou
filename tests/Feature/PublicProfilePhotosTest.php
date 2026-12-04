<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PublicProfilePhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Cache::forget('ibge_municipios_uf_MG_v1');

        Http::fake([
            'servicodados.ibge.gov.br/*' => Http::response([
                ['nome' => 'Almenara'],
            ]),
        ]);
    }

    /** @return array{User, Business, Service} */
    private function professional(): array
    {
        $user = User::factory()->create();
        $business = $user->business()->create([
            'name' => 'Montagem Segura',
            'state' => 'MG',
            'city' => 'Almenara',
            'whatsapp' => '33999999999',
            'onboarding_completed_at' => now(),
        ]);

        $category = ServiceCategory::create([
            'name' => 'Montagem',
            'slug' => 'montagem',
            'sort_order' => 1,
            'active' => true,
        ]);
        $service = Service::create([
            'service_category_id' => $category->id,
            'name' => 'Montagem de móveis',
            'slug' => 'montagem-de-moveis',
            'sort_order' => 1,
            'active' => true,
        ]);

        return [$user, $business, $service];
    }

    public function test_free_business_can_upload_optional_photo_and_work_gallery(): void
    {
        [$user, $business, $service] = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $service->service_category_id)
            ->set('serviceIds', [(string) $service->id])
            ->set('profilePhoto', UploadedFile::fake()->image('retrato.jpg', 300, 300))
            ->set('portfolioUploads', [
                UploadedFile::fake()->image('trabalho-1.jpg', 480, 320),
                UploadedFile::fake()->image('trabalho-2.png', 480, 320),
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Perfil publicado com sucesso!');

        $business->refresh();

        $this->assertNotNull($business->profile_photo_path);
        Storage::disk('public')->assertExists($business->profile_photo_path);

        $photos = $business->portfolioPhotos()->get();
        $this->assertCount(2, $photos);
        $this->assertSame([0, 1], $photos->pluck('sort_order')->all());

        foreach ($photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }

        $this->get(route('marketplace.show', $business->public_slug))
            ->assertOk()
            ->assertSee('Trabalhos realizados')
            ->assertSee('Foto do profissional');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Exemplo de trabalho de');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Exemplo de trabalho de');
    }

    public function test_publishing_without_images_keeps_existing_default_avatar(): void
    {
        [$user, $business, $service] = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $service->service_category_id)
            ->set('serviceIds', [(string) $service->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($business->fresh()->profile_photo_path);
        $this->assertSame(0, $business->portfolioPhotos()->count());

        $this->get(route('marketplace.show', $business->fresh()->public_slug))
            ->assertOk()
            ->assertDontSee('Trabalhos realizados');
    }

    public function test_gallery_cannot_exceed_five_photos(): void
    {
        [$user, $business, $service] = $this->professional();

        foreach (range(1, 5) as $index) {
            $business->portfolioPhotos()->create([
                'path' => 'test/'.$index.'.jpg',
                'sort_order' => $index - 1,
            ]);
        }

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('categoryId', (string) $service->service_category_id)
            ->set('serviceIds', [(string) $service->id])
            ->set('portfolioUploads', [
                UploadedFile::fake()->image('trabalho-extra.jpg', 480, 320),
            ])
            ->call('save')
            ->assertHasErrors(['portfolioUploads']);

        $this->assertSame(5, $business->portfolioPhotos()->count());
    }

    public function test_invalid_upload_is_rejected(): void
    {
        [$user] = $this->professional();

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->set('profilePhoto', UploadedFile::fake()->create('arquivo.pdf', 200, 'application/pdf'))
            ->assertHasErrors(['profilePhoto']);
    }

    public function test_photo_owner_can_remove_images(): void
    {
        [$user, $business] = $this->professional();
        Storage::disk('public')->put('business-profile-photos/'.$business->id.'/retrato.jpg', 'test');
        Storage::disk('public')->put('business-portfolios/'.$business->id.'/obra.jpg', 'test');

        $business->update([
            'profile_photo_path' => 'business-profile-photos/'.$business->id.'/retrato.jpg',
        ]);
        $photo = $business->portfolioPhotos()->create([
            'path' => 'business-portfolios/'.$business->id.'/obra.jpg',
            'sort_order' => 0,
        ]);

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->call('removePortfolioPhoto', $photo->id)
            ->assertHasNoErrors()
            ->call('removeProfilePhoto')
            ->assertHasNoErrors();

        $this->assertNull($business->fresh()->profile_photo_path);
        $this->assertSame(0, $business->portfolioPhotos()->count());
        Storage::disk('public')->assertMissing('business-profile-photos/'.$business->id.'/retrato.jpg');
        Storage::disk('public')->assertMissing('business-portfolios/'.$business->id.'/obra.jpg');
    }

    public function test_user_cannot_delete_another_business_photo(): void
    {
        [$user] = $this->professional();
        $otherBusiness = Business::factory()->create();
        $photo = $otherBusiness->portfolioPhotos()->create([
            'path' => 'business-portfolios/'.$otherBusiness->id.'/obra.jpg',
            'sort_order' => 0,
        ]);

        Livewire::actingAs($user)
            ->test('pages::profile.publish')
            ->call('removePortfolioPhoto', $photo->id)
            ->assertNotFound();

        $this->assertDatabaseHas('business_portfolio_photos', ['id' => $photo->id]);
    }
}
