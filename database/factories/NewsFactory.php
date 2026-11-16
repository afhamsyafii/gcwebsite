<?php

namespace Database\Factories;

use App\Models\News;
use App\Models\NewsCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Info>
 */
class InfoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => NewsCategory::inRandomOrder()->first()->id, 
            'news_title'  => $this->faker->sentence(6),
            'author'      => $this->faker->name,
            'file_path'   => 'https://placehold.co/600x400', // or $this->faker->imageUrl()
            'info_content'=> $this->faker->paragraph(10),
        ];
    }
}
