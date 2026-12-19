<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiTrainingSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            'openai' => ['name' => 'OpenAI', 'type' => 'cloud', 'url' => 'https://api.openai.com/v1'],
            'gemini' => ['name' => 'Google Gemini', 'type' => 'cloud', 'url' => 'https://generativelanguage.googleapis.com/v1beta'],
            'ollama' => ['name' => 'Ollama', 'type' => 'local', 'url' => 'http://127.0.0.1:11434'],
            'xai' => ['name' => 'xAI Grok', 'type' => 'cloud', 'url' => 'https://api.x.ai/v1'],
        ];
        foreach ($providers as $code => $provider) {
            DB::table('ai_providers')->updateOrInsert(['code' => $code], ['name' => $provider['name'], 'provider_type' => $provider['type'], 'api_base_url' => $provider['url'], 'is_active' => true, 'settings' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        }
        $models = [
            ['openai', 'gpt-4.1-mini', 'GPT-4.1 Mini', 'chat', 1048576, 40, 160],
            ['openai', 'gpt-6-luna', 'GPT-6 Luna', 'chat', 1050000, 10, 50],
            ['openai', 'text-embedding-3-small', 'OpenAI Embedding Small', 'embedding', 8191, 2, 0],
            ['gemini', 'gemini-2.5-flash', 'Gemini 2.5 Flash', 'chat', 1048576, 30, 250],
            ['gemini', 'gemini-embedding-001', 'Gemini Embedding', 'embedding', 2048, 0, 0],
            ['ollama', 'llama3.2', 'Llama 3.2 (Local)', 'chat', 131072, 0, 0],
            ['ollama', 'nomic-embed-text', 'Nomic Embed Text (Local)', 'embedding', 8192, 0, 0],
            ['xai', 'grok-imagine-image-2.0', 'Grok Imagine', 'image', 0, 0, 0],
        ];
        foreach ($models as [$providerCode,$code,$name,$type,$window,$input,$output]) {
            $providerId = DB::table('ai_providers')->where('code', $providerCode)->value('id');
            DB::table('ai_models')->updateOrInsert(['provider_id' => $providerId, 'code' => $code], ['name' => $name, 'model_type' => $type, 'context_window' => $window, 'input_cost_units' => $input, 'output_cost_units' => $output, 'supports_tools' => false, 'supports_vision' => false, 'is_active' => true, 'settings' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        }
        $grokModelId = DB::table('ai_models')->where('code', 'grok-imagine-image-2.0')->value('id');
        DB::table('credit_rate_cards')->updateOrInsert(
            ['feature_code' => 'ai_image_generation', 'provider_id' => null, 'model_id' => $grokModelId],
            ['unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 8,
                'minimum_credits' => 8, 'effective_from' => now(), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now()]
        );
        $questions = [
            ['Business Information', 'What does your business do, and what makes it different?'],
            ['Products and Services', 'List your products or services with accurate descriptions.'],
            ['Pricing', 'Provide current prices, taxes, discounts and conditions.'],
            ['FAQs', 'List common customer questions and approved answers.'],
            ['Policies', 'Explain refund, cancellation, delivery and privacy policies.'],
            ['Sales Process', 'What steps should the assistant follow to qualify and convert a lead?'],
            ['Objection Handling', 'How should common customer objections be handled?'],
            ['Offers', 'List active offers and their validity conditions.'],
            ['Branch Information', 'Provide branch addresses, timings and service areas.'],
            ['Support', 'When and how should a conversation be handed to a human?'],
        ];
        foreach ($questions as $index => [$name,$question]) {
            $code = Str::slug($name, '_');
            DB::table('training_categories')->updateOrInsert(['business_category_id' => null, 'code' => $code], ['name' => $name, 'weight_percentage' => 10, 'sort_order' => $index + 1, 'is_required' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            $categoryId = DB::table('training_categories')->whereNull('business_category_id')->where('code', $code)->value('id');
            DB::table('training_questions')->updateOrInsert(['business_id' => null, 'training_category_id' => $categoryId, 'question' => $question], ['business_category_id' => null, 'help_text' => 'Give a factual answer that may be safely shown to customers.', 'answer_type' => 'long_text', 'options' => null, 'is_ai_generated' => false, 'is_required' => true, 'sort_order' => 1, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
