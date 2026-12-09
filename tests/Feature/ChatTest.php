<?php

namespace Tests\Feature;

use App\Support\AssistantKnowledge;
use App\Support\Ressources;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase; // tarifs CGA lus dans fee_settings

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.openrouter.key' => null]);
    }

    public function test_chat_without_key_returns_service_unavailable(): void
    {
        $this->postJson('/api/chat', ['message' => 'Bonjour'])
            ->assertStatus(503)
            ->assertJson(['error' => 'down']);
    }

    public function test_chat_validates_message_and_history(): void
    {
        $this->postJson('/api/chat', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->postJson('/api/chat', ['message' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->postJson('/api/chat', [
            'message' => 'Bonjour',
            'history' => [['role' => 'hacker', 'content' => 'test']],
        ])->assertStatus(422)
            ->assertJsonValidationErrors('history.0.role');
    }

    public function test_chat_streams_answer_and_injects_knowledge(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        Http::fake([
            'openrouter.ai/*' => Http::response(
                $this->sse('Bonjour, voici la réponse.'),
                200,
                ['Content-Type' => 'text/event-stream']
            ),
        ]);

        $response = $this->postJson('/api/chat', [
            'message' => 'Je veux réduire ma TEE avec le CGA',
            'history' => [],
        ]);

        $response->assertOk();
        $body = $response->streamedContent();

        $this->assertStringContainsString('Bonjour, voici la réponse.', $body);
        $this->assertStringContainsString('data: [DONE]', $body);

        Http::assertSentCount(1);
        $request = Http::recorded()[0][0];
        $system = $request['messages'][0]['content'] ?? '';
        $tools = collect($request['tools'] ?? [])->pluck('function.name')->all();

        $this->assertStringContainsString('n° 296', $system);
        $this->assertStringContainsString('TEE et RME', $system);
        $this->assertStringContainsString('tee-rme-seuils-calendrier-abattement-cga', $system);
        $this->assertStringContainsString('https://portaildck.dc-knowing.com/ressources/', $system);
        $this->assertContains('navigate', $tools);
        $this->assertContains('create_quote', $tools);
        $this->assertContains('send_contact', $tools);
        $this->assertNotContains('search_info', $tools);
    }

    public function test_prompt_contains_business_facts_and_no_unresolved_placeholder(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        config(['services.openrouter.key' => 'test-key']);
        Http::fake([
            'openrouter.ai/*' => Http::response(
                $this->sse('Bonjour.'),
                200,
                ['Content-Type' => 'text/event-stream']
            ),
        ]);

        $this->postJson('/api/chat', ['message' => 'Bonjour'])->assertOk()->streamedContent();

        $system = Http::recorded()[0][0]['messages'][0]['content'];

        foreach ([
            'n° 296',
            'article 80 du CGI',
            '85 000 F CFA à l\'entrée',
            '60 000 F CFA si le chiffre d\'affaires',
            '200 000 000 F CFA',
            '250 000 FCFA',
            'Compta Flow',
            'Journées Portes Ouvertes',
            "Création d'entreprise",
            'actualites (Actualités et événements)',
        ] as $fait) {
            $this->assertStringContainsString($fait, $system);
        }

        $this->assertStringNotContainsString('{{', $system);
    }

    public function test_chat_falls_back_to_tags_when_tools_are_rejected(): void
    {
        config(['services.openrouter.key' => 'test-key']);
        Http::fakeSequence()
            ->push(['error' => ['message' => 'tools are not supported']], 400)
            ->push($this->sse('Réponse de secours.'), 200, ['Content-Type' => 'text/event-stream']);

        $response = $this->postJson('/api/chat', ['message' => 'Bonjour']);

        $response->assertOk();
        $this->assertStringContainsString('Réponse de secours.', $response->streamedContent());

        Http::assertSentCount(2);
        $second = Http::recorded()[1][0];

        $this->assertArrayNotHasKey('tools', $second->data());
        $this->assertStringContainsString('MODE BALISES', $second['messages'][0]['content']);
    }

    public function test_callback_validates_and_accepts_phone(): void
    {
        $this->postJson('/api/callback', ['nom' => 'A', 'telephone' => '123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'telephone']);

        $this->postJson('/api/callback', ['nom' => 'Awa', 'telephone' => '+225 07 00 00 00 00'])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_article_retrieval_only_returns_published_articles(): void
    {
        $texte = AssistantKnowledge::relevantArticles(
            Ressources::articlesPublies(),
            'Je veux réduire ma TEE avec le CGA'
        );

        $this->assertStringContainsString('tee-rme-seuils-calendrier-abattement-cga', $texte);
        $this->assertStringNotContainsString('exemple-gabarit', $texte);
    }

    private function sse(string $texte): string
    {
        return 'data: '.json_encode(
            ['choices' => [['delta' => ['content' => $texte]]]],
            JSON_UNESCAPED_UNICODE
        )."\n\n"
            ."data: [DONE]\n\n";
    }
}
