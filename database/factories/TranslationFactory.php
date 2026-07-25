<?php

namespace Database\Factories;

use App\Models\Locale;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    public function definition(): array
    {
        return [
            'key' => fake()->unique()->bothify('app.????.????.##'),
            'locale_id' => Locale::factory(),
            'content' => fake()->sentence(),
        ];
    }
}
