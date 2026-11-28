<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontAndRomTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_hero_and_featured_handsets_with_match_scores(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->withoutVite()->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Xiaomi 13T Pro (512GB)');
        $response->assertSee('Island Match Score');
        $response->assertSee('TT$');
        $response->assertSee('Curated for Trinidad');
        $response->assertSee('Top Heuristic Matches');
    }

    public function test_store_catalogue_displays_seeded_handsets_and_hardware_specs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $storeResponse = $this->withoutVite()->get(route('store.index'));
        $storeResponse->assertStatus(200);
        $storeResponse->assertSee('Verified Regional Devices (12)');
        $storeResponse->assertSee('Xiaomi 13T Pro (512GB)');
        $storeResponse->assertSee('Vivo V30 Pro 5G');
        $storeResponse->assertSee('144Hz');
        $storeResponse->assertSee('IP68');

        $shopResponse = $this->withoutVite()->get(route('shop.index'));
        $shopResponse->assertStatus(200);
        $shopResponse->assertSee('Verified Regional Devices (12)');
    }

    public function test_store_filters_by_brand_hardware_specs_price_rom_and_band_4(): void
    {
        $this->seed(DatabaseSeeder::class);

        $brandFiltered = $this->withoutVite()->get(route('store.index', [
            'brand' => 'Xiaomi',
            'ip_rating' => 'IP68',
            'has_ois' => '1',
            'ram_gb' => '12',
            'refresh_hz' => '144',
        ]));

        $brandFiltered->assertStatus(200);
        $brandFiltered->assertSee('Xiaomi 13T Pro (512GB)');
        $brandFiltered->assertDontSee('Xiaomi 14 Ultra (512GB)');
        $brandFiltered->assertDontSee('Vivo V30 Pro 5G');
        $brandFiltered->assertDontSee('Nothing Phone (2)');

        $ram16Filtered = $this->withoutVite()->get(route('store.index', [
            'brand' => 'Xiaomi',
            'ram_gb' => '16',
        ]));

        $ram16Filtered->assertStatus(200);
        $ram16Filtered->assertSee('Xiaomi 14 Ultra (512GB)');
        $ram16Filtered->assertDontSee('Xiaomi 13T Pro (512GB)');

        $priceFiltered = $this->withoutVite()->get(route('store.index', [
            'min_price' => '2500',
            'max_price' => '3600',
        ]));

        $priceFiltered->assertStatus(200);
        $priceFiltered->assertSee('Sony Xperia 10 VI');
        $priceFiltered->assertDontSee('Sony Xperia 1 V');

        $romFiltered = $this->withoutVite()->get(route('store.index', [
            'rom_type' => 'CN',
            'band_4' => '1',
        ]));

        $romFiltered->assertStatus(200);
        $romFiltered->assertSee('Xiaomi 13T Pro (512GB)');
        $romFiltered->assertDontSee('Nothing Phone (2)');
    }

    public function test_store_sorts_by_price_and_match_score_and_shows_empty_state_when_unmatched(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ascResponse = $this->withoutVite()->get(route('store.index', ['sort' => 'price_asc']));
        $ascResponse->assertStatus(200);
        $ascResponse->assertSeeInOrder(['Nothing Phone (2a) Special Edition', 'Sony Xperia 10 VI', 'Xiaomi 14 Ultra (512GB)']);

        $descResponse = $this->withoutVite()->get(route('store.index', ['sort' => 'price_desc']));
        $descResponse->assertStatus(200);
        $descResponse->assertSeeInOrder(['Xiaomi 14 Ultra (512GB)', 'ROG Phone 8 Pro (512GB)', 'Nothing Phone (2a) Special Edition']);

        $matchResponse = $this->withoutVite()->get(route('store.index', ['sort' => 'match']));
        $matchResponse->assertStatus(200);
        $matchResponse->assertSee('% Match');

        $emptyResponse = $this->withoutVite()->get(route('store.index', [
            'search' => 'NonExistentSmartphoneXYZ999',
        ]));
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertSee('No Matching Smartphones Found');
        $emptyResponse->assertSee('Reset Filters');
    }

    public function test_handset_detail_page_renders_specs_rom_variants_and_cn_disclaimer_modal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $xiaomi = Product::where('model_name', 'Xiaomi 13T Pro (512GB)')->firstOrFail();

        $response = $this->withoutVite()->get(route('store.details', $xiaomi->id));

        $response->assertStatus(200);
        $response->assertSee('Xiaomi 13T Pro (512GB)');
        $response->assertSee('Dimensity 9200+');
        $response->assertSee('12GB RAM / 512GB');
        $response->assertSee('144Hz');
        $response->assertSee('50MP (OIS Enabled)');
        $response->assertSee('IP68');
        $response->assertSee('5000mAh');
        $response->assertSee('Global');
        $response->assertSee('EEA');
        $response->assertSee('CN');
        $response->assertSee('Chinese (CN) ROM Compatibility Disclaimer');
        $response->assertSee('Switch Back to Global ROM');
        $response->assertSee('AWS Band 4');

        $shopDetailResponse = $this->withoutVite()->get(route('shop.details', $xiaomi->id));
        $shopDetailResponse->assertStatus(200);
        $shopDetailResponse->assertSee('Xiaomi 13T Pro (512GB)');

        $missingResponse = $this->withoutVite()->get(route('store.details', 999999));
        $missingResponse->assertStatus(404);
    }
}
