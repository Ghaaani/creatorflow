<?php

return [
    'eyebrow' => 'Your creative workspace',
    'benefits' => [
        'Your business identity, all in one place',
        'Arabic, French and English interfaces',
        'Marketing designs made for your products',
    ],
    'safe_note' => 'Prototype only: no account is created, no credentials are collected and no email is sent.',
    'demo_badge' => 'Prototype',
    'disabled_notice' => 'Authentication is not active yet. All credential fields are disabled for your safety.',
    'or' => 'or',
    'demo_action' => 'Explore the demo workspace',
    'demo_explanation' => 'The demo opens directly, without creating or signing into an account. Sample data is not private.',
    'navigation' => 'Account page navigation',
    'links' => [
        'login' => 'Sign in',
        'register' => 'Create an account',
        'forgot' => 'Forgot password?',
        'reset' => 'Reset password preview',
    ],
    'login' => [
        'title' => 'Welcome back',
        'intro' => 'Sign in to access your CreatorFlow workspace.',
        'card_title' => 'Sign in',
        'card_intro' => 'Your designs, products and business identity will be linked to your account when sign-in is activated.',
        'action' => 'Sign in',
        'disabled_hint' => 'Do not enter real passwords in this prototype.',
        'fields' => [
            [
                'label' => 'Email address',
                'type' => 'email',
                'placeholder' => 'you@example.com',
            ],
            [
                'label' => 'Password',
                'type' => 'password',
                'placeholder' => 'Password',
            ],
        ],
    ],
    'register' => [
        'title' => 'Create your account',
        'intro' => 'Start building a recognizable presence for your business.',
        'card_title' => 'Get started',
        'card_intro' => 'Create a personal workspace for your marketing content when registration is available.',
        'action' => 'Create account',
        'disabled_hint' => 'Registration will be available after secure accounts are implemented.',
        'fields' => [
            [
                'label' => 'Full name',
                'type' => 'text',
                'placeholder' => 'Your full name',
            ],
            [
                'label' => 'Work email',
                'type' => 'email',
                'placeholder' => 'you@example.org',
            ],
            [
                'label' => 'Password',
                'type' => 'password',
                'placeholder' => 'Choose a password',
            ],
            [
                'label' => 'Confirm password',
                'type' => 'password',
                'placeholder' => 'Repeat password',
            ],
        ],
    ],
    'forgot' => [
        'title' => 'Forgot your password?',
        'intro' => 'A secure recovery option will be available with real accounts.',
        'card_title' => 'Recover access',
        'card_intro' => 'Request a reset link to your account email when email delivery is activated.',
        'action' => 'Send reset link',
        'disabled_hint' => 'No reset email is sent from this prototype.',
        'fields' => [
            [
                'label' => 'Account email',
                'type' => 'email',
                'placeholder' => 'you@example.org',
            ],
        ],
    ],
    'reset' => [
        'title' => 'Choose a new password',
        'intro' => 'This screen previews the future secure password reset experience.',
        'card_title' => 'Reset password',
        'card_intro' => 'A valid one-time recovery token will be required in the production version.',
        'action' => 'Reset password',
        'disabled_hint' => 'This page does not accept or process reset tokens or passwords.',
        'fields' => [
            [
                'label' => 'Account email',
                'type' => 'email',
                'placeholder' => 'you@example.org',
            ],
            [
                'label' => 'New password',
                'type' => 'password',
                'placeholder' => 'New password',
            ],
            [
                'label' => 'Confirm new password',
                'type' => 'password',
                'placeholder' => 'Repeat new password',
            ],
        ],
    ],
];
