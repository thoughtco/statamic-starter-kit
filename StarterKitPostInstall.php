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

        $this->runProcess(['composer', 'require', 'laravel/horizon'], $console, 'laravel horizon installed');
        $this->runProcess(['php', 'artisan', 'horizon:install'], $console, 'horizon assets published');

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
            // share queue or horizon data when they're on the same redis server
            'REDIS_DB' => $isProduction ? '1' : '2',
        ];

        foreach ($values as $key => $value) {
            $env = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', "{$key}={$value}", $env);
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
}
