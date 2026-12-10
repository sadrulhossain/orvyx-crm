<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Tag;
use App\Models\User;
use App\Support\PipelineWriter;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sample data for the demo site: about 80 companies, 250 contacts, 120 leads, 2 pipelines with 90 deals and
 * about 1,500 activities spread over the last 9 months, plus some upcoming work. Everything is invented:
 * people and firms are made from common Bangladeshi names and generic trade words, phone numbers use an
 * unallocated prefix, emails use the reserved `.test` domain, amounts are BDT. Dates are relative to today.
 *
 * Run with `sh scripts/demo.sh` (or `php artisan db:seed --class=DemoSeeder`). Idempotent: it does nothing
 * when the demo admin already exists. `sh scripts/demo-reset.sh` wipes the database and seeds again.
 */
class DemoSeeder extends Seeder
{
    private const FIRST = ['Rahim', 'Karim', 'Shirin', 'Mahmudul', 'Sabina', 'Anisur', 'Rokeya', 'Jahangir', 'Nasrin', 'Habibur', 'Tahmina', 'Shafiqul', 'Moushumi', 'Arif', 'Lipi', 'Faruk', 'Sumaiya', 'Imran', 'Mitu', 'Zakir', 'Nusrat', 'Tanvir', 'Farhana', 'Kamrul', 'Dilruba', 'Masud', 'Parvin', 'Salman', 'Rima', 'Ashraf', 'Taslima', 'Rafiq', 'Munira', 'Sohel', 'Jesmin', 'Babul', 'Shapla', 'Nayeem', 'Rubina', 'Mizanur'];

    private const LAST = ['Uddin', 'Hossain', 'Sultana', 'Hasan', 'Yasmin', 'Rahman', 'Begum', 'Alam', 'Akter', 'Khatun', 'Islam', 'Das', 'Chowdhury', 'Rani', 'Ahmed', 'Kabir', 'Sarker', 'Mia', 'Talukder', 'Mondal', 'Biswas', 'Sheikh', 'Majumder', 'Bhuiyan'];

    private const PLACES = ['Padma', 'Meghna', 'Jamuna', 'Surma', 'Karnaphuli', 'Teesta', 'Rupsha', 'Bijoy', 'Shapla', 'Sundarban', 'Madhumati', 'Kirtankhola', 'Dhaleshwari', 'Arial', 'Nilkamal'];

    private const TRADES = [['Textiles', 'Garments'], ['Foods', 'Food'], ['Traders', 'Trading'], ['Logistics', 'Logistics'], ['Electronics', 'Electronics'], ['Agro', 'Agriculture'], ['Printing', 'Printing'], ['Pharma', 'Healthcare'], ['Furniture', 'Furniture'], ['Constructions', 'Construction'], ['Stationers', 'Retail'], ['Tech', 'Software']];

    private const AREAS = ['Gulshan, Dhaka', 'Mirpur, Dhaka', 'Uttara, Dhaka', 'Motijheel, Dhaka', 'Dhanmondi, Dhaka', 'Agrabad, Chattogram', 'Nasirabad, Chattogram', 'Zindabazar, Sylhet', 'Shaheb Bazar, Rajshahi', 'Sonadanga, Khulna', 'Narayanganj Sadar', 'Gazipur Sadar'];

    private const SOURCES = ['website', 'website', 'referral', 'referral', 'facebook', 'facebook', 'event', 'cold call'];

    private const LOST = ['Price too high', 'Chose a competitor', 'No budget this year', 'No response', 'Requirements changed'];

    private const SUBJECTS = ['Follow-up call', 'Send quotation', 'Site visit', 'Contract review', 'Payment reminder', 'Product demo', 'Share price list', 'Confirm delivery date', 'Collect feedback', 'Renewal discussion'];

    private int $phone = 0;

    public function run(): void
    {
        if (User::query()->where('email', 'demo.admin@example.test')->exists()) {
            return;
        }

        $password = config('demo.password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Set DEMO_PASSWORD (at least 12 characters) in api/.env before seeding the demo.');
        }

        mt_srand(2026);
        $this->call([RolesSeeder::class, PipelineModuleSeeder::class]);
        Settings::set(['currency' => 'BDT', 'currency_symbol' => '৳']);

        Model::withoutEvents(function () use ($password): void {
            $users = $this->users($password);
            $reps = array_slice($users, 1);
            $pipelines = $this->pipelines();
            $tags = $this->tags();
            $companies = $this->companies($reps, $tags);
            $contacts = $this->contacts($companies, $tags);
            $deals = $this->deals($pipelines, $contacts);
            $leads = $this->leads($reps, $contacts, $deals);
            $this->templates();
            $this->activities($reps, $deals, $leads, $contacts, $companies);
        });
    }

    /** @return list<User> the manager first, then 5 reps; the demo admin is created too but not returned */
    private function users(string $password): array
    {
        $make = function (string $name, string $email, string $role) use ($password): User {
            $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password, 'email_verified_at' => now()]);
            $user->assignRole($role);

            return $user;
        };

        $make('Demo Admin', 'demo.admin@example.test', 'admin');
        $people = ['Mahbub Alam', 'Nusrat Jahan', 'Tanvir Ahmed', 'Farhana Akter', 'Kamrul Hasan', 'Dilruba Sultana'];

        return array_map(
            fn (string $name, int $i): User => $make($name, $i === 0 ? 'demo.manager@example.test' : 'demo.rep'.$i.'@example.test', $i === 0 ? 'sales_manager' : 'sales_rep'),
            $people,
            array_keys($people),
        );
    }

    /** @return array{new: Pipeline, renewals: Pipeline} */
    private function pipelines(): array
    {
        // The module seeder's first "Sales" pipeline becomes "New business" (no deals yet), so the demo has exactly two.
        $existing = Pipeline::query()->orderBy('id')->first() ?? new Pipeline;
        $new = PipelineWriter::save($existing, ['name' => 'New business', 'is_default' => true, 'stages' => $this->stages(['Lead-in' => 5, 'Qualified' => 20, 'Needs analysis' => 35, 'Proposal' => 55, 'Negotiation' => 75, 'Closing' => 90])]);
        $renewals = PipelineWriter::save(new Pipeline, ['name' => 'Renewals', 'stages' => $this->stages(['Upcoming' => 30, 'Contacted' => 45, 'Quote sent' => 60, 'Negotiation' => 75, 'Approval' => 85, 'Renewed' => 95])]);

        return ['new' => $new, 'renewals' => $renewals];
    }

    /**
     * @param  array<string, int>  $stages  name => probability
     * @return list<array{name: string, probability: int}>
     */
    private function stages(array $stages): array
    {
        return array_map(fn (string $name, int $p): array => ['name' => $name, 'probability' => $p], array_keys($stages), $stages);
    }

    /** @return list<Tag> */
    private function tags(): array
    {
        return array_map(fn (string $name): Tag => Tag::query()->firstOrCreate(['name' => $name]), ['Hot', 'VIP', 'Wholesale', 'Referral', 'Needs follow-up']);
    }

    /**
     * @param  list<User>  $reps
     * @param  list<Tag>  $tags
     * @return list<Company>
     */
    private function companies(array $reps, array $tags): array
    {
        $companies = [];

        for ($i = 0; $i < 80; $i++) {
            [$word, $industry] = self::TRADES[$i % count(self::TRADES)];
            $name = self::PLACES[$i % count(self::PLACES)].' '.$word.($i >= 15 ? ' '.(['Ltd', 'Enterprise', 'Corporation', 'Limited'][intdiv($i, 15) % 4]) : ' Ltd');
            $company = Company::query()->create([
                'name' => $name,
                'industry' => $industry,
                'website' => 'https://www.company'.($i + 1).'.example.test',
                'email' => 'info@company'.($i + 1).'.example.test',
                'phone' => $this->phone(),
                'address' => (mt_rand(1, 120)).' Road '.mt_rand(1, 20).', '.self::AREAS[$i % count(self::AREAS)],
                'owner_id' => $reps[$i % count($reps)]->id,
                'created_at' => $this->ago(mt_rand(60, 280)),
            ]);
            $this->tag($company, $tags);
            $companies[] = $company;
        }

        return $companies;
    }

    /**
     * @param  list<Company>  $companies
     * @param  list<Tag>  $tags
     * @return list<Contact>
     */
    private function contacts(array $companies, array $tags): array
    {
        $contacts = [];

        for ($i = 0; $i < 250; $i++) {
            $company = $companies[$i % count($companies)];
            $contact = Contact::query()->create([
                'name' => self::FIRST[$i % count(self::FIRST)].' '.self::LAST[intdiv($i, 2) % count(self::LAST)],
                'email' => 'contact'.($i + 1).'@company'.(($i % count($companies)) + 1).'.example.test',
                'phone' => $this->phone(),
                'job_title' => ['Owner', 'Purchase manager', 'Finance head', 'Director', 'Operations manager', 'Accountant'][$i % 6],
                'company_id' => $company->id,
                'owner_id' => $company->owner_id,
                'created_at' => $this->ago(mt_rand(40, 270)),
            ]);
            $this->tag($contact, $tags, 20);
            $contacts[] = $contact;
        }

        return $contacts;
    }

    /**
     * @param  array{new: Pipeline, renewals: Pipeline}  $pipelines
     * @param  list<Contact>  $contacts
     * @return list<Deal>
     */
    private function deals(array $pipelines, array $contacts): array
    {
        $stageIds = [];

        foreach ($pipelines as $key => $pipeline) {
            $stageIds[$key] = $pipeline->stages()->orderBy('position')->pluck('id')->all();
        }

        // Each rep has a different win rate, so the reports show a difference.
        $skill = [];
        $deals = [];

        for ($i = 0; $i < 90; $i++) {
            $contact = $contacts[($i * 7) % count($contacts)];
            $key = $i % 4 === 3 ? 'renewals' : 'new';
            $stages = $stageIds[$key];
            // More deals in recent months: age skews towards young.
            $age = (int) (270 * (mt_rand(0, 1000) / 1000) ** 1.4) + 3;
            $created = $this->ago($age);
            $closed = mt_rand(0, 270) < $age + 25;
            $skill[$contact->owner_id] ??= 30 + (count($skill) * 9);
            $status = ! $closed ? 'open' : (mt_rand(1, 100) <= $skill[$contact->owner_id] ? 'won' : 'lost');
            $amount = (int) (20000 + (mt_rand(0, 1000) / 1000) ** 2 * 1180000);

            $deals[] = Deal::query()->create([
                'title' => $this->dealTitle($i, $key),
                'pipeline_id' => $pipelines[$key]->id,
                'stage_id' => $status === 'won' ? $stages[5] : ($status === 'lost' ? $stages[mt_rand(1, 4)] : $stages[mt_rand(0, 4)]),
                'company_id' => $contact->company_id,
                'contact_id' => $contact->id,
                'owner_id' => $contact->owner_id,
                'amount' => round($amount, -3),
                'status' => $status,
                'lost_reason' => $status === 'lost' ? self::LOST[mt_rand(0, count(self::LOST) - 1)] : null,
                'expected_close_date' => $status === 'open' ? now()->addDays(mt_rand(-10, 75))->toDateString() : $created->copy()->addDays(mt_rand(20, 80))->toDateString(),
                'closed_at' => $status === 'open' ? null : $created->copy()->addDays(min($age - 1, mt_rand(10, 75))),
                'created_at' => $created,
            ]);
        }

        return $deals;
    }

    private function dealTitle(int $i, string $key): string
    {
        $what = $key === 'renewals'
            ? ['Annual support renewal', 'Service contract renewal', 'Licence renewal', 'Maintenance renewal']
            : ['Bulk supply order', 'Office fit-out', 'Software rollout', 'Packaging contract', 'Delivery fleet service', 'Equipment purchase', 'Training programme'];

        return $what[$i % count($what)].' - '.self::PLACES[($i * 3) % count(self::PLACES)].' '.self::TRADES[$i % count(self::TRADES)][0];
    }

    /**
     * @param  list<User>  $reps
     * @param  list<Contact>  $contacts
     * @param  list<Deal>  $deals
     * @return list<Lead>
     */
    private function leads(array $reps, array $contacts, array $deals): array
    {
        $leads = [];

        for ($i = 0; $i < 120; $i++) {
            $converted = mt_rand(1, 100) <= 22;
            $deal = $converted ? $deals[$i % count($deals)] : null;
            $created = $this->ago((int) (270 * (mt_rand(0, 1000) / 1000) ** 1.2) + 2);
            $leads[] = Lead::query()->create([
                'name' => self::FIRST[($i * 3) % count(self::FIRST)].' '.self::LAST[($i * 5) % count(self::LAST)],
                'email' => 'lead'.($i + 1).'@prospect'.($i + 1).'.example.test',
                'phone' => $this->phone(),
                'company_name' => self::PLACES[($i * 2) % count(self::PLACES)].' '.self::TRADES[$i % count(self::TRADES)][0].' Ltd',
                'source' => self::SOURCES[mt_rand(0, count(self::SOURCES) - 1)],
                'status' => $converted ? 'converted' : ['new', 'new', 'contacted', 'contacted', 'qualified', 'unqualified'][mt_rand(0, 5)],
                'score' => mt_rand(10, 95),
                'notes' => mt_rand(0, 2) === 0 ? 'Asked for a price list and delivery times.' : null,
                'owner_id' => $deal?->owner_id ?? $reps[$i % count($reps)]->id,
                'contact_id' => $deal?->contact_id,
                'deal_id' => $deal?->id,
                'converted_at' => $converted ? $created->copy()->addDays(mt_rand(2, 20)) : null,
                'created_at' => $created,
            ]);
        }

        return $leads;
    }

    private function templates(): void
    {
        $templates = [
            ['Introduction', 'Nice to meet you, {{ contact.name }}', "Dear {{ contact.name }},\n\nThank you for your time. I would be glad to share our price list and delivery terms.\n\nBest regards"],
            ['Quotation follow-up', 'Your quotation', "Dear {{ contact.name }},\n\nI am following up on the quotation we sent. Please let me know if you have any questions.\n\nBest regards"],
            ['Renewal reminder', 'Your renewal is coming up', "Dear {{ contact.name }},\n\nYour service contract is due for renewal soon. Shall we schedule a short call?\n\nBest regards"],
        ];

        foreach ($templates as [$name, $subject, $body]) {
            EmailTemplate::query()->firstOrCreate(['name' => $name], ['subject' => $subject, 'body' => $body]);
        }
    }

    /**
     * About 1,500 activities. Each hangs on a deal, lead, contact or company and belongs to that record's owner.
     * Some tasks are due today, overdue or upcoming, so the task screens have content on any day.
     *
     * @param  list<User>  $reps
     * @param  list<Deal>  $deals
     * @param  list<Lead>  $leads
     * @param  list<Contact>  $contacts
     * @param  list<Company>  $companies
     */
    private function activities(array $reps, array $deals, array $leads, array $contacts, array $companies): void
    {
        $groups = ['deal' => $deals, 'lead' => $leads, 'contact' => $contacts, 'company' => $companies];
        $rows = [];

        for ($i = 0; $i < 1500; $i++) {
            $roll = mt_rand(1, 100);
            $kind = $roll <= 45 ? 'deal' : ($roll <= 70 ? 'lead' : ($roll <= 90 ? 'contact' : 'company'));
            $record = $groups[$kind][mt_rand(0, count($groups[$kind]) - 1)];
            $type = ['call', 'email', 'meeting', 'note', 'task', 'task'][mt_rand(0, 5)];
            $created = Carbon::parse($record->created_at)->addDays(mt_rand(0, 40));
            $created = $created->isFuture() ? $this->ago(mt_rand(0, 5)) : $created;
            $due = null;
            $completed = null;

            if ($type === 'task') {
                $due = match (true) {
                    $i % 12 === 0 => now()->setTime(mt_rand(10, 18), 0),
                    $i % 9 === 0 => now()->addDays(mt_rand(1, 21))->setTime(mt_rand(9, 17), 0),
                    $i % 15 === 0 => now()->subDays(mt_rand(1, 12))->setTime(mt_rand(9, 17), 0),
                    default => $created->copy()->addDays(mt_rand(1, 14)),
                };
                // Past tasks are mostly done; the deliberately overdue ones stay open.
                $completed = $due->isPast() && ! $due->isToday() && $i % 15 !== 0 && mt_rand(1, 100) <= 85 ? $due->copy()->subHours(mt_rand(1, 20)) : null;
            }

            $rows[] = [
                'type' => $type,
                'subject' => self::SUBJECTS[mt_rand(0, count(self::SUBJECTS) - 1)],
                'body' => null,
                'related_type' => $kind,
                'related_id' => $record->id,
                'due_at' => $due,
                'completed_at' => $completed,
                'owner_id' => $record->owner_id ?? $reps[$i % count($reps)]->id,
                'created_at' => $created,
                'updated_at' => $created,
            ];
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('activities')->insert($chunk);
        }
    }

    /** @param  list<Tag>  $tags */
    private function tag(Model $model, array $tags, int $percent = 30): void
    {
        if (mt_rand(1, 100) <= $percent) {
            DB::table('taggables')->insertOrIgnore(['tag_id' => $tags[mt_rand(0, count($tags) - 1)]->id, 'taggable_type' => $model->getMorphClass(), 'taggable_id' => $model->getKey()]);
        }
    }

    /** A fictitious number: +880 with the unallocated 1000 prefix. */
    private function phone(): string
    {
        return '+8801000'.str_pad((string) ++$this->phone, 6, '0', STR_PAD_LEFT);
    }

    private function ago(int $days): Carbon
    {
        return now()->subDays($days)->setTime(mt_rand(9, 17), mt_rand(0, 59));
    }
}
