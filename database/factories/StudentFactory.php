<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unit = fake()->randomElement(['paud', 'sd', 'smp']);
        $nis = (string) fake()->unique()->numerify('2026####');

        return [
            'unit' => $unit,
            'unit_label' => match ($unit) {
                'paud' => 'PAUD Anak Saleh',
                'smp' => 'SMP Anak Saleh',
                default => 'SD Anak Saleh',
            },
            'nis' => $nis,
            'nisn' => (string) fake()->unique()->numerify('00########'),
            'no_kk' => (string) fake()->numerify('357302##########'),
            'name' => fake()->name(),
            'nickname' => fake()->firstName(),
            'gender' => fake()->randomElement(['L', 'P']),
            'classroom' => '1A Berlian',
            'academic_year' => '2026/2027',
            'birth_date' => fake()->dateTimeBetween('-12 years', '-4 years')->format('Y-m-d'),
            'birth_place' => 'Malang',
            'status' => 'active',
            'parent_name' => fake()->name(),
            'parent_phone' => '08' . fake()->numerify('##########'),
            'parent_email' => fake()->safeEmail(),
        ];
    }
}
