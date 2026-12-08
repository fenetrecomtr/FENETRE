<?php

namespace Database\Factories\Dashboard;

use App\Models\Dashboard\SearchDocument;
use App\Services\Search\SearchEntityType;
use App\Services\Search\SearchTextFolder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SearchDocument>
 */
class SearchDocumentFactory extends Factory
{
    protected $model = SearchDocument::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = fake()->company();

        return [
            'entity_type' => SearchEntityType::Customer,
            'entity_public_id' => (string) Str::ulid(),
            'locale' => SearchDocument::LOCALE_NEUTRAL,
            'title' => $title,
            'subtitle' => null,
            'keywords' => null,
            'search_text' => SearchTextFolder::fold($title),
            'required_permission' => 'customers.view',
            'weight' => 100,
            'source_updated_at' => now(),
        ];
    }
}
