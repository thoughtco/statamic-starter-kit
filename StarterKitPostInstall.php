<?php

use Symfony\Component\Process\Process;

class StarterKitPostInstall
{
    public function handle($console)
    {
        $originalAppKey = env('APP_KEY');

        $appName = $console->ask('What should be your app name?');
        $appName = preg_replace('/([\'|\"|#])/m', '', $appName);
        $appURL = $console->ask('What is the app url?');
        $environment = $console->choice('What environment is this?', ['local', 'staging', 'production'], 'local');
        $revisionPath = $console->ask('What path do you want to use for revisions?', 'content/revisions');
        $connectionType = $console->ask('What queue connection do you want?', 'redis');
        $installVigilance = $console->confirm('Do you want to add Vigilance?', true);

        $eyrisToken = $console->ask('Enter the token for Eyris?', null, function ($value) {
            if (empty($value)) {
                throw new RuntimeException('Eyris token is required.');
            }

            return $value;
        });

        $env = app('files')->get(base_path('.env.thoughtco'));
        $env = str_replace('APP_NAME=', "APP_NAME=\"{$appName}\"", $env);
        $env = str_replace('APP_URL=', "APP_URL=\"{$appURL}\"", $env);
        $env = str_replace('APP_KEY=', "APP_KEY=\"{$originalAppKey}\"", $env);
        $env = str_replace('STATAMIC_REVISIONS_PATH=', "STATAMIC_REVISIONS_PATH=\"{$revisionPath}\"", $env);
        $env = preg_replace('/^QUEUE_CONNECTION=.*$/m', "QUEUE_CONNECTION=\"{$connectionType}\"", $env);
        $env = str_replace('EYRIS_TOKEN=', "EYRIS_TOKEN=\"{$eyrisToken}\"", $env);

        if ($installVigilance) {
            // vigilance stores its data in sqlite (database/database.sqlite)
            $env = $this->useSqlite($env);
            // vigilance works the same connection the app queues onto
            $env = $this->setEnvValues($env, ['VIGILANCE_SUPERVISOR_CONNECTION' => $connectionType]);
        } else {
            $env = $this->removeVigilanceEnv($env);
        }

        $env = $this->applyEnvironment($env, $environment);

        app('files')->put(base_path('.env'), $env);
        $console->info('<info>[✓]</info> generate env');

        app('files')->delete(base_path('.env.thoughtco'));
        $console->info('<info>[✓]</info> .env.thoughtco deleted');

        app('files')->delete(base_path('composer.json.bak'));
        $console->info('<info>[✓]</info> composer.json.bak deleted');

        app('files')->deleteDirectory(public_path('css'));
        $console->info('<info>[✓]</info> css folder deleted');

        app('files')->deleteDirectory(public_path('img'));
        $console->info('<info>[✓]</info> img folder deleted');

        app('files')->deleteDirectory(public_path('js'));
        $console->info('<info>[✓]</info> js folder deleted');

        $this->runProcess(['php', 'artisan', 'statamic:glide:clear'], $console, 'statamic glide cache cleared');
        $this->runProcess(['php', 'artisan', 'statamic:stache:clear'], $console, 'statamic stache cleared');
        $this->runProcess(['php', 'artisan', 'route:clear'], $console, 'laravel routes cleared');
        $this->runProcess(['php', 'artisan', 'config:clear'], $console, 'laravel config cleared');
        $this->runProcess(['php', 'artisan', 'cache:clear'], $console, 'laravel cache cleared');

        if ($installVigilance) {
            $this->createSqliteDatabase();
            $console->info('<info>[✓]</info> sqlite database created');

            $this->runProcess(['composer', 'require', 'anousss007/vigilance:^0.9.8'], $console, 'vigilance installed');

            // runs the migrations (including vigilance's tables). If that fails the
            // rest of the install still runs, run `php artisan migrate` afterwards.
            $this->runOptionalProcess(['php', 'artisan', 'migrate', '--force'], $console, 'database migrated', 'migrations failed, run `php artisan migrate`');
        } else {
            $this->removeVigilanceFiles();
            $console->info('<info>[✓]</info> vigilance files removed');
        }

        $this->runProcess(['composer', 'require', 'thoughtco/statamic-eyris'], $console, 'eyris installed');
        $this->runProcess(['php', 'artisan', 'vendor:publish', '--tag=statamic-eyris'], $console, 'eyris assets published');

        $this->runProcess(['php', 'artisan', 'queue:restart'], $console, 'queues restarted');

        $this->runProcess(['npm', 'install', '--force'], $console, 'npm packages installed');

        $console->info('<info>[✓]</info> starter kit installed!');
    }

    /**
     * Set the environment-specific .env values in one go, so nothing
     * has to be remembered when a site moves from staging to live.
     */
    private function applyEnvironment(string $env, string $environment): string
    {
        $isProduction = $environment === 'production';

        $values = [
            'APP_ENV' => $environment,
            'APP_DEBUG' => $isProduction ? 'false' : 'true',
            'STATAMIC_STATIC_CACHING_STRATEGY' => $isProduction ? 'half' : 'null',
            // staging and production use separate redis databases so they don't
            // share queue data when they're on the same redis server
            'REDIS_DB' => $isProduction ? '1' : '2',
        ];

        foreach ($values as $key => $value) {
            $env = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', "{$key}={$value}", $env);
        }

        return $env;
    }

    /**
     * Switch the app to sqlite. DB_DATABASE is commented out along with
     * the mysql values so Laravel uses database/database.sqlite.
     */
    private function useSqlite(string $env): string
    {
        $env = $this->setEnvValues($env, ['DB_CONNECTION' => 'sqlite']);

        return preg_replace('/^(DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=.*)$/m', '# $1', $env);
    }

    /**
     * Create the sqlite file and make sure it's never committed.
     */
    private function createSqliteDatabase(): void
    {
        $files = app('files');

        $files->ensureDirectoryExists(database_path());

        if (! $files->exists(database_path('database.sqlite'))) {
            $files->put(database_path('database.sqlite'), '');
        }

        $gitignore = database_path('.gitignore');
        $contents = $files->exists($gitignore) ? $files->get($gitignore) : '';

        if (! str_contains($contents, '*.sqlite')) {
            $files->put($gitignore, rtrim($contents, "\n").($contents === '' ? '' : "\n")."*.sqlite*\n");
        }
    }

    /**
     * Strip the vigilance block (and its comment) out of the env.
     */
    private function removeVigilanceEnv(string $env): string
    {
        $env = preg_replace('/^# vigilance variables\n/m', '', $env);
        $env = preg_replace('/^VIGILANCE_[A-Z_]*=.*\n/m', '', $env);

        return preg_replace("/\n{3,}/", "\n\n", $env);
    }

    /**
     * Remove the exported vigilance config and gate provider when
     * vigilance isn't wanted, and unregister the provider.
     */
    private function removeVigilanceFiles(): void
    {
        $files = app('files');

        $files->delete(config_path('vigilance.php'));
        $files->delete(app_path('Providers/VigilanceServiceProvider.php'));

        $providers = base_path('bootstrap/providers.php');
        $files->put($providers, str_replace([
            "use App\\Providers\\VigilanceServiceProvider;\n",
            "    VigilanceServiceProvider::class,\n",
        ], '', $files->get($providers)));
    }

    /**
     * Write answers into the env, quoting them so passwords and names
     * with spaces or special characters survive. Keys missing from the
     * template are appended so nothing gets lost.
     */
    private function setEnvValues(string $env, array $values): string
    {
        foreach ($values as $key => $value) {
            $line = $key.'='.($value === '' ? '' : '"'.addcslashes((string) $value, '"\\$').'"');
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            $env = preg_match($pattern, $env)
                ? preg_replace_callback($pattern, fn () => $line, $env)
                : rtrim($env, "\n")."\n{$line}\n";
        }

        return $env;
    }

    private function runProcess(array $command, $console, string $successMessage): void
    {
        $process = new Process($command);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(300);
        $process->mustRun();
        $console->info("<info>[✓]</info> {$successMessage}");
    }

    private function runOptionalProcess(array $command, $console, string $successMessage, string $failureMessage): void
    {
        $process = new Process($command);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(300);
        $process->run();

        if ($process->isSuccessful()) {
            $console->info("<info>[✓]</info> {$successMessage}");

            return;
        }

        $console->warn("[!] {$failureMessage}");
    }
}
