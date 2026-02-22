<?php

namespace App\Console\Commands;

use App\Models\Contact;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class BackfillContactNames extends Command
{
    protected $signature   = 'contacts:backfill-names';
    protected $description = 'Fetch names/avatars from mock server for contacts that still have their sender_id as name';

    public function handle(): int
    {
        // Fetch all contacts and filter in PHP — avoids MongoDB $expr complexity
        $needsFix = Contact::all()->filter(
            fn($c) => empty($c->name) || $c->name === $c->sender_id
        );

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
                $response = Http::withHeaders([
                    'X-Api-Key' => config('services.mock_api_token'),
                ])->timeout(8)->get(config('services.mock_server_url') . '/profile/' . $contact->sender_id);

                if ($response->ok()) {
                    $profile = $response->json();
                    $contact->name   = $profile['username'] ?? $profile['name'] ?? $contact->sender_id;
                    $contact->avatar = $profile['profile_picture'] ?? $profile['avatar'] ?? $contact->avatar;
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
