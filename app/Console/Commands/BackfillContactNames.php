<?php

namespace App\Console\Commands;

use App\Models\Contact;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class BackfillContactNames extends Command
{
    protected $signature   = 'contacts:backfill-names {--all : Force refresh all contacts}';
    protected $description = 'Fetch names/avatars from mock server for contacts missing proper names';

    public function handle(): int
    {
        $forceAll = $this->option('all');

        $all = Contact::all();
        $needsFix = $forceAll
            ? $all
            : $all->filter(fn($c) => empty($c->name) || $c->name === $c->sender_id);

        $total = $needsFix->count();
        if ($total === 0) {
            $this->info('All contacts already have proper names. Nothing to do.');
            return 0;
        }

        $this->info("Found {$total} contacts needing a name fix. Fetching profiles...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $fixed = 0;
        foreach ($needsFix as $contact) {
            try {
                $response = Http::withoutVerifying()->withHeaders([
                    'X-Api-Key' => config('services.mock_api_token'),
                ])->timeout(8)->get(config('services.mock_server_url') . '/profile/' . $contact->sender_id);

                if ($response->ok()) {
                    $profile = $response->json();
                    $contact->name   = $profile['name'] ?? $profile['username'] ?? $contact->sender_id;
                    $contact->avatar = $profile['profile_pic'] ?? $profile['avatar'] ?? $contact->avatar;
                    $contact->save();
                    $fixed++;
                }
            } catch (\Throwable $e) {
                $this->warn("\nFailed for {$contact->sender_id}: " . $e->getMessage());
            }

            $bar->advance();
            usleep(50000); // 50ms throttle to avoid hammering the mock server
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done! Fixed {$fixed}/{$total} contacts.");

        return 0;
    }
}
