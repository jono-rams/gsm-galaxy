<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ChatbotAndContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_embeds_floating_sales_assistant_widget(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->withoutVite()->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('GSM Galaxy Sales Assistant');
        $response->assertSee('Ask GSM Galaxy');
    }

    public function test_chatbot_answers_camera_budget_band4_rom_and_vip_queries_from_live_inventory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cameraResponse = $this->postJson(route('chatbot.query'), [
            'message' => 'Best camera phone under TT$4,500',
        ]);

        $cameraResponse->assertStatus(200)
            ->assertJsonPath('escalate', false)
            ->assertJsonStructure(['reply', 'products', 'actions', 'escalate']);

        $cameraProducts = $cameraResponse->json('products');
        $this->assertNotEmpty($cameraProducts);
        $names = array_column($cameraProducts, 'name');
        $this->assertNotContains('Xiaomi 14 Ultra (512GB)', $names);

        $band4Response = $this->postJson(route('chatbot.query'), [
            'message' => 'Digicel & Bmobile AWS Band 4 check',
        ]);
        $band4Response->assertStatus(200)
            ->assertJsonPath('escalate', false)
            ->assertSee('AWS Band 4');

        $romResponse = $this->postJson(route('chatbot.query'), [
            'message' => 'Global vs. Chinese ROM differences',
        ]);
        $romResponse->assertStatus(200)
            ->assertJsonPath('escalate', false)
            ->assertSee('Google Mobile Services');

        $vipResponse = $this->postJson(route('chatbot.query'), [
            'message' => 'How do VIP XP & discounts work?',
        ]);
        $vipResponse->assertStatus(200)
            ->assertJsonPath('escalate', false)
            ->assertSee('Silver (250');
    }

    public function test_chatbot_escalates_warranty_and_unrecognized_queries_to_contact_support(): void
    {
        $this->seed(DatabaseSeeder::class);

        $warranty = $this->postJson(route('chatbot.query'), [
            'message' => 'My screen cracked, how do I claim warranty repair?',
        ]);

        $warranty->assertStatus(200)
            ->assertJsonPath('escalate', true)
            ->assertSee('Contact Technical Support');

        $unknown = $this->postJson(route('chatbot.query'), [
            'message' => 'Can I trade in a vintage rotary landline?',
        ]);

        $unknown->assertStatus(200)
            ->assertJsonPath('escalate', true)
            ->assertSee('Contact Technical Support');
    }

    public function test_contact_form_renders_topics_validates_and_dispatches_resend_mail(): void
    {
        $this->seed(DatabaseSeeder::class);
        Mail::fake();

        $page = $this->withoutVite()->get(route('contact.index', [
            'topic' => 'AWS Band 4 / Global ROM Verification',
        ]));

        $page->assertStatus(200);
        $page->assertSee('Contact Technical Support');
        $page->assertSee('AWS Band 4 / Global ROM Verification');
        $page->assertSee('Xiaomi 13T Pro (512GB)');

        $this->post(route('contact.store'), [
            'name' => 'Michael Rampersad',
            'email' => 'michael.creator@email.com',
            'topic' => 'AWS Band 4 / Global ROM Verification',
            'device_model' => 'Xiaomi — Xiaomi 13T Pro (512GB)',
            'subject' => 'Confirming Digicel LTE in San Fernando',
            'message' => 'Please confirm whether the Global ROM Xiaomi 13T Pro supports Digicel AWS Band 4 LTE.',
        ])
            ->assertRedirect(route('contact.index'))
            ->assertSessionHas('alert_success');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            return $mail->hasTo('jonathan@jono-rams.work')
                && $mail->data['topic'] === 'AWS Band 4 / Global ROM Verification'
                && $mail->data['device_model'] === 'Xiaomi — Xiaomi 13T Pro (512GB)';
        });
    }
}
