<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT_URI'),
        /** Absolute path to a local clone on this server — optional mirror for Stage → git add (other editors on same machine). */
        'editor_clone_path' => env('GITHUB_EDITOR_CLONE_PATH'),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-3-7-sonnet-latest'),
    ],

    'jenkins' => [
        'url' => env('JENKINS_URL'),
        'username' => env('JENKINS_USERNAME'),
        'api_token' => env('JENKINS_API_TOKEN'),
    ],

    'vercel' => [
        'token' => env('VERCEL_TOKEN'),
        'team_id' => env('VERCEL_TEAM_ID'),
        'project_id' => env('VERCEL_PROJECT_ID'),
    ],

    'render' => [
        'api_key' => env('RENDER_API_KEY'),
        'owner_id' => env('RENDER_OWNER_ID'),
        'service_id' => env('RENDER_SERVICE_ID'),
        'region' => env('RENDER_REGION', 'oregon'),
        'plan' => env('RENDER_PLAN', 'free'),
        'runtime' => env('RENDER_RUNTIME', 'php'),
        'build_command' => env('RENDER_BUILD_COMMAND', 'composer install --no-interaction --prefer-dist --optimize-autoloader'),
        'start_command' => env('RENDER_START_COMMAND', 'php -S 0.0.0.0:$PORT -t public'),
    ],

];
