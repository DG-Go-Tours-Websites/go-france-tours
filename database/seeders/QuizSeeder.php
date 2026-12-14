<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Database\Seeder;

/** Hero quiz steps, copied from the survey on gofrancetours.com (the final contact step is built into the form). */
class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $i = fn (string $name) => "/images/france/quiz/{$name}.png";
        $steps = [
            ['time_of_year', 'What time of year do you want to travel?', 'tiles', [['Spring', $i('spring')], ['Summer', $i('summer')], ['Autumn', $i('autumn')], ['Winter', $i('winter')]]],
            ['travel_style', 'What is your favourite way to see a new country?', 'tiles', [
                ['By coach with other travellers', $i('coach')], ['Driving yourself', $i('self-drive')], ['With a tour guide driving', $i('chauffeur')], ["Don't know", $i('unsure')]]],
            ['group_size', 'How many people are in your group?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['nights', 'How many nights do you want to stay for?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['flights_booked', 'Have you booked your flights?', 'tiles', [['Yes', $i('yes')], ['No', $i('no')]]],
            ['budget', 'Do you have a budget in mind for your trip?', 'tiles', [['1k pp', $i('1k')], ['2k pp', $i('2k')], ['3k pp', $i('3k')]]],
            ['likelihood', 'How likely are you to visit France?', 'tiles', [
                ["I'm 80% sure I'm going", $i('80')], ["I'm 50/50", $i('50')], ['Unsure just researching', $i('idk')]]],
        ];

        foreach ($steps as $n => [$key, $question, $type, $options]) {
            $step = QuizStep::withTrashed()->updateOrCreate(['key' => $key], ['question' => $question, 'type' => $type, 'sort' => $n, 'is_active' => true]);
            if ($step->options()->exists()) {
                continue;
            }
            foreach ($options as $j => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => (string) $label, 'icon' => $icon, 'sort' => $j]);
            }
        }
    }
}
