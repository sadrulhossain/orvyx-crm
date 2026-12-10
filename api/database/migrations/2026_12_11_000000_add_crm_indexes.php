<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Indexes for the main list, search, report and duplicate queries.
 * Trigram indexes serve the `ilike '%term%'` search; the expression indexes serve duplicate detection (email, phone).
 */
return new class extends Migration
{
    /** @var array<string, string> name => definition after "CREATE INDEX name ON" */
    private function indexes(): array
    {
        $phone = "(right(regexp_replace(phone, '\\D', '', 'g'), 10))";

        return [
            'contacts_email_lower_idx' => 'contacts (lower(email))',
            'companies_email_lower_idx' => 'companies (lower(email))',
            'leads_email_lower_idx' => 'leads (lower(email))',
            'contacts_phone_key_idx' => "contacts ({$phone})",
            'companies_phone_key_idx' => "companies ({$phone})",
            'contacts_name_trgm_idx' => 'contacts USING gin (name gin_trgm_ops)',
            'contacts_email_trgm_idx' => 'contacts USING gin (email gin_trgm_ops)',
            'companies_name_trgm_idx' => 'companies USING gin (name gin_trgm_ops)',
            'leads_name_trgm_idx' => 'leads USING gin (name gin_trgm_ops)',
            'deals_title_trgm_idx' => 'deals USING gin (title gin_trgm_ops)',
            'deals_owner_status_idx' => 'deals (owner_id, status)',
            'deals_closed_at_idx' => 'deals (closed_at)',
            'leads_source_idx' => 'leads (source)',
            'leads_created_at_idx' => 'leads (created_at)',
            'activities_created_at_idx' => 'activities (created_at)',
            'email_logs_owner_created_idx' => 'email_logs (owner_id, created_at)',
        ];
    }

    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        foreach ($this->indexes() as $name => $definition) {
            DB::statement("CREATE INDEX IF NOT EXISTS {$name} ON {$definition}");
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->indexes()) as $name) {
            DB::statement("DROP INDEX IF EXISTS {$name}");
        }
    }
};
