<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Nine months of invented sales history (invented people and firms, fictitious phone numbers, BDT amounts) so
 * the reports have shape. Dates are relative to today. Run by hand: `php artisan db:seed --class=DemoHistorySeeder`.
 * Idempotent: it does nothing when its demo reps already exist.
 */
class DemoHistorySeeder extends Seeder
{
    private const REPS = ['Nusrat Jahan', 'Tanvir Ahmed', 'Farhana Akter'];

    private const SOURCES = ['website', 'referral', 'facebook', 'event', 'cold call'];

    private const LOST = ['Price too high', 'Chose a competitor', 'No budget this year', 'No response'];

    private const FIRMS = ['Padma Textiles', 'Meghna Foods', 'Surma Tea Traders', 'Karnaphuli Logistics', 'Jamuna Electronics', 'Sundarban Agro', 'Rupsha Printing', 'Dhaleshwari Pharma', 'Teesta Furniture', 'Bijoy Constructions', 'Shapla Stationers', 'Nilkamal Retail'];

    private const PEOPLE = ['Rahim Uddin', 'Karim Hossain', 'Shirin Sultana', 'Mahmudul Hasan', 'Sabina Yasmin', 'Anisur Rahman', 'Rokeya Begum', 'Jahangir Alam', 'Nasrin Akter', 'Habibur Rahman', 'Tahmina Khatun', 'Shafiqul Islam', 'Moushumi Das', 'Arif Chowdhury', 'Lipi Rani', 'Faruk Ahmed', 'Sumaiya Islam', 'Imran Kabir', 'Mitu Sarker', 'Zakir Hossain'];

    public function run(): void
    {
        if (User::query()->where('email', 'like', 'demo.%@example.test')->exists()) {
            return;
        }

        mt_srand(2026);
        Model::withoutEvents(function (): void {
            $reps = $this->reps();
            $companies = $this->companies($reps);
            $contacts = $this->contacts($companies, $reps);
            $this->leads($reps);
            $deals = $this->deals($companies, $contacts, $reps);
            $this->activities($reps, $deals);
        });
    }

    /** @return list<User> */
    private function reps(): array
    {
        $this->call(PipelineModuleSeeder::class);

        return array_map(function (string $name, int $i): User {
            $user = User::query()->create(['name' => $name, 'email' => 'demo.rep'.($i + 1).'@example.test', 'password' => bin2hex(random_bytes(16)), 'email_verified_at' => now()]);
            $user->assignRole('sales_rep');

            return $user;
        }, self::REPS, array_keys(self::REPS));
    }

    /**
     * @param  list<User>  $reps
     * @return list<Company>
     */
    private function companies(array $reps): array
    {
        return array_map(fn (string $name, int $i): Company => Company::query()->create([
            'name' => $name,
            'industry' => ['Textiles', 'Food', 'Trading', 'Logistics', 'Electronics', 'Agriculture'][$i % 6],
            'email' => 'info@firm'.($i + 1).'.example.test',
            'phone' => '+88017000'.str_pad((string) (1000 + $i), 5, '0', STR_PAD_LEFT),
            'owner_id' => $reps[$i % 3]->id,
            'created_at' => $this->ago(270 - $i * 5),
        ]), self::FIRMS, array_keys(self::FIRMS));
    }

    /**
     * @param  list<Company>  $companies
     * @param  list<User>  $reps
     * @return list<Contact>
     */
    private function contacts(array $companies, array $reps): array
    {
        return array_map(fn (string $name, int $i): Contact => Contact::query()->create([
            'name' => $name,
            'email' => 'person'.($i + 1).'@firm'.(($i % 12) + 1).'.example.test',
            'phone' => '+88018000'.str_pad((string) (2000 + $i), 5, '0', STR_PAD_LEFT),
            'job_title' => ['Owner', 'Purchase manager', 'Finance head', 'Director'][$i % 4],
            'company_id' => $companies[$i % 12]->id,
            'owner_id' => $reps[$i % 3]->id,
            'created_at' => $this->ago(260 - $i * 4),
        ]), self::PEOPLE, array_keys(self::PEOPLE));
    }

    /** @param  list<User>  $reps */
    private function leads(array $reps): void
    {
        for ($i = 0; $i < 60; $i++) {
            $converted = mt_rand(1, 100) <= 25;
            Lead::query()->create([
                'name' => self::PEOPLE[$i % 20].' (lead '.($i + 1).')',
                'email' => 'lead'.($i + 1).'@prospect.example.test',
                'phone' => '+88019000'.str_pad((string) (3000 + $i), 5, '0', STR_PAD_LEFT),
                'source' => self::SOURCES[mt_rand(0, 4)],
                'status' => $converted ? 'converted' : ['new', 'contacted', 'qualified', 'unqualified'][mt_rand(0, 3)],
                'score' => mt_rand(10, 90),
                'owner_id' => $reps[$i % 3]->id,
                'created_at' => $this->ago(mt_rand(2, 270)),
            ]);
        }
    }

    /**
     * @param  list<Company>  $companies
     * @param  list<Contact>  $contacts
     * @param  list<User>  $reps
     * @return list<Deal>
     */
    private function deals(array $companies, array $contacts, array $reps): array
    {
        $pipeline = Pipeline::query()->where('is_default', true)->first() ?? Pipeline::query()->orderBy('id')->firstOrFail();
        $stages = $pipeline->stages()->orderBy('position')->pluck('id')->all();
        $deals = [];

        for ($i = 0; $i < 70; $i++) {
            $age = mt_rand(5, 270);
            $created = $this->ago($age);
            // Older deals are mostly closed; recent ones are mostly open. Reps differ in skill.
            $closed = mt_rand(0, 270) < $age + 20;
            $status = ! $closed ? 'open' : (mt_rand(1, 100) <= 38 + ($i % 3) * 6 ? 'won' : 'lost');
            $contact = $contacts[$i % count($contacts)];
            $deals[] = Deal::query()->create([
                'title' => 'Demo: '.self::FIRMS[$i % 12].' order '.($i + 1),
                'pipeline_id' => $pipeline->id,
                'stage_id' => $status === 'open' ? $stages[mt_rand(0, count($stages) - 1)] : $stages[count($stages) - 1],
                'company_id' => $contact->company_id,
                'contact_id' => $contact->id,
                'owner_id' => $reps[$i % 3]->id,
                'amount' => mt_rand(20, 1200) * 1000,
                'status' => $status,
                'lost_reason' => $status === 'lost' ? self::LOST[mt_rand(0, 3)] : null,
                'expected_close_date' => $created->copy()->addDays(mt_rand(20, 90)),
                'closed_at' => $status === 'open' ? null : $created->copy()->addDays(min($age - 1, mt_rand(12, 75))),
                'created_at' => $created,
            ]);
        }

        return $deals;
    }

    /**
     * @param  list<User>  $reps
     * @param  list<Deal>  $deals
     */
    private function activities(array $reps, array $deals): void
    {
        for ($i = 0; $i < 220; $i++) {
            $type = ['call', 'email', 'meeting', 'note', 'task', 'task'][mt_rand(0, 5)];
            $created = $this->ago(mt_rand(0, 270));
            $due = $type === 'task' ? $created->copy()->addDays(mt_rand(1, 14)) : null;
            Activity::query()->create([
                'type' => $type,
                'subject' => ['Follow-up call', 'Send quotation', 'Site visit', 'Contract review', 'Payment reminder'][mt_rand(0, 4)],
                'related_type' => 'deal',
                'related_id' => $deals[$i % count($deals)]->id,
                'owner_id' => $reps[$i % 3]->id,
                'due_at' => $due,
                'completed_at' => $due !== null && ($due->isPast() ? mt_rand(1, 100) <= 80 : false) ? $due : null,
                'created_at' => $created,
            ]);
        }
    }

    private function ago(int $days): Carbon
    {
        return now()->subDays($days)->setTime(mt_rand(9, 17), mt_rand(0, 59));
    }
}
