<?php

namespace Database\Seeders;

use App\Models\PortfolioProject;
use App\Models\StoreFaq;
use Illuminate\Database\Seeder;

class LandingContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('landing.portfolio') as $position => [$category, $icon, $coverTitle, $coverCaption, $title, $description, $tone]) {
            PortfolioProject::firstOrCreate(['reference_key' => 'reference-'.($position + 1)], [
                'category' => $category,
                'icon' => $icon,
                'cover_title' => $coverTitle,
                'cover_caption' => $coverCaption,
                'title' => $title,
                'description' => $description,
                'tone' => $tone,
                'position' => ($position + 1) * 10,
            ]);
        }

        foreach (config('landing.faq') as $position => [$question, $answer]) {
            StoreFaq::firstOrCreate(['reference_key' => 'reference-'.($position + 1)], [
                'question' => $question,
                'answer' => $answer,
                'position' => ($position + 1) * 10,
            ]);
        }
    }
}
